import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/widgets/tubali_glass.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/features/explore/presentation/flat_detail_screen.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:maigida_mobile/features/lock/presentation/pay_parts.dart';
import 'package:maigida_mobile/features/lettings/providers/lettings_providers.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import '../../support/screen_harness.dart';

const _clean = QuoteAudit(
  id: 2,
  verdict: 'clean',
  violations: [],
  blockedFeesMinor: 0,
  ruleLegalStatus: 'platform_rule',
);

Future<void> _pump(WidgetTester tester) => pumpScreen(
  tester,
  const FlatDetailScreen(listingId: 12),
  overrides: [
    exploreRepositoryProvider.overrideWithValue(
      FakeExploreRepository()..found = sampleListing(),
    ),
    lettingsRepositoryProvider.overrideWithValue(FakeLettingsRepository()),
    quotesRepositoryProvider.overrideWithValue(
      FakeQuotesRepository()..audit = _clean,
    ),
    authSessionProvider.overrideWith(FakeAuthSession.new),
  ],
  size: const Size(600, 2400),
);

void main() {
  setUp(() => tubaliSolidSurfaces.value = false);

  testWidgets('Flat detail: tag, facts strip and dock are glass', (
    tester,
  ) async {
    await _pump(tester);
    expect(find.byKey(const Key('propArt.facts')), findsOneWidget);
    // tag + facts strip + dock
    expect(find.byType(BackdropFilter), findsNWidgets(3));
  });

  testWidgets(
    'Flat detail: the house picture is the mock\'s 118 px, not stretched',
    (tester) async {
      await _pump(tester);
      expect(tester.getSize(find.byType(PayPropArt)).height, 118);
    },
  );

  testWidgets('Flat detail: the facts strip covers only the bottom 28 px', (
    tester,
  ) async {
    await _pump(tester);
    final art = tester.getRect(find.byType(PayPropArt));
    final strip = tester.getRect(find.byKey(const Key('propArt.facts')));
    expect(art.bottom - strip.top, lessThanOrEqualTo(28));
  });

  testWidgets('Flat detail: money and the button are never inside a blur', (
    tester,
  ) async {
    await _pump(tester);
    for (final blur in find.byType(BackdropFilter).evaluate()) {
      final blurred = find.descendant(
        of: find.byElementPredicate((e) => e == blur),
        matching: find.byType(Text),
      );
      for (final text in tester.widgetList<Text>(blurred)) {
        expect(text.data ?? '', isNot(contains('₦')));
      }
    }
    expect(find.text('₦1,490,000'), findsOneWidget);
  });

  testWidgets(
    'Flat detail: reduced-transparency fallback is solid, nothing moves',
    (tester) async {
      await _pump(tester);
      final before = tester.getRect(find.byKey(const Key('flatDetail.lock')));
      tubaliSolidSurfaces.value = true;
      await tester.pump();
      expect(find.byType(BackdropFilter), findsNothing);
      expect(tester.getRect(find.byKey(const Key('flatDetail.lock'))), before);
      expect(find.text('One-tap lock this flat'), findsOneWidget);
    },
  );
}
