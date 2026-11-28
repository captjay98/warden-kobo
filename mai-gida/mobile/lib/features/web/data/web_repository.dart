import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';

import 'web_models.dart';

/// Reads for the wide screens: the Today board, the filtered lettings list and the letting detail extras.
/// Reads only. Nothing here pays, locks or releases.
class WebRepository {
  WebRepository(this._dio);

  final Dio _dio;

  Map<String, dynamic> _data(Response<Map<String, dynamic>> res) {
    final d = res.data?['data'];
    return d is Map<String, dynamic> ? d : <String, dynamic>{};
  }

  Future<TodayBoard> today() => _guard(() async {
    return TodayBoard.fromJson(
      _data(await _dio.get<Map<String, dynamic>>('/today')),
    );
  });

  Future<LettingsBoard> board(BoardFilter f) => _guard(() async {
    final res = await _dio.get<Map<String, dynamic>>(
      '/lettings',
      queryParameters: f.toQuery(),
    );
    return LettingsBoard.fromJson(_data(res));
  });

  Future<LettingDetail> detail(String ref) => _guard(() async {
    final res = await _dio.get<Map<String, dynamic>>('/lettings/$ref');
    final json = _data(res);
    // The list has no property name, so the listing is looked up for the title (best effort, like the phone).
    Map<String, dynamic>? listing;
    final id = json['listing_id'];
    if (id is int) {
      try {
        listing = _data(await _dio.get<Map<String, dynamic>>('/listings/$id'));
      } on DioException {
        listing = null;
      }
    }
    return LettingDetail.fromJson(json, title: listing?['title'] as String?);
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
