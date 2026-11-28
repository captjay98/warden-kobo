import 'dart:typed_data';

import 'package:maigida_mobile/core/media/live_capture.dart';

/// A scripted [LiveCapture]: returns [clip], returns null when [cancel], or throws [problem].
class FakeLiveCapture implements LiveCapture {
  FakeLiveCapture({this.supported = true});

  @override
  bool supported;

  LiveClip? clip = sampleClip();
  LiveCaptureProblem? problem;
  bool cancel = false;
  int captures = 0;
  int settingsOpened = 0;

  @override
  Future<LiveClip?> capture() async {
    captures++;
    if (problem != null) {
      throw LiveCaptureException(problem!);
    }

    return cancel ? null : clip;
  }

  @override
  Future<void> openSettings() async => settingsOpened++;
}

LiveClip sampleClip() => LiveClip(
  name: 'walk.mp4',
  bytes: Uint8List.fromList([0, 0, 0, 24]),
  lat: 10.5105,
  lng: 7.4165,
);

class FakeVideoRecorder implements VideoRecorder {
  PickedClip? next = PickedClip(name: 'v.mp4', bytes: Uint8List.fromList([1]));
  Object? error;
  int records = 0;

  @override
  Future<PickedClip?> record() async {
    records++;
    if (error != null) {
      throw error!;
    }

    return next;
  }
}

class FakeLocationReader implements LocationReader {
  PlaceAccess access = PlaceAccess.granted;
  LiveCaptureProblem? currentProblem;
  int reads = 0;
  int settings = 0;
  final order = <String>[];

  @override
  Future<PlaceAccess> ensureAccess() async {
    order.add('access');
    return access;
  }

  @override
  Future<({double lat, double lng})> current() async {
    order.add('current');
    reads++;
    if (currentProblem != null) {
      throw LiveCaptureException(currentProblem!);
    }

    return (lat: 10.5, lng: 7.4);
  }

  @override
  Future<void> openSettings() async => settings++;
}
