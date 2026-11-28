import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import 'package:maigida_mobile/features/quotes/presentation/quote_checker_screen.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import '../../support/screen_harness.dart';

const Size _phone = Size(390, 844);

Future<FakeQuotesRepository> _open(
  WidgetTester tester, {
  FakeQuotesRepository? repo,
}) async {
  final fake = repo ?? FakeQuotesRepository();
  await pumpScreen(
    tester,
    const QuoteCheckerScreen(),
    overrides: [quotesRepositoryProvider.overrideWithValue(fake)],
    size: _phone,
  );

  return fake;
}

/// Types into the paste box and waits past the 700 ms pause that starts the check.
Future<void> _paste(WidgetTester tester, String text) async {
  await tester.enterText(find.byKey(const Key('quote.text')), text);
  await tester.pump(const Duration(milliseconds: 800));
  await tester.pumpAndSettle();
}

void main() {
  group('06 Check Quote', () {
    testWidgets('checks the paste on its own and shows the exact savings', (
      tester,
    ) async {
      final repo = await _open(tester);

      await _paste(tester, '2-Bed Yaba: Rent 2.5M, agency 15%');

      expect(repo.checkCalls, hasLength(1));
      // No state chosen: the app sends none and the server guesses (never Lagos by default).
      expect(repo.checkCalls.single['state'], isNull);
      expect(
        find.byKey(const Key('quote.violation.agency_over_cap')),
        findsOneWidget,
      );
      // The server's own chip text and parsed line, and the legal total row.
      expect(find.text('Over 10% Lagos law'), findsOneWidget);
      expect(find.text('Agency 15% (₦375,000)'), findsOneWidget);
      expect(find.text('Legal MaiGida total'), findsOneWidget);
      expect(find.text('₦3,000,000'), findsOneWidget);
      // The server's own savings figure, not the blocked-fee total (₦590,000).
      expect(find.text('Saves you ₦340,000 in blocked fees'), findsOneWidget);
      expect(find.textContaining('590,000'), findsNothing);
      expect(
        find.text('Same check runs via MaiGida WhatsApp Bot & MCP.'),
        findsOneWidget,
      );
    });

    testWidgets('groups the refused caution and inspection into one row', (
      tester,
    ) async {
      await _open(tester);

      await _paste(tester, '2-Bed Yaba, Lagos: Rent 2.5M, caution 200k');

      expect(find.text('Caution + inspection (₦215,000)'), findsOneWidget);
      expect(find.text('Banned in Lagos'), findsOneWidget);
      expect(find.text('Inspection (₦15,000)'), findsNothing);
      expect(
        find.byKey(const Key('quote.violation.caution_deposit_refused')),
        findsOneWidget,
      );
      expect(
        find.byKey(const Key('quote.violation.inspection_fee_refused')),
        findsNothing,
      );
    });

    testWidgets('a lone refused inspection keeps its own row', (tester) async {
      final repo = FakeQuotesRepository()
        ..audit = const QuoteAudit(
          id: 3,
          verdict: 'flagged',
          violations: [
            QuoteViolation(
              code: 'inspection_fee_refused',
              message: 'Inspection fees are refused.',
              label: 'Refused by platform rule',
              legalStatus: 'platform_rule',
            ),
          ],
          blockedFeesMinor: 1500000,
          lines: [
            QuoteLine(
              key: 'inspection',
              label: 'Inspection',
              display: '₦15,000',
              status: 'refused',
              amountMinor: 1500000,
            ),
          ],
          legalTotalDisplay: '₦1,000,000',
          savingsDisplay: '₦15,000',
        );
      await _open(tester, repo: repo);

      await _paste(tester, 'Kaduna rent 1M, inspection 15k');

      expect(find.text('Inspection (₦15,000)'), findsOneWidget);
      expect(find.text('Saves you ₦15,000 in blocked fees'), findsOneWidget);
    });

    testWidgets('does not call the server until the typing pauses', (
      tester,
    ) async {
      final repo = await _open(tester);

      await tester.enterText(find.byKey(const Key('quote.text')), 'Rent 1M');
      await tester.pump(const Duration(milliseconds: 300));
      await tester.enterText(find.byKey(const Key('quote.text')), 'Rent 1.2M');
      await tester.pump(const Duration(milliseconds: 300));
      expect(repo.checkCalls, isEmpty);

      await tester.pump(const Duration(milliseconds: 500));
      await tester.pumpAndSettle();
      expect(repo.checkCalls, hasLength(1));
    });

    testWidgets('a chosen state is sent and named in the head', (tester) async {
      final repo = await _open(tester);

      await tester.tap(find.byKey(const Key('quote.state.pill.KD')));
      await tester.pumpAndSettle();
      await _paste(tester, '3-bed Barnawa. Agency 10%');

      expect(repo.checkCalls.single['state'], 'KD');
      expect(find.text('Kaduna'), findsWidgets); // the chip and the head pill
    });

    testWidgets('any of the states can be chosen from More states', (
      tester,
    ) async {
      final repo = await _open(tester);

      await tester.tap(find.byKey(const Key('quote.state.more')));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('quote.state.row.KN')));
      await tester.pumpAndSettle();
      await _paste(tester, '3 bed, rent 600k, caution 100k');

      expect(repo.checkCalls.single['state'], 'KN');
    });

    testWidgets('an unclear quote says it could not be read, never clean', (
      tester,
    ) async {
      final repo = FakeQuotesRepository()
        ..audit = const QuoteAudit(
          id: 3,
          verdict: 'unclear',
          violations: [],
          blockedFeesMinor: 0,
          message:
              'We could not read these lines. Check them by hand, or add the rent and each fee on its own line.',
        );
      await _open(tester, repo: repo);

      await _paste(tester, 'abeg how much for the flat');

      expect(find.byKey(const Key('quote.unclear')), findsOneWidget);
      expect(
        find.textContaining('We could not read these lines'),
        findsOneWidget,
      );
      expect(find.byKey(const Key('quote.clean')), findsNothing);
      expect(find.text('No illegal fees found'), findsNothing);
    });

    testWidgets(
      'shows the rent period warning and the read rent line as the server sent them',
      (tester) async {
        final repo = FakeQuotesRepository()
          ..audit = const QuoteAudit(
            id: 4,
            verdict: 'clean',
            violations: [],
            blockedFeesMinor: 0,
            warnings: [
              QuoteWarning(
                code: 'rent_period_assumed',
                message:
                    'No rent period was stated, so the rent is read as a year.',
              ),
            ],
            lines: [
              QuoteLine(
                key: 'rent',
                label: 'Rent (₦80,000 × 12)',
                display: '₦960,000',
                status: 'ok',
              ),
            ],
            rentPeriodAnnualDisplay: '₦960,000',
            rentPeriod: 'monthly',
          );
        await _open(tester, repo: repo);

        await _paste(tester, 'rent 80k per month');

        expect(
          find.text(
            'No rent period was stated, so the rent is read as a year.',
          ),
          findsOneWidget,
        );
        expect(find.text('Rent (₦80,000 × 12)'), findsOneWidget);
        expect(find.text('₦960,000'), findsWidgets);
      },
    );

    testWidgets('a clean quote says so and shows no violation row', (
      tester,
    ) async {
      final repo = FakeQuotesRepository()
        ..audit = const QuoteAudit(
          id: 2,
          verdict: 'clean',
          violations: [],
          blockedFeesMinor: 0,
        );
      await _open(tester, repo: repo);

      await _paste(tester, 'Rent 1M, agency 10%');

      expect(find.byKey(const Key('quote.clean')), findsOneWidget);
      expect(find.text('Over the cap'), findsNothing);
    });

    testWidgets('turns the paste into an invite and opens it', (tester) async {
      final repo = await _open(tester);
      expect(
        tester
            .widget<FilledButton>(find.byKey(const Key('quote.makeHold')))
            .onPressed,
        isNull,
        reason: 'nothing pasted yet',
      );

      await _paste(tester, '3-bed Yaba on Jiji, rent 2.5M');
      await tester.tap(find.byKey(const Key('quote.makeHold')));
      await tester.pumpAndSettle();

      expect(repo.importCalls.single['state'], isNull);
      expect(find.text('INVITE_NEXT'), findsOneWidget);
    });

    testWidgets('shows a failed check without inventing a verdict', (
      tester,
    ) async {
      final repo = FakeQuotesRepository()
        ..checkError = const ApiFailure(
          code: 'NETWORK_ERROR',
          message: 'Could not reach MaiGida.',
        );
      await _open(tester, repo: repo);

      await _paste(tester, 'anything');

      expect(find.byKey(const Key('quote.error')), findsOneWidget);
      expect(find.text('Could not reach MaiGida.'), findsOneWidget);
      expect(find.textContaining('Saves you'), findsNothing);
    });
  });
}
