import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/format/day_first.dart';
import 'package:maigida_mobile/features/checkout/providers/checkout_providers.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:maigida_mobile/features/lettings/presentation/agent_draft_screen.dart';
import 'package:maigida_mobile/features/lettings/providers/lettings_providers.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import '../../support/screen_harness.dart';

void main() {
  test('dates are written day first', () {
    expect(dayFirst(DateTime(2027, 5, 4)), '4 May 2027');
    expect(dayFirstIso('2026-12-12'), '12 Dec 2026');
    expect(dayFirstIso(null), isNull);
  });

  testWidgets(
    'typing 04/05/2027 in the date picker is 4 May 2027, not 5 April',
    (tester) async {
      await pumpScreen(
        tester,
        const AgentDraftScreen(),
        overrides: [
          // A fixed phone clock so the picker's range does not rot.
          nowProvider.overrideWithValue(() => DateTime(2026, 11, 28)),
          lettingsRepositoryProvider.overrideWithValue(
            FakeLettingsRepository(),
          ),
          exploreRepositoryProvider.overrideWithValue(FakeExploreRepository()),
          quotesRepositoryProvider.overrideWithValue(FakeQuotesRepository()),
        ],
        size: const Size(600, 2400),
      );
      await tester.tap(find.byKey(const Key('agentDraft.start')));
      await tester.pumpAndSettle();
      await tester.tap(find.byIcon(Icons.edit_outlined));
      await tester.pumpAndSettle();
      expect(find.text('dd/mm/yyyy'), findsOneWidget);
      await tester.enterText(find.byType(TextField).last, '04/05/2027');
      await tester.tap(find.text('OK'));
      await tester.pumpAndSettle();

      expect(find.text('4 May 2027'), findsOneWidget);
    },
  );

  // Round 9 B2: a month-first entry used to end on a bare "Invalid format." with no way forward.
  testWidgets('the date picker names the format and a month-first entry is told how to fix it', (
    tester,
  ) async {
    await pumpScreen(
      tester,
      const AgentDraftScreen(),
      overrides: [
        nowProvider.overrideWithValue(() => DateTime(2026, 11, 28)),
        lettingsRepositoryProvider.overrideWithValue(FakeLettingsRepository()),
        exploreRepositoryProvider.overrideWithValue(FakeExploreRepository()),
        quotesRepositoryProvider.overrideWithValue(FakeQuotesRepository()),
      ],
      size: const Size(600, 2400),
    );
    await tester.tap(find.byKey(const Key('agentDraft.start')));
    await tester.pumpAndSettle();
    await tester.tap(find.byIcon(Icons.edit_outlined));
    await tester.pumpAndSettle();
    expect(find.text('Date: day/month/year'), findsOneWidget);

    await tester.enterText(find.byType(TextField).last, '12/15/2027');
    await tester.tap(find.text('OK'));
    await tester.pumpAndSettle();
    expect(find.text('Invalid format.'), findsNothing);
    expect(find.textContaining('day first'), findsOneWidget);

    await tester.enterText(find.byType(TextField).last, '15/12/2040');
    await tester.tap(find.text('OK'));
    await tester.pumpAndSettle();
    expect(find.text('Out of range.'), findsNothing);
    expect(find.textContaining('between today and'), findsOneWidget);
  });
}
