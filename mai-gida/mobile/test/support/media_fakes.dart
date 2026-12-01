import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/files/file_saver.dart';
import 'package:maigida_mobile/core/media/media_picker.dart';
import 'package:maigida_mobile/core/media/media_repository.dart';

/// Returns [next] once per pick (null = the member cancelled).
class FakeMediaPicker implements MediaPicker {
  FakeMediaPicker([this.next]);

  PickedMedia? next;
  PickedMedia? nextVideo;
  int picks = 0;

  @override
  Future<PickedMedia?> pickPhoto() async {
    picks++;
    return next;
  }

  @override
  Future<PickedMedia?> pickVideo() async {
    picks++;
    return nextVideo;
  }
}

PickedMedia samplePhoto([String name = 'crack.jpg']) =>
    PickedMedia(name: name, bytes: Uint8List.fromList([1, 2, 3]));

PickedMedia sampleVideo([String name = 'keys.mp4']) =>
    PickedMedia(name: name, bytes: Uint8List.fromList([4, 5, 6]));

class UploadCall {
  const UploadCall(
    this.purpose,
    this.filename, [
    this.captureSource,
    this.lat,
    this.lng,
  ]);

  final String purpose;
  final String filename;
  final String? captureSource;
  final double? lat;
  final double? lng;
}

class FakeMediaRepository extends MediaRepository {
  FakeMediaRepository() : super(Dio());

  final List<UploadCall> calls = [];
  ApiFailure? failure;
  bool failOnce = false;

  @override
  Future<UploadedMedia> upload({
    required String purpose,
    required String filename,
    required Uint8List bytes,
    String? captureSource,
    double? lat,
    double? lng,
    void Function(int sent, int total)? onProgress,
  }) async {
    calls.add(UploadCall(purpose, filename, captureSource, lat, lng));
    onProgress?.call(1, 2);
    if (failure != null) {
      final f = failure!;
      if (failOnce) {
        failure = null;
      }
      throw f;
    }

    return UploadedMedia(
      key: 'media/$purpose/1/abc.jpg',
      kind: purpose == 'live_video' ? 'video' : 'photo',
    );
  }
}

class FakeFileSaver implements FileSaver {
  FakeFileSaver({this.supported = true});

  final bool supported;
  final List<String> saved = [];
  Uint8List? lastBytes;
  String? lastMime;

  @override
  Future<bool> save({
    required String filename,
    required Uint8List bytes,
    required String mime,
  }) async {
    if (!supported) {
      return false;
    }
    saved.add(filename);
    lastBytes = bytes;
    lastMime = mime;

    return true;
  }
}
