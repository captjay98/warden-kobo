import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/features/auth/data/auth_models.dart';
import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/inbox/data/inbox_message.dart';
import 'package:maigida_mobile/features/inbox/data/inbox_repository.dart';
import 'package:maigida_mobile/features/inbox/providers/inbox_providers.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/features/web/providers/web_providers.dart';
import 'package:maigida_mobile/features/auth/presentation/sign_in_screen.dart';
import 'package:maigida_mobile/features/auth/presentation/sign_up_screen.dart';
import 'package:maigida_mobile/features/auth/presentation/verify_otp_screen.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import '../../support/screen_harness.dart';

void main() {
  group('01 Sign Up', () {
    testWidgets(
      'sends name, phone and password to the repository, then advances to OTP',
      (tester) async {
        final repo = FakeAuthRepository();
        await pumpScreen(
          tester,
          const SignUpScreen(),
          overrides: [authRepositoryProvider.overrideWithValue(repo)],
        );

        expect(find.text('Create your account'), findsOneWidget);
        expect(find.text('Tenant'), findsOneWidget);
        expect(find.text('Landlord'), findsOneWidget);
        expect(find.text('Agent'), findsOneWidget);

        await tester.enterText(
          find.byKey(const Key('signUp.name')),
          'Hajiya Amina Sani',
        );
        await tester.enterText(
          find.byKey(const Key('signUp.phone')),
          '08034421908',
        );
        await tester.enterText(
          find.byKey(const Key('signUp.password')),
          'correct-horse',
        );
        await tester.tap(find.byKey(const Key('signUp.submit')));
        await tester.pumpAndSettle();

        expect(repo.registerCalls.single, {
          'name': 'Hajiya Amina Sani',
          'phone': '08034421908',
          'password': 'correct-horse',
        });
        expect(find.text('OTP_NEXT'), findsOneWidget);
      },
    );

    testWidgets(
      'moves on with the number the server stored, not the typed slip',
      (tester) async {
        final repo = FakeAuthRepository()
          ..user = const AuthUser(
            id: 7,
            name: 'Hajiya Amina Sani',
            phone: '+2348034421908',
            phoneVerified: false,
            kind: 'member',
            workspaceId: 1,
          );
        final router = GoRouter(
          routes: [
            GoRoute(path: '/', builder: (_, _) => const SignUpScreen()),
            GoRoute(
              path: AppRoutes.otp,
              builder: (_, state) => Scaffold(body: Text('OTP:${state.extra}')),
            ),
          ],
        );
        await tester.pumpWidget(
          ProviderScope(
            overrides: [authRepositoryProvider.overrideWithValue(repo)],
            child: MaterialApp.router(
              theme: AppTheme.light(),
              routerConfig: router,
            ),
          ),
        );
        await tester.enterText(
          find.byKey(const Key('signUp.name')),
          'Hajiya Amina Sani',
        );
        await tester.enterText(
          find.byKey(const Key('signUp.phone')),
          '+234 0803 442 1908',
        );
        await tester.enterText(
          find.byKey(const Key('signUp.password')),
          'correct-horse',
        );
        await tester.tap(find.byKey(const Key('signUp.submit')));
        await tester.pumpAndSettle();

        // The server cleans the number; the app sends what was typed and carries the stored one on.
        expect(repo.registerCalls.single['phone'], '+234 0803 442 1908');
        expect(find.text('OTP:+2348034421908'), findsOneWidget);
      },
    );

    testWidgets('surfaces the server refusal message and never advances', (
      tester,
    ) async {
      final repo = FakeAuthRepository()
        ..registerError = const ApiFailure(
          code: 'VALIDATION_ERROR',
          message: 'That phone number is already registered.',
        );
      await pumpScreen(
        tester,
        const SignUpScreen(),
        overrides: [authRepositoryProvider.overrideWithValue(repo)],
      );

      await tester.enterText(
        find.byKey(const Key('signUp.name')),
        'Hajiya Amina Sani',
      );
      await tester.enterText(
        find.byKey(const Key('signUp.phone')),
        '08034421908',
      );
      await tester.enterText(
        find.byKey(const Key('signUp.password')),
        'correct-horse',
      );
      await tester.tap(find.byKey(const Key('signUp.submit')));
      await tester.pumpAndSettle();

      expect(
        find.text('That phone number is already registered.'),
        findsOneWidget,
      );
      expect(find.text('OTP_NEXT'), findsNothing);
    });

    testWidgets('switch link moves to Sign In', (tester) async {
      final repo = FakeAuthRepository();
      await pumpScreen(
        tester,
        const SignUpScreen(),
        overrides: [authRepositoryProvider.overrideWithValue(repo)],
      );

      await tester.tap(find.byKey(const Key('signUp.signInLink')));
      await tester.pumpAndSettle();

      expect(find.text('SIGNIN_NEXT'), findsOneWidget);
    });
  });

  group('02 Sign In', () {
    testWidgets('a new visitor can reach Sign Up from the Sign In screen', (
      tester,
    ) async {
      await pumpScreen(
        tester,
        const SignInScreen(),
        overrides: [
          authRepositoryProvider.overrideWithValue(FakeAuthRepository()),
        ],
      );

      expect(find.text('New here? Create an account'), findsOneWidget);
      await tester.tap(find.byKey(const Key('signIn.signUpLink')));
      await tester.pumpAndSettle();

      expect(find.text('SIGNUP_NEXT'), findsOneWidget);
    });

    testWidgets('no biometric strip while the build cannot do biometrics', (
      tester,
    ) async {
      await pumpScreen(
        tester,
        const SignInScreen(),
        overrides: [
          authRepositoryProvider.overrideWithValue(FakeAuthRepository()),
        ],
      );

      expect(find.textContaining('Biometric'), findsNothing);
      expect(find.textContaining('Not available in this build'), findsNothing);
    });

    testWidgets(
      'signs in with phone + password and lands on My lettings on a phone',
      (tester) async {
        final repo = FakeAuthRepository();
        await pumpScreen(
          tester,
          const SignInScreen(),
          overrides: [authRepositoryProvider.overrideWithValue(repo)],
        );

        expect(find.text('Welcome Back'), findsOneWidget);
        await tester.enterText(
          find.byKey(const Key('signIn.phone')),
          '08034421908',
        );
        await tester.enterText(
          find.byKey(const Key('signIn.password')),
          'correct-horse',
        );
        await tester.tap(find.byKey(const Key('signIn.submit')));
        await tester.pumpAndSettle();

        expect(repo.loginCalls.single, {
          'phone': '08034421908',
          'password': 'correct-horse',
        });
        expect(find.text('HOLDS_NEXT'), findsOneWidget);
      },
    );

    testWidgets('on a wide window sign-in lands on Today', (tester) async {
      await pumpScreen(
        tester,
        const SignInScreen(),
        overrides: [
          authRepositoryProvider.overrideWithValue(FakeAuthRepository()),
          wideScreenProvider.overrideWithValue(ValueNotifier(true)),
        ],
      );
      await tester.enterText(
        find.byKey(const Key('signIn.phone')),
        '08034421908',
      );
      await tester.enterText(
        find.byKey(const Key('signIn.password')),
        'correct-horse',
      );
      await tester.tap(find.byKey(const Key('signIn.submit')));
      await tester.pumpAndSettle();
      expect(find.text('TODAY_NEXT'), findsOneWidget);
    });

    testWidgets('one message covers either sign-in failure', (tester) async {
      final repo = FakeAuthRepository()
        ..loginError = const ApiFailure(
          code: 'VALIDATION_ERROR',
          message: 'Those details did not match an account.',
        );
      await pumpScreen(
        tester,
        const SignInScreen(),
        overrides: [authRepositoryProvider.overrideWithValue(repo)],
      );

      await tester.enterText(
        find.byKey(const Key('signIn.phone')),
        '08034421908',
      );
      await tester.enterText(find.byKey(const Key('signIn.password')), 'wrong');
      await tester.tap(find.byKey(const Key('signIn.submit')));
      await tester.pumpAndSettle();

      expect(
        find.text('Those details did not match an account.'),
        findsOneWidget,
      );
    });
  });

  group('03 SMS OTP', () {
    testWidgets(
      'verifies the six-digit code and lands on My lettings on a phone',
      (tester) async {
        final repo = FakeAuthRepository();
        await pumpScreen(
          tester,
          const VerifyOtpScreen(phone: '08034421908'),
          overrides: [authRepositoryProvider.overrideWithValue(repo)],
        );

        expect(find.text('Enter 6-digit SMS code'), findsOneWidget);
        expect(find.text('Simulated SMS'), findsOneWidget);
        expect(find.byKey(const Key('otp.autofill')), findsNothing);
        expect(find.text('0803 442 1908'), findsOneWidget);

        await tester.enterText(find.byKey(const Key('otp.code')), '583912');
        await tester.tap(find.byKey(const Key('otp.submit')));
        await tester.pumpAndSettle();

        expect(repo.otpCalls.single, '583912');
        expect(find.text('HOLDS_NEXT'), findsOneWidget);
      },
    );

    testWidgets('shows a refusal for a wrong code', (tester) async {
      final repo = FakeAuthRepository()
        ..otpError = const ApiFailure(
          code: 'VALIDATION_ERROR',
          message: 'That code is not correct.',
        );
      await pumpScreen(
        tester,
        const VerifyOtpScreen(phone: '08034421908'),
        overrides: [authRepositoryProvider.overrideWithValue(repo)],
      );

      await tester.enterText(find.byKey(const Key('otp.code')), '000000');
      await tester.tap(find.byKey(const Key('otp.submit')));
      await tester.pumpAndSettle();

      expect(find.text('That code is not correct.'), findsOneWidget);
    });

    testWidgets('shows the simulated SMS code and fills the wells from it', (
      tester,
    ) async {
      final repo = FakeAuthRepository();
      await pumpScreen(
        tester,
        const VerifyOtpScreen(phone: '08034421908'),
        overrides: [
          authRepositoryProvider.overrideWithValue(repo),
          inboxRepositoryProvider.overrideWithValue(_OtpInbox()),
        ],
      );

      expect(find.text('In-app SMS: 583912'), findsOneWidget);
      await tester.tap(find.byKey(const Key('otp.autofill')));
      await tester.pumpAndSettle();
      for (final d in ['5', '8', '3', '9', '1', '2']) {
        expect(find.text(d), findsWidgets);
      }
      await tester.tap(find.byKey(const Key('otp.submit')));
      await tester.pumpAndSettle();
      expect(repo.otpCalls.single, '583912');
    });
  });
}

class _OtpInbox extends InboxRepository {
  _OtpInbox() : super(Dio());

  @override
  Future<InboxPage> fetch({int page = 1}) async => const InboxPage(
    messages: [
      InboxMessage(
        id: 1,
        kind: 'otp',
        body: 'Your verification code is 583912. It works once.',
        deliveredAt: '',
        unread: true,
      ),
    ],
    hasMore: false,
  );
}
