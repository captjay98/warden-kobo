import 'dart:typed_data';

import 'package:image_picker/image_picker.dart';

/// One photo the poster chose: its file name and its bytes (already shrunk on the device).
class PickedPhoto {
  const PickedPhoto({required this.name, required this.bytes});

  final String name;
  final Uint8List bytes;
}

/// The longest edge of a listing photo before upload.
const int listingPhotoMaxEdge = 1600;

/// JPEG quality used for the on-device shrink (the server re-encodes at 85 and refuses over 1.5 MB).
const int listingPhotoQuality = 80;

/// The server's per-photo limit (`MAIGIDA_PHOTO_MAX_BYTES`, 1.5 MB).
const int listingPhotoMaxBytes = 1572864;

/// Chooses photos for Post a flat. Screens depend on this interface only (tests swap it).
///
/// The shrink (1600 px long edge, JPEG quality 80) is done by the platform inside `image_picker`, so no
/// image library is added. shortcut: it cannot aim at a byte size like 400 KB; a 1600 px photo at quality
/// 80 is usually 250 to 600 KB, and the screen refuses one over the server's 1.5 MB before uploading.
abstract interface class ListingPhotoPicker {
  /// Opens the gallery (or the camera when [camera] is true) for up to [limit] more photos; an empty
  /// list when the member cancels.
  Future<List<PickedPhoto>> pick({required int limit, bool camera = false});
}

/// The `image_picker` implementation (gallery or camera on phones, file chooser on the web).
class DeviceListingPhotoPicker implements ListingPhotoPicker {
  DeviceListingPhotoPicker([ImagePicker? picker])
    : _picker = picker ?? ImagePicker();

  final ImagePicker _picker;

  @override
  Future<List<PickedPhoto>> pick({
    required int limit,
    bool camera = false,
  }) async {
    final files = camera
        ? [
            ?await _picker.pickImage(
              source: ImageSource.camera,
              maxWidth: listingPhotoMaxEdge.toDouble(),
              maxHeight: listingPhotoMaxEdge.toDouble(),
              imageQuality: listingPhotoQuality,
            ),
          ]
        : await _picker.pickMultiImage(
            limit: limit,
            maxWidth: listingPhotoMaxEdge.toDouble(),
            maxHeight: listingPhotoMaxEdge.toDouble(),
            imageQuality: listingPhotoQuality,
          );

    return [
      for (final file in files.take(limit))
        PickedPhoto(name: file.name, bytes: await file.readAsBytes()),
    ];
  }
}
