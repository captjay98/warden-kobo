import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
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
}) async {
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
        path: AppRoutes.explore,
        builder: (_, _) => const Scaffold(body: Text('EXPLORE_NEXT')),
      ),
    ],
  );

  await tester.pumpWidget(
    ProviderScope(
      overrides: overrides.cast(),
      child: MaterialApp.router(
        theme: AppTheme.light(),
        routerConfig: router,
      ),
    ),
  );
  await tester.pumpAndSettle();
}