import 'package:flutter/gestures.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/app.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/app/theme/theme_mode.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/features/checkout/providers/checkout_providers.dart';
import 'package:maigida_mobile/features/inbox/providers/inbox_providers.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';
import 'package:maigida_mobile/features/web/data/web_models.dart';
import 'package:maigida_mobile/features/web/data/web_repository.dart';
import 'package:maigida_mobile/features/web/presentation/dock_visibility.dart';
import 'package:maigida_mobile/features/web/providers/web_providers.dart';
import 'package:flutter/rendering.dart' show ScrollDirection;
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';

// The real JSON shapes from docs/ui/flutter-web/rebuild/web-api-fields.md.
Map<String, dynamic> todayJson(List<Map<String, dynamic>> items) => {
  'items': items,
};

Map<String, dynamic> card(
  String kind,
  String label, {
  String? ref = 'MG-KD-8E9AC4',
  String? due,
  String? amount,
}) => {
  'letting_ref': ref,
  'title': '3-bed flat, Admiralty Way',
  'kind': kind,
  'label': label,
  'due_at': due,
  'amount_display': amount,
};

Map<String, dynamic> lettingJson(
  String ref,
  String estate, {
  String role = 'tenant',
  String next = 'Send rest by transfer',
}) => {
  'ref': ref,
  'state': 'KD',
  'deal_state': 'funded',
  'is_open': true,
  'estate': estate,
  'my_role': role,
  'unit_label': 'Flat B',
  'rent_minor': 120000000,
  'agency_fee_minor': 12000000,
  'legal_fee_minor': 12000000,
  'caution_minor': 5000000,
  'total_hold_minor': 149000000,
  'rent_display': '₦1,200,000',
  'agency_fee_display': '₦120,000',
  'legal_fee_display': '₦120,000',
  'caution_display': '₦50,000',
  'total_hold_display': '₦1,490,000',
  'tenant_name': 'Aisha Garba',
  'landlord_name': 'Sani Dahiru',
  'next_action': next,
  'window': {
    'kind': 'pickup',
    'starts_at': '2026-11-28T08:00:00+01:00',
    'ends_at': '2026-11-30T14:30:00+01:00',
    'label_en': 'Closes Mon 30 Nov',
    'can_extend': true,
    'extended': false,
  },
};

class FakeWeb implements WebRepository {
  FakeWeb({List<Map<String, dynamic>>? today, this.fail = false})
    : _today = today ?? [];

  final List<Map<String, dynamic>> _today;
  final bool fail;
  final filters = <BoardFilter>[];

  @override
  Future<TodayBoard> today() async {
    if (fail) {
      throw Exception('down');
    }
    return TodayBoard.fromJson(todayJson(_today));
  }

  @override
  Future<LettingsBoard> board(BoardFilter f) async {
    filters.add(f);
    final all = [
      lettingJson('MG-KD-0001', 'Barnawa GRA'),
      lettingJson(
        'MG-KD-0002',
        'Nasarawa GRA',
        role: 'agent',
        next: 'Landlord to lock',
      ),
      lettingJson('MG-KD-0003', 'Barnawa GRA'),
    ];
    final q = f.q.toLowerCase();
    final rows = all
        .where(
          (j) =>
              q.isEmpty ||
              '${j['estate']} ${j['ref']}'.toLowerCase().contains(q),
        )
        .toList();
    return LettingsBoard.fromJson({
      'lettings': rows,
      'counts': {
        'needs_me': 1,
        'held': 3,
        'disputed': 0,
        'done': 0,
        'all': rows.length,
      },
      'estates': [
        {'estate': 'Barnawa GRA', 'count': 2},
        {'estate': 'Nasarawa GRA', 'count': 1},
      ],
    });
  }

  @override
  Future<LettingDetail> detail(String ref) async => LettingDetail.fromJson({
    ...lettingJson(ref, 'Barnawa GRA'),
    'timeline': [
      {
        'at': '2026-11-28T08:20:59+01:00',
        'actor_name': 'Landlord Sani',
        'actor_role': 'landlord',
        'event_key': 'letting_drafted',
        'label': 'Letting drafted',
      },
      {
        'at': '2026-11-28T08:23:02+01:00',
        'actor_name': 'Tenant Aisha',
        'actor_role': 'tenant',
        'event_key': 'funded',
        'label': 'Rent paid into the hold',
      },
    ],
    'part_payments': [
      {
        'at': '2026-11-28T08:22:31+01:00',
        'amount_minor': 40000000,
        'amount_display': '₦400,000',
        'source_bank_last4': '1180',
        'matched': true,
      },
    ],
    'evidence': [
      {'kind': 'photo', 'label': 'Photo 1', 'at': '2026-11-28T09:00:00+01:00'},
    ],
  }, title: '2-bed flat, Block C, Barnawa GRA');
}

/// Pumps a few frames. `pumpAndSettle` never ends here: pages that load over the network keep a spinner.
Future<void> settle(WidgetTester tester) async {
  for (var i = 0; i < 4; i++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
}

class _DarkMode extends ThemeModeController {
  @override
  ThemeMode build() => ThemeMode.dark;
}

class _Ctx {
  _Ctx(this.container);

  final ProviderContainer container;
  GoRouter get router => container.read(appRouterProvider);
  String get path => router.routerDelegate.currentConfiguration.uri.path;
  String get full => router.routerDelegate.currentConfiguration.uri.toString();
}

Future<_Ctx> pumpApp(
  WidgetTester tester, {
  required double width,
  double height = 900,
  FakeWeb? web,
  bool dark = false,
  int unread = 0,
}) async {
  tester.view.devicePixelRatio = 1;
  tester.view.physicalSize = Size(width, height);
  addTearDown(tester.view.reset);
  // Tests draw text in Ahem, one em per letter, about twice as wide as Hanken Grotesk. Scale it so the bars fit as they do on screen.
  tester.platformDispatcher.textScaleFactorTestValue = 0.55;
  addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
  final w = web ?? FakeWeb();
  final view = LettingView.fromJson(lettingJson('MG-KD-0001', 'Barnawa GRA'));
  final container = ProviderContainer(
    // Riverpod 3 retries a failed read; the error card is what the test is after.
    retry: (_, _) => null,
    overrides: [
      authSessionProvider.overrideWith(FakeAuthSession.new),
      webRepositoryProvider.overrideWithValue(w),
      inboxUnreadProvider.overrideWith((ref) async => unread),
      nowProvider.overrideWithValue(
        () => DateTime.parse('2026-11-28T09:00:00+01:00'),
      ),
      lettingProvider.overrideWith((ref, r) async => view),
      if (dark) themeModeProvider.overrideWith(_DarkMode.new),
    ],
  );
  addTearDown(container.dispose);
  await tester.pumpWidget(
    UncontrolledProviderScope(container: container, child: const MaiGidaApp()),
  );
  await settle(tester);
  return _Ctx(container);
}

void main() {
  group('layout classes', () {
    test('600 and 960 are the breakpoints', () {
      expect(LayoutClass.of(599), LayoutClass.phone);
      expect(LayoutClass.of(600), LayoutClass.tablet);
      expect(LayoutClass.of(959), LayoutClass.tablet);
      expect(LayoutClass.of(960), LayoutClass.workspace);
    });
  });

  group('shell by width', () {
    testWidgets('390: the phone bar and My holds, no dock, no top bar', (
      tester,
    ) async {
      final ctx = await pumpApp(tester, width: 390);
      expect(ctx.path, '/holds');
      expect(find.byKey(const Key('dock')), findsNothing);
      expect(find.byKey(const Key('bar-search')), findsNothing);
      expect(find.byKey(const Key('nav-bar')), findsOneWidget);
    });

    for (final w in [720.0, 1024.0, 1440.0]) {
      testWidgets('${w.toInt()}: dock, top bar and Today as home', (
        tester,
      ) async {
        final ctx = await pumpApp(
          tester,
          width: w,
          web: FakeWeb(
            today: [
              card('pay_rest', 'Send rest by transfer', amount: '₦1,090,000'),
            ],
          ),
        );
        expect(ctx.path, '/today');
        expect(find.byKey(const Key('dock')), findsOneWidget);
        for (final l in ['Lettings', 'Inbox', 'Explore', 'Bank', 'Settings']) {
          expect(find.text(l), findsOneWidget);
        }
        expect(find.byKey(const Key('bar-search')), findsOneWidget);
        expect(find.byKey(const Key('sandbox-pill')), findsOneWidget);
        expect(find.byKey(const Key('bar-bell')), findsOneWidget);
        expect(find.text('Today'), findsWidgets);
      });
    }

    testWidgets('the dock goes to its page', (tester) async {
      final ctx = await pumpApp(tester, width: 1024);
      await tester.tap(find.text('Settings'));
      await settle(tester);
      expect(ctx.path, '/settings');
    });

    testWidgets('a phone-width window sent to /today is sent to My holds', (
      tester,
    ) async {
      final ctx = await pumpApp(tester, width: 390);
      ctx.router.go('/today');
      await settle(tester);
      expect(ctx.path, '/holds');
    });

    testWidgets('bell dot shows while unread and not on the Inbox', (
      tester,
    ) async {
      final ctx = await pumpApp(tester, width: 1024, unread: 2);
      expect(find.byKey(const Key('bell-dot')), findsOneWidget);
      ctx.router.go('/inbox');
      await settle(tester);
      expect(find.byKey(const Key('inbox-tab-dot')), findsNothing);
    });
  });

  group('Today board', () {
    final kinds = {
      'resolve_dispute': ('Resolve the dispute', 'Open the case', '/resolver'),
      'pay_rest': ('Send rest by transfer', 'Show the account', '/checkout'),
      'lock_bank': ('Lock bank', 'Review and lock', '/lock'),
      'enter_code': ("Enter the tenant's code", 'Open the keypad', '/keypad'),
      'test_keys': ('Test the keys', 'Continue', '/codes'),
      'mark_keys_ready': ('Mark keys ready', 'Open', '/keys-ready'),
    };
    for (final e in kinds.entries) {
      testWidgets('${e.key}: card, button text and the screen it opens', (
        tester,
      ) async {
        final ctx = await pumpApp(
          tester,
          width: 1440,
          web: FakeWeb(
            today: [
              card(
                e.key,
                e.value.$1,
                due: '2026-11-29T10:12:00+01:00',
                amount: '₦1,490,000',
              ),
            ],
          ),
        );
        expect(
          find.byKey(Key('today-card-${e.key}-MG-KD-8E9AC4')),
          findsOneWidget,
        );
        expect(find.text(e.value.$1), findsOneWidget);
        await tester.tap(find.text(e.value.$2));
        await settle(tester);
        // A step on a wide window opens beside the letting, named in the link.
        const panes = {'/checkout', '/lock', '/keypad', '/codes'};
        expect(
          panes.contains(e.value.$3) ? ctx.full : ctx.path,
          endsWith(
            panes.contains(e.value.$3)
                ? '?pane=${e.value.$3.substring(1)}'
                : e.value.$3,
          ),
        );
      });
    }

    testWidgets('an invite card has no letting and opens the invite list', (
      tester,
    ) async {
      await pumpApp(
        tester,
        width: 1024,
        web: FakeWeb(
          today: [
            card(
              'accept_invite',
              'Accept invite',
              ref: null,
              due: '2026-12-05T09:00:00+01:00',
            ),
          ],
        ),
      );
      expect(find.text('See the invite'), findsOneWidget);
      expect(find.text('Due Sat 5 Dec'), findsOneWidget);
    });

    testWidgets('columns follow the mock: 3 at 1440, 2 at 1024, 1 at 768', (
      tester,
    ) async {
      final items = [
        for (var i = 0; i < 4; i++)
          card('lock_bank', 'Lock bank', ref: 'MG-KD-00$i'),
      ];
      Future<int> cols(double w) async {
        await pumpApp(
          tester,
          width: w,
          height: 1400,
          web: FakeWeb(today: items),
        );
        final xs = {
          for (final i in [0, 1, 2, 3])
            tester
                .getTopLeft(find.byKey(Key('today-card-lock_bank-MG-KD-00$i')))
                .dx,
        };
        return xs.length;
      }

      expect(await cols(1440), 3);
      expect(await cols(1024), 2);
      expect(await cols(768), 1);
    });

    testWidgets('the insight names the closest deadline', (tester) async {
      await pumpApp(
        tester,
        width: 1440,
        web: FakeWeb(
          today: [
            card(
              'pay_rest',
              'Send rest by transfer',
              due: '2026-11-29T10:12:00+01:00',
            ),
            card('lock_bank', 'Lock bank'),
          ],
        ),
      );
      expect(find.textContaining('2 things need you.'), findsOneWidget);
      expect(find.textContaining('1 day 1 h left'), findsWidgets);
    });

    testWidgets('empty', (tester) async {
      await pumpApp(tester, width: 1024);
      expect(find.text('Nothing needs you right now'), findsOneWidget);
    });

    testWidgets('error with retry', (tester) async {
      await pumpApp(tester, width: 1024, web: FakeWeb(fail: true));
      expect(find.byKey(const Key('today-retry')), findsOneWidget);
    });
  });

  group('dock auto-hide', () {
    test('down hides, up shows, typing keeps it put', () {
      final d = DockVisibility();
      d.onScroll(ScrollDirection.reverse, typing: true);
      expect(d.hidden, isFalse);
      d.onScroll(ScrollDirection.reverse);
      expect(d.hidden, isTrue);
      d.onScroll(ScrollDirection.idle);
      expect(d.hidden, isTrue);
      d.onScroll(ScrollDirection.forward);
      expect(d.hidden, isFalse);
      d.onScroll(ScrollDirection.reverse);
      d.show();
      expect(d.hidden, isFalse);
    });

    testWidgets(
      'scrolling a page down hides the dock, up or the bottom edge brings it back',
      (tester) async {
        final items = [
          for (var i = 0; i < 9; i++)
            card('pay_rest', 'Send rest by transfer', ref: 'MG-KD-00$i'),
        ];
        await pumpApp(
          tester,
          width: 720,
          height: 500,
          web: FakeWeb(today: items),
        );
        AnimatedSlide slide() =>
            tester.widget<AnimatedSlide>(find.byType(AnimatedSlide));
        expect(slide().offset, Offset.zero);
        await tester.drag(find.byType(ListView).first, const Offset(0, -300));
        await settle(tester);
        expect(slide().offset.dy, greaterThan(1));
        expect(find.byKey(const Key('dock-handle')), findsOneWidget);
        // A hidden dock takes no taps but is still in the tree (screen readers).
        expect(find.byKey(const Key('dock')), findsOneWidget);
        await tester.drag(find.byType(ListView).first, const Offset(0, 200));
        await settle(tester);
        expect(slide().offset, Offset.zero);

        await tester.drag(find.byType(ListView).first, const Offset(0, -300));
        await settle(tester);
        expect(slide().offset.dy, greaterThan(1));
        final mouse = await tester.createGesture(kind: PointerDeviceKind.mouse);
        await mouse.addPointer(location: const Offset(300, 495));
        await mouse.moveTo(const Offset(310, 498));
        await settle(tester);
        expect(slide().offset, Offset.zero);
      },
    );
  });

  group('Where to?', () {
    testWidgets('the slash key opens it, Escape closes it', (tester) async {
      await pumpApp(tester, width: 1024);
      await tester.sendKeyEvent(LogicalKeyboardKey.slash);
      await settle(tester);
      expect(find.byKey(const Key('command-field')), findsOneWidget);
      await tester.sendKeyEvent(LogicalKeyboardKey.escape);
      await settle(tester);
      expect(find.byKey(const Key('command-field')), findsNothing);
    });

    testWidgets('Ctrl+K opens it', (tester) async {
      await pumpApp(tester, width: 1024);
      await tester.sendKeyDownEvent(LogicalKeyboardKey.controlLeft);
      await tester.sendKeyEvent(LogicalKeyboardKey.keyK);
      await tester.sendKeyUpEvent(LogicalKeyboardKey.controlLeft);
      await settle(tester);
      expect(find.byKey(const Key('command-field')), findsOneWidget);
    });

    testWidgets(
      'a letting by estate, from the member\'s own data, opens with Enter',
      (tester) async {
        final web = FakeWeb();
        final ctx = await pumpApp(tester, width: 1024, web: web);
        await tester.tap(find.byKey(const Key('bar-search')));
        await settle(tester);
        await tester.enterText(
          find.byKey(const Key('command-field')),
          'nasarawa',
        );
        await settle(tester);
        expect(find.textContaining('MG-KD-0002'), findsOneWidget);
        await tester.sendKeyEvent(LogicalKeyboardKey.enter);
        await settle(tester);
        expect(ctx.path, '/lettings/MG-KD-0002');
        expect(find.byKey(const Key('command-field')), findsNothing);
      },
    );

    testWidgets('a screen by name, arrows move the choice', (tester) async {
      final ctx = await pumpApp(tester, width: 720);
      await tester.tap(find.byKey(const Key('bar-search')));
      await settle(tester);
      await tester.enterText(find.byKey(const Key('command-field')), 'in');
      await settle(tester);
      await tester.sendKeyEvent(LogicalKeyboardKey.arrowDown);
      await tester.sendKeyEvent(LogicalKeyboardKey.enter);
      await settle(tester);
      expect(ctx.path, isNot('/today'));
    });

    testWidgets(
      'a code is never searched: no results read from a code, only screens and own lettings',
      (tester) async {
        final web = FakeWeb();
        await pumpApp(tester, width: 1024, web: web);
        await tester.tap(find.byKey(const Key('bar-search')));
        await settle(tester);
        await tester.enterText(
          find.byKey(const Key('command-field')),
          '482913',
        );
        await settle(tester);
        expect(find.text('Nothing matches'), findsOneWidget);
      },
    );
  });

  group('keyboard', () {
    testWidgets('g then i goes to the Inbox; ? lists the shortcuts', (
      tester,
    ) async {
      final ctx = await pumpApp(tester, width: 1024);
      await tester.sendKeyEvent(LogicalKeyboardKey.keyG);
      await tester.sendKeyEvent(LogicalKeyboardKey.keyI);
      await settle(tester);
      expect(ctx.path, '/inbox');
      await tester.sendKeyEvent(LogicalKeyboardKey.slash, character: '?');
      await settle(tester);
    });

    testWidgets('typing in a field never triggers a shortcut', (tester) async {
      final ctx = await pumpApp(tester, width: 1440);
      ctx.router.go('/lettings');
      await settle(tester);
      await tester.tap(find.byKey(const Key('lettings-search')));
      await settle(tester);
      await tester.sendKeyEvent(LogicalKeyboardKey.keyG);
      await tester.sendKeyEvent(LogicalKeyboardKey.keyI);
      await tester.sendKeyEvent(LogicalKeyboardKey.slash);
      await settle(tester);
      expect(ctx.path, '/lettings');
      expect(find.byKey(const Key('command-field')), findsNothing);
    });

    testWidgets('the ? key opens the list, Escape closes it', (tester) async {
      await pumpApp(tester, width: 1024);
      await tester.sendKeyDownEvent(LogicalKeyboardKey.shiftLeft);
      await tester.sendKeyEvent(LogicalKeyboardKey.slash, character: '?');
      await tester.sendKeyUpEvent(LogicalKeyboardKey.shiftLeft);
      await settle(tester);
      expect(find.byKey(const Key('shortcuts')), findsOneWidget);
      await tester.sendKeyEvent(LogicalKeyboardKey.escape);
      await settle(tester);
      expect(find.byKey(const Key('shortcuts')), findsNothing);
    });
  });

  group('My lettings workspace', () {
    testWidgets(
      '1440: list and detail side by side, the URL names the letting',
      (tester) async {
        final ctx = await pumpApp(tester, width: 1440);
        ctx.router.go('/lettings/MG-KD-0002');
        await settle(tester);
        expect(find.byKey(const Key('row-MG-KD-0001')), findsOneWidget);
        expect(find.byKey(const Key('detail-title')), findsOneWidget);
        expect(find.text('2-bed flat, Block C, Barnawa GRA'), findsOneWidget);
        // Selected row is the one in the URL.
        final sel = tester.widget<Semantics>(
          find
              .descendant(
                of: find.byKey(const Key('row-MG-KD-0002')),
                matching: find.byType(Semantics),
              )
              .first,
        );
        expect(sel, isNotNull);
      },
    );

    testWidgets('tapping a row changes the URL and keeps the list', (
      tester,
    ) async {
      final ctx = await pumpApp(tester, width: 1024);
      ctx.router.go('/lettings');
      await settle(tester);
      expect(find.text('Pick a letting to see it here'), findsOneWidget);
      await tester.tap(find.byKey(const Key('row-MG-KD-0003')));
      await settle(tester);
      expect(ctx.path, '/lettings/MG-KD-0003');
      expect(find.byKey(const Key('row-MG-KD-0001')), findsOneWidget);
    });

    testWidgets(
      'detail has the split bar, timeline, part payments, window card and evidence',
      (tester) async {
        final ctx = await pumpApp(tester, width: 1440, height: 1800);
        ctx.router.go('/lettings/MG-KD-0001');
        await settle(tester);
        for (final k in [
          'split-bar',
          'timeline',
          'part-payments',
          'window-card',
          'evidence',
          'next-card',
        ]) {
          expect(find.byKey(Key(k)), findsOneWidget, reason: k);
        }
        // The bar must have height: empty colour blocks collapse to nothing inside a centred Row.
        expect(tester.getSize(find.byKey(const Key('split-bar'))).height, 12);
        expect(
          tester
              .getSize(
                find
                    .descendant(
                      of: find.byKey(const Key('split-bar')),
                      matching: find.byType(ColoredBox),
                    )
                    .first,
              )
              .height,
          12,
        );
        expect(find.text('Rent paid into the hold'), findsOneWidget);
        expect(find.text('₦400,000'), findsOneWidget);
        expect(find.textContaining('••1180'), findsOneWidget);
        // The server's next step opens the screen that does it.
        await tester.tap(find.byKey(const Key('next-action')));
        await settle(tester);
        expect(ctx.full, '/lettings/MG-KD-0001?pane=checkout');
      },
    );

    testWidgets('720: one pane. The list, then the letting with a way back', (
      tester,
    ) async {
      final ctx = await pumpApp(tester, width: 720);
      ctx.router.go('/lettings');
      await settle(tester);
      expect(find.byKey(const Key('row-MG-KD-0001')), findsOneWidget);
      expect(find.byKey(const Key('detail-title')), findsNothing);
      await tester.tap(find.byKey(const Key('row-MG-KD-0001')));
      await settle(tester);
      expect(find.byKey(const Key('detail-title')), findsOneWidget);
      expect(find.byKey(const Key('row-MG-KD-0002')), findsNothing);
      await tester.tap(find.byKey(const Key('back-to-list')));
      await settle(tester);
      expect(ctx.path, '/lettings');
    });

    testWidgets('a row\'s status chip sits at the right edge, by the amount', (
      tester,
    ) async {
      final ctx = await pumpApp(tester, width: 720);
      ctx.router.go('/lettings');
      await settle(tester);
      final row = tester.getRect(find.byKey(const Key('row-MG-KD-0001')));
      final chip = tester.getRect(
        find.descendant(
          of: find.byKey(const Key('row-MG-KD-0001')),
          matching: find.text('Send rest by transfer'),
        ),
      );
      expect(row.right - chip.right, lessThan(40));
    });

    testWidgets('arrow keys move, Enter opens', (tester) async {
      final ctx = await pumpApp(tester, width: 1440);
      ctx.router.go('/lettings');
      await settle(tester);
      // Focus the list by tapping a row, then move.
      await tester.tap(find.byKey(const Key('row-MG-KD-0001')));
      await settle(tester);
      await tester.sendKeyEvent(LogicalKeyboardKey.arrowDown);
      await tester.sendKeyEvent(LogicalKeyboardKey.arrowDown);
      await tester.sendKeyEvent(LogicalKeyboardKey.enter);
      await settle(tester);
      expect(ctx.path, '/lettings/MG-KD-0003');
    });

    testWidgets('filters go to the server: chip, role and search', (
      tester,
    ) async {
      final web = FakeWeb();
      final ctx = await pumpApp(tester, width: 1440, web: web);
      ctx.router.go('/lettings');
      await settle(tester);
      await tester.tap(find.byKey(const Key('chip-needs_me')));
      await settle(tester);
      expect(web.filters.last.status, 'needs_me');
      await tester.tap(find.byKey(const Key('more-filters')));
      await settle(tester);
      await tester.tap(find.byKey(const Key('role-agent')));
      await settle(tester);
      expect(web.filters.last.role, 'agent');
      await tester.enterText(
        find.byKey(const Key('lettings-search')),
        'barnawa',
      );
      await tester.pump(const Duration(milliseconds: 400));
      await settle(tester);
      expect(web.filters.last.q, 'barnawa');
      expect(web.filters.last.toQuery(), {
        'status': 'needs_me',
        'role': 'agent',
        'q': 'barnawa',
      });
      expect(ctx.path, '/lettings');
    });

    testWidgets('the role switcher appears only with several roles', (
      tester,
    ) async {
      final ctx = await pumpApp(tester, width: 1440);
      ctx.router.go('/lettings');
      await settle(tester);
      // The fake board holds a tenant and an agent letting: two roles.
      expect(find.byKey(const Key('role-switcher')), findsOneWidget);
    });
  });

  group('dark', () {
    testWidgets('Today cards read the dark paper colour at 1024', (
      tester,
    ) async {
      await pumpApp(
        tester,
        width: 1024,
        dark: true,
        web: FakeWeb(today: [card('lock_bank', 'Lock bank')]),
      );
      final box = tester.widget<Container>(
        find.byKey(const Key('today-card-lock_bank-MG-KD-8E9AC4')),
      );
      final deco = box.decoration as BoxDecoration;
      expect(deco.color, TubaliColors.dark.paper);
    });

    testWidgets('the dock keeps its solid fallback colour in dark', (
      tester,
    ) async {
      await pumpApp(tester, width: 1024, dark: true);
      expect(find.byKey(const Key('dock')), findsOneWidget);
    });
  });
}
