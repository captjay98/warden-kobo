import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';

import 'resolve_allocation.dart';
import 'dispute_detail.dart';
import 'dispute_thread.dart';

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

  /// `POST /api/v1/lettings/{ref}/disputes` — the tenant freezes the hold with the reasons ticked
  /// (`DisputeDetail.reasonLabels` keys) and photo/video evidence.
  Future<void> open(
    String ref, {
    required List<DisputeEvidence> evidence,
    List<String> reasons = const [],
  }) => _guard(() async {
    await _dio.post<Map<String, dynamic>>(
      '/lettings/$ref/disputes',
      data: {
        'reasons': reasons,
        'evidence': evidence.map((e) => e.toJson()).toList(),
      },
    );
  });

  /// `GET /api/v1/lettings/{ref}` read for its `dispute` block only (reasons, evidence count and,
  /// for the resolver, the neutral timeline).
  Future<DisputeDetail> detail(String ref) => _guard(() async {
    final response = await _dio.get<Map<String, dynamic>>('/lettings/$ref');
    final data = response.data?['data'];
    final dispute = data is Map<String, dynamic> ? data['dispute'] : null;
    return DisputeDetail.fromJson(
      dispute is Map<String, dynamic> ? dispute : null,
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

  /// `GET /lettings/{ref}/dispute/messages`: the whole thread (oldest first). Signed urls inside last 10 minutes.
  Future<DisputeThread> thread(String ref) => _guard(() async {
    final response = await _dio.get<Map<String, dynamic>>(
      '/lettings/$ref/dispute/messages',
      queryParameters: {'per_page': 100},
    );

    return DisputeThread.fromEnvelope(response.data ?? const {});
  });

  /// `POST /lettings/{ref}/dispute/messages`: one message with up to 5 uploaded `dispute_attachment` keys.
  Future<void> postMessage(
    String ref, {
    required String body,
    List<String> attachmentKeys = const [],
  }) => _guard(() async {
    await _dio.post<Map<String, dynamic>>(
      '/lettings/$ref/dispute/messages',
      data: {'body': body, 'attachments': attachmentKeys},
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
