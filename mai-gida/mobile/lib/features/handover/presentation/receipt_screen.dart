import 'package:maigida_mobile/features/lettings/providers/refresh_letting.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/files/file_saver_provider.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';

import '../providers/handover_providers.dart';
import 'handover_parts.dart';

/// Phone 17 · Stamped Rent Receipt & Year-2 Renewal (MG-R7.5, MG-R11, design §10).
///
/// A letting that reached `completed_released` or `resolved` gets a stamped PDF receipt (property,
/// parties, masked account, Naira amounts, deed fingerprint) and a Year-2 renewal reminder that the
/// tenant renews direct, with a ₦0 agent fee. The receipt downloads over
/// `GET /api/v1/lettings/{ref}/receipt.pdf`.
///
/// The mock's "Keys accepted / Rejected (₦0)" pills preview both outcomes. Here they show the
/// letting's real outcome and do not respond to a tap: the outcome is a fact, not a choice.
class ReceiptScreen extends ConsumerStatefulWidget {
  const ReceiptScreen({super.key, required this.ref});

  final String ref;

  @override
  ConsumerState<ReceiptScreen> createState() => _ReceiptScreenState();
}

class _ReceiptScreenState extends ConsumerState<ReceiptScreen> {
  bool _busy = false;
  String? _error;

  Future<void> _download() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final bytes = await ref
          .read(handoverRepositoryProvider)
          .receiptPdf(widget.ref);
      // A PDF starts "%PDF". Anything else (an error page, an empty body) is not a receipt.
      if (bytes.length < 4 ||
          String.fromCharCodes(bytes.sublist(0, 4)) != '%PDF') {
        throw const ApiFailure(
          code: 'NOT_A_PDF',
          message: 'The file we got back did not look like a PDF. Try again.',
        );
      }
      final saved = await ref
          .read(fileSaverProvider)
          .save(
            filename: '${widget.ref}-receipt.pdf',
            bytes: Uint8List.fromList(bytes),
            mime: 'application/pdf',
          );
      if (!mounted) {
        return;
      }
      if (!saved) {
        setState(
          () => _error =
              'Saving the PDF works only in the web app for now. Open MaiGida in your browser to download it.',
        );
        return;
      }
      HapticFeedback.mediumImpact();
      refreshLetting(ref, widget.ref);
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('PDF receipt saved')));
    } on ApiFailure catch (e) {
      if (mounted) {
        setState(() => _error = e.message);
      }
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final letting = ref.watch(lettingProvider(widget.ref));
    final view = letting.value;
    final ready = view != null && (view.receiptReady || view.isTerminal);
    final rejected = view?.dealState == 'completed_rejected_refunded';

    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            TubaliScreenHead(
              icon: Icons.check,
              title: 'Rent Receipt',
              subtitle: view == null
                  ? 'Loading…'
                  : '${view.placeLabel} · ${monthSpan(view.tenancyStartDate, view.tenancyEndDate, fallback: view.tenancyLabel)}',
              pill: view == null ? null : (rejected ? 'Rejected' : 'Settled'),
            ),
            Expanded(
              child: letting.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (e, _) => hLoadFailure(
                  context,
                  e,
                  fallback: 'Could not load this receipt.',
                ),
                data: (data) => _Body(view: data, error: _error),
              ),
            ),
            if (view != null)
              HDock(
                children: [
                  FilledButton(
                    key: const Key('download-receipt'),
                    onPressed: (ready && !_busy) ? _download : null,
                    child: const Text('Download stamped PDF receipt'),
                  ),
                ],
              ),
          ],
        ),
      ),
    );
  }
}

class _Body extends StatelessWidget {
  const _Body({required this.view, required this.error});

  final LettingView view;
  final String? error;

  @override
  Widget build(BuildContext context) {
    final rejected = view.dealState == 'completed_rejected_refunded';
    final remind = reminderMonth(view.tenancyEndDate);

    return TubaliMain(
      gap: 12,
      children: [
        if (error != null)
          HErrorCard(title: 'Could not save the receipt', detail: error!),
        TubaliPillRow(
          perRow: 2,
          children: [
            TubaliPillButton(
              label: 'Keys accepted',
              selected: !rejected,
              onTap: () {},
            ),
            TubaliPillButton(
              label: 'Rejected (₦0)',
              selected: rejected,
              onTap: () {},
            ),
          ],
        ),
        TubaliCard(
          children: gap10([
            Row(
              crossAxisAlignment: CrossAxisAlignment.baseline,
              textBaseline: TextBaseline.alphabetic,
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        rejected
                            ? 'Refunded to tenant'
                            : 'Paid to ${view.landlordName ?? 'the landlord'}',
                        style: context.type.caption.copyWith(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          height: 1.4,
                        ),
                      ),
                      Text(
                        rejected ? view.totalHoldDisplay : view.rentDisplay,
                        key: const Key('receipt-amount'),
                        style: TextStyle(
                          fontFamily: 'IBM Plex Mono',
                          fontFamilyFallback: ['Noto Sans Naira', 'monospace'],
                          fontSize: 30,
                          fontWeight: FontWeight.w600,
                          letterSpacing: -0.6,
                          height: 1,
                          color: context.tubali.ink,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                HChip(
                  rejected ? 'Refunded' : 'Stamped',
                  tone: rejected ? HChipTone.stop : HChipTone.ok,
                ),
              ],
            ),
            HKv(
              'Agent fee',
              rejected ? '₦0' : view.agencyFeeDisplay,
              mono: true,
            ),
            // The mock keeps this strip on the Rejected tab; a renewal reminder after a refund
            // makes no sense, so it is drawn only for a completed tenancy.
            if (!rejected)
              HRuleStrip(
                dot: context.tubali.ok,
                title: 'Year-2 renewal: ₦0 agent fee',
                detail: remind == null
                    ? 'We remind you before the tenancy ends to renew direct.'
                    : 'We remind you in $remind to renew direct.',
              ),
          ]),
        ),
      ],
    );
  }
}
