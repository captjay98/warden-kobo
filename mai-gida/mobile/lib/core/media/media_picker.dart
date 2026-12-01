import 'dart:typed_data';

import 'package:image_picker/image_picker.dart';

/// A file the member chose: its name and bytes (the server sniffs the real type from the bytes).
class PickedMedia {
  const PickedMedia({required this.name, required this.bytes});

  final String name;
  final Uint8List bytes;
}

/// Chooses one photo for an upload. Screens depend on this interface only (tests swap it).
///
/// shortcut: photos only. `image_picker` cannot choose a PDF, so a utility bill must be a photo
/// of the bill. Upgrade with `file_picker` when PDF bills matter.
abstract interface class MediaPicker {
  /// Opens the gallery (file chooser on the web); null when the member cancels.
  Future<PickedMedia?> pickPhoto();

  /// Opens the gallery for one video (file chooser on the web); null when the member cancels. No location is read.
  Future<PickedMedia?> pickVideo();
}

class DeviceMediaPicker implements MediaPicker {
  DeviceMediaPicker([ImagePicker? picker]) : _picker = picker ?? ImagePicker();

  final ImagePicker _picker;

  @override
  Future<PickedMedia?> pickPhoto() async {
    final file = await _picker.pickImage(
      source: ImageSource.gallery,
      imageQuality: 85,
    );
    if (file == null) {
      return null;
    }

    return PickedMedia(name: file.name, bytes: await file.readAsBytes());
  }

  @override
  Future<PickedMedia?> pickVideo() async {
    final file = await _picker.pickVideo(source: ImageSource.gallery);
    if (file == null) {
      return null;
    }

    return PickedMedia(name: file.name, bytes: await file.readAsBytes());
  }
}
