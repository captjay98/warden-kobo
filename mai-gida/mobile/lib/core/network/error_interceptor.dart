import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';

/// Maps Dio responses and MaiGida `{ok: false, error: {...}}` envelopes into typed ApiFailure.
class ApiErrorInterceptor extends Interceptor {
  /// The typed failure for a `{ok: false, error: {...}}` body, or null when the body is not that envelope.
  static ApiFailure? failureOf(Object? data, int? statusCode) {
    // A refusal from the framework itself (`{message: ...}`, no envelope) still has a sentence worth showing.
    if (data is Map<String, dynamic> &&
        data['error'] is! Map<String, dynamic> &&
        data['message'] is String &&
        (statusCode ?? 0) >= 400 &&
        (statusCode ?? 0) < 500) {
      return ApiFailure(
        code: 'HTTP_$statusCode',
        message: data['message'] as String,
        statusCode: statusCode,
      );
    }
    if (data is! Map<String, dynamic> ||
        data['error'] is! Map<String, dynamic>) {
      return null;
    }
    final error = data['error'] as Map<String, dynamic>;
    final rawFields = error['fields'];
    final parsedFields = <String, List<String>>{};
    final violations = <ApiViolation>[];
    if (rawFields is Map<String, dynamic>) {
      rawFields.forEach((key, value) {
        if (key == 'violations' && value is List) {
          for (final v in value.whereType<Map>()) {
            violations.add(
              ApiViolation(
                code: (v['code'] ?? '').toString(),
                message: (v['message'] ?? '').toString(),
                detail: v['detail']?.toString(),
              ),
            );
          }
        } else if (value is List) {
          parsedFields[key] = value.map((e) => e.toString()).toList();
        } else if (value is String) {
          // `reason` and `next_step` come as one sentence each.
          parsedFields[key] = [value];
        }
      });
    }
    return ApiFailure(
      code: (error['code'] ?? 'API_ERROR').toString(),
      message: (error['message'] ?? 'Request could not be completed.')
          .toString(),
      statusCode: statusCode,
      fields: parsedFields,
      violations: violations,
    );
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) {
    final failure = failureOf(err.response?.data, err.response?.statusCode);
    if (failure != null) {
      handler.reject(err.copyWith(error: failure));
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
