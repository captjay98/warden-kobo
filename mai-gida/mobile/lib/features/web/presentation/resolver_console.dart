import 'package:maigida_mobile/features/handover/presentation/arrival_parts.dart';
import 'package:maigida_mobile/core/widgets/ring_ink_well.dart';
import 'package:maigida_mobile/features/lettings/providers/refresh_letting.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/features/disputes/data/resolve_allocation.dart';
import 'package:maigida_mobile/features/disputes/providers/dispute_providers.dart';
import 'package:maigida_mobile/features/handover/presentation/handover_parts.dart';
import 'package:maigida_mobile/features/web/data/web_models.dart';
import 'package:maigida_mobile/features/web/presentation/today_board.dart';
import 'package:maigida_mobile/features/web/providers/web_providers.dart';
import 'package:maigida_mobile/features/disputes/presentation/dispute_thread_view.dart';
import 'package:material_ui/material_ui.dart';

/// The settle button's rule: the three shares must add up to exactly what the hold has left, and not be all zero.
/// Integer kobo only. The server refuses anything else; this keeps the button honest.
bool canSettle(ResolveAllocation a, int holdMinor) =>
    a.total > 0 && a.leftToAllocate(holdMinor) == 0;

/// `₦1,320,000.00` from kobo, plain integer arithmetic.
String koboText(int minor) {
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

/// Disputed lettings this member may resolve.
final resolverQueueProvider = FutureProvider.autoDispose<LettingsBoard>(
  (ref) => ref
      .watch(webRepositoryProvider)
      .board(const BoardFilter(status: 'disputed', role: 'resolver')),
);

/// The `/resolver` page: a queue on the left, the case on the right. A person decides every case, one at a time.
class ResolverConsole extends ConsumerWidget {
  const ResolverConsole({super.key, this.lettingRef});

  final String? lettingRef;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final workspace = LayoutClass.ofContext(context) == LayoutClass.workspace;
    final queue = _Queue(selected: lettingRef);
    final pane = lettingRef == null
        ? const _PickCase()
        : ResolverPane(key: ValueKey(lettingRef), lettingRef: lettingRef!);
    if (workspace) {
      return Padding(
        padding: const EdgeInsets.symmetric(horizontal: Space.s5),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            SizedBox(width: 360, child: queue),
            const SizedBox(width: Space.s5),
            Expanded(child: pane),
          ],
        ),
      );
    }
    if (lettingRef != null) {
      return Column(
        children: [
          Align(
            alignment: Alignment.centerLeft,
            child: TextButton.icon(
              key: const Key('resolver-back'),
              onPressed: () => context.go('/resolver'),
              icon: const Icon(Icons.arrow_back),
              label: const Text('All cases'),
            ),
          ),
          Expanded(child: pane),
        ],
      );
    }
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: Space.s5),
      child: queue,
    );
  }
}

class _PickCase extends StatelessWidget {
  const _PickCase();

  @override
  Widget build(BuildContext context) => Center(
    child: Text(
      'Pick a case to see it here',
      style: TextStyle(
        fontFamily: 'Besley',
        fontSize: 20,
        color: context.tubali.muted,
      ),
    ),
  );
}

class _Queue extends ConsumerWidget {
  const _Queue({this.selected});

  final String? selected;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = context.tubali;
    final queue = ref.watch(resolverQueueProvider);
    final rows = queue.value?.rows;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          rows == null
              ? 'Cases'
              : '${rows.length} open case${rows.length == 1 ? '' : 's'}',
          key: const Key('resolver-count'),
          style: const TextStyle(fontFamily: 'Besley', fontSize: 20),
        ),
        const SizedBox(height: Space.s1),
        Text(
          'A person decides every case. Nothing here is automatic.',
          style: TextStyle(fontSize: 12, color: t.muted),
        ),
        const SizedBox(height: Space.s3),
        Expanded(
          child: queue.hasError && !queue.isLoading
              ? Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      queue.error is ApiFailure
                          ? (queue.error as ApiFailure).message
                          : 'Could not load the cases.',
                      key: const Key('resolver-error'),
                    ),
                    const SizedBox(height: Space.s2),
                    OutlinedButton(
                      key: const Key('resolver-retry'),
                      style: compactOutlined,
                      onPressed: () => ref.invalidate(resolverQueueProvider),
                      child: const Text('Try again'),
                    ),
                  ],
                )
              : rows == null
              ? Text('Loading…', style: TextStyle(color: t.muted))
              : rows.isEmpty
              ? Text(
                  'No disputed lettings. Nothing waits for you.',
                  key: const Key('resolver-empty'),
                  style: TextStyle(color: t.muted),
                )
              : ListView(
                  padding: const EdgeInsets.only(bottom: Space.dockSafe),
                  children: [
                    for (final r in rows)
                      _QueueRow(row: r, selected: r.view.ref == selected),
                  ],
                ),
        ),
      ],
    );
  }
}

class _QueueRow extends StatelessWidget {
  const _QueueRow({required this.row, required this.selected});

  final BoardRow row;
  final bool selected;

  @override
  Widget build(BuildContext context) {
    final t = context.tubali;
    return Padding(
      padding: const EdgeInsets.only(bottom: Space.s2),
      child: Material(
        color: selected ? t.brandSoft : t.paper,
        shape: RoundedRectangleBorder(
          side: BorderSide(color: t.hair),
          borderRadius: BorderRadius.circular(TubaliTokens.rMd),
        ),
        clipBehavior: Clip.antiAlias,
        child: RingInkWell(
          key: Key('resolver-queue-${row.view.ref}'),
          onTap: () => context.go('/resolver?ref=${row.view.ref}'),
          focusColor: t.brandSoft,
          hoverColor: t.brandSoft.withValues(alpha: 0.5),
          child: Padding(
            padding: const EdgeInsets.all(Space.s4),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  row.title,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
                Text(
                  '${row.view.ref} · frozen ${row.view.totalHoldDisplay}',
                  style: TextStyle(fontSize: 12, color: t.muted),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// One disputed letting: the neutral summary, the split form and the record.
class ResolverPane extends ConsumerStatefulWidget {
  const ResolverPane({super.key, required this.lettingRef});

  final String lettingRef;

  @override
  ConsumerState<ResolverPane> createState() => _ResolverPaneState();
}

class _ResolverPaneState extends ConsumerState<ResolverPane> {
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

  int _minor(TextEditingController c) {
    final digits = c.text.replaceAll(RegExp(r'[^0-9]'), '');
    return digits.isEmpty ? 0 : (int.tryParse(digits) ?? 0) * 100;
  }

  ResolveAllocation get _allocation => ResolveAllocation(
    buyer: _minor(_buyer),
    seller: _minor(_seller),
    carrier: _minor(_carrier),
    platform: 0,
  );

  Future<void> _settle(int hold) async {
    if (_busy || !canSettle(_allocation, hold)) {
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref
          .read(disputeRepositoryProvider)
          .resolve(widget.lettingRef, _allocation);
      if (!mounted) {
        return;
      }
      setState(() => _done = true);
      ref.invalidate(resolverQueueProvider);
      refreshLetting(ref, widget.lettingRef);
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
    final t = context.tubali;
    final detail = ref.watch(lettingDetailProvider(widget.lettingRef));
    final dispute = ref.watch(disputeDetailProvider(widget.lettingRef)).value;
    final d = detail.value;
    if (d == null) {
      return Center(
        child: detail.hasError
            ? Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    detail.error is ApiFailure
                        ? (detail.error as ApiFailure).message
                        : 'Could not load this case.',
                    key: const Key('resolver-pane-error'),
                  ),
                  const SizedBox(height: Space.s2),
                  OutlinedButton(
                    style: compactOutlined,
                    onPressed: () => ref.invalidate(
                      lettingDetailProvider(widget.lettingRef),
                    ),
                    child: const Text('Try again'),
                  ),
                ],
              )
            : Text('Loading…', style: TextStyle(color: t.muted)),
      );
    }
    final hold = dispute?.remainingMinor ?? d.view.totalHoldMinor;
    final holdText = dispute?.remainingDisplay ?? d.view.totalHoldDisplay;
    final a = _allocation;
    final left = a.leftToAllocate(hold);
    final ok = canSettle(a, hold);
    return SingleChildScrollView(
      padding: const EdgeInsets.only(bottom: Space.dockSafe),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            d.title ?? d.view.ref,
            style: const TextStyle(fontFamily: 'Besley', fontSize: 24),
          ),
          Text(
            '${d.view.ref} · frozen $holdText · sandbox, no real money moves',
            style: TextStyle(fontSize: 12, color: t.muted),
          ),
          const SizedBox(height: Space.s4),
          if (dispute != null && dispute.arrivalUnconfirmed) ...[
            _Card(
              title: 'Before the dispute',
              child: ArrivalUnconfirmedFlag(dispute: dispute),
            ),
            const SizedBox(height: Space.s4),
          ],
          if (d.view.arrivalEvidence != null) ...[
            ArrivalEvidenceCard(view: d.view),
            const SizedBox(height: Space.s4),
          ],
          _Card(
            title: 'What happened',
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (dispute == null || dispute.summary.isEmpty)
                  Text(
                    'No summary was written for this case.',
                    style: TextStyle(color: t.muted),
                  )
                else ...[
                  for (final r in dispute.reasonLabelList)
                    Text(
                      r,
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
                  if (dispute.evidenceCount > 0)
                    Text(
                      '${dispute.evidenceCount} evidence item${dispute.evidenceCount == 1 ? '' : 's'} attached',
                      style: TextStyle(color: t.muted),
                    ),
                  const SizedBox(height: Space.s2),
                  for (final line in dispute.summary) Text('• $line'),
                ],
              ],
            ),
          ),
          const SizedBox(height: Space.s4),
          _Card(
            title: 'Split the frozen $holdText',
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _Amount(
                  label: 'Refund to the tenant',
                  fieldKey: const Key('rc-alloc-buyer'),
                  controller: _buyer,
                  enabled: !_done,
                  onChanged: () => setState(() {}),
                ),
                _Amount(
                  label: 'Payout to the landlord',
                  fieldKey: const Key('rc-alloc-seller'),
                  controller: _seller,
                  enabled: !_done,
                  onChanged: () => setState(() {}),
                ),
                _Amount(
                  label: 'Payout to the agent',
                  fieldKey: const Key('rc-alloc-carrier'),
                  controller: _carrier,
                  enabled: !_done,
                  onChanged: () => setState(() {}),
                ),
                const SizedBox(height: Space.s3),
                Semantics(
                  liveRegion: true,
                  child: Text(
                    _done
                        ? 'Dispute settled. The split was posted and the parties were told.'
                        : (left == 0 && a.total > 0
                              ? 'Balanced. Ready to settle.'
                              : '${koboText(left)} left to allocate'),
                    key: const Key('rc-left'),
                    style: TextStyle(
                      fontWeight: FontWeight.w700,
                      color: _done || ok ? t.okInk : t.brassInk,
                    ),
                  ),
                ),
                Text(
                  'Exact match required before posting. A person decides: no AI proposes a split.',
                  style: TextStyle(fontSize: 12, color: t.muted),
                ),
                if (_error != null) ...[
                  const SizedBox(height: Space.s2),
                  Text(
                    _error!,
                    key: const Key('rc-error'),
                    style: TextStyle(color: t.stopInk),
                  ),
                ],
                const SizedBox(height: Space.s4),
                FilledButton(
                  key: const Key('rc-settle'),
                  style: compactButton,
                  onPressed: ok && !_busy && !_done
                      ? () => _settle(hold)
                      : null,
                  child: Text(_done ? 'Dispute settled' : 'Settle this split'),
                ),
              ],
            ),
          ),
          const SizedBox(height: Space.s4),
          _Card(
            title: 'Messages',
            child: SizedBox(
              key: const Key('rc-thread'),
              height: 460,
              child: DisputeThreadView(
                lettingRef: widget.lettingRef,
                readOnly: _done,
              ),
            ),
          ),
          const SizedBox(height: Space.s4),
          _Card(
            title: 'The record',
            child: Column(
              key: const Key('rc-audit'),
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (d.timeline.isEmpty)
                  Text(
                    'Nothing recorded yet.',
                    style: TextStyle(color: t.muted),
                  ),
                for (final e in d.timeline)
                  Padding(
                    padding: const EdgeInsets.only(bottom: Space.s2),
                    child: Text(
                      '${e.displayLabel} · ${e.actorName}',
                      style: const TextStyle(fontSize: 13),
                    ),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _Card extends StatelessWidget {
  const _Card({required this.title, required this.child});

  final String title;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    final t = context.tubali;
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(Space.s5),
      decoration: BoxDecoration(
        color: t.paper,
        border: Border.all(color: t.hair),
        borderRadius: BorderRadius.circular(TubaliTokens.rLg),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
          const SizedBox(height: Space.s3),
          child,
        ],
      ),
    );
  }
}

class _Amount extends StatelessWidget {
  const _Amount({
    required this.label,
    required this.fieldKey,
    required this.controller,
    required this.enabled,
    required this.onChanged,
  });

  final String label;
  final Key fieldKey;
  final TextEditingController controller;
  final bool enabled;
  final VoidCallback onChanged;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: Space.s3),
    child: Row(
      children: [
        Expanded(child: Text(label)),
        SizedBox(
          width: 200,
          child: Semantics(
            label: label,
            textField: true,
            child: TextField(
              key: fieldKey,
              controller: controller,
              enabled: enabled,
              keyboardType: TextInputType.number,
              textAlign: TextAlign.right,
              inputFormatters: const [NairaInputFormatter()],
              onChanged: (_) => onChanged(),
              style: const TextStyle(
                fontFamily: 'IBM Plex Mono',
                fontFamilyFallback: ['Noto Sans Naira', 'monospace'],
                fontWeight: FontWeight.w700,
              ),
              decoration: const InputDecoration(hintText: '₦0'),
            ),
          ),
        ),
      ],
    ),
  );
}
