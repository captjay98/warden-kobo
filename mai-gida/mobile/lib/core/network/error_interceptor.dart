import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';

/// Maps Dio responses and MaiGida `{ok: false, error: {...}}` envelopes into typed ApiFailure.
class ApiErrorInterceptor extends Interceptor {
  @override
  void onError(DioException err, ErrorInterceptorHandler handler) {
    final data = err.response?.data;
    if (data is Map<String, dynamic> && data['error'] is Map<String, dynamic>) {
      final error = data['error'] as Map<String, dynamic>;
      final rawFields = error['fields'];
      final parsedFields = <String, List<String>>{};
      if (rawFields is Map<String, dynamic>) {
        rawFields.forEach((key, value) {
          if (value is List) {
            parsedFields[key] = value.map((e) => e.toString()).toList();
          }
        });
      }
      handler.reject(
        err.copyWith(
          error: ApiFailure(
            code: (error['code'] ?? 'API_ERROR').toString(),
            message: (error['message'] ?? 'Request could not be completed.')
                .toString(),
            statusCode: err.response?.statusCode,
            fields: parsedFields,
          ),
        ),
      );
      return;
    }

    handler.reject(
      err.copyWith(
        error: ApiFailure(
          code: 'NETWORK_ERROR',
          message:
              'Could not reach MaiGida. Check your connection and try again.',
          statusCode: err.response?.statusCode,
        ),
      ),
    );
  }
}
