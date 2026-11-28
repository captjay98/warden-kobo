import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/app.dart';
import 'package:maigida_mobile/app/app_container.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/features/checkout/providers/checkout_providers.dart';
import 'package:maigida_mobile/features/holds/providers/holds_providers.dart';
import 'package:maigida_mobile/features/inbox/data/inbox_message.dart';
import 'package:maigida_mobile/features/inbox/providers/inbox_providers.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';
import 'package:maigida_mobile/features/settings/data/member_profile.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';
import 'package:maigida_mobile/features/verification/providers/verification_providers.dart';
import 'package:go_router/go_router.dart';

import '../features/m3_5_handover_dispute_hub_screens_test.dart'
    show
        FakeHoldsRepository,
        FakeInboxRepository,
        FakeLockRepository,
        FakeSettingsRepository,
        sampleLetting;
import '../support/fakes.dart';

/// Android Back inside the app (apk-build.md item 6): Back goes to the previous screen or tab and only leaves the app
/// from the first tab, on a second Back within two seconds.
void main() {
  late int exits;
  late GoRouter router;
  var clock = DateTime(2026, 11, 28, 9);

  Future<void> open(WidgetTester tester) async {
    exits = 0;
    // The test font is wider than the real one, so a screen under test can report a layout overflow that is not
    // about Back handling; ignore only those.
    final previous = FlutterError.onError;
    FlutterError.onError = (d) {
      if (!d.exceptionAsString().contains('overflowed')) {
        previous?.call(d);
      }
    };
    addTearDown(() => FlutterError.onError = previous);
    clock = DateTime(2026, 11, 28, 9);
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);
    tester.binding.defaultBinaryMessenger.setMockMethodCallHandler(
      SystemChannels.platform,
      (call) async {
        if (call.method == 'SystemNavigator.pop') {
          exits++;
        }
        return null;
      },
    );
    addTearDown(
      () => tester.binding.defaultBinaryMessenger.setMockMethodCallHandler(
        SystemChannels.platform,
        null,
      ),
    );
    final container = createAppContainer(
      overrides: [
        authSessionProvider.overrideWith(FakeAuthSession.new),
        nowProvider.overrideWithValue(() => clock),
        holdsRepositoryProvider.overrideWithValue(FakeHoldsRepository([])),
        inboxRepositoryProvider.overrideWithValue(
          FakeInboxRepository(const InboxPage(messages: [], hasMore: false)),
        ),
        settingsRepositoryProvider.overrideWithValue(
          FakeSettingsRepository(
            const MemberProfile(
              id: 2,
              name: 'Amina',
              phone: '+2348031234567',
              phoneVerified: true,
              kind: 'member',
              workspaceId: 1,
            ),
          ),
        ),
        verificationRepositoryProvider.overrideWithValue(
          FakeVerificationRepository(),
        ),
        lockRepositoryProvider.overrideWithValue(
          FakeLockRepository(sampleLetting()),
        ),
      ],
    );
    addTearDown(container.dispose);
    await tester.pumpWidget(
      UncontrolledProviderScope(
        container: container,
        child: const MaiGidaApp(),
      ),
    );
    await tester.pumpAndSettle();
    router = container.read(appRouterProvider);
  }

  String where() => router.state.uri.path;

  testWidgets('Back from another tab returns to the Lettings tab', (
    tester,
  ) async {
    await open(tester);
    for (final tab in [
      AppRoutes.inbox,
      AppRoutes.settings,
      AppRoutes.bankKyc,
    ]) {
      router.go(tab);
      await tester.pumpAndSettle();
      expect(where(), tab);

      await tester.binding.handlePopRoute();
      await tester.pumpAndSettle();

      expect(where(), AppRoutes.holds, reason: 'Back from $tab');
      expect(exits, 0);
    }
  });

  testWidgets('Back from Explore or Check goes to My lettings', (tester) async {
    await open(tester);
    router.go(AppRoutes.explore);
    await tester.pumpAndSettle();
    await tester.binding.handlePopRoute();
    await tester.pumpAndSettle();
    expect(where(), AppRoutes.holds);
    expect(exits, 0);
  });

  testWidgets('Back on a pushed screen goes to the screen before it', (
    tester,
  ) async {
    await open(tester);
    router.go(AppRoutes.settings);
    await tester.pumpAndSettle();
    router.push('/lettings/MG-8F3K/deed');
    await tester.pumpAndSettle();
    expect(where(), '/lettings/MG-8F3K/deed');

    await tester.binding.handlePopRoute();
    await tester.pumpAndSettle();

    expect(where(), AppRoutes.settings);
    expect(exits, 0);
  });

  testWidgets('on the first tab the first Back asks, the second leaves', (
    tester,
  ) async {
    await open(tester);
    expect(where(), AppRoutes.holds);

    await tester.binding.handlePopRoute();
    await tester.pump();
    expect(exits, 0);
    expect(find.text('Press Back again to leave MaiGida'), findsOneWidget);

    await tester.binding.handlePopRoute();
    await tester.pumpAndSettle();
    expect(exits, 1);
  });

  testWidgets('a second Back after the two seconds asks again', (tester) async {
    await open(tester);
    await tester.binding.handlePopRoute();
    clock = clock.add(const Duration(seconds: 3));
    await tester.pump(const Duration(seconds: 3));

    await tester.binding.handlePopRoute();
    await tester.pump();

    expect(exits, 0);
    expect(find.text('Press Back again to leave MaiGida'), findsOneWidget);
    await tester.pump(const Duration(seconds: 5));
  });
}
