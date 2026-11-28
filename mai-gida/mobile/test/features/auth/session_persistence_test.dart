import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import '../../support/phone_view.dart';
import 'package:maigida_mobile/app/app.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';
import 'package:maigida_mobile/core/storage/token_storage.dart';
import 'package:maigida_mobile/features/auth/data/auth_models.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';

import '../../support/fakes.dart';

/// Answers every request with one status and records the Authorization header it saw.
class _StatusAdapter implements HttpClientAdapter {
  _StatusAdapter(this.status);
  final int status;
  final List<String?> auth = [];

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    auth.add(options.headers['Authorization'] as String?);
    return ResponseBody.fromString(
      jsonEncode({'message': 'Sign in first.'}),
      status,
      headers: {
        Headers.contentTypeHeader: ['application/json'],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

void main() {
  setUp(() => FlutterSecureStorage.setMockInitialValues({}));

  ProviderContainer containerWith(FakeAuthRepository repo) {
    final c = ProviderContainer(
      overrides: [authRepositoryProvider.overrideWithValue(repo)],
    );
    addTearDown(c.dispose);
    return c;
  }

  test(
    'a sign-in survives a reload: a new app run restores the member',
    () async {
      final first = containerWith(FakeAuthRepository());
      await first
          .read(authSessionProvider.notifier)
          .login(phone: '08034421908', password: 'correct-horse');
      await Future<void>.delayed(Duration.zero);

      // A reload is a fresh container (fresh memory) over the same browser storage.
      final reloaded = containerWith(FakeAuthRepository());
      expect(reloaded.read(authSessionProvider), isNull);
      await reloaded.read(authSessionProvider.notifier).restore();

      expect(reloaded.read(authSessionProvider)?.name, 'Hajiya Amina Sani');
      expect(
        await reloaded.read(tokenStorageProvider).readToken(),
        '1|login-token',
      );
    },
  );

  test('sign-out clears the token, so a reload stays signed out', () async {
    final first = containerWith(FakeAuthRepository());
    final notifier = first.read(authSessionProvider.notifier);
    await notifier.login(phone: '08034421908', password: 'correct-horse');
    await Future<void>.delayed(Duration.zero);
    await notifier.logout();

    expect(first.read(authSessionProvider), isNull);
    final reloaded = containerWith(FakeAuthRepository());
    await reloaded.read(authSessionProvider.notifier).restore();
    expect(reloaded.read(authSessionProvider), isNull);
    expect(await reloaded.read(tokenStorageProvider).readToken(), isNull);
  });

  test('a stored token the server refuses is cleared on start', () async {
    FlutterSecureStorage.setMockInitialValues({
      'maigida_sanctum_token': '1|revoked',
    });
    final repo = _MeRefuses();
    final c = containerWith(repo);
    await c.read(authSessionProvider.notifier).restore();

    expect(c.read(authSessionProvider), isNull);
    expect(await c.read(tokenStorageProvider).readToken(), isNull);
  });

  test(
    'a 401 on a request that carried the token signs the member out',
    () async {
      FlutterSecureStorage.setMockInitialValues({
        'maigida_sanctum_token': '1|expired',
      });
      final c = ProviderContainer(
        overrides: [authSessionProvider.overrideWith(FakeAuthSession.new)],
      );
      addTearDown(c.dispose);
      final adapter = _StatusAdapter(401);
      c.read(dioProvider).httpClientAdapter = adapter;

      await expectLater(
        c.read(dioProvider).get<Object>('/me'),
        throwsA(isA<DioException>()),
      );
      await Future<void>.delayed(Duration.zero);

      expect(adapter.auth.single, 'Bearer 1|expired');
      expect(c.read(authSessionProvider), isNull);
      expect(await c.read(tokenStorageProvider).readToken(), isNull);
    },
  );

  test(
    'a 401 with no token (a wrong password) does not touch the session',
    () async {
      final c = ProviderContainer(
        overrides: [authSessionProvider.overrideWith(FakeAuthSession.new)],
      );
      addTearDown(c.dispose);
      c.read(dioProvider).httpClientAdapter = _StatusAdapter(401);

      await expectLater(
        c.read(dioProvider).post<Object>('/auth/login'),
        throwsA(isA<DioException>()),
      );
      await Future<void>.delayed(Duration.zero);

      expect(c.read(authSessionProvider), isNotNull);
    },
  );

  testWidgets(
    'the router sends a signed-out visitor to sign-in, and keeps public screens',
    (tester) async {
      final c = ProviderContainer();
      addTearDown(c.dispose);
      await tester.pumpWidget(
        UncontrolledProviderScope(container: c, child: const MaiGidaApp()),
      );
      final router = c.read(appRouterProvider);
      await tester.pump(const Duration(milliseconds: 300));
      expect(router.state.uri.path, AppRoutes.signIn);

      for (final path in ['/invite/abc']) {
        router.go(path);
        await tester.pump(const Duration(milliseconds: 300));
        expect(router.state.uri.path, path);
      }
      router.go(AppRoutes.holds);
      await tester.pump(const Duration(milliseconds: 300));
      expect(router.state.uri.path, AppRoutes.signIn);
    },
  );

  testWidgets('signing out from inside the app routes to sign-in', (
    tester,
  ) async {
    phoneView(tester);
    final c = ProviderContainer(
      overrides: [authSessionProvider.overrideWith(FakeAuthSession.new)],
    );
    addTearDown(c.dispose);
    await tester.pumpWidget(
      UncontrolledProviderScope(container: c, child: const MaiGidaApp()),
    );
    final router = c.read(appRouterProvider);
    router.go(AppRoutes.settings);
    await tester.pump(const Duration(milliseconds: 300));
    expect(router.state.uri.path, AppRoutes.settings);

    await c.read(authSessionProvider.notifier).expire();
    await tester.pump(const Duration(milliseconds: 300));

    expect(router.state.uri.path, AppRoutes.signIn);
  });
}

class _MeRefuses extends FakeAuthRepository {
  @override
  Future<AuthUser> me() async => throw const ApiFailure(
    code: 'UNAUTHENTICATED',
    message: 'Sign in first.',
    statusCode: 401,
  );
}
