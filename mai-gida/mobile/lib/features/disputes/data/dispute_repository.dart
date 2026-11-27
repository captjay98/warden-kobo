import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';

import 'resolve_allocation.dart';

/// One photo/video evidence reference on a dispute (MG-R7.4) — a media type and a storage key.
class DisputeEvidence {
  const DisputeEvidence({required this.type, required this.key});

  final String type; // 'photo' | 'video'
  final String key;

  Map<String, String> toJson() => {'type': type, 'key': key};
}

/// Screens 18 and 19 talk to `/api/v1/lettings/*` dispute endpoints only through this repository
/// (design §10 — repository pattern; screens never call Dio directly).
class DisputeRepository {
  DisputeRepository(this._dio);

  final Dio _dio;

  /// `POST /api/v1/lettings/{ref}/disputes` — the tenant freezes the hold with photo/video evidence.
  Future<void> open(String ref, {required List<DisputeEvidence> evidence}) =>
      _guard(() async {
        await _dio.post<Map<String, dynamic>>(
          '/lettings/$ref/disputes',
          data: {'evidence': evidence.map((e) => e.toJson()).toList()},
        );
      });

  /// `POST /api/v1/lettings/{ref}/resolve` — the human resolver's exact-sum integer-kobo split.
  Future<void> resolve(String ref, ResolveAllocation allocation) =>
      _guard(() async {
        await _dio.post<Map<String, dynamic>>(
          '/lettings/$ref/resolve',
          data: allocation.toJson(),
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
