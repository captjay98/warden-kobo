import 'package:maigida_mobile/features/handover/presentation/arrival_parts.dart';
import 'package:maigida_mobile/core/widgets/ring_ink_well.dart';
import 'package:maigida_mobile/features/lettings/providers/refresh_letting.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';
import 'package:maigida_mobile/features/handover/presentation/handover_parts.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';

import '../data/dispute_detail.dart';
import '../data/resolve_allocation.dart';
import '../providers/dispute_providers.dart';

/// Phone 16 · Human Dispute Resolver (MG-R7.4, MG-R11, design §10).
///
/// A person, the resolver, allocates the frozen hold in exact integer kobo. The submit stays disabled
/// until the shares sum to the remaining hold; the server refuses any total off by a single kobo with
/// zero ledger rows (MGP9). Every amount starts at ₦0: neither the app nor an AI proposes a split.
///
/// shortcut: the mock has no platform-fee row, so the platform share is always sent as 0 (a MaiGida
/// letting's hold is rent, agent fee, legal fee and caution only).
///
/// The neutral timeline (MG-R9.3d) is one extra row at the top of the mock's card, "Dispute summary",
/// that opens a sheet with the reasons and the three server-written bullets; no card is added.
class ResolverScreen extends ConsumerStatefulWidget {
  const ResolverScreen({super.key, required this.ref});

  final String ref;

  @override
  ConsumerState<ResolverScreen> createState() => _ResolverScreenState();
}

class _ResolverScreenState extends ConsumerState<ResolverScreen> {
  final _buyer = TextEditingController();
  final _seller = TextEditingController();
  final _carrier = TextEditingController();

  bool _busy = false;
  bool _done = false;
  String? _error;

  @override
  void dispose() {
    _buyer.dispose();
    _seller.dispose();
    _carrier.dispose();
    super.dispose();
  }

  /// Parse a whole-Naira field into integer kobo (no floats ever touch money).
  int _minorOf(TextEditingController c) {
    final digits = c.text.replaceAll(RegExp(r'[^0-9]'), '');
    return digits.isEmpty ? 0 : (int.tryParse(digits) ?? 0) * 100;
  }

  ResolveAllocation get _allocation => ResolveAllocation(
    buyer: _minorOf(_buyer),
    seller: _minorOf(_seller),
    carrier: _minorOf(_carrier),
    platform: 0,
  );

  /// What the hold has left to allocate: the server's figure, else the letting's total.
  int _hold(LettingView view) =>
      ref.watch(disputeDetailProvider(widget.ref)).value?.remainingMinor ??
      view.totalHoldMinor;

  String _holdDisplay(LettingView view) =>
      ref.watch(disputeDetailProvider(widget.ref)).value?.remainingDisplay ??
      view.totalHoldDisplay;

  Future<void> _resolve(int holdMinor) async {
    final allocation = _allocation;
    if (allocation.leftToAllocate(holdMinor) != 0 || _busy) {
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(disputeRepositoryProvider).resolve(widget.ref, allocation);
      if (!mounted) {
        return;
      }
      HapticFeedback.mediumImpact();
      refreshLetting(ref, widget.ref);
      setState(() => _done = true);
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

    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            TubaliScreenHead(
              icon: Icons.balance_outlined,
              title: 'Resolve Dispute',
              subtitle: view == null
                  ? 'Loading…'
                  : 'Frozen: ${_holdDisplay(view)}',
              pill: 'Arbiter',
            ),
            Expanded(
              child: letting.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (e, _) => hLoadFailure(
                  context,
                  e,
                  fallback: 'Could not load this dispute.',
                ),
                data: _form,
              ),
            ),
            if (view != null) _dock(view),
          ],
        ),
      ),
    );
  }

  bool _balanced(LettingView view) {
    final a = _allocation;
    return a.leftToAllocate(_hold(view)) == 0 && a.total > 0;
  }

  Widget _dock(LettingView view) {
    final a = _allocation;
    final label = _done
        ? 'Dispute settled'
        : a.buyer == _hold(view)
        ? 'Settle & refund ${_holdDisplay(view)}'
        : 'Settle this split';
    return HDock(
      children: [
        FilledButton(
          key: const Key('resolve-submit'),
          onPressed: (_balanced(view) && !_busy && !_done)
              ? () => _resolve(_hold(view))
              : null,
          child: Text(label),
        ),
      ],
    );
  }

  Widget _form(LettingView view) {
    final left = _allocation.leftToAllocate(_hold(view));
    final balanced = _balanced(view);

    return TubaliMain(
      gap: 12,
      children: [
        if (_error != null)
          HErrorCard(title: 'Could not settle the dispute', detail: _error!),
        _ArrivalFlag(lettingRef: widget.ref),
        ArrivalEvidenceCard(view: view),
        TubaliCard(
          children: gap10([
            _SummaryRow(lettingRef: widget.ref),
            _AmountRow(
              label: 'Refund to Tenant',
              controller: _buyer,
              fieldKey: const Key('alloc-buyer'),
              onChanged: () => setState(() {}),
            ),
            _AmountRow(
              label: 'Payout to Landlord',
              controller: _seller,
              fieldKey: const Key('alloc-seller'),
              onChanged: () => setState(() {}),
            ),
            _AmountRow(
              label: 'Payout to Agent',
              controller: _carrier,
              fieldKey: const Key('alloc-carrier'),
              onChanged: () => setState(() {}),
            ),
            HRuleStrip(
              dot: balanced ? context.tubali.ok : context.tubali.brassDot,
              title: _done
                  ? 'Dispute settled'
                  : '${_money(left)} left to allocate',
              detail: _done
                  ? 'The split was posted and the parties were told.'
                  : 'Exact match required before posting settlement.',
            ),
          ]),
        ),
      ],
    );
  }

  static String _money(int minor) {
    final negative = minor < 0;
    final abs = minor.abs();
    final naira = (abs ~/ 100).toString();
    final kobo = (abs % 100).toString().padLeft(2, '0');
    final grouped = StringBuffer();
    for (var i = 0; i < naira.length; i++) {
      if (i > 0 && (naira.length - i) % 3 == 0) {
        grouped.write(',');
      }
      grouped.write(naira[i]);
    }
    return '${negative ? '-' : ''}₦$grouped.$kobo';
  }
}

/// The mock's `.kv` row with a mono amount on the right, typed in place as "₦1,320,000".
class _AmountRow extends StatelessWidget {
  const _AmountRow({
    required this.label,
    required this.controller,
    required this.fieldKey,
    required this.onChanged,
  });

  final String label;
  final TextEditingController controller;
  final Key fieldKey;
  final VoidCallback onChanged;

  @override
  Widget build(BuildContext context) {
    return HKvRow(
      label,
      SizedBox(
        width: 150,
        height: 19,
        child: Semantics(
          label: label,
          textField: true,
          child: TextField(
            key: fieldKey,
            controller: controller,
            keyboardType: TextInputType.number,
            textAlign: TextAlign.right,
            inputFormatters: const [NairaInputFormatter()],
            onChanged: (_) => onChanged(),
            style: TextStyle(
              fontFamily: 'IBM Plex Mono',
              fontFamilyFallback: ['Noto Sans Naira', 'monospace'],
              fontSize: 13.5,
              letterSpacing: 0,
              fontWeight: FontWeight.w700,
              color: context.tubali.ink,
            ),
            decoration: InputDecoration(
              hintText: '₦0',
              // The hint is the "₦0" the mock shows: same mono face as typed text.
              hintStyle: TextStyle(
                fontFamily: 'IBM Plex Mono',
                fontFamilyFallback: ['Noto Sans Naira', 'monospace'],
                fontSize: 13.5,
                letterSpacing: 0,
                fontWeight: FontWeight.w700,
                color: context.tubali.ink,
              ),
              isCollapsed: true,
              filled: false,
              border: InputBorder.none,
              enabledBorder: InputBorder.none,
              focusedBorder: InputBorder.none,
              contentPadding: EdgeInsets.zero,
            ),
          ),
        ),
      ),
    );
  }
}

/// The neutral timeline row: quiet until the dispute block loads, then one tappable `.kv` row.
class _SummaryRow extends ConsumerWidget {
  const _SummaryRow({required this.lettingRef});

  final String lettingRef;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final detail = ref.watch(disputeDetailProvider(lettingRef)).value;
    if (detail == null || detail.summary.isEmpty) {
      return const SizedBox.shrink();
    }
    return RingInkWell(
      key: const Key('dispute-summary'),
      onTap: () {
        HapticFeedback.selectionClick();
        showModalBottomSheet<void>(
          context: context,
          showDragHandle: true,
          backgroundColor: context.tubali.paper,
          builder: (_) => _SummarySheet(detail: detail),
        );
      },
      child: HKvRow(
        'Dispute summary',
        Text(
          detail.reasons.isEmpty
              ? 'View'
              : '${detail.reasons.length} reason${detail.reasons.length == 1 ? '' : 's'} ›',
          style: TextStyle(
            fontSize: 13.5,
            fontWeight: FontWeight.w700,
            color: context.tubali.ink,
          ),
        ),
      ),
    );
  }
}

class _SummarySheet extends StatelessWidget {
  const _SummarySheet({required this.detail});

  final DisputeDetail detail;

  @override
  Widget build(BuildContext context) {
    final body = TextStyle(
      fontSize: 13,
      color: context.tubali.ink,
      height: 1.4,
    );
    return SafeArea(
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 10,
          children: [
            const Text(
              'Dispute summary',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
            ),
            for (final reason in detail.reasonLabelList)
              Text(reason, style: body.copyWith(fontWeight: FontWeight.w700)),
            if (detail.evidenceCount > 0)
              Text(
                '${detail.evidenceCount} evidence item${detail.evidenceCount == 1 ? '' : 's'} attached',
                style: body,
              ),
            for (final line in detail.summary) Text('• $line', style: body),
          ],
        ),
      ),
    );
  }
}

/// "Tenant had not confirmed the keys" from the dispute block; nothing until it loads.
class _ArrivalFlag extends ConsumerWidget {
  const _ArrivalFlag({required this.lettingRef});

  final String lettingRef;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final detail = ref.watch(disputeDetailProvider(lettingRef)).value;
    if (detail == null || !detail.arrivalUnconfirmed) {
      return const SizedBox.shrink();
    }
    return TubaliCard(children: [ArrivalUnconfirmedFlag(dispute: detail)]);
  }
}
