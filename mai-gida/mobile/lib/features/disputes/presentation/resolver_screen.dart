import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';

import '../data/dispute_summary.dart';
import '../data/resolve_allocation.dart';
import '../providers/dispute_providers.dart';

/// Screen 19 · Human Dispute Resolver (MG-R7.4, MG-R9.3d, MG-R11, design §10).
///
/// A person — the resolver — reads a neutral, no-fault timeline and allocates the frozen hold in
/// exact integer kobo. The submit stays disabled until the four shares sum to the remaining hold;
/// the server refuses any total off by a single kobo with zero ledger rows (MGP9). No AI decides.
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
  final _platform = TextEditingController();

  bool _busy = false;
  bool _done = false;
  String? _error;

  @override
  void dispose() {
    _buyer.dispose();
    _seller.dispose();
    _carrier.dispose();
    _platform.dispose();
    super.dispose();
  }

  /// Parse a whole-Naira field into integer kobo (no floats ever touch money).
  int _minorOf(TextEditingController c) {
    final digits = c.text.replaceAll(RegExp(r'[^0-9]'), '');
    if (digits.isEmpty) {
      return 0;
    }
    final naira = int.tryParse(digits) ?? 0;
    return naira * 100;
  }

  ResolveAllocation get _allocation => ResolveAllocation(
    buyer: _minorOf(_buyer),
    seller: _minorOf(_seller),
    carrier: _minorOf(_carrier),
    platform: _minorOf(_platform),
  );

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
            const SizedBox(
              height: 12,
              child: CustomPaint(
                size: Size(double.infinity, 12),
                painter: ZankwayeCrownPainter(),
              ),
            ),
            TubaliScreenHead(
              icon: Icons.balance_outlined,
              title: 'Resolve Dispute',
              subtitle: view == null
                  ? 'Loading…'
                  : 'Frozen: ${view.totalHoldDisplay}',
              pill: 'Arbiter',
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
                          : 'Could not load this dispute.',
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                  ),
                ),
                data: (data) => _form(context, data),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _form(BuildContext context, LettingView view) {
    final allocation = _allocation;
    final left = allocation.leftToAllocate(view.totalHoldMinor);
    final balanced = left == 0 && allocation.total > 0;

    return ListView(
      padding: const EdgeInsets.fromLTRB(
        TubaliTokens.s4,
        0,
        TubaliTokens.s4,
        TubaliTokens.s4,
      ),
      children: [
        if (_error != null) ...[
          _Rule(
            color: TubaliTokens.stop,
            heading: 'Could not settle the dispute',
            body: _error!,
          ),
          const SizedBox(height: TubaliTokens.s3),
        ],
        Card(
          key: const Key('resolver-summary'),
          child: Padding(
            padding: const EdgeInsets.all(TubaliTokens.s4),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'What happened so far',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: TubaliTokens.s2),
                for (final bullet in DisputeSummary.forLetting(view))
                  Padding(
                    padding: const EdgeInsets.only(bottom: TubaliTokens.s2),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Container(
                          margin: const EdgeInsets.only(top: 6),
                          width: 8,
                          height: 8,
                          decoration: const BoxDecoration(
                            color: TubaliTokens.brand,
                            shape: BoxShape.circle,
                          ),
                        ),
                        const SizedBox(width: TubaliTokens.s3),
                        Expanded(
                          child: Text(
                            bullet,
                            style: Theme.of(context).textTheme.bodySmall,
                          ),
                        ),
                      ],
                    ),
                  ),
              ],
            ),
          ),
        ),
        const SizedBox(height: TubaliTokens.s3),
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
                Text(
                  'Share the frozen hold',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: TubaliTokens.s3),
                _Field(
                  label: 'Refund to Tenant',
                  controller: _buyer,
                  fieldKey: const Key('alloc-buyer'),
                  onChanged: () => setState(() {}),
                ),
                _Field(
                  label: 'Payout to Landlord',
                  controller: _seller,
                  fieldKey: const Key('alloc-seller'),
                  onChanged: () => setState(() {}),
                ),
                _Field(
                  label: 'Payout to Agent',
                  controller: _carrier,
                  fieldKey: const Key('alloc-carrier'),
                  onChanged: () => setState(() {}),
                ),
                _Field(
                  label: 'Platform fee',
                  controller: _platform,
                  fieldKey: const Key('alloc-platform'),
                  onChanged: () => setState(() {}),
                ),
                const Divider(height: TubaliTokens.s5),
                Row(
                  children: [
                    Container(
                      width: 10,
                      height: 10,
                      decoration: BoxDecoration(
                        color: balanced ? TubaliTokens.ok : TubaliTokens.brass,
                        shape: BoxShape.circle,
                      ),
                    ),
                    const SizedBox(width: TubaliTokens.s3),
                    Expanded(
                      child: Text(
                        '${_money(left)} left to allocate',
                        key: const Key('left-to-allocate'),
                        style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                          fontFamily: 'IBM Plex Mono',
                          fontWeight: FontWeight.w700,
                          color: balanced ? TubaliTokens.ok : TubaliTokens.ink,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: TubaliTokens.s1),
                Text(
                  'Exact match required before posting settlement.',
                  style: Theme.of(context).textTheme.bodySmall,
                ),
                const SizedBox(height: TubaliTokens.s4),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton(
                    key: const Key('resolve-submit'),
                    onPressed: (balanced && !_busy && !_done)
                        ? () => _resolve(view.totalHoldMinor)
                        : null,
                    child: Text(
                      _done
                          ? 'Dispute settled'
                          : 'Settle & refund ${view.totalHoldDisplay}',
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: TubaliTokens.s3),
        _Rule(
          color: _done ? TubaliTokens.ok : TubaliTokens.brass,
          heading: _done ? 'Dispute settled' : 'A person decides',
          body: _done
              ? 'The split was posted and the parties were told.'
              : 'This timeline names no fault. You make 100% of the allocation decision; nothing here moves money on its own.',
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

class _Field extends StatelessWidget {
  const _Field({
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
    return Padding(
      padding: const EdgeInsets.only(bottom: TubaliTokens.s3),
      child: TextField(
        key: fieldKey,
        controller: controller,
        keyboardType: TextInputType.number,
        onChanged: (_) => onChanged(),
        decoration: InputDecoration(
          labelText: label,
          prefixText: '₦ ',
          hintText: '0',
          border: const OutlineInputBorder(),
        ),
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
