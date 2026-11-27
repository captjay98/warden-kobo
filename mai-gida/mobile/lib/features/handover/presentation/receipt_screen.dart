import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';

import '../providers/handover_providers.dart';

/// Screen 20 · Stamped PDF Receipt & Year-2 Direct Renewal (MG-R7.5, MG-R11, design §10).
///
/// A letting that reached `completed_released` or `resolved` gets a stamped PDF receipt (property,
/// parties, masked account, Naira amounts, deed fingerprint) and a Year-2 renewal reminder that the
/// tenant renews direct — ₦0 agent fee. The receipt downloads over
/// `GET /api/v1/lettings/{ref}/receipt.pdf`.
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
      await ref.read(handoverRepositoryProvider).receiptPdf(widget.ref);
      if (!mounted) {
        return;
      }
      HapticFeedback.mediumImpact();
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('PDF receipt downloaded')));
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

    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            const SizedBox(
              height: 12,
              child: CustomPaint(
                size: Size(double.infinity, 12),
                painter: ZankwayeCrownPainter(),
              ),
            ),
            TubaliScreenHead(
              icon: Icons.receipt_long_outlined,
              title: 'Rent Receipt',
              subtitle: view == null
                  ? 'Loading…'
                  : '${view.placeLabel} · ${view.tenancyLabel}',
              pill: view == null
                  ? null
                  : (view.dealState == 'completed_rejected_refunded'
                        ? 'Refunded'
                        : 'Settled'),
            ),
            Expanded(
              child: letting.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (e, _) => Center(
                  child: Padding(
                    padding: const EdgeInsets.all(TubaliTokens.s6),
                    child: Text(
                      e is ApiFailure
                          ? e.message
                          : 'Could not load this receipt.',
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                  ),
                ),
                data: (data) => _Body(view: data, error: _error),
              ),
            ),
          ],
        ),
      ),
      bottomNavigationBar: view == null
          ? null
          : TubaliThumbDock(
              primaryLabel: 'Download stamped PDF receipt',
              onPrimaryPressed: (ready && !_busy) ? _download : null,
              helperText: ready
                  ? 'The receipt carries the amounts in Naira and the deed fingerprint.'
                  : 'The receipt is issued once the handover ends.',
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
    final heroLabel = rejected
        ? 'Refunded to the tenant'
        : 'Paid to the landlord';
    final heroAmount = rejected ? view.totalHoldDisplay : view.rentDisplay;
    final agentFee = rejected ? '₦0' : view.agencyFeeDisplay;

    return ListView(
      padding: const EdgeInsets.fromLTRB(
        TubaliTokens.s4,
        0,
        TubaliTokens.s4,
        TubaliTokens.s4,
      ),
      children: [
        if (error != null) ...[
          _Rule(
            color: TubaliTokens.stop,
            heading: 'Could not download the receipt',
            body: error!,
          ),
          const SizedBox(height: TubaliTokens.s3),
        ],
        Card(
          child: Padding(
            padding: const EdgeInsets.all(TubaliTokens.s4),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const SizedBox(
                  height: 14,
                  child: CustomPaint(
                    size: Size(double.infinity, 14),
                    painter: HausaLatticePainter(),
                  ),
                ),
                const SizedBox(height: TubaliTokens.s3),
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        heroLabel,
                        style: Theme.of(context).textTheme.bodySmall,
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: TubaliTokens.s3,
                        vertical: TubaliTokens.s1,
                      ),
                      decoration: BoxDecoration(
                        color: rejected
                            ? TubaliTokens.stopSoft
                            : TubaliTokens.okSoft,
                        borderRadius: BorderRadius.circular(TubaliTokens.rPill),
                      ),
                      child: Text(
                        rejected ? 'Refunded' : 'Stamped',
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: rejected ? TubaliTokens.stop : TubaliTokens.ok,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: TubaliTokens.s1),
                Text(
                  heroAmount,
                  key: const Key('receipt-amount'),
                  style: Theme.of(context).textTheme.displaySmall?.copyWith(
                    fontFamily: 'IBM Plex Mono',
                    fontSize: 30,
                  ),
                ),
                const SizedBox(height: TubaliTokens.s4),
                _Kv(label: 'Agent fee', value: agentFee),
                _Kv(label: 'Tenancy', value: view.tenancyLabel),
              ],
            ),
          ),
        ),
        const SizedBox(height: TubaliTokens.s3),
        _Rule(
          color: TubaliTokens.ok,
          heading: 'Year-2 renewal: ₦0 agent fee',
          body:
              'We remind you before the tenancy ends so you can renew direct, with no agent fee.',
        ),
      ],
    );
  }
}

class _Kv extends StatelessWidget {
  const _Kv({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    final style = Theme.of(context).textTheme.bodyMedium;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: TubaliTokens.s1),
      child: Row(
        children: [
          Expanded(child: Text(label, style: style)),
          Text(
            value,
            style: style?.copyWith(
              fontFamily: 'IBM Plex Mono',
              fontWeight: FontWeight.w500,
            ),
          ),
        ],
      ),
    );
  }
}

class _Rule extends StatelessWidget {
  const _Rule({required this.color, required this.heading, required this.body});

  final Color color;
  final String heading;
  final String body;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(TubaliTokens.s3),
      decoration: BoxDecoration(
        color: TubaliTokens.paper,
        borderRadius: BorderRadius.circular(TubaliTokens.rMd),
        border: Border.all(color: TubaliTokens.hair),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            margin: const EdgeInsets.only(top: 4),
            width: 10,
            height: 10,
            decoration: BoxDecoration(color: color, shape: BoxShape.circle),
          ),
          const SizedBox(width: TubaliTokens.s3),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(heading, style: Theme.of(context).textTheme.titleMedium),
                const SizedBox(height: TubaliTokens.s1),
                Text(body, style: Theme.of(context).textTheme.bodySmall),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
