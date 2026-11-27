import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/quotes/presentation/quote_checker_screen.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import '../../support/screen_harness.dart';

/// A tall surface so the whole scrollable screen is laid out for assertions.
const Size _tall = Size(600, 3000);

void main() {
  group('09 Quote Checker & Link Importer', () {
    testWidgets('audits a pasted quote and shows the exact blocked-fee savings', (
      tester,
    ) async {
      final repo = FakeQuotesRepository();
      await pumpScreen(
        tester,
        const QuoteCheckerScreen(),
        overrides: [quotesRepositoryProvider.overrideWithValue(repo)],
        size: _tall,
      );

      await tester.enterText(
        find.byKey(const Key('quote.text')),
        '2-Bed Yaba: Rent 2.5M, agency 15%',
      );
      await tester.tap(find.byKey(const Key('quote.check')));
      await tester.pumpAndSettle();

      expect(repo.checkCalls.single['state'], 'LA');
      expect(find.text('1 problem(s) found'), findsOneWidget);
      expect(
        find.byKey(const Key('quote.violation.agency_over_cap')),
        findsOneWidget,
      );
      // ₦340,000 in blocked fees formatted from the server's integer kobo (never "kobo" on screen).
      expect(find.text('Saves you ₦340,000 in blocked fees'), findsOneWidget);
    });

    testWidgets('imports a pasted listing and opens its /l/{token} invite', (
      tester,
    ) async {
      final repo = FakeQuotesRepository();
      await pumpScreen(
        tester,
        const QuoteCheckerScreen(),
        overrides: [quotesRepositoryProvider.overrideWithValue(repo)],
        size: _tall,
      );

      await tester.enterText(
        find.byKey(const Key('quote.text')),
        '3-bed Yaba on Jiji, rent 2.5M',
      );
      await tester.tap(find.byKey(const Key('quote.import')));
      await tester.pumpAndSettle();

      expect(repo.importCalls.single['state'], 'LA');
      expect(find.text('Imported listing'), findsOneWidget);
      expect(find.text('Jiji (pasted) · Yaba, Lagos'), findsOneWidget);

      await tester.tap(find.byKey(const Key('quote.openInvite')));
      await tester.pumpAndSettle();

      expect(find.text('INVITE_NEXT'), findsOneWidget);
    });

    testWidgets('shows a refusal without inventing a verdict', (tester) async {
      final repo = FakeQuotesRepository()
        ..checkError = const ApiFailure(
          code: 'NETWORK_ERROR',
          message: 'Could not reach MaiGida.',
        );
      await pumpScreen(
        tester,
        const QuoteCheckerScreen(),
        overrides: [quotesRepositoryProvider.overrideWithValue(repo)],
        size: _tall,
      );

      await tester.enterText(find.byKey(const Key('quote.text')), 'anything');
      await tester.tap(find.byKey(const Key('quote.check')));
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('quote.error')), findsOneWidget);
    });
  });
}
