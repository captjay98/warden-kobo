import 'package:maigida_mobile/features/handover/presentation/arrival_parts.dart';
import 'package:maigida_mobile/core/widgets/skeleton.dart';
import 'package:maigida_mobile/core/layout/pane_scope.dart';
import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/features/checkout/presentation/nip_checkout_screen.dart';
import 'package:maigida_mobile/features/handover/presentation/agent_keypad_screen.dart';
import 'package:maigida_mobile/features/handover/presentation/key_handover_screen.dart';
import 'package:maigida_mobile/features/handover/presentation/receipt_screen.dart';
import 'package:maigida_mobile/features/lock/presentation/landlord_lock_screen.dart';
import 'package:maigida_mobile/features/disputes/presentation/dispute_thread_view.dart';
import 'package:maigida_mobile/features/handover/presentation/window_card.dart';
import 'package:maigida_mobile/features/lettings/presentation/mock_parts.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';
import 'package:maigida_mobile/features/web/data/web_models.dart';
import 'package:maigida_mobile/features/web/presentation/today_board.dart'
    show compactButton, compactOutlined;
import 'package:maigida_mobile/features/web/providers/web_providers.dart';
import 'package:material_ui/material_ui.dart';

/// The screen that does the viewer's next step, by the server's own label. Null when the next step is not theirs.
String? routeForNext(String ref, String? label) => switch (label) {
  'Lock bank' => '/lettings/$ref/lock',
  'Pay by transfer' || 'Send rest by transfer' => '/lettings/$ref/checkout',
  'Mark keys ready' || 'Hand over keys' => '/lettings/$ref/keys-ready',
  'Test the keys' => '/lettings/$ref/codes',
  "Enter the tenant's code" => '/lettings/$ref/keypad',
  'Resolve the dispute' => '/lettings/$ref/resolve',
  _ => null,
};

/// The right pane: one letting in three headed sections (what happens next, the money, the record).
/// It re-reads every [pollEvery] while it is on screen and the letting is not finished, so a person who
/// stays here sees the other side's step without a reload.
class LettingDetailPane extends ConsumerStatefulWidget {
  const LettingDetailPane({
    super.key,
    required this.lettingRef,
    this.pane,
    this.pollEvery = const Duration(seconds: 20),
  });

  final String lettingRef;

  /// The step open beside the letting (`lock`, `checkout`, `codes`, `keypad`, `receipt`), from `?pane=` in the link.
  final String? pane;
  final Duration pollEvery;

  @override
  ConsumerState<LettingDetailPane> createState() => _LettingDetailPaneState();
}

class _LettingDetailPaneState extends ConsumerState<LettingDetailPane>
    with WidgetsBindingObserver {
  Timer? _poll;
  bool _hidden = false;

  String get lettingRef => widget.lettingRef;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _poll = Timer.periodic(widget.pollEvery, (_) => _tick());
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    _hidden = state != AppLifecycleState.resumed;
  }

  void _tick() {
    final done = ref.read(lettingDetailProvider(lettingRef)).value?.view;
    if (!mounted || _hidden || (done?.isTerminal ?? false)) {
      return;
    }
    ref.invalidate(lettingDetailProvider(lettingRef));
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _poll?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final pane = widget.pane;
    // The window card's Extend refreshes the phone provider; refresh this pane with it.
    ref.listen(
      lettingProvider(lettingRef),
      (_, _) => ref.invalidate(lettingDetailProvider(lettingRef)),
    );
    final d = ref.watch(lettingDetailProvider(lettingRef));
    return d.when(
      skipLoadingOnReload: true,
      loading: () => const LettingSkeleton(),
      error: (e, _) => Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          spacing: Space.s3,
          children: [
            Text(e is ApiFailure ? e.message : 'Could not load this letting.'),
            OutlinedButton(
              style: compactOutlined,
              key: const Key('detail-retry'),
              onPressed: () =>
                  ref.invalidate(lettingDetailProvider(lettingRef)),
              child: const Text('Try again'),
            ),
          ],
        ),
      ),
      data: (x) =>
          pane == null ? _Body(detail: x) : _WithPane(detail: x, pane: pane),
    );
  }
}

class _Body extends StatelessWidget {
  const _Body({required this.detail});

  final LettingDetail detail;

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    final v = detail.view;
    final tone = switch (v.dealState) {
      'completed_released' || 'arrived' || 'dispatched' => MockChipTone.ok,
      'completed_rejected_refunded' ||
      'disputed_pending_resolution' => MockChipTone.stop,
      _ => MockChipTone.brass,
    };
    final next = (v.nextAction ?? '').isNotEmpty
        ? v.nextAction!
        : v.dealStateLabel;
    final route = routeForNext(v.ref, v.nextAction);
    final title =
        detail.title ??
        [
          if ((v.unitLabel ?? '').isNotEmpty) v.unitLabel!,
          if ((detail.estate ?? '').isNotEmpty) detail.estate!,
        ].join(', ');
    final people = [
      if ((v.tenantName ?? '').isNotEmpty) 'Tenant ${v.tenantName}',
      if ((v.landlordName ?? '').isNotEmpty)
        'Landlord ${v.landlordName}${v.landlordVerified ? ' (verified)' : ''}',
    ].join(' · ');

    Widget section(String heading, List<Widget> children) => Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      spacing: Space.s4,
      children: [
        Semantics(
          header: true,
          child: Text(
            heading,
            style: TextStyle(
              fontFamily: 'Besley',
              fontSize: 22,
              fontWeight: FontWeight.w700,
              color: c.ink,
            ),
          ),
        ),
        ...children,
      ],
    );

    return SelectionArea(
      child: ListView(
        key: const Key('detail-scroll'),
        padding: const EdgeInsets.fromLTRB(
          Space.s6,
          Space.s5,
          Space.s6,
          Space.dockSafe,
        ),
        children: [
          Wrap(
            spacing: Space.s3,
            runSpacing: Space.s2,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              MockChip(v.dealStateLabel, tone: tone),
              Text(
                v.ref,
                style: TextStyle(
                  fontFamily: 'IBM Plex Mono',
                  fontSize: 12,
                  color: c.muted,
                ),
              ),
              if ((detail.myRole ?? '').isNotEmpty)
                Text(
                  'You are the ${detail.myRole}',
                  style: TextStyle(fontSize: 12, color: c.muted),
                ),
            ],
          ),
          const SizedBox(height: Space.s2),
          if (v.dealState == 'disputed_pending_resolution') ...[
            Container(
              key: const Key('detail-thread'),
              height: 420,
              decoration: BoxDecoration(
                border: Border.all(color: c.hair),
                borderRadius: BorderRadius.circular(TubaliTokens.rLg),
              ),
              clipBehavior: Clip.antiAlias,
              child: DisputeThreadView(lettingRef: v.ref),
            ),
            const SizedBox(height: Space.s4),
          ],
          Semantics(
            header: true,
            child: Text(
              title.isEmpty ? v.ref : title,
              key: const Key('detail-title'),
              style: TextStyle(
                fontFamily: 'Besley',
                fontSize: 28,
                fontWeight: FontWeight.w700,
                color: c.ink,
              ),
            ),
          ),
          if (people.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: Space.s2),
              child: Text(
                people,
                style: TextStyle(fontSize: 12, color: c.muted),
              ),
            ),
          const SizedBox(height: Space.s5),
          section('What happens next', [
            Container(
              key: const Key('next-card'),
              padding: const EdgeInsets.all(Space.s5),
              decoration: BoxDecoration(
                color: c.brandSoft,
                borderRadius: BorderRadius.circular(TubaliTokens.rLg),
                border: Border.all(color: c.brandLine),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                spacing: Space.s3,
                children: [
                  Text(
                    'NEXT STEP',
                    style: TextStyle(
                      fontSize: 12,
                      letterSpacing: .8,
                      color: c.muted,
                    ),
                  ),
                  Text(
                    next,
                    style: TextStyle(
                      fontFamily: 'Besley',
                      fontSize: 22,
                      fontWeight: FontWeight.w700,
                      color: c.ink,
                    ),
                  ),
                  if (route != null)
                    Align(
                      alignment: Alignment.centerLeft,
                      child: FilledButton(
                        style: compactButton,
                        key: const Key('next-action'),
                        onPressed: () => context.go(route),
                        child: Text(next),
                      ),
                    ),
                ],
              ),
            ),
            WindowCard(lettingRef: v.ref, view: v),
            ArrivalCard(lettingRef: v.ref, view: v),
            ArrivalEvidenceCard(view: v),
          ]),
          const SizedBox(height: Space.s5),
          section('The money', [
            HoldLengthLine(months: v.holdMonthsEstimate),
            LayoutBuilder(
              builder: (context, box) {
                final two = box.maxWidth >= 720;
                final split = _SplitCard(detail: detail);
                final parts = _PartPayments(detail: detail);
                return two
                    ? Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        spacing: Space.s4,
                        children: [
                          Expanded(child: split),
                          Expanded(child: parts),
                        ],
                      )
                    : Column(spacing: Space.s4, children: [split, parts]);
              },
            ),
          ]),
          const SizedBox(height: Space.s5),
          section('The record', [
            _Timeline(events: detail.timeline),
            _Evidence(items: detail.evidence),
          ]),
        ],
      ),
    );
  }
}

class _Card extends StatelessWidget {
  const _Card({required this.title, required this.children, super.key});

  final String title;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(Space.s5),
      decoration: BoxDecoration(
        color: c.paper,
        border: Border.all(color: c.hair),
        borderRadius: BorderRadius.circular(TubaliTokens.rLg),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        spacing: Space.s3,
        children: [
          Text(
            title,
            style: TextStyle(
              fontFamily: 'Besley',
              fontSize: 18,
              fontWeight: FontWeight.w700,
              color: c.ink,
            ),
          ),
          ...children,
        ],
      ),
    );
  }
}

class _SplitCard extends StatelessWidget {
  const _SplitCard({required this.detail});

  final LettingDetail detail;

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    final v = detail.view;
    final parts = [
      ('Landlord rent', v.rentMinor, v.rentDisplay, c.segOk),
      ('Agency fee', v.agencyFeeMinor, v.agencyFeeDisplay, c.segBrand),
      ('Legal fee', v.legalFeeMinor, v.legalFeeDisplay, c.segIndigo),
      ('Caution deposit', v.cautionMinor, v.cautionDisplay, c.segBrass),
    ].where((p) => p.$2 > 0).toList();
    final total = parts.fold<int>(0, (s, p) => s + p.$2);
    return _Card(
      key: const Key('split-card'),
      title: 'Where the money goes',
      children: [
        Semantics(
          label:
              'Split of ${v.totalHoldDisplay}: ${parts.map((p) => '${p.$1} ${p.$3}').join(', ')}',
          excludeSemantics: true,
          child: ClipRRect(
            borderRadius: BorderRadius.circular(6),
            child: SizedBox(
              key: const Key('split-bar'),
              height: 12,
              child: Row(
                spacing: 2,
                // Without this the empty colour blocks have no height and the bar does not show.
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  for (final p in parts)
                    Expanded(
                      flex: total == 0 ? 1 : p.$2,
                      child: ColoredBox(color: p.$4),
                    ),
                  if (parts.isEmpty)
                    Expanded(child: ColoredBox(color: c.plasterDeep)),
                ],
              ),
            ),
          ),
        ),
        for (final p in parts)
          Row(
            spacing: Space.s2,
            children: [
              Container(
                width: 10,
                height: 10,
                decoration: BoxDecoration(
                  color: p.$4,
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
              Expanded(
                child: Text(p.$1, style: TextStyle(color: c.ink)),
              ),
              Text(
                p.$3,
                style: TextStyle(
                  fontFamily: 'IBM Plex Mono',
                  fontFamilyFallback: const ['Noto Sans Naira'],
                  fontWeight: FontWeight.w700,
                  color: c.ink,
                ),
              ),
            ],
          ),
        Row(
          children: [
            Expanded(
              child: Text(
                'Total in hold',
                style: TextStyle(fontWeight: FontWeight.w700, color: c.ink),
              ),
            ),
            Text(
              v.totalHoldDisplay,
              style: TextStyle(
                fontFamily: 'IBM Plex Mono',
                fontFamilyFallback: const ['Noto Sans Naira'],
                fontWeight: FontWeight.w700,
                color: c.ink,
              ),
            ),
          ],
        ),
      ],
    );
  }
}

class _PartPayments extends StatelessWidget {
  const _PartPayments({required this.detail});

  final LettingDetail detail;

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    final items = detail.partPayments;
    return _Card(
      key: const Key('part-payments'),
      title: 'Part payments',
      children: [
        if (items.isEmpty)
          Text('No transfer yet', style: TextStyle(color: c.muted)),
        for (final p in items)
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            spacing: Space.s2,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      p.matched ? 'Received' : 'Not counted (excess or late)',
                      style: TextStyle(color: c.ink),
                    ),
                    Text(
                      [
                        if (p.at != null) lagosTime(p.at!),
                        if ((p.sourceBankLast4 ?? '').isNotEmpty)
                          'from account ••${p.sourceBankLast4}',
                      ].join(' · '),
                      style: TextStyle(fontSize: 12, color: c.muted),
                    ),
                  ],
                ),
              ),
              Text(
                p.amountDisplay,
                style: TextStyle(
                  fontFamily: 'IBM Plex Mono',
                  fontFamilyFallback: const ['Noto Sans Naira'],
                  fontWeight: FontWeight.w700,
                  color: c.ink,
                ),
              ),
            ],
          ),
      ],
    );
  }
}

class _Timeline extends StatelessWidget {
  const _Timeline({required this.events});

  final List<TimelineEvent> events;

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    return _Card(
      key: const Key('timeline'),
      title: 'Timeline',
      children: [
        if (events.isEmpty)
          Text('Nothing has happened yet', style: TextStyle(color: c.muted)),
        for (final e in events)
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            spacing: Space.s3,
            children: [
              Padding(
                padding: const EdgeInsets.only(top: 6),
                child: Container(
                  width: 8,
                  height: 8,
                  decoration: BoxDecoration(
                    color: c.brandInk,
                    shape: BoxShape.circle,
                  ),
                ),
              ),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(e.displayLabel, style: TextStyle(color: c.ink)),
                    Text(
                      [
                        e.actorName,
                        if (e.at != null) lagosTime(e.at!),
                      ].where((s) => s.isNotEmpty).join(' · '),
                      style: TextStyle(fontSize: 12, color: c.muted),
                    ),
                  ],
                ),
              ),
            ],
          ),
      ],
    );
  }
}

class _Evidence extends StatelessWidget {
  const _Evidence({required this.items});

  final List<EvidenceItem> items;

  @override
  Widget build(BuildContext context) {
    if (items.isEmpty) {
      return const SizedBox.shrink();
    }
    final c = context.tubali;
    return _Card(
      key: const Key('evidence'),
      title: 'Evidence',
      children: [
        Wrap(
          spacing: Space.s2,
          runSpacing: Space.s2,
          children: [
            for (final e in items)
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: Space.s3,
                  vertical: Space.s2,
                ),
                decoration: BoxDecoration(
                  color: c.plasterDeep,
                  borderRadius: BorderRadius.circular(TubaliTokens.rSm),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  spacing: Space.s2,
                  children: [
                    Icon(
                      e.kind == 'video'
                          ? Icons.videocam_outlined
                          : Icons.photo_outlined,
                      size: 16,
                      color: c.inkSoft,
                    ),
                    Text(e.label, style: TextStyle(color: c.ink)),
                  ],
                ),
              ),
          ],
        ),
      ],
    );
  }
}

/// The screens that do a step, by the name in `?pane=`. They are the phone's own screens, shown beside the letting.
Widget? paneScreen(String pane, String ref) => switch (pane) {
  'lock' => LandlordLockScreen(ref: ref),
  'checkout' => NipCheckoutScreen(ref: ref),
  'codes' => KeyHandoverScreen(ref: ref),
  'keypad' => AgentKeypadScreen(ref: ref),
  'receipt' => ReceiptScreen(ref: ref),
  _ => null,
};

const _paneTitles = {
  'lock': 'Lock the account',
  'checkout': 'Pay by transfer',
  'codes': 'Test the keys',
  'keypad': "Enter the tenant's code",
  'receipt': 'Receipt',
};

/// The letting with one step open beside it (960 dp and up), or the step alone on a tablet.
class _WithPane extends StatelessWidget {
  const _WithPane({required this.detail, required this.pane});

  final LettingDetail detail;
  final String pane;

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    final ref = detail.view.ref;
    final screen = paneScreen(pane, ref);
    final host = Column(
      key: Key('pane-$pane'),
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(
            Space.s4,
            Space.s3,
            Space.s3,
            Space.s2,
          ),
          child: Row(
            children: [
              Expanded(
                child: Text(
                  _paneTitles[pane] ?? 'Next step',
                  style: TextStyle(
                    fontFamily: 'Besley',
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    color: c.ink,
                  ),
                ),
              ),
              IconButton(
                key: const Key('pane-close'),
                tooltip: 'Close',
                onPressed: () => context.go('/lettings/$ref'),
                icon: const Icon(Icons.close),
              ),
            ],
          ),
        ),
        Expanded(
          child: PaneScope(
            child: screen ?? const Center(child: Text('Nothing to do here')),
          ),
        ),
      ],
    );
    // The list takes 430 and the step 460: below 1280 dp the letting would be squeezed, so the step stands alone.
    if (MediaQuery.sizeOf(context).width >= 1280) {
      return Row(
        children: [
          Expanded(child: _Body(detail: detail)),
          VerticalDivider(width: 1, color: c.hair),
          SizedBox(width: 460, child: host),
        ],
      );
    }
    return host;
  }
}
