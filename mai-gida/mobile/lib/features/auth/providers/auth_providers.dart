import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';
import 'package:maigida_mobile/core/storage/token_storage.dart';
import 'package:maigida_mobile/features/auth/data/auth_models.dart';
import 'package:maigida_mobile/features/auth/data/auth_repository.dart';

/// The auth repository, wired to the shared Dio client (Repository pattern, design §10).
final authRepositoryProvider = Provider<AuthRepository>(
  (ref) => DioAuthRepository(ref.watch(dioProvider)),
);

/// Holds the signed-in member for the lifetime of the app and persists the Sanctum token.
///
/// Screens talk to this controller (which talks to the repository) — never to Dio directly.
class AuthSessionController extends Notifier<AuthUser?> {
  @override
  AuthUser? build() => null;

  Future<AuthUser> register({
    required String name,
    required String phone,
    required String password,
  }) async {
    final session = await ref
        .read(authRepositoryProvider)
        .register(name: name, phone: phone, password: password);
    unawaited(_persist(session.token));
    state = session.user;
    return session.user;
  }

  Future<AuthUser> login({
    required String phone,
    required String password,
  }) async {
    final session = await ref
        .read(authRepositoryProvider)
        .login(phone: phone, password: password);
    unawaited(_persist(session.token));
    state = session.user;
    return session.user;
  }

  Future<AuthUser> verifyOtp({required String code}) async {
    final user = await ref.read(authRepositoryProvider).verifyOtp(code: code);
    state = user;
    return user;
  }

  Future<void> logout() async {
    await ref.read(authRepositoryProvider).logout();
    try {
      await ref.read(tokenStorageProvider).clearToken();
    } catch (_) {
      // Storage is best-effort on the flow screens; a failed clear never blocks sign-out.
    }
    state = null;
  }

  Future<void> _persist(String token) async {
    if (token.isEmpty) {
      return;
    }
    try {
      await ref.read(tokenStorageProvider).writeToken(token);
    } catch (_) {
      // Secure storage may be unavailable (e.g. widget tests); the session still stands for this run.
    }
  }
}

final authSessionProvider = NotifierProvider<AuthSessionController, AuthUser?>(
  AuthSessionController.new,
);
