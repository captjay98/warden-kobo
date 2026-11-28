import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';

import 'live_capture.dart';
import 'media_picker.dart';
import 'media_repository.dart';

final mediaRepositoryProvider = Provider<MediaRepository>(
  (ref) => MediaRepository(ref.watch(dioProvider)),
);

final mediaPickerProvider = Provider<MediaPicker>((ref) => DeviceMediaPicker());

final liveCaptureProvider = Provider<LiveCapture>((ref) => DeviceLiveCapture());
