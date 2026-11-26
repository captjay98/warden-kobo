import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/config/app_config.dart';
import 'package:maigida_mobile/core/network/error_interceptor.dart';
import 'package:maigida_mobile/core/storage/token_storage.dart';

/// Shared Dio HTTP client configured with Sanctum Bearer auth & MaiGida error mapping.
/// Feature repositories inject this provider; screens never call Dio directly.
final dioProvider = Provider<Dio>((ref) {
  final storage = ref.watch(tokenStorageProvider);
  final dio = Dio(
    BaseOptions(
      baseUrl: AppConfig.apiBaseUrl,
      connectTimeout: const Duration(seconds: 20),
      receiveTimeout: const Duration(seconds: 25),
      headers: const {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      },
    ),
  );

  dio.interceptors.add(
    InterceptorsWrapper(
      onRequest: (options, handler) async {
        final token = await storage.readToken();
        if (token != null && token.isNotEmpty) {
          options.headers['Authorization'] = 'Bearer $token';
        }
        handler.next(options);
      },
    ),
  );
  dio.interceptors.add(ApiErrorInterceptor());

  return dio;
});
