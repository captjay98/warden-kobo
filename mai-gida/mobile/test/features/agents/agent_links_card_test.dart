import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/features/agents/data/agents_repository.dart';
import 'package:maigida_mobile/features/agents/presentation/agent_links_card.dart';
import 'package:maigida_mobile/features/agents/providers/agents_providers.dart';
import 'package:maigida_mobile/features/settings/data/member_profile.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';
import 'package:material_ui/material_ui.dart';

class FakeAgentsRepository extends AgentsRepository {
  FakeAgentsRepository() : super(Dio());
  List<LinkedAgent> linked = const [];
  List<AgentInvite> pending = const [];
  String? invitedPhone;
  String? invitedKind;
  int? acceptedId;

  @override
  Future<List<LinkedAgent>> agents() async => linked;
  @override
  Future<List<AgentInvite>> invites() async => pending;
  @override
  Future<void> invite(String phone, {String kind = 'agent'}) async {
    invitedPhone = phone;
    invitedKind = kind;
  }

  @override
  Future<void> accept(int inviteId) async {
    acceptedId = inviteId;
    pending = const [];
  }
}

Widget host(FakeAgentsRepository repo, {List<CarrierLink> links = const []}) =>
    ProviderScope(
      overrides: [
        agentsRepositoryProvider.overrideWithValue(repo),
        meProvider.overrideWith(
          (ref) async => MemberProfile(
            id: 41,
            name: 'Musa Ibrahim',
            phone: '08030000041',
            phoneVerified: true,
            kind: 'member',
            workspaceId: 1,
            carrierLinks: links,
          ),
        ),
      ],
      child: MaterialApp(
        theme: AppTheme.light(),
        home: const Scaffold(
          body: SingleChildScrollView(child: AgentLinksCard()),
        ),
      ),
    );

void main() {
  caretakerListTests();
  testWidgets('a landlord invites their agent by phone', (tester) async {
    final repo = FakeAgentsRepository();
    await tester.pumpWidget(host(repo));
    await tester.pumpAndSettle();

    expect(find.textContaining('No agent linked yet'), findsOneWidget);
    await tester.enterText(
      find.byKey(const Key('agents-phone')),
      '08031234567',
    );
    await tester.tap(find.byKey(const Key('agents-invite')));
    await tester.pumpAndSettle();

    expect(repo.invitedPhone, '08031234567');
    expect(find.textContaining('Invite sent'), findsOneWidget);
  });

  testWidgets(
    'an agent accepts a waiting invite, and a landlord sees their default agent',
    (tester) async {
      final repo = FakeAgentsRepository()
        ..pending = const [AgentInvite(id: 41, fromName: 'Aisha Bello')]
        ..linked = const [
          LinkedAgent(id: 3, name: 'Folake Adeyemi', isDefault: true),
        ];
      await tester.pumpWidget(host(repo));
      await tester.pumpAndSettle();

      expect(
        find.text('Your agents: Folake Adeyemi (default)'),
        findsOneWidget,
      );
      expect(
        find.text('Aisha Bello wants you as their agent.'),
        findsOneWidget,
      );
      await tester.tap(find.byKey(const Key('agents-accept-41')));
      await tester.pumpAndSettle();

      expect(repo.acceptedId, 41);
      expect(find.byKey(const Key('agents-accept-41')), findsNothing);
    },
  );

  testWidgets('a landlord with no agent can invite a caretaker by phone', (
    tester,
  ) async {
    final repo = FakeAgentsRepository();
    await tester.pumpWidget(host(repo));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('agents-caretaker-note')), findsNothing);
    await tester.tap(find.byKey(const Key('agents-role-caretaker')));
    await tester.pumpAndSettle();
    // What a caretaker is, said plainly before the invite goes out.
    final note = tester
        .widget<Text>(find.byKey(const Key('agents-caretaker-note')))
        .data!;
    expect(note, contains('hands over the keys'));
    expect(note, contains('enters the code'));
    expect(note, contains('₦0'));
    expect(note, contains('verified bank account'));

    await tester.enterText(
      find.byKey(const Key('agents-phone')),
      '0803 123 4567',
    );
    await tester.tap(find.byKey(const Key('agents-invite')));
    await tester.pumpAndSettle();

    // The same endpoint as an agent invite.
    expect(repo.invitedPhone, '0803 123 4567');
    expect(repo.invitedKind, 'caretaker');
    expect(find.textContaining('Invite sent'), findsOneWidget);
    expect(find.text('Invite my caretaker'), findsOneWidget);
  });

  testWidgets('N6: the invite names the landlord and the kind it asks for', (
    tester,
  ) async {
    final repo = FakeAgentsRepository()
      ..pending = const [
        AgentInvite(
          id: 12,
          fromName: 'Alhaji Musa',
          landlordName: 'Alhaji Musa',
          kind: 'caretaker',
        ),
        AgentInvite(
          id: 13,
          fromName: 'Aisha Bello',
          landlordName: 'Aisha Bello',
          kind: 'agent',
        ),
      ];
    await tester.pumpWidget(host(repo));
    await tester.pumpAndSettle();

    expect(
      find.text('Alhaji Musa wants you as their caretaker.'),
      findsOneWidget,
    );
    expect(find.text('Aisha Bello wants you as their agent.'), findsOneWidget);
    expect(find.textContaining('their letting agent'), findsNothing);
  });

  testWidgets('N6: own links read "You are linked as {kind} to {landlord}"', (
    tester,
  ) async {
    final repo = FakeAgentsRepository()
      ..linked = const [
        LinkedAgent(id: 3, name: 'Agent Bala', isDefault: true),
      ];
    await tester.pumpWidget(
      host(
        repo,
        links: const [
          CarrierLink(landlordName: 'Alhaji Musa', kind: 'caretaker'),
          CarrierLink(landlordName: 'Landlord Aisha', kind: 'agent'),
        ],
      ),
    );
    await tester.pumpAndSettle();

    expect(
      find.text('You are linked as caretaker to Alhaji Musa'),
      findsOneWidget,
    );
    expect(
      find.text('You are linked as agent to Landlord Aisha'),
      findsOneWidget,
    );
    // The member's own agent (as a landlord) is labelled as theirs, not as a link of the member.
    expect(find.text('Your agents: Agent Bala (default)'), findsOneWidget);
  });
}

void caretakerListTests() {
  testWidgets('caretakers are listed apart from agents', (tester) async {
    final repo = FakeAgentsRepository()
      ..linked = const [
        LinkedAgent(id: 3, name: 'Folake Adeyemi', isDefault: true),
        LinkedAgent(
          id: 4,
          name: 'Bala Musa',
          isDefault: false,
          kind: 'caretaker',
        ),
      ];
    await tester.pumpWidget(host(repo));
    await tester.pumpAndSettle();

    expect(find.text('Your agents: Folake Adeyemi (default)'), findsOneWidget);
    expect(find.text('Your caretakers: Bala Musa'), findsOneWidget);
  });
}
