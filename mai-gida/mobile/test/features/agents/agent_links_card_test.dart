import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/features/agents/data/agents_repository.dart';
import 'package:maigida_mobile/features/agents/presentation/agent_links_card.dart';
import 'package:maigida_mobile/features/agents/providers/agents_providers.dart';
import 'package:material_ui/material_ui.dart';

class FakeAgentsRepository extends AgentsRepository {
  FakeAgentsRepository() : super(Dio());
  List<LinkedAgent> linked = const [];
  List<AgentInvite> pending = const [];
  String? invitedPhone;
  int? acceptedId;

  @override
  Future<List<LinkedAgent>> agents() async => linked;
  @override
  Future<List<AgentInvite>> invites() async => pending;
  @override
  Future<void> invite(String phone) async => invitedPhone = phone;
  @override
  Future<void> accept(int inviteId) async {
    acceptedId = inviteId;
    pending = const [];
  }
}

Widget host(FakeAgentsRepository repo) => ProviderScope(
  overrides: [agentsRepositoryProvider.overrideWithValue(repo)],
  child: MaterialApp(
    theme: AppTheme.light(),
    home: const Scaffold(body: SingleChildScrollView(child: AgentLinksCard())),
  ),
);

void main() {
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

      expect(find.text('Linked: Folake Adeyemi (default)'), findsOneWidget);
      expect(
        find.text('Aisha Bello wants you as their letting agent.'),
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
    expect(find.textContaining('Invite sent'), findsOneWidget);
    expect(find.text('Invite my caretaker'), findsOneWidget);
  });
}
