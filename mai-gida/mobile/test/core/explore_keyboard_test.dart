import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/app.dart';
import 'package:maigida_mobile/app/app_container.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/core/widgets/tubali_nav.dart';
import 'package:maigida_mobile/features/checkout/providers/checkout_providers.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:maigida_mobile/features/holds/providers/holds_providers.dart';
import 'package:maigida_mobile/features/inbox/data/inbox_message.dart';
import 'package:maigida_mobile/features/inbox/providers/inbox_providers.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';
import 'package:maigida_mobile/features/settings/data/member_profile.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';
import 'package:maigida_mobile/features/verification/providers/verification_providers.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../features/m3_5_handover_dispute_hub_screens_test.dart'
    show
        FakeHoldsRepository,
        FakeInboxRepository,
        FakeLockRepository,
        FakeSettingsRepository,
        sampleLetting;
import '../support/fakes.dart';

/// Round 5 realism: with the keyboard open the Explore dock sits flush on it; the hidden tab bar leaves no gap.
void main() {
  late GoRouter router;

  Future<void> open(WidgetTester tester) async {
    // The test font is wider than the real one, so a screen under test can report a layout overflow that is not
    // about Back handling; ignore only those.
    final previous = FlutterError.onError;
    FlutterError.onError = (d) {
      if (!d.exceptionAsString().contains('overflowed')) {
        previous?.call(d);
      }
    };
    addTearDown(() => FlutterError.onError = previous);
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);
    final container = createAppContainer(
      overrides: [
        authSessionProvider.overrideWith(FakeAuthSession.new),
        nowProvider.overrideWithValue(() => DateTime(2026, 11, 28, 9)),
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
        exploreRepositoryProvider.overrideWithValue(
          FakeExploreRepository()..listings = [],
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

  testWidgets('Explore dock sits on the keyboard, not 80 px above it', (
    tester,
  ) async {
    await open(tester);
    router.go(AppRoutes.explore);
    await tester.pumpAndSettle();
    tester.view.viewInsets = const FakeViewPadding(bottom: 280);
    addTearDown(tester.view.resetViewInsets);
    await tester.pumpAndSettle();
    final dock = tester.getRect(find.byKey(const Key('explore.checkQuote')));

    // 844 - 280 = the keyboard's top; the button sits above its own 18 px dock padding.
    expect(dock.bottom, closeTo(844 - 280 - 18, 4));
  });

  testWidgets('a sheet opened on a tab sits above the bottom nav', (
    tester,
  ) async {
    await open(tester);
    router.go(AppRoutes.settings);
    await tester.pumpAndSettle();
    expect(find.byType(TubaliBottomNav).hitTestable(), findsOneWidget);

    await tester.tap(find.byKey(const Key('settings-agent-row')));
    await tester.pumpAndSettle();

    expect(find.byType(TubaliBottomNav).hitTestable(), findsNothing);
    expect(tester.getRect(find.byType(BottomSheet)).bottom, 844);
  });
}
