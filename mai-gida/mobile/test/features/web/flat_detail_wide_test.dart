import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/features/lettings/providers/lettings_providers.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import 'p2_harness.dart';

const _flag = QuoteAudit(
  blockedFeesMinor: 0,
  id: 1,
  verdict: 'flagged',
  violations: [
    QuoteViolation(
      code: 'agency_over_cap',
      message: 'Agency fee of 20% exceeds the Kaduna cap of 10%.',
      label: 'Over 10% platform rule',
      legalStatus: 'platform_rule',
      detail: 'Kaduna is a platform rule, not state law.',
    ),
  ],
);

void main() {
  Future<FakeLettingsRepository> open(
    WidgetTester tester,
    double w, {
    bool dark = false,
  }) async {
    final l = FakeLettingsRepository();
    await pumpAt(
      tester,
      width: w,
      path: '/explore/12',
      dark: dark,
      extra: [
        lettingsRepositoryProvider.overrideWithValue(l),
        quotesRepositoryProvider.overrideWithValue(
          FakeQuotesRepository()..audit = _flag,
        ),
      ],
    );
    return l;
  }

  for (final w in [720.0, 1024.0, 1440.0]) {
    for (final dark in [false, true]) {
      testWidgets(
        '${w.toInt()}${dark ? ' dark' : ''}: picture, facts, strip, actions',
        (tester) async {
          await open(tester, w, dark: dark);
          expect(find.byKey(const Key('flatDetail.tile')), findsOneWidget);
          expect(find.byKey(const Key('flatDetail.title')), findsOneWidget);
          expect(find.byKey(const Key('flatDetail.rent')), findsOneWidget);
          expect(find.byKey(const Key('flatDetail.lock')), findsOneWidget);
          expect(
            find.byKey(const Key('flatDetail.checkQuote')),
            findsOneWidget,
          );
          // The server's own sentence and detail, not ours.
          expect(
            find.text('Agency fee of 20% exceeds the Kaduna cap of 10%.'),
            findsOneWidget,
          );
          expect(
            find.text('Kaduna is a platform rule, not state law.'),
            findsOneWidget,
          );
        },
      );
    }
  }

  testWidgets('390 keeps the phone screen', (tester) async {
    await open(tester, 390);
    expect(find.byKey(const Key('flatDetail.tile')), findsNothing);
    expect(find.byKey(const Key('flatDetail.lock')), findsOneWidget);
  });

  testWidgets('the lock button drafts a letting through the repository', (
    tester,
  ) async {
    final l = await open(tester, 1440);
    await tester.tap(find.byKey(const Key('flatDetail.lock')));
    await settle(tester);
    expect(l.draftCalls, hasLength(1));
    expect(find.byKey(const Key('flatDetail.locked')), findsOneWidget);
  });
}
