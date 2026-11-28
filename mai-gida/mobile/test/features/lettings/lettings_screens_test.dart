import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:maigida_mobile/features/lettings/data/letting_models.dart';
import 'package:maigida_mobile/features/lettings/presentation/agent_draft_screen.dart';
import 'package:maigida_mobile/features/lettings/presentation/shareable_invite_screen.dart';
import 'package:maigida_mobile/features/lettings/providers/lettings_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import '../../support/screen_harness.dart';

/// A tall surface so the whole scrollable screen is laid out for assertions.
const Size _tall = Size(600, 3000);

void main() {
  group('07 Agent New Letting', () {
    Future<
      ({
        FakeLettingsRepository letting,
        FakeExploreRepository explore,
        FakeQuotesRepository quotes,
      })
    >
    open(
      WidgetTester tester, {
      FakeLettingsRepository? letting,
      FakeQuotesRepository? quotes,
    }) async {
      final l = letting ?? FakeLettingsRepository();
      final e = FakeExploreRepository();
      final q = quotes ?? (FakeQuotesRepository()..audit = _clean);
      await pumpScreen(
        tester,
        const AgentDraftScreen(),
        overrides: [
          lettingsRepositoryProvider.overrideWithValue(l),
          exploreRepositoryProvider.overrideWithValue(e),
          quotesRepositoryProvider.overrideWithValue(q),
        ],
        size: _tall,
      );

      return (letting: l, explore: e, quotes: q);
    }

    Future<void> fill(WidgetTester tester) async {
      await tester.enterText(
        find.byKey(const Key('agentDraft.rent')),
        '1200000',
      );
      await tester.enterText(
        find.byKey(const Key('agentDraft.landlordPhone')),
        '08039999999',
      );
      await tester.enterText(
        find.byKey(const Key('agentDraft.city')),
        'Kaduna',
      );
      await tester.enterText(
        find.byKey(const Key('agentDraft.street')),
        '12 Barnawa GRA',
      );
      await tester.enterText(
        find.byKey(const Key('agentDraft.tenantPhone')),
        '08031234567',
      );
      await tester.tap(find.byKey(const Key('agentDraft.start')));
      await tester.pumpAndSettle();
      await tester.tap(find.text('OK'));
      await tester.pumpAndSettle();
    }

    testWidgets('shows the fee for the chosen chip and the state rule line', (
      tester,
    ) async {
      await open(tester);

      expect(
        find.text('Kaduna · 10% cap (platform rule, not law)'),
        findsOneWidget,
      );
      await tester.enterText(
        find.byKey(const Key('agentDraft.rent')),
        '1200000',
      );
      await tester.pump();
      expect(find.text('₦120,000'), findsOneWidget);

      await tester.tap(find.byKey(const Key('agentDraft.pct.15')));
      await tester.pump();
      expect(find.text('₦180,000'), findsOneWidget);

      await tester.tap(find.byKey(const Key('agentDraft.state.pill.LA')));
      await tester.pump();
      expect(find.text('Lagos · 10% cap (law)'), findsOneWidget);
    });

    testWidgets('the live strip shows the server verdict for the numbers', (
      tester,
    ) async {
      final r = await open(
        tester,
        quotes: FakeQuotesRepository()..audit = _platform,
      );
      await tester.enterText(
        find.byKey(const Key('agentDraft.rent')),
        '1200000',
      );
      await tester.tap(find.byKey(const Key('agentDraft.pct.15')));
      await tester.pump(const Duration(milliseconds: 700));
      await tester.pumpAndSettle();

      expect(r.quotes.checkCalls.last['text'], contains('agency fee 15%'));
      expect(r.quotes.checkCalls.last['state'], 'KD');
      // A platform rule is brass and says it is not law; a statutory cap says it is illegal.
      expect(
        find.text('Over the Kaduna platform rule (not law)'),
        findsOneWidget,
      );

      await tester.tap(find.byKey(const Key('agentDraft.state.pill.LA')));
      await tester.pump();
      r.quotes.audit = FakeQuotesRepository().audit;
      await tester.pump(const Duration(milliseconds: 700));
      await tester.pumpAndSettle();
      expect(find.text('Illegal under Lagos law'), findsOneWidget);
    });

    testWidgets('publishes the listing then drafts the letting', (
      tester,
    ) async {
      final r = await open(tester);
      await fill(tester);
      await tester.tap(find.byKey(const Key('agentDraft.submit')));
      await tester.pumpAndSettle();

      final call = r.letting.draftCalls.single;
      final listing = call['listing'] as Map;
      expect(listing['rent_minor'], 120000000);
      // The server works the fee out from the percent; the landlord is named by phone.
      expect(listing['agency_fee_bps'], 1000);
      expect(listing['landlord_phone'], '08039999999');
      expect(listing['state'], 'KD');
      // One request: the listing travels inside the draft and nothing is published on its own.
      expect(call['listing_id'], isNull);
      expect(r.explore.publishCalls, isEmpty);
      expect(call['tenant_phone'], '08031234567');
      expect(
        (call['tenancy_end_date'] as String).compareTo(
          call['tenancy_start_date'] as String,
        ),
        greaterThan(0),
      );
      expect(
        find.text('Draft ready — fees pass the state rule pack'),
        findsOneWidget,
      );
    });

    testWidgets('an over-cap fee is refused before anything is published', (
      tester,
    ) async {
      final r = await open(
        tester,
        quotes: FakeQuotesRepository()..audit = _platform,
      );
      await fill(tester);
      await tester.tap(find.byKey(const Key('agentDraft.pct.15')));
      await tester.pump();
      await tester.tap(find.byKey(const Key('agentDraft.submit')));
      await tester.pumpAndSettle();

      expect(r.explore.publishCalls, isEmpty);
      expect(r.letting.draftCalls, isEmpty);
      expect(
        find.text('Over the Kaduna platform rule (not law)'),
        findsOneWidget,
      );
    });

    testWidgets('renders the state rule pack refusal inline', (tester) async {
      final r = await open(
        tester,
        letting: FakeLettingsRepository()
          ..draftError = const ApiFailure(
            code: 'STATE_RULE_VIOLATION',
            message: 'The agency fee exceeds the Lagos State cap of 10%.',
          ),
      );
      await fill(tester);
      await tester.tap(find.byKey(const Key('agentDraft.submit')));
      await tester.pumpAndSettle();

      expect(r.letting.draftCalls, hasLength(1));
      expect(r.explore.publishCalls, isEmpty);
      expect(find.text('Refused by the state rule pack'), findsOneWidget);
      expect(
        find.text('The agency fee exceeds the Lagos State cap of 10%.'),
        findsOneWidget,
      );
    });

    testWidgets(
      'an older server that wants listing_id gets publish then draft',
      (tester) async {
        final r = await open(tester, letting: _OldServerLettings());
        await fill(tester);
        await tester.tap(find.byKey(const Key('agentDraft.submit')));
        await tester.pumpAndSettle();

        expect(r.explore.publishCalls, hasLength(1));
        expect(r.letting.draftCalls, hasLength(2));
        expect(r.letting.draftCalls.last['listing_id'], 99);
        expect(
          find.text('Draft ready — fees pass the state rule pack'),
          findsOneWidget,
        );
      },
    );

    testWidgets('asks for what is missing instead of sending', (tester) async {
      final r = await open(tester);
      await tester.tap(find.byKey(const Key('agentDraft.submit')));
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('agentDraft.error')), findsOneWidget);
      expect(r.letting.draftCalls, isEmpty);
    });
  });

  group('08 Shareable Invite (the guest view)', () {
    const share = InviteShare(
      url: 'https://maigida.app/l/abcdef123456',
      token: 'abcdef123456',
      message: 'Complete a quick MaiGida check so I can lock this flat safely.',
      title: '2-Bed Flat',
      location: 'Barnawa GRA, Kaduna',
      amountDisplay: '₦1,320,000',
    );

    testWidgets('shows the flat, the amount and the claim button', (
      tester,
    ) async {
      await pumpScreen(
        tester,
        const ShareableInviteScreen(token: 'abcdef123456', share: share),
        size: _tall,
      );

      expect(find.text('2-Bed Flat'), findsOneWidget);
      expect(find.text('2-Bed Flat · Barnawa GRA, Kaduna'), findsOneWidget);
      expect(find.text('All-in, year one'), findsOneWidget);
      expect(find.text('₦1,320,000'), findsOneWidget);
      expect(find.text('Protected until you test the keys'), findsOneWidget);
      expect(find.text('Review & claim with your phone'), findsOneWidget);
      expect(find.text('No payment happens on this screen'), findsOneWidget);
    });

    testWidgets(
      'names the verified landlord, the masked meter and the tenants on it',
      (tester) async {
        await pumpScreen(
          tester,
          const ShareableInviteScreen(
            token: 'abcdef123456',
            share: InviteShare(
              url: 'https://maigida.app/l/abcdef123456',
              token: 'abcdef123456',
              message: 'Check it.',
              title: '2-Bed Flat',
              location: 'Barnawa GRA, Kaduna',
              verified: VerifiedBy(
                landlordName: 'Alhaji Musa Bello',
                meterMasked: '••••••••8310',
                otherTenants: 0,
              ),
            ),
          ),
          size: _tall,
        );

        expect(
          find.text('Alhaji Musa Bello verified this house'),
          findsOneWidget,
        );
        expect(find.text('2-Bed Flat · Barnawa GRA, Kaduna'), findsOneWidget);
        expect(
          find.text('Meter ••••••••8310 verified · 0 other tenants'),
          findsOneWidget,
        );
      },
    );

    testWidgets(
      'claim goes to sign up; the inviter can still copy the message',
      (tester) async {
        await pumpScreen(
          tester,
          const ShareableInviteScreen(token: 'abcdef123456', share: share),
          overrides: [authSessionProvider.overrideWith(FakeAuthSession.new)],
          size: _tall,
        );

        await tester.tap(find.byKey(const Key('invite.copyMessage')));
        await tester.pumpAndSettle();
        expect(
          find.text('Invite message copied — paste it in WhatsApp.'),
          findsOneWidget,
        );

        await tester.tap(find.byKey(const Key('invite.claim')));
        await tester.pumpAndSettle();
        expect(find.text('SIGNUP_NEXT'), findsOneWidget);
      },
    );

    testWidgets('a guest sees no copy buttons (the mock has none)', (
      tester,
    ) async {
      await pumpScreen(
        tester,
        const ShareableInviteScreen(token: 'abcdef123456', share: share),
        size: _tall,
      );
      expect(find.byKey(const Key('invite.copyMessage')), findsNothing);
      expect(find.byKey(const Key('invite.copyLink')), findsNothing);
      expect(find.byKey(const Key('invite.claim')), findsOneWidget);
    });

    testWidgets('a pasted listing labels its amount as the rent only', (
      tester,
    ) async {
      await pumpScreen(
        tester,
        const ShareableInviteScreen(
          token: 'abcdef123456',
          share: InviteShare(
            url: 'u',
            token: 't',
            message: 'm',
            title: '3-bed',
            amountDisplay: '₦2,500,000',
            amountLabel: 'Annual rent',
          ),
        ),
        size: _tall,
      );

      expect(find.text('Annual rent'), findsOneWidget);
      expect(find.text('All-in, year one'), findsNothing);
    });

    testWidgets('falls back to a generic title with no shared card', (
      tester,
    ) async {
      await pumpScreen(
        tester,
        const ShareableInviteScreen(token: 'deadbeefcafe'),
        size: _tall,
      );

      expect(find.text('A MaiGida-protected flat'), findsOneWidget);
      expect(find.byKey(const Key('invite.amount')), findsNothing);
    });
  });
}

const _clean = QuoteAudit(
  id: 2,
  verdict: 'clean',
  violations: [],
  blockedFeesMinor: 0,
);

const _platform = QuoteAudit(
  id: 3,
  verdict: 'flagged',
  violations: [
    QuoteViolation(
      code: 'agency_over_cap',
      message: 'Agency fee of 15% exceeds the Kaduna State cap of 10%.',
      label: 'Over 10% platform rule',
      legalStatus: 'platform_rule',
    ),
  ],
  blockedFeesMinor: 18000000,
  ruleLegalStatus: 'platform_rule',
);

/// A server from before fix 8: it wants `listing_id` and says so when it is sent an inline `listing`.
class _OldServerLettings extends FakeLettingsRepository {
  @override
  Future<Letting> draft({
    int? listingId,
    Map<String, dynamic>? listing,
    String? tenantPhone,
    required String tenancyStartDate,
    required String tenancyEndDate,
    int? agentId,
    int? inspectionMinor,
    int? advanceRentMonths,
  }) {
    if (listing != null) {
      draftCalls.add({'listing': listing});
      throw const ApiFailure(
        code: 'VALIDATION_ERROR',
        message: 'The listing id field is required.',
        fields: {
          'listing_id': ['required'],
        },
      );
    }
    return super.draft(
      listingId: listingId,
      tenantPhone: tenantPhone,
      tenancyStartDate: tenancyStartDate,
      tenancyEndDate: tenancyEndDate,
    );
  }
}
