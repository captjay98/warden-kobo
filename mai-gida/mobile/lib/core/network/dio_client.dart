import 'dart:async';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/config/app_config.dart';
import 'package:maigida_mobile/core/network/error_interceptor.dart';
import 'package:maigida_mobile/core/storage/token_storage.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';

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
  // A refused token (401 on a request that carried one) means the session is over: sign out.
  dio.interceptors.add(
    InterceptorsWrapper(
      onError: (err, handler) {
        final sent = err.requestOptions.headers['Authorization'];
        if (err.response?.statusCode == 401 && sent != null) {
          unawaited(ref.read(authSessionProvider.notifier).expire());
        }
        handler.next(err);
      },
    ),
  );
  dio.interceptors.add(ApiErrorInterceptor());

  return dio;
});
