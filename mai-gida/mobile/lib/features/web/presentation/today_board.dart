import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/features/checkout/providers/checkout_providers.dart';
import 'package:maigida_mobile/features/handover/presentation/window_card.dart';
import 'package:maigida_mobile/features/web/data/web_models.dart';
import 'package:maigida_mobile/features/web/providers/web_providers.dart';
import 'package:material_ui/material_ui.dart';

/// The theme's filled button is full width (phone). The wide screens use content-width buttons.
final ButtonStyle compactButton = FilledButton.styleFrom(
  minimumSize: const Size(0, 44),
);

final ButtonStyle compactOutlined = OutlinedButton.styleFrom(
  minimumSize: const Size(0, 44),
);

/// The button text per card kind: the screen it opens, in plain words.
String todayButton(String kind) => switch (kind) {
  'resolve_dispute' => 'Open the case',
  'pay_rest' => 'Show the account',
  'lock_bank' => 'Review and lock',
  'enter_code' => 'Open the keypad',
  'test_keys' => 'Continue',
  'mark_keys_ready' => 'Open',
  'extend_window' => 'Open the window',
  'accept_invite' => 'See the invite',
  _ => 'Open',
};

/// "Due Mon 30 Nov" or "1 day 3 h left", read against the injected clock.
String dueText(DateTime due, DateTime now) {
  final left = due.difference(now);
  if (left <= Duration.zero) {
    return 'Past due';
  }
  if (left < const Duration(hours: 48)) {
    return timeLeft(left);
  }
  return 'Due ${lagosTime(due).split(',').first}';
}

/// The Today board: "what needs me now". Reads `GET /today`; each card opens one existing screen.
class TodayBoardView extends ConsumerWidget {
  const TodayBoardView({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final today = ref.watch(todayProvider);
    return today.when(
      skipLoadingOnReload: true,
      loading: () => const _Skeleton(),
      error: (e, _) => _Message(
        text: e is ApiFailure ? e.message : 'Could not load Today.',
        action: OutlinedButton(
          style: compactOutlined,
          key: const Key('today-retry'),
          onPressed: () => ref.invalidate(todayProvider),
          child: const Text('Try again'),
        ),
      ),
      data: (b) => b.items.isEmpty
          ? const _Message(text: 'Nothing needs you right now')
          : _Board(items: b.items, now: ref.read(nowProvider)()),
    );
  }
}

class _Board extends StatelessWidget {
  const _Board({required this.items, required this.now});

  final List<TodayItem> items;
  final DateTime now;

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    final dated = items.where((i) => i.dueAt != null).toList()
      ..sort((a, b) => a.dueAt!.compareTo(b.dueAt!));
    final n = items.length;
    final head = StringBuffer(
      n == 1 ? 'One thing needs you.' : '$n things need you.',
    );
    if (dated.isNotEmpty) {
      head.write(
        ' The closest deadline is ${dated.first.title}, ${dueText(dated.first.dueAt!, now).toLowerCase()}.',
      );
    }
    return LayoutBuilder(
      builder: (context, box) {
        // The mock: 3 columns at 1440, 2 at 1024, 1 at 768.
        final cols = box.maxWidth >= 1100
            ? 3
            : box.maxWidth >= 900
            ? 2
            : 1;
        return ListView(
          padding: const EdgeInsets.fromLTRB(
            Space.s5,
            Space.s5,
            Space.s5,
            Space.dockSafe,
          ),
          children: [
            Container(
              key: const Key('today-insight'),
              padding: const EdgeInsets.all(Space.s5),
              decoration: BoxDecoration(
                color: c.stopSoft,
                border: Border.all(color: c.stopLine),
                borderRadius: BorderRadius.circular(TubaliTokens.rLg),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                spacing: Space.s2,
                children: [
                  Text(
                    head.toString(),
                    style: TextStyle(
                      fontFamily: 'Besley',
                      fontSize: 24,
                      fontWeight: FontWeight.w700,
                      color: c.ink,
                    ),
                  ),
                  Text(
                    'Each card opens one letting. Nothing on this board pays, locks or releases by itself.',
                    style: TextStyle(fontSize: 12, color: c.inkSoft),
                  ),
                ],
              ),
            ),
            const SizedBox(height: Space.s5),
            LayoutBuilder(
              builder: (context, inner) {
                final w = (inner.maxWidth - (cols - 1) * Space.s4) / cols;
                return Wrap(
                  spacing: Space.s4,
                  runSpacing: Space.s4,
                  children: [
                    for (final i in items)
                      SizedBox(
                        width: w,
                        child: TodayCard(item: i, now: now),
                      ),
                  ],
                );
              },
            ),
          ],
        );
      },
    );
  }
}

class TodayCard extends StatelessWidget {
  const TodayCard({super.key, required this.item, required this.now});

  final TodayItem item;
  final DateTime now;

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    final urgent = item.kind == 'resolve_dispute';
    final due = item.dueAt;
    return Container(
      key: Key('today-card-${item.kind}-${item.lettingRef ?? 'invite'}'),
      padding: const EdgeInsets.all(Space.s5),
      decoration: BoxDecoration(
        color: c.paper,
        border: Border.all(color: urgent ? c.stopLine : c.hair),
        borderRadius: BorderRadius.circular(TubaliTokens.rLg),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        spacing: Space.s3,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  item.roleLabel.toUpperCase(),
                  style: TextStyle(
                    fontSize: 12,
                    letterSpacing: .8,
                    color: c.muted,
                  ),
                ),
              ),
              if (due != null)
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: Space.s3,
                    vertical: Space.s1,
                  ),
                  decoration: BoxDecoration(
                    color: urgent ? c.stopSoft : c.brassSoft,
                    borderRadius: BorderRadius.circular(TubaliTokens.rPill),
                  ),
                  child: Text(
                    dueText(due, now),
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: urgent ? c.stopInk : c.brassInk,
                    ),
                  ),
                ),
            ],
          ),
          Text(
            item.label,
            style: TextStyle(
              fontFamily: 'Besley',
              fontSize: 22,
              fontWeight: FontWeight.w700,
              color: c.ink,
            ),
          ),
          Text(
            item.title,
            style: TextStyle(fontWeight: FontWeight.w700, color: c.ink),
          ),
          if ((item.amountDisplay ?? '').isNotEmpty)
            Text(
              item.amountDisplay!,
              style: TextStyle(fontSize: 12, color: c.muted),
            ),
          Padding(
            padding: const EdgeInsets.only(top: Space.s2),
            child: Align(
              alignment: Alignment.centerLeft,
              child: FilledButton(
                style: compactButton,
                onPressed: () => context.go(item.route),
                child: Text(
                  todayButton(item.kind),
                  semanticsLabel: '${todayButton(item.kind)}, ${item.title}',
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _Skeleton extends StatelessWidget {
  const _Skeleton();

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    Widget block(double h) => Container(
      height: h,
      decoration: BoxDecoration(
        color: c.plasterDeep,
        borderRadius: BorderRadius.circular(TubaliTokens.rLg),
      ),
    );
    return Semantics(
      label: 'Loading Today',
      child: Padding(
        key: const Key('today-skeleton'),
        padding: const EdgeInsets.all(Space.s5),
        child: Column(
          spacing: Space.s4,
          children: [
            block(96),
            Row(
              spacing: Space.s4,
              children: [
                for (var i = 0; i < 3; i++) Expanded(child: block(190)),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _Message extends StatelessWidget {
  const _Message({required this.text, this.action});

  final String text;
  final Widget? action;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        spacing: Space.s4,
        children: [
          Text(
            text,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontFamily: 'Besley',
              fontSize: 22,
              color: context.tubali.ink,
            ),
          ),
          ?action,
        ],
      ),
    );
  }
}
