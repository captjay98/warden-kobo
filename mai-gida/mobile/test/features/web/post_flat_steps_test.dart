import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import 'p2_harness.dart';

void main() {
  Future<(P2, FakeExploreRepository)> open(
    WidgetTester tester,
    double w, {
    bool dark = false,
  }) async {
    final e = FakeExploreRepository();
    final p = await pumpAt(
      tester,
      width: w,
      height: 1600,
      path: '/post-flat',
      explore: e,
      phase2: FakePhase2(),
      dark: dark,
    );
    return (p, e);
  }

  Future<void> type(WidgetTester tester, String key, String text) async {
    await tester.enterText(find.byKey(Key(key)), text);
    await tester.pump();
  }

  Future<void> tapKey(WidgetTester tester, String key) async {
    await tester.tap(find.byKey(Key(key)));
    await settle(tester);
  }

  Future<void> placeStep(WidgetTester tester) async {
    await type(tester, 'postFlat.title', '2-bed flat, Barnawa GRA');
    await type(tester, 'postFlat.city', 'Kaduna');
    await type(tester, 'postFlat.street', '12 Kachia Road');
  }

  for (final w in [720.0, 1024.0, 1440.0]) {
    for (final dark in [false, true]) {
      testWidgets(
        '${w.toInt()}${dark ? ' dark' : ''}: stepper starts at Place',
        (tester) async {
          await open(tester, w, dark: dark);
          expect(find.byKey(const Key('postFlat.stepper')), findsOneWidget);
          expect(find.byKey(const Key('postFlat.title')), findsOneWidget);
          expect(find.byKey(const Key('postFlat.rent')), findsNothing);
          expect(find.byKey(const Key('live-strip')), findsOneWidget);
        },
      );
    }
  }

  testWidgets(
    'Next needs the place fields, then moves and puts the step in the link',
    (tester) async {
      final (p, _) = await open(tester, 1440);
      await tapKey(tester, 'postFlat.next');
      expect(
        find.text('Add a title, city and street address.'),
        findsOneWidget,
      );
      expect(p.location, '/post-flat');
      await placeStep(tester);
      await tapKey(tester, 'postFlat.next');
      expect(p.location, '/post-flat?step=1');
      expect(find.byKey(const Key('postFlat.rent')), findsOneWidget);
      expect(find.byKey(const Key('postFlat.title')), findsNothing);
    },
  );

  testWidgets('going back keeps every value, forward and back again', (
    tester,
  ) async {
    final (p, _) = await open(tester, 1440);
    await placeStep(tester);
    await tapKey(tester, 'postFlat.next');
    await type(tester, 'postFlat.rent', '1200000');
    await type(tester, 'postFlat.agency', '120000');
    await type(tester, 'postFlat.legal', '120000');
    await type(tester, 'postFlat.caution', '50000');
    await tapKey(tester, 'postFlat.next');
    expect(p.location, '/post-flat?step=2');
    expect(find.byKey(const Key('postFlat.review.Title')), findsOneWidget);
    expect(find.text('2-bed flat, Barnawa GRA'), findsWidgets);

    await tapKey(tester, 'postFlat.back');
    expect(p.location, '/post-flat?step=1');
    expect(find.text('1,200,000'), findsWidgets);
    await tapKey(tester, 'postFlat.back');
    expect(p.location, '/post-flat?step=0');
    expect(find.text('2-bed flat, Barnawa GRA'), findsWidgets);
    expect(find.text('Kaduna'), findsWidgets);
  });

  testWidgets('the review step posts what was typed', (tester) async {
    final (_, e) = await open(tester, 1440);
    await placeStep(tester);
    await tapKey(tester, 'postFlat.next');
    await type(tester, 'postFlat.rent', '1200000');
    await type(tester, 'postFlat.agency', '120000');
    await type(tester, 'postFlat.legal', '0');
    await type(tester, 'postFlat.caution', '50000');
    await tapKey(tester, 'postFlat.next');
    await tapKey(tester, 'postFlat.submit');
    expect(e.publishCalls, hasLength(1));
    expect(e.publishCalls.single.title, '2-bed flat, Barnawa GRA');
    expect(e.publishCalls.single.rentMinor, 120000000);
  });

  testWidgets('390 keeps the single phone form', (tester) async {
    await open(tester, 390);
    expect(find.byKey(const Key('postFlat.stepper')), findsNothing);
    expect(find.byKey(const Key('postFlat.rent')), findsOneWidget);
    expect(find.byKey(const Key('postFlat.submit')), findsOneWidget);
  });
}
