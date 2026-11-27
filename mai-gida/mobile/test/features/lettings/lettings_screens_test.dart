import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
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
  group('10 Agent New Letting', () {
    testWidgets('drafts the letting and shows the green rule strip', (
      tester,
    ) async {
      final repo = FakeLettingsRepository();
      await pumpScreen(
        tester,
        const AgentDraftScreen(),
        overrides: [lettingsRepositoryProvider.overrideWithValue(repo)],
        size: _tall,
      );

      await tester.enterText(
        find.byKey(const Key('agentDraft.listingId')),
        '12',
      );
      await tester.enterText(
        find.byKey(const Key('agentDraft.tenantPhone')),
        '08031234567',
      );
      await tester.enterText(
        find.byKey(const Key('agentDraft.start')),
        '2027-01-01',
      );
      await tester.enterText(
        find.byKey(const Key('agentDraft.end')),
        '2027-12-31',
      );
      await tester.enterText(
        find.byKey(const Key('agentDraft.inspection')),
        '0',
      );
      await tester.tap(find.byKey(const Key('agentDraft.submit')));
      await tester.pumpAndSettle();

      final call = repo.draftCalls.single;
      expect(call['listing_id'], 12);
      expect(call['tenant_phone'], '08031234567');
      expect(call['inspection_minor'], 0);
      expect(
        find.text('Draft ready — fees pass the state rule pack'),
        findsOneWidget,
      );
    });

    testWidgets('renders the state rule pack refusal inline', (tester) async {
      final repo = FakeLettingsRepository()
        ..draftError = const ApiFailure(
          code: 'STATE_RULE_VIOLATION',
          message: 'The agency fee exceeds the Lagos State cap of 10%.',
        );
      await pumpScreen(
        tester,
        const AgentDraftScreen(),
        overrides: [lettingsRepositoryProvider.overrideWithValue(repo)],
        size: _tall,
      );

      await tester.enterText(
        find.byKey(const Key('agentDraft.listingId')),
        '12',
      );
      await tester.enterText(
        find.byKey(const Key('agentDraft.tenantPhone')),
        '08031234567',
      );
      await tester.enterText(
        find.byKey(const Key('agentDraft.start')),
        '2027-01-01',
      );
      await tester.enterText(
        find.byKey(const Key('agentDraft.end')),
        '2027-12-31',
      );
      await tester.tap(find.byKey(const Key('agentDraft.submit')));
      await tester.pumpAndSettle();

      expect(find.text('Refused by the state rule pack'), findsOneWidget);
      expect(
        find.text('The agency fee exceeds the Lagos State cap of 10%.'),
        findsOneWidget,
      );
    });
  });

  group('11 Shareable Invite', () {
    testWidgets('shows the /l/{token} link and copies the WhatsApp message', (
      tester,
    ) async {
      await pumpScreen(
        tester,
        const ShareableInviteScreen(
          token: 'abcdef123456',
          share: InviteShare(
            url: 'https://maigida.app/l/abcdef123456',
            token: 'abcdef123456',
            message:
                'Complete a quick MaiGida check so I can lock this flat safely.',
            title: '2-bed flat, Barnawa GRA',
            amountDisplay: '₦1,490,000',
          ),
        ),
        size: _tall,
      );

      expect(find.text('https://maigida.app/l/abcdef123456'), findsOneWidget);
      expect(
        find.text(
          'No payment happens on this screen — the hold is only placed when the guest pays.',
        ),
        findsOneWidget,
      );

      await tester.tap(find.byKey(const Key('invite.copyMessage')));
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('invite.copied')), findsOneWidget);
      expect(
        find.text('Invite message copied — paste it in WhatsApp.'),
        findsOneWidget,
      );
    });

    testWidgets('falls back to the bare token link with no shared card', (
      tester,
    ) async {
      await pumpScreen(
        tester,
        const ShareableInviteScreen(token: 'deadbeefcafe'),
        size: _tall,
      );

      expect(find.text('/l/deadbeefcafe'), findsOneWidget);
    });
  });
}
