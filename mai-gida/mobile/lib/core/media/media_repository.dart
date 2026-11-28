import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';

/// What `POST /api/v1/media` returns: the key to attach and what the server sniffed the file to be.
class UploadedMedia {
  const UploadedMedia({required this.key, required this.kind});

  final String key;

  /// `photo`, `video` or `document`.
  final String kind;
}

/// `POST /api/v1/media` (multipart). Screens upload first, then send the returned key in the
/// dispute, bill or live-video call; a key that was not uploaded is refused with 422.
class MediaRepository {
  MediaRepository(this._dio);

  final Dio _dio;

  /// [purpose] is `dispute_evidence`, `utility_bill` or `live_video`. [captureSource], [lat] and [lng]
  /// belong to `live_video` only and must be what the phone really did.
  Future<UploadedMedia> upload({
    required String purpose,
    required String filename,
    required Uint8List bytes,
    String? captureSource,
    double? lat,
    double? lng,
    void Function(int sent, int total)? onProgress,
  }) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/media',
        onSendProgress: onProgress,
        data: FormData.fromMap({
          'purpose': purpose,
          'file': MultipartFile.fromBytes(bytes, filename: filename),
          'capture_source': ?captureSource,
          'lat': ?lat,
          'lng': ?lng,
        }),
      );
      final data = res.data?['data'];
      if (data is Map<String, dynamic> && data['key'] is String) {
        return UploadedMedia(
          key: data['key'] as String,
          kind: (data['kind'] ?? 'photo').toString(),
        );
      }
      throw const ApiFailure(
        code: 'BAD_ENVELOPE',
        message: 'MaiGida sent an unexpected response. Please try again.',
      );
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
