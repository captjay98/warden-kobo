import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';

import 'inbox_message.dart';

/// Screen 22 reads the member's own simulated SMS inbox through this repository only
/// (design §10 — repository pattern; screens never call Dio directly).
class InboxRepository {
  InboxRepository(this._dio);

  final Dio _dio;

  /// `GET /api/v1/inbox` — opening it also delivers the member's due notices and marks them read.
  Future<InboxPage> fetch({int page = 1}) => _guard(() async {
    final res = await _dio.get<Map<String, dynamic>>(
      '/inbox',
      queryParameters: {'page': '$page'},
    );
    final data = res.data?['data'];
    if (data is Map<String, dynamic>) {
      return InboxPage.fromJson(data);
    }
    return const InboxPage(messages: [], hasMore: false);
  });

  /// `GET /api/v1/inbox/unread` — a count for the tab-bar dot; unlike [fetch] it marks nothing read.
  Future<int> unreadCount() => _guard(() async {
    final res = await _dio.get<Map<String, dynamic>>('/inbox/unread');
    final data = res.data?['data'];
    return data is Map<String, dynamic>
        ? (data['unread'] as num?)?.toInt() ?? 0
        : 0;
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
}
