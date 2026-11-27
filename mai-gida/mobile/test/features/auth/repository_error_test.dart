import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/network/error_interceptor.dart';
import 'package:maigida_mobile/features/auth/data/auth_repository.dart';
import 'package:maigida_mobile/features/verification/data/verification_repository.dart';

/// A Dio whose every call answers 422 with the API's error envelope, through the app's own interceptor.
Dio _refusing() {
  final dio = Dio();
  dio.interceptors
    ..add(
      InterceptorsWrapper(
        onRequest: (o, h) => h.reject(
          DioException(
            requestOptions: o,
            response: Response(
              requestOptions: o,
              statusCode: 422,
              data: <String, dynamic>{
                'ok': false,
                'error': <String, dynamic>{
                  'code': 'VALIDATION_ERROR',
                  'message': 'Refused: name mismatch.',
                },
              },
            ),
          ),
          true,
        ),
      ),
    )
    ..add(ApiErrorInterceptor());
  return dio;
}

void main() {
  test('the auth repository throws the server refusal as an ApiFailure', () {
    expect(
      DioAuthRepository(_refusing()).login(phone: '1', password: 'x'),
      throwsA(
        isA<ApiFailure>().having(
          (f) => f.message,
          'message',
          'Refused: name mismatch.',
        ),
      ),
    );
  });

  test(
    'the verification repository throws the server refusal as an ApiFailure',
    () {
      expect(
        DioVerificationRepository(
          _refusing(),
        ).verifyMeter(disco: 'd', meterNumber: '1'),
        throwsA(isA<ApiFailure>()),
      );
    },
  );
}
