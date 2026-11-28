import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/lettings/providers/lettings_providers.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:maigida_mobile/features/settings/data/member_profile.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import 'p2_harness.dart';

const _clean = QuoteAudit(
  id: 1,
  verdict: 'clean',
  violations: [],
  blockedFeesMinor: 0,
);

MemberProfile _me(List<CarrierLink> links) => MemberProfile(
  id: 5,
  name: 'Bala',
  phone: '08030000003',
  phoneVerified: true,
  kind: 'member',
  workspaceId: 1,
  carrierLinks: links,
);

const _caretaker = CarrierLink(landlordName: 'Alh. Sani', kind: 'caretaker');
const _agent = CarrierLink(landlordName: 'Hj. Amina', kind: 'agent');

void main() {
  Future<FakePhase2> open(
    WidgetTester tester,
    double w,
    List<CarrierLink> links, {
    bool dark = false,
    FakeLettingsRepository? lettings,
  }) async {
    final p = FakePhase2();
    await pumpAt(
      tester,
      width: w,
      height: 2400,
      path: '/lettings/new',
      phase2: p,
      dark: dark,
      extra: [
        meProvider.overrideWith((ref) async => _me(links)),
        lettingsRepositoryProvider.overrideWithValue(
          lettings ?? FakeLettingsRepository(),
        ),
        quotesRepositoryProvider.overrideWithValue(
          FakeQuotesRepository()..audit = _clean,
        ),
      ],
    );
    return p;
  }

  Future<void> rent(WidgetTester tester) async {
    await tester.enterText(find.byKey(const Key('agentDraft.rent')), '1200000');
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 450));
    await tester.pump(const Duration(milliseconds: 50));
  }

  for (final w in [720.0, 1024.0, 1440.0]) {
    for (final dark in [false, true]) {
      testWidgets('${w.toInt()}${dark ? ' dark' : ''}: form and live strip', (
        tester,
      ) async {
        final p = await open(tester, w, [_agent], dark: dark);
        expect(find.byKey(const Key('agentDraft.rent')), findsOneWidget);
        expect(find.byKey(const Key('live-strip')), findsOneWidget);
        await rent(tester);
        expect(p.checks, hasLength(1));
        expect(p.checks.single, {
          'state': 'KD',
          'rent_minor': 120000000,
          'agency_fee_bps': 1000,
          'caution_minor': 0,
        });
      });
    }
  }

  testWidgets('an agent picks the fee percent and the check follows', (
    tester,
  ) async {
    final p = await open(tester, 1440, [_agent]);
    await tester.tap(find.byKey(const Key('agentDraft.pct.15')));
    await rent(tester);
    expect(p.checks.last['agency_fee_bps'], 1500);
  });

  testWidgets('a caretaker sees no fee chips and the check sends 0', (
    tester,
  ) async {
    final p = await open(tester, 1440, [_caretaker]);
    expect(find.byKey(const Key('agentDraft.caretakerNote')), findsOneWidget);
    expect(find.byKey(const Key('agentDraft.pct.10')), findsNothing);
    expect(find.byKey(const Key('agentDraft.pct.15')), findsNothing);
    await rent(tester);
    expect(p.checks.last['agency_fee_bps'], 0);
    expect(find.text('₦0'), findsWidgets);
  });

  testWidgets('both kinds: the landlord chips decide the fee rule', (
    tester,
  ) async {
    final p = await open(tester, 1440, [_agent, _caretaker]);
    expect(
      find.byKey(const Key('agentDraft.landlord.Alh. Sani')),
      findsOneWidget,
    );
    await tester.tap(find.byKey(const Key('agentDraft.landlord.Alh. Sani')));
    await rent(tester);
    expect(p.checks.last['agency_fee_bps'], 0);
    await tester.tap(find.byKey(const Key('agentDraft.landlord.Hj. Amina')));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 700));
    await tester.pump(const Duration(milliseconds: 50));
    expect(p.checks.last['agency_fee_bps'], 1000);
  });

  testWidgets(
    'both kinds: no fee chips and no fee until the landlord is picked',
    (tester) async {
      final p = await open(tester, 1440, [_agent, _caretaker]);
      expect(find.byKey(const Key('agentDraft.pct.10')), findsNothing);
      expect(
        find.byKey(const Key('agentDraft.pickLandlordNote')),
        findsOneWidget,
      );
      await rent(tester);
      expect(p.checks.last['agency_fee_bps'], 0);
      await tester.tap(find.byKey(const Key('agentDraft.landlord.Hj. Amina')));
      await settle(tester);
      expect(find.byKey(const Key('agentDraft.pct.10')), findsOneWidget);
      expect(
        find.byKey(const Key('agentDraft.pickLandlordNote')),
        findsNothing,
      );
    },
  );

  testWidgets('a refusal shows the server sentence and the next step', (
    tester,
  ) async {
    await open(
      tester,
      1440,
      [_caretaker],
      lettings: FakeLettingsRepository()
        ..draftError = const ApiFailure(
          code: 'no_payout_account',
          message: 'A payout account must be saved first.',
        ),
    );
    await tester.enterText(find.byKey(const Key('agentDraft.rent')), '1200000');
    await tester.enterText(
      find.byKey(const Key('agentDraft.landlordPhone')),
      '08039999999',
    );
    await tester.enterText(find.byKey(const Key('agentDraft.city')), 'Kaduna');
    await tester.enterText(find.byKey(const Key('agentDraft.street')), '12 A');
    await tester.enterText(
      find.byKey(const Key('agentDraft.tenantPhone')),
      '08031234567',
    );
    await tester.tap(find.byKey(const Key('agentDraft.start')));
    await tester.pumpAndSettle();
    await tester.tap(find.text('OK'));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('agentDraft.submit')));
    await tester.pumpAndSettle();
    expect(find.text('A payout account must be saved first.'), findsOneWidget);
    expect(find.byKey(const Key('agentDraft.addBank')), findsOneWidget);
    expect(find.textContaining('Please try again'), findsNothing);
  });

  testWidgets('390 goes to the phone screen and shows no strip', (
    tester,
  ) async {
    await open(tester, 390, [_agent]);
    expect(find.byKey(const Key('agentDraft.rent')), findsOneWidget);
    expect(find.byKey(const Key('live-strip')), findsNothing);
  });
}
