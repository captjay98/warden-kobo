import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:maigida_mobile/features/lettings/data/letting_models.dart';
import 'package:maigida_mobile/features/lettings/presentation/agent_draft_screen.dart';
import 'package:maigida_mobile/features/lettings/providers/lettings_providers.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import '../../support/screen_harness.dart';

const _tall = Size(600, 3000);

const _clean = QuoteAudit(
  id: 2,
  verdict: 'clean',
  violations: [],
  blockedFeesMinor: 0,
);

Future<FakeLettingsRepository> _open(
  WidgetTester t, {
  FakeLettingsRepository? letting,
}) async {
  final l = letting ?? FakeLettingsRepository();
  await pumpScreen(
    t,
    const AgentDraftScreen(),
    overrides: [
      lettingsRepositoryProvider.overrideWithValue(l),
      exploreRepositoryProvider.overrideWithValue(FakeExploreRepository()),
      quotesRepositoryProvider.overrideWithValue(
        FakeQuotesRepository()..audit = _clean,
      ),
    ],
    size: _tall,
  );
  return l;
}

Future<void> _fill(WidgetTester t) async {
  for (final (k, v) in const [
    ('agentDraft.rent', '1200000'),
    ('agentDraft.landlordPhone', '08039999999'),
    ('agentDraft.city', 'Kaduna'),
    ('agentDraft.street', '12 Barnawa GRA'),
    ('agentDraft.tenantPhone', '08031234567'),
  ]) {
    await t.enterText(find.byKey(Key(k)), v);
  }
  await t.tap(find.byKey(const Key('agentDraft.start')));
  await t.pumpAndSettle();
  await t.tap(find.text('OK'));
  await t.pumpAndSettle();
}

void main() {
  testWidgets('the start date can be picked up to 1825 days ahead', (t) async {
    await _open(t);
    await t.tap(find.byKey(const Key('agentDraft.start')));
    await t.pumpAndSettle();
    final dialog = t.widget<DatePickerDialog>(find.byType(DatePickerDialog));
    final span = DateUtils.dateOnly(dialog.lastDate)
        .difference(DateUtils.dateOnly(dialog.firstDate))
        .inDays;
    expect(span, 1825);
  });

  testWidgets('a refused start date shows the server message', (t) async {
    const message =
        'The tenancy cannot start after 1 December 2031. Choose a start date on or before then.';
    await _open(
      t,
      letting: FakeLettingsRepository()
        ..draftError = const ApiFailure(
          code: 'VALIDATION_ERROR',
          message: 'The given data was invalid.',
          statusCode: 422,
          fields: {
            'tenancy_start_date': [message],
          },
        ),
    );
    await _fill(t);
    await t.tap(find.byKey(const Key('agentDraft.submit')));
    await t.pumpAndSettle();

    expect(find.text(message), findsOneWidget);
  });

  testWidgets('a long hold gets one estimate line, a short one none', (t) async {
    final l = FakeLettingsRepository()
      ..letting = const Letting(
        ref: 'MG-KD-AB12CD',
        state: 'KD',
        dealState: null,
        listingId: 12,
        rentDisplay: '₦1,200,000',
        agencyFeeDisplay: '₦120,000',
        legalFeeDisplay: '₦120,000',
        cautionDisplay: '₦50,000',
        totalHoldDisplay: '₦1,490,000',
        tenancyStartDate: '2030-01-01',
        tenancyEndDate: '2030-12-31',
        holdMonthsEstimate: 38,
      );
    await _open(t, letting: l);
    await _fill(t);
    await t.tap(find.byKey(const Key('agentDraft.submit')));
    await t.pumpAndSettle();
    expect(find.text('The rent will be held for about 38 months'), findsOneWidget);
  });

  testWidgets('no hold line when the estimate is under a month', (t) async {
    await _open(t);
    await _fill(t);
    await t.tap(find.byKey(const Key('agentDraft.submit')));
    await t.pumpAndSettle();
    expect(find.textContaining('will be held for about'), findsNothing);
  });
}
