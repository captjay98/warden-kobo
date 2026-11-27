import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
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
        find.byKey(const Key('agentDraft.title')),
        '2-Bed Flat',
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

      await tester.tap(find.byKey(const Key('agentDraft.state.LA')));
      await tester.pump();
      expect(find.text('Lagos · 10% cap (law)'), findsOneWidget);
    });

    testWidgets('the live strip shows the server verdict for the numbers', (
      tester,
    ) async {
      final r = await open(tester, quotes: FakeQuotesRepository());
      await tester.enterText(
        find.byKey(const Key('agentDraft.rent')),
        '1200000',
      );
      await tester.tap(find.byKey(const Key('agentDraft.pct.15')));
      await tester.pump(const Duration(milliseconds: 700));
      await tester.pumpAndSettle();

      expect(r.quotes.checkCalls.last['text'], contains('agency fee 15%'));
      expect(r.quotes.checkCalls.last['state'], 'KD');
      expect(find.text('Blocked · Kaduna rule pack'), findsOneWidget);
    });

    testWidgets('publishes the listing then drafts the letting', (
      tester,
    ) async {
      final r = await open(tester);
      await fill(tester);
      await tester.tap(find.byKey(const Key('agentDraft.submit')));
      await tester.pumpAndSettle();

      final listing = r.explore.publishCalls.single;
      expect(listing.rentMinor, 120000000);
      expect(listing.agencyFeeMinor, 12000000);
      expect(listing.state, 'KD');
      final call = r.letting.draftCalls.single;
      expect(call['listing_id'], 99);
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
      final r = await open(tester, quotes: FakeQuotesRepository());
      await fill(tester);
      await tester.tap(find.byKey(const Key('agentDraft.pct.15')));
      await tester.pump();
      await tester.tap(find.byKey(const Key('agentDraft.submit')));
      await tester.pumpAndSettle();

      expect(r.explore.publishCalls, isEmpty);
      expect(r.letting.draftCalls, isEmpty);
      expect(find.text('Blocked · Kaduna rule pack'), findsOneWidget);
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

      expect(r.explore.publishCalls, hasLength(1));
      expect(find.text('Refused by the state rule pack'), findsOneWidget);
      expect(
        find.text('The agency fee exceeds the Lagos State cap of 10%.'),
        findsOneWidget,
      );
    });

    testWidgets('asks for what is missing instead of sending', (tester) async {
      final r = await open(tester);
      await tester.tap(find.byKey(const Key('agentDraft.submit')));
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('agentDraft.error')), findsOneWidget);
      expect(r.explore.publishCalls, isEmpty);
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
      'claim goes to sign up; the inviter can still copy the message',
      (tester) async {
        await pumpScreen(
          tester,
          const ShareableInviteScreen(token: 'abcdef123456', share: share),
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
