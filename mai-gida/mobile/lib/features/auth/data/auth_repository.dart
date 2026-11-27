import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/auth/data/auth_models.dart';

/// Repository contract for `/api/v1/auth/*` (MG-R10.1). Screens depend on this interface only;
/// the Dio-backed implementation wraps the shared `dioProvider`, never the screens.
abstract interface class AuthRepository {
  Future<AuthSession> register({
    required String name,
    required String phone,
    required String password,
  });

  Future<AuthSession> login({required String phone, required String password});

  Future<AuthUser> verifyOtp({required String code});

  Future<AuthUser> me();

  Future<void> logout();
}

/// Thin Sanctum wrapper over the package `Accounts` endpoints (register, login, OTP, me, logout).
class DioAuthRepository implements AuthRepository {
  DioAuthRepository(this._dio);

  final Dio _dio;

  @override
  Future<AuthSession> register({
    required String name,
    required String phone,
    required String password,
  }) async {
    final res = await _guard(
      () => _dio.post<Map<String, dynamic>>(
        '/auth/register',
        data: {'name': name, 'phone': phone, 'password': password},
      ),
    );
    return AuthSession.fromJson(_data(res));
  }

  @override
  Future<AuthSession> login({
    required String phone,
    required String password,
  }) async {
    final res = await _guard(
      () => _dio.post<Map<String, dynamic>>(
        '/auth/login',
        data: {'phone': phone, 'password': password},
      ),
    );
    return AuthSession.fromJson(_data(res));
  }

  @override
  Future<AuthUser> verifyOtp({required String code}) async {
    final res = await _guard(
      () => _dio.post<Map<String, dynamic>>(
        '/auth/otp/verify',
        data: {'code': code},
      ),
    );
    final data = _data(res);
    return AuthUser.fromJson((data['user'] as Map).cast<String, dynamic>());
  }

  @override
  Future<AuthUser> me() async {
    final res = await _guard(() => _dio.get<Map<String, dynamic>>('/me'));
    final data = _data(res);
    return AuthUser.fromJson((data['user'] as Map).cast<String, dynamic>());
  }

  @override
  Future<void> logout() async {
    await _guard(() => _dio.post<Map<String, dynamic>>('/auth/logout'));
  }

  Map<String, dynamic> _data(Response<Map<String, dynamic>> res) =>
      (res.data?['data'] as Map).cast<String, dynamic>();

  /// The shared Dio interceptor puts the server's `{error: {message}}` into `DioException.error` as an
  /// [ApiFailure]. Screens catch [ApiFailure], so unwrap it here or every refusal shows the generic line.
  Future<T> _guard<T>(Future<T> Function() body) async {
    try {
      return await body();
    } on DioException catch (e) {
      final failure = e.error;
      throw failure is ApiFailure ? failure : e;
    }
  }
}
