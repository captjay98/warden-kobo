import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/media/media_repository.dart';

/// A Dio that records the multipart body and answers with [reply] (or refuses with 422 + [refusal]).
Dio _dio(List<FormData> sent, {Map<String, dynamic>? reply}) {
  final dio = Dio();
  dio.interceptors.add(
    InterceptorsWrapper(
      onRequest: (o, h) {
        sent.add(o.data as FormData);
        h.resolve(Response(requestOptions: o, statusCode: 201, data: reply));
      },
    ),
  );

  return dio;
}

void main() {
  final bytes = Uint8List.fromList([1, 2, 3]);

  test(
    'uploads the file with its purpose and returns the server key',
    () async {
      final sent = <FormData>[];
      final repo = MediaRepository(
        _dio(
          sent,
          reply: {
            'ok': true,
            'data': {'key': 'media/utility_bill/9/x.jpg', 'kind': 'photo'},
          },
        ),
      );

      final up = await repo.upload(
        purpose: 'utility_bill',
        filename: 'bill.jpg',
        bytes: bytes,
      );

      expect(up.key, 'media/utility_bill/9/x.jpg');
      expect(up.kind, 'photo');
      final fields = {for (final f in sent.single.fields) f.key: f.value};
      expect(fields, {'purpose': 'utility_bill'});
      expect(sent.single.files.single.key, 'file');
      expect(sent.single.files.single.value.filename, 'bill.jpg');
    },
  );

  test('sends capture claims only when given', () async {
    final sent = <FormData>[];
    final repo = MediaRepository(
      _dio(
        sent,
        reply: {
          'ok': true,
          'data': {'key': 'media/live_video/9/x.mp4', 'kind': 'video'},
        },
      ),
    );
    await repo.upload(
      purpose: 'live_video',
      filename: 'walk.mp4',
      bytes: bytes,
      captureSource: 'live_camera',
      lat: 10.5,
      lng: 7.4,
    );

    final fields = {for (final f in sent.single.fields) f.key: f.value};
    expect(fields['capture_source'], 'live_camera');
    expect(fields['lat'], '10.5');
    expect(fields['lng'], '7.4');
  });

  test('an answer without a key is a failure, not an empty key', () async {
    final repo = MediaRepository(_dio([], reply: {'ok': true, 'data': {}}));

    expect(
      repo.upload(purpose: 'dispute_evidence', filename: 'a.jpg', bytes: bytes),
      throwsA(isA<ApiFailure>()),
    );
  });
}
