import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/inbox/data/inbox_message.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';

/// One state in the Explore sidebar, with the flats available there (`GET /states?include=counts`).
class StateCount {
  const StateCount({
    required this.code,
    required this.name,
    required this.count,
  });

  final String code;
  final String name;
  final int count;
}

/// The inbox for the two-pane page: the messages and the server's unread count at the time of the request.
class InboxView {
  const InboxView({required this.page, required this.unreadCount});

  final InboxPage page;
  final int unreadCount;
}

/// The wide screens' reads that no phone screen needs. Reads only; the live check saves nothing.
class Phase2Repository {
  Phase2Repository(this._dio);

  final Dio _dio;

  Map<String, dynamic> _data(Response<Map<String, dynamic>> res) {
    final d = res.data?['data'];
    return d is Map<String, dynamic> ? d : <String, dynamic>{};
  }

  Future<List<StateCount>> stateCounts() => _guard(() async {
    final res = await _dio.get<Map<String, dynamic>>(
      '/states',
      queryParameters: {'include': 'counts'},
    );
    final raw = _data(res)['states'];
    return [
      if (raw is List)
        for (final s in raw)
          if (s is Map<String, dynamic>)
            StateCount(
              code: (s['code'] ?? '').toString(),
              name: (s['name'] ?? '').toString(),
              count: (s['listings_count'] as num?)?.toInt() ?? 0,
            ),
    ];
  });

  /// `GET /inbox?kind=`. Without a kind the server marks everything read; with one it marks only what it returns.
  /// The wide inbox always sends a kind (`all` is not a kind: it is read as no filter and is never sent here).
  Future<InboxView> inbox({required String kind}) => _guard(() async {
    final res = await _dio.get<Map<String, dynamic>>(
      '/inbox',
      queryParameters: {'kind': kind},
    );
    final data = _data(res);
    return InboxView(
      page: InboxPage.fromJson(data),
      unreadCount: (data['unread_count'] as num?)?.toInt() ?? 0,
    );
  });

  /// `GET /inbox` with no kind, to see every kind at once. It marks the shown notices read on the server, which
  /// is what opening the inbox has always done.
  Future<InboxView> inboxAll() => _guard(() async {
    final res = await _dio.get<Map<String, dynamic>>('/inbox');
    final data = _data(res);
    return InboxView(
      page: InboxPage.fromJson(data),
      unreadCount: (data['unread_count'] as num?)?.toInt() ?? 0,
    );
  });

  /// `POST /listings/check`: the server's rule check on a draft. Never saves. Whole naira in kobo, no floats.
  Future<QuoteAudit> checkListing(Map<String, Object> body) => _guard(() async {
    final res = await _dio.post<Map<String, dynamic>>(
      '/listings/check',
      data: body,
    );
    return QuoteAudit.fromJson(_data(res));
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
