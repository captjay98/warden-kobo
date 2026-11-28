import 'package:dio/dio.dart';

/// One named rule break the server sends in `error.fields.violations` (`no_caretaker`, `deed_expired`, ...), with its own words.
final class ApiViolation {
  const ApiViolation({required this.code, required this.message});

  final String code;
  final String message;
}

/// Typed failure & sealed result contract matching MaiGida `/api/v1/*` envelope.
final class ApiFailure implements Exception {
  const ApiFailure({
    required this.code,
    required this.message,
    this.statusCode,
    this.fields = const {},
    this.violations = const [],
  });

  final String code;
  final String message;
  final int? statusCode;
  final Map<String, List<String>> fields;
  final List<ApiViolation> violations;

  /// The server's words for the named violation, or null when it did not send that one.
  String? violationMessage(String code) {
    for (final v in violations) {
      if (v.code == code) {
        return v.message;
      }
    }
    return null;
  }

  @override
  String toString() => 'ApiFailure($code: $message)';
}

sealed class ApiResult<T> {
  const ApiResult();
}

final class ApiSuccess<T> extends ApiResult<T> {
  const ApiSuccess(this.data);
  final T data;
}

final class ApiError<T> extends ApiResult<T> {
  const ApiError(this.failure);
  final ApiFailure failure;
}

/// Run an API call and surface a refusal as the [ApiFailure] the screens catch, with the server's own
/// sentence. Without it a refusal arrives as a `DioException` and every `on ApiFailure` misses it.
Future<T> guardApi<T>(Future<T> Function() body) async {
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
