import 'dart:async';
import 'dart:typed_data';

import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/services.dart' show PlatformException;
import 'package:geolocator/geolocator.dart';
import 'package:image_picker/image_picker.dart';

/// The capture source the server accepts for a live video. It is the phone's own claim, never proof.
const liveCameraSource = 'live_camera';

/// The longest recording the member can make, in seconds.
const liveVideoMaxSeconds = 30;

/// A recorded clip and the place the phone reported when the recording ended.
class LiveClip {
  const LiveClip({
    required this.name,
    required this.bytes,
    required this.lat,
    required this.lng,
  });

  final String name;
  final Uint8List bytes;
  final double lat;
  final double lng;
}

enum LiveCaptureProblem {
  /// The member refused the camera (or refused it for good: settings must change).
  cameraDenied,

  /// The member refused the place, or refused it for good.
  locationDenied,

  /// Place is switched off on the phone, or no fix arrived in time.
  locationUnavailable,

  /// This browser or device cannot make a claim of live camera capture.
  unsupported,
}

class LiveCaptureException implements Exception {
  const LiveCaptureException(this.problem);

  final LiveCaptureProblem problem;

  @override
  String toString() => 'LiveCaptureException($problem)';
}

/// Records one short video with the camera. Null when the member cancels.
abstract interface class VideoRecorder {
  Future<PickedClip?> record();
}

class PickedClip {
  const PickedClip({required this.name, required this.bytes});

  final String name;
  final Uint8List bytes;
}

enum PlaceAccess { granted, denied, deniedForever }

/// Reads where the phone is, once. No background location.
abstract interface class LocationReader {
  /// Asks for the place permission when it is not yet decided.
  Future<PlaceAccess> ensureAccess();

  /// Throws [LiveCaptureException] (`locationUnavailable`) when there is no fix.
  Future<({double lat, double lng})> current();

  Future<void> openSettings();
}

/// What screen 05 depends on (tests swap it).
abstract interface class LiveCapture {
  /// False where the claim of a live camera cannot honestly be made (the browser).
  bool get supported;

  /// Place permission, then recording, then the place at the end of the recording. Null when cancelled.
  Future<LiveClip?> capture();

  Future<void> openSettings();
}

class DeviceVideoRecorder implements VideoRecorder {
  DeviceVideoRecorder([ImagePicker? picker])
    : _picker = picker ?? ImagePicker();

  final ImagePicker _picker;

  // shortcut: the 30 s limit is a request to the camera app (Android may ignore it) and nothing
  // measures the clip afterwards; the server has no length check either. Upgrade with `camera`.
  @override
  Future<PickedClip?> record() async {
    try {
      final file = await _picker.pickVideo(
        source: ImageSource.camera,
        maxDuration: const Duration(seconds: liveVideoMaxSeconds),
      );
      if (file == null) {
        return null;
      }

      return PickedClip(name: file.name, bytes: await file.readAsBytes());
    } on PlatformException catch (e) {
      if (e.code == 'camera_access_denied') {
        throw const LiveCaptureException(LiveCaptureProblem.cameraDenied);
      }
      rethrow;
    }
  }
}

class DeviceLocationReader implements LocationReader {
  @override
  Future<PlaceAccess> ensureAccess() async {
    var p = await Geolocator.checkPermission();
    if (p == LocationPermission.denied) {
      p = await Geolocator.requestPermission();
    }

    return switch (p) {
      LocationPermission.deniedForever => PlaceAccess.deniedForever,
      LocationPermission.denied ||
      LocationPermission.unableToDetermine => PlaceAccess.denied,
      _ => PlaceAccess.granted,
    };
  }

  @override
  Future<({double lat, double lng})> current() async {
    try {
      if (!await Geolocator.isLocationServiceEnabled()) {
        throw const LiveCaptureException(
          LiveCaptureProblem.locationUnavailable,
        );
      }
      final p = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 20),
        ),
      );

      return (lat: p.latitude, lng: p.longitude);
    } on TimeoutException {
      throw const LiveCaptureException(LiveCaptureProblem.locationUnavailable);
    } on LocationServiceDisabledException {
      throw const LiveCaptureException(LiveCaptureProblem.locationUnavailable);
    } on PermissionDeniedException {
      throw const LiveCaptureException(LiveCaptureProblem.locationDenied);
    }
  }

  @override
  Future<void> openSettings() async {
    await Geolocator.openAppSettings();
  }
}

class DeviceLiveCapture implements LiveCapture {
  DeviceLiveCapture({
    VideoRecorder? recorder,
    LocationReader? location,
    bool? web,
  }) : _recorder = recorder ?? DeviceVideoRecorder(),
       _location = location ?? DeviceLocationReader(),
       _web = web ?? kIsWeb;

  final VideoRecorder _recorder;
  final LocationReader _location;
  final bool _web;

  // A browser file chooser cannot prove the file came from a live camera, and the server accepts
  // only `live_camera`, so the web build makes no live claim at all.
  @override
  bool get supported => !_web;

  @override
  Future<LiveClip?> capture() async {
    if (!supported) {
      throw const LiveCaptureException(LiveCaptureProblem.unsupported);
    }
    if (await _location.ensureAccess() != PlaceAccess.granted) {
      throw const LiveCaptureException(LiveCaptureProblem.locationDenied);
    }
    final clip = await _recorder.record();
    if (clip == null) {
      return null;
    }
    final place = await _location.current();

    return LiveClip(
      name: clip.name,
      bytes: clip.bytes,
      lat: place.lat,
      lng: place.lng,
    );
  }

  @override
  Future<void> openSettings() => _location.openSettings();
}
