import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';

/// Screen 21 (My Holds) reads the member's own lettings through this repository only
/// (design §10 — repository pattern; screens never call Dio directly).
class HoldsRepository {
  HoldsRepository(this._dio);

  final Dio _dio;

  /// `GET /api/v1/lettings` — every letting the member is a party on, newest first.
  Future<List<LettingView>> mine() => _guard(() async {
    final res = await _dio.get<Map<String, dynamic>>('/lettings');
    final data = res.data?['data'];
    final raw = data is Map<String, dynamic> ? data['lettings'] : null;
    if (raw is! List) {
      return const <LettingView>[];
    }
    // The list carries no property name, so look each flat up (public, best effort, one per letting).
    return Future.wait(
      raw.whereType<Map<String, dynamic>>().map((json) async {
        Map<String, dynamic>? listing;
        final id = json['listing_id'];
        if (id is int) {
          try {
            final res = await _dio.get<Map<String, dynamic>>('/listings/$id');
            final d = res.data?['data'];
            listing = d is Map<String, dynamic> ? d : null;
          } on DioException {
            listing = null; // the ref is the fallback title
          }
        }
        return LettingView.fromJson(json, listing: listing);
      }),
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
              message:
                  'Could not reach MaiGida. Check your connection and try again.',
            );
    }
  }
}
