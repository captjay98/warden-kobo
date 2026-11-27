import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';

import 'member_profile.dart';

/// Screen 23 reads and updates the member's own account through this repository only
/// (design §10 — repository pattern; screens never call Dio directly).
class SettingsRepository {
  SettingsRepository(this._dio);

  final Dio _dio;

  /// `GET /api/v1/me` — the member's own account facts (name, phone, verification).
  Future<MemberProfile> me() => _guard(() async {
    final res = await _dio.get<Map<String, dynamic>>('/me');
    return MemberProfile.fromJson(
      _unwrap(res)['user'] as Map<String, dynamic>? ?? const {},
    );
  });

  /// `PATCH /api/v1/settings` — the profile fields the member owns (display name, optional email).
  Future<MemberProfile> update({required String name, String? email}) =>
      _guard(() async {
        final res = await _dio.patch<Map<String, dynamic>>(
          '/settings',
          data: {
            'name': name,
            if (email != null && email.isNotEmpty) 'email': email,
          },
        );
        return MemberProfile.fromJson(
          _unwrap(res)['user'] as Map<String, dynamic>? ?? const {},
        );
      });

  /// `PATCH /api/v1/settings` with only the switch that changed (a name-only save leaves them alone).
  Future<MemberProfile> updateToggles({bool? renewalReminder, bool? haptics}) =>
      _guard(() async {
        final res = await _dio.patch<Map<String, dynamic>>(
          '/settings',
          data: {'renewal_reminder': ?renewalReminder, 'haptics': ?haptics},
        );
        return MemberProfile.fromJson(
          _unwrap(res)['user'] as Map<String, dynamic>? ?? const {},
        );
      });

  /// `POST /api/v1/auth/logout` — revoke the member's Sanctum token.
  Future<void> logout() => _guard(() async {
    await _dio.post<Map<String, dynamic>>('/auth/logout');
  });

  Future<T> _guard<T>(Future<T> Function() body) async {
    try {
      return await body();
    } on ApiFailure {
      rethrow;
    } on DioException catch (e) {
      final failure = e.error;
      throw failure is ApiFailure
          ? failure
          : const ApiFailure(
              code: 'NETWORK_ERROR',
              message:
                  'Could not reach MaiGida. Check your connection and try again.',
            );
    }
  }

  Map<String, dynamic> _unwrap(Response<Map<String, dynamic>> res) {
    final data = res.data?['data'];
    if (data is Map<String, dynamic>) {
      return data;
    }
    throw DioException(
      requestOptions: res.requestOptions,
      error: const ApiFailure(
        code: 'BAD_ENVELOPE',
        message: 'MaiGida sent an unexpected response. Please try again.',
      ),
    );
  }
}
