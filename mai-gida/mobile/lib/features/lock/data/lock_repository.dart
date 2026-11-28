import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';

import 'letting_view.dart';

/// Screens 12, 13 and 15 talk to `/api/v1/lettings/*` only through this repository
/// (design §10 — repository pattern; screens never call Dio directly).
class LockRepository {
  LockRepository(this._dio);

  final Dio _dio;

  /// `GET /api/v1/lettings/{ref}` — the deed terms both the landlord and the tenant read.
  /// The public listing is fetched alongside for the property title (best effort).
  Future<LettingView> show(String ref) => _guard(() async {
    final letting = _unwrap(
      await _dio.get<Map<String, dynamic>>('/lettings/$ref'),
    );

    Map<String, dynamic>? listing;
    final listingId = letting['listing_id'];
    if (listingId is int) {
      try {
        listing = _unwrap(
          await _dio.get<Map<String, dynamic>>('/listings/$listingId'),
        );
      } on DioException {
        listing =
            null; // the title is a nicety; the letting itself is the source of truth.
      }
    }

    return LettingView.fromJson(letting, listing: listing);
  });

  /// `POST /api/v1/lettings/{ref}/landlord-lock` — the landlord signs the canonical deed hash.
  Future<LettingView> approveDeed(String ref) => _guard(() async {
    final res = await _dio.post<Map<String, dynamic>>(
      '/lettings/$ref/landlord-lock',
    );
    return LettingView.fromJson(_unwrap(res));
  });

  /// `POST /api/v1/lettings/{ref}/flat-ready` — the landlord confirms the flat and keys are ready.
  Future<void> markFlatReady(String ref) => _guard(() async {
    await _dio.post<Map<String, dynamic>>('/lettings/$ref/flat-ready');
  });

  /// `POST /api/v1/lettings/{ref}/extend` — the tenant adds 48 hours to the pickup window, once.
  Future<void> extend(String ref) => _guard(() async {
    await _dio.post<Map<String, dynamic>>('/lettings/$ref/extend');
  });

  /// Turn a transport/HTTP failure into the typed [ApiFailure] the screens already render.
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

  Map<String, dynamic> _unwrap(Response<Map<String, dynamic>> res) {
    final data = res.data?['data'];
    if (data is Map<String, dynamic>) {
      return data;
    }
    throw DioException(
      requestOptions: res.requestOptions,
      error: const ApiFailure(
        code: 'BAD_ENVELOPE',
        message: 'MaiGida sent an unexpected response. Please try again.',
      ),
    );
  }
}
