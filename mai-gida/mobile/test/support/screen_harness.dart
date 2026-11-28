import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/locale.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/features/states/states.dart';
import 'fakes.dart';
import 'package:material_ui/material_ui.dart';

/// Pumps one screen under a real `GoRouter` so navigation calls resolve to stub destinations.
///
/// The stub destinations print a marker so a test can assert the screen advanced to the right step
/// without standing up the whole app shell.
Future<void> pumpScreen(
  WidgetTester tester,
  Widget home, {
  List<Object?> overrides = const [],
  String initialLocation = '/start',
  Size? size,
}) async {
  // A tall surface so a scrollable screen's off-screen content is laid out for assertions.
  if (size != null) {
    tester.view.physicalSize = size;
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);
  }

  final router = GoRouter(
    initialLocation: initialLocation,
    routes: [
      GoRoute(path: '/start', builder: (_, _) => home),
      GoRoute(
        path: AppRoutes.signUp,
        builder: (_, _) => const Scaffold(body: Text('SIGNUP_NEXT')),
      ),
      GoRoute(
        path: AppRoutes.signIn,
        builder: (_, _) => const Scaffold(body: Text('SIGNIN_NEXT')),
      ),
      GoRoute(
        path: AppRoutes.otp,
        builder: (_, _) => const Scaffold(body: Text('OTP_NEXT')),
      ),
      GoRoute(
        path: AppRoutes.bankKyc,
        builder: (_, _) => const Scaffold(body: Text('BANK_NEXT')),
      ),
      GoRoute(
        path: AppRoutes.propertyProof,
        builder: (_, _) => const Scaffold(body: Text('PROOF_NEXT')),
      ),
      GoRoute(
        path: AppRoutes.holds,
        builder: (_, _) => const Scaffold(body: Text('HOLDS_NEXT')),
      ),
      GoRoute(
        path: '/today',
        builder: (_, _) => const Scaffold(body: Text('TODAY_NEXT')),
      ),
      GoRoute(
        path: AppRoutes.explore,
        builder: (_, _) => const Scaffold(body: Text('EXPLORE_NEXT')),
      ),
      GoRoute(
        path: AppRoutes.postFlat,
        builder: (_, _) => const Scaffold(body: Text('POST_FLAT_NEXT')),
      ),
      GoRoute(
        path: AppRoutes.flatDetail,
        builder: (_, _) => const Scaffold(body: Text('FLAT_DETAIL_NEXT')),
      ),
      GoRoute(
        path: AppRoutes.newLetting,
        builder: (_, _) => const Scaffold(body: Text('NEW_LETTING_NEXT')),
      ),
      GoRoute(
        path: AppRoutes.guestInvite,
        builder: (_, _) => const Scaffold(body: Text('INVITE_NEXT')),
      ),
    ],
  );

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        // No network in a widget test: the state list is a fixed one.
        statesProvider.overrideWith((_) async => testStates),
        ...overrides,
      ].cast(),
      child: MaterialApp.router(
        theme: AppTheme.light(),
        locale: kAppLocale,
        supportedLocales: const [kAppLocale],
        localizationsDelegates: kAppLocalizationsDelegates,
        routerConfig: router,
      ),
    ),
  );
  await tester.pumpAndSettle();
}
