import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'support/phone_view.dart';
import 'package:maigida_mobile/app/app.dart';
import 'package:maigida_mobile/app/app_container.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/features/inbox/providers/inbox_providers.dart';
import 'package:flutter/widgets.dart';
import 'package:maigida_mobile/features/verification/providers/verification_providers.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';

import 'support/fakes.dart';

void main() {
  testWidgets('MaiGidaApp renders the mock\'s 4-tab Tubali shell', (
    tester,
  ) async {
    phoneView(tester);
    await tester.pumpWidget(
      ProviderScope(
        overrides: [authSessionProvider.overrideWith(FakeAuthSession.new)],
        child: const MaiGidaApp(),
      ),
    );
    await tester.pump(const Duration(milliseconds: 300));

    expect(find.text('Lettings'), findsOneWidget);
    expect(find.text('Inbox'), findsOneWidget);
    expect(find.text('Bank'), findsOneWidget);
    expect(find.text('Settings'), findsOneWidget);
  });

  testWidgets('Explore and Check stay reachable inside the Lettings tab', (
    tester,
  ) async {
    phoneView(tester);
    final container = createAppContainer(
      overrides: [
        authSessionProvider.overrideWith(FakeAuthSession.new),
        // The bank screen fetches the bank list; no network in a widget test.
        verificationRepositoryProvider.overrideWithValue(
          FakeVerificationRepository(),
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
    final router = container.read(appRouterProvider);
    // Explore has no mock screen and keeps the tabs; the mock's screens 04 and 06 have none.
    for (final (path, tabs) in [
      (AppRoutes.explore, true),
      (AppRoutes.checkQuote, false),
      (AppRoutes.bankKyc, false),
    ]) {
      router.go(path);
      await tester.pump(const Duration(milliseconds: 300));
      expect(router.state.uri.path, path);
      expect(find.text('Lettings'), tabs ? findsOneWidget : findsNothing);
    }
  });

  // The dot only goes out once the inbox is opened (that marks notices read), so a screenshot taken
  // after visiting the Inbox correctly shows none.
  testWidgets('Inbox tab dot shows while a notice is unread', (tester) async {
    phoneView(tester);
    final container = ProviderContainer(
      overrides: [
        inboxUnreadProvider.overrideWith((ref) async => 1),
        authSessionProvider.overrideWith(FakeAuthSession.new),
      ],
    );
    addTearDown(container.dispose);
    await tester.pumpWidget(
      UncontrolledProviderScope(
        container: container,
        child: const MaiGidaApp(),
      ),
    );
    await tester.pump(const Duration(milliseconds: 300));
    expect(find.byKey(const Key('inbox-tab-dot')), findsOneWidget);
  });
}
