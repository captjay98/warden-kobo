import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';

import 'virtual_account.dart';

/// Screen 14 issues the letting's dedicated NIP account through this repository only
/// (design §10 — repository pattern; screens never call Dio directly).
class CheckoutRepository {
  CheckoutRepository(this._dio);

  final Dio _dio;

  /// `POST /api/v1/lettings/{ref}/checkout` — issue (or re-read) the dedicated NIP account.
  Future<VirtualAccount> issue(String ref) => _guard(() async {
        final res = await _dio.post<Map<String, dynamic>>('/lettings/$ref/checkout');
        final data = res.data?['data'];
        if (data is Map<String, dynamic>) {
          return VirtualAccount.fromJson(data);
        }
        throw DioException(
          requestOptions: res.requestOptions,
          error: const ApiFailure(
            code: 'BAD_ENVELOPE',
            message: 'MaiGida sent an unexpected response. Please try again.',
          ),
        );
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
              message: 'Could not reach MaiGida. Check your connection and try again.',
            );
    }
  }
}