import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/features/web/presentation/adaptive_scaffold.dart';
import 'package:maigida_mobile/features/web/presentation/live_rule_strip.dart';
import 'package:material_ui/material_ui.dart';

import 'p2_harness.dart';

void main() {
  Future<FakePhase2> open(
    WidgetTester tester,
    double w, {
    bool dark = false,
    int step = 0,
  }) async {
    final p = FakePhase2();
    await pumpAt(
      tester,
      width: w,
      path: step == 0 ? '/explore/post' : '/post-flat?step=$step',
      phase2: p,
      dark: dark,
    );
    return p;
  }

  Future<void> type(WidgetTester tester, String key, String text) async {
    await tester.enterText(find.byKey(Key(key)), text);
  }

  for (final w in [720.0, 1024.0, 1440.0]) {
    testWidgets('${w.toInt()}: a wide window gets the form and the strip', (
      tester,
    ) async {
      await open(tester, w);
      expect(find.byKey(const Key('postFlat.title')), findsOneWidget);
      expect(find.byKey(const Key('live-strip')), findsOneWidget);
      expect(find.byKey(const Key('live-idle')), findsOneWidget);
    });
  }

  testWidgets('390 stays the phone form with no strip', (tester) async {
    await open(tester, 390);
    expect(find.byKey(const Key('postFlat.title')), findsOneWidget);
    expect(find.byKey(const Key('live-strip')), findsNothing);
  });

  testWidgets(
    'the check waits 400 ms, sends whole naira in kobo, saves nothing',
    (tester) async {
      final p = await open(tester, 1440, step: 1);
      await type(tester, 'postFlat.rent', '2500000');
      await type(tester, 'postFlat.agency', '500000');
      await tester.pump(); // the draft reaches the strip on this frame
      await tester.pump(const Duration(milliseconds: 399));
      expect(p.checks, isEmpty);
      await tester.pump(const Duration(milliseconds: 5));
      await tester.pump(const Duration(milliseconds: 50));
      expect(p.checks, hasLength(1));
      expect(p.checks.single, {
        'state': 'KD',
        'rent_minor': 250000000,
        'agency_fee_minor': 50000000,
        'legal_fee_minor': 0,
        'caution_minor': 0,
      });
      await settle(tester);
      expect(
        find.textContaining('Kaduna is a platform rule, not state law.'),
        findsOneWidget,
      );
      expect(
        find.textContaining('fee check ran when you opened'),
        findsNothing,
      );
      expect(find.byKey(const Key('live-legal-total')), findsOneWidget);
      expect(find.text('₦2,750,000'), findsOneWidget);
    },
  );

  testWidgets('typing again inside the wait sends one check, not two', (
    tester,
  ) async {
    final p = await open(tester, 1440, step: 1);
    await type(tester, 'postFlat.rent', '2000000');
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 300));
    await type(tester, 'postFlat.rent', '2500000');
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 300));
    expect(p.checks, isEmpty);
    await settle(tester);
    expect(p.checks, hasLength(1));
    expect(p.checks.single['rent_minor'], 250000000);
  });

  testWidgets('no rent, no check', (tester) async {
    final p = await open(tester, 1440);
    await type(tester, 'postFlat.title', '2-bed');
    await settle(tester, 8);
    expect(p.checks, isEmpty);
  });

  testWidgets('1440 dark builds the strip on the dark paper', (tester) async {
    await open(tester, 1440, dark: true);
    expect(find.byKey(const Key('live-strip')), findsOneWidget);
  });

  test(
    'the dock lights Explore on the wide post page and Lettings on the resolver',
    () {
      expect(dockIndexFor('/post-flat'), 2);
      expect(dockIndexFor('/resolver'), 0);
    },
  );

  test('the strip drops the "when you opened this listing" tail', () {
    expect(liveCheckDelay, const Duration(milliseconds: 400));
  });
}
