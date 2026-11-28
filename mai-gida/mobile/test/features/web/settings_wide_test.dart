import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/features/agents/providers/agents_providers.dart';
import 'package:maigida_mobile/features/settings/data/member_profile.dart';
import 'package:maigida_mobile/features/settings/data/settings_repository.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../agents/agent_links_card_test.dart' show FakeAgentsRepository;
import 'p2_harness.dart';

class _Settings extends SettingsRepository {
  _Settings() : super(Dio());
  final toggles = <Map<String, bool>>[];

  @override
  Future<MemberProfile> updateToggles({
    bool? renewalReminder,
    bool? haptics,
  }) async {
    toggles.add({'renewal_reminder': ?renewalReminder, 'haptics': ?haptics});
    return _profile;
  }
}

const _profile = MemberProfile(
  id: 41,
  name: 'Musa Danladi',
  phone: '+2348035550147',
  phoneVerified: true,
  kind: 'member',
  workspaceId: 1,
  payoutLabel: 'gtbank ••••4821',
  meterLabel: 'AEDC 33012255770',
  carrierLinks: [
    CarrierLink(landlordName: 'Alh. Sani Dahiru', kind: 'caretaker'),
  ],
);

void main() {
  Future<_Settings> open(
    WidgetTester tester,
    double w, {
    bool dark = false,
  }) async {
    final s = _Settings();
    await pumpAt(
      tester,
      width: w,
      path: '/settings',
      dark: dark,
      height: 1400,
      extra: [
        settingsRepositoryProvider.overrideWithValue(s),
        meProvider.overrideWith((ref) async => _profile),
        agentsRepositoryProvider.overrideWithValue(FakeAgentsRepository()),
      ],
    );
    return s;
  }

  for (final w in [720.0, 1024.0, 1440.0]) {
    for (final dark in [false, true]) {
      testWidgets(
        '${w.toInt()}${dark ? ' dark' : ''}: the sections are there',
        (tester) async {
          await open(tester, w, dark: dark);
          expect(
            find.byKey(const Key('settings-card-account')),
            findsOneWidget,
          );
          expect(find.byKey(const Key('settings-card-payout')), findsOneWidget);
          expect(find.byKey(const Key('settings-appearance')), findsOneWidget);
          expect(
            find.byKey(const Key('settings-card-haptics')),
            findsOneWidget,
          );
          expect(find.byKey(const Key('settings-card-agents')), findsOneWidget);
          expect(find.textContaining('GTBank'), findsWidgets);
          expect(find.text('Alh. Sani Dahiru'), findsOneWidget);
          expect(find.text('Caretaker'), findsWidgets);
          expect(
            find.byKey(const Key('settings-sections')),
            w >= 960 ? findsOneWidget : findsNothing,
          );
        },
      );
    }
  }

  testWidgets('a switch saves through the same repository call', (
    tester,
  ) async {
    final s = await open(tester, 1440);
    await tester.tap(find.byKey(const Key('settings-haptics')));
    await settle(tester);
    expect(s.toggles, [
      {'haptics': false},
    ]);
  });

  testWidgets('390 keeps the phone settings', (tester) async {
    await open(tester, 390);
    expect(find.byKey(const Key('settings-card-account')), findsNothing);
    expect(find.byKey(const Key('settings-sign-out')), findsOneWidget);
  });

  testWidgets('1440: the section list marks where you are', (tester) async {
    await open(tester, 1440);
    final active = find.byKey(const Key('settings-section-active'));
    expect(active, findsOneWidget);
    expect(
      find.descendant(of: active, matching: find.text('Account')),
      findsOneWidget,
    );
    await tester.tap(
      find.descendant(
        of: find.byKey(const Key('settings-sections')),
        matching: find.text('Appearance'),
      ),
    );
    await settle(tester);
    expect(
      find.descendant(
        of: find.byKey(const Key('settings-section-active')),
        matching: find.text('Appearance'),
      ),
      findsOneWidget,
    );
  });
}
