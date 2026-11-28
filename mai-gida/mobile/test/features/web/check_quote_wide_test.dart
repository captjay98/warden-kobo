import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import 'p2_harness.dart';

QuoteAudit _audit(Map<String, dynamic> extra) => QuoteAudit.fromJson({
  'id': 7,
  'verdict': 'flagged',
  'violations': [
    {
      'code': 'caution_deposit_refused',
      'message': 'Caution deposits are banned in Lagos.',
      'label': 'Banned in Lagos',
      'legal_status': 'law',
    },
  ],
  'blocked_fees_minor': 37500000,
  'lines': [
    {
      'key': 'rent',
      'label': 'Rent',
      'amount_minor': 250000000,
      'display': '₦2,500,000',
      'status': 'ok',
    },
    {
      'key': 'caution',
      'label': 'Caution',
      'amount_minor': 37500000,
      'display': '₦375,000',
      'status': 'refused',
    },
  ],
  'legal_total_display': '₦2,500,000',
  'savings_display': '₦375,000',
  'savings_minor': 37500000,
  ...extra,
});

void main() {
  Future<FakeQuotesRepository> open(
    WidgetTester tester,
    double w,
    QuoteAudit audit, {
    bool dark = false,
  }) async {
    final q = FakeQuotesRepository()..audit = audit;
    await pumpAt(
      tester,
      width: w,
      path: '/check',
      dark: dark,
      extra: [quotesRepositoryProvider.overrideWithValue(q)],
    );
    await tester.enterText(
      find.byKey(const Key('quote.text')),
      'Rent 2.5M, caution 375k',
    );
    await tester.pump(const Duration(milliseconds: 800));
    await settle(tester);
    return q;
  }

  for (final w in [720.0, 1024.0, 1440.0]) {
    for (final dark in [false, true]) {
      testWidgets('${w.toInt()}${dark ? ' dark' : ''}: lines, totals, hold', (
        tester,
      ) async {
        await open(tester, w, _audit({}), dark: dark);
        expect(find.byKey(const Key('quote.line.rent')), findsOneWidget);
        expect(find.byKey(const Key('quote.line.caution')), findsOneWidget);
        expect(find.text('Allowed'), findsOneWidget);
        expect(find.text('Banned in Lagos'), findsOneWidget);
        expect(find.text('₦2,500,000'), findsWidgets);
        expect(find.byKey(const Key('quote.legalTotal')), findsOneWidget);
        expect(find.text('₦375,000'), findsWidgets);
        expect(find.byKey(const Key('quote.makeHold')), findsOneWidget);
      });
    }
  }

  testWidgets('an unclear quote shows the verdict strip and no lines', (
    tester,
  ) async {
    await open(
      tester,
      1440,
      _audit({
        'verdict': 'unclear',
        'violations': <dynamic>[],
        'lines': <dynamic>[],
        'message': 'I could not find a rent amount in that message.',
      }),
    );
    expect(find.byKey(const Key('quote.unclear')), findsOneWidget);
    expect(
      find.text('I could not find a rent amount in that message.'),
      findsOneWidget,
    );
    expect(find.byKey(const Key('quote.line.rent')), findsNothing);
  });

  testWidgets(
    'a reading with no lines shows no totals (the server read nothing)',
    (tester) async {
      await open(
        tester,
        1440,
        _audit({'lines': <dynamic>[], 'legal_total_display': '₦0'}),
      );
      expect(find.byKey(const Key('quote.legalTotal')), findsNothing);
      expect(find.byKey(const Key('quote.blocked')), findsNothing);
    },
  );

  testWidgets('390 keeps the phone screen', (tester) async {
    await pumpAt(tester, width: 390, path: '/check');
    expect(find.byKey(const Key('quote.checkAgain')), findsNothing);
    expect(find.byKey(const Key('quote.text')), findsOneWidget);
  });
}
