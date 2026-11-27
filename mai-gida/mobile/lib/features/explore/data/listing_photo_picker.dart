import 'dart:typed_data';

import 'package:image_picker/image_picker.dart';

/// One photo the poster chose: its file name (the only thing sent) and its bytes (for the thumbnail).
class PickedPhoto {
  const PickedPhoto({required this.name, required this.bytes});

  final String name;
  final Uint8List bytes;
}

/// Chooses photos for Post a flat. Screens depend on this interface only (tests swap it).
///
/// shortcut: the API has no listing-photo upload yet (`POST /api/v1/media` takes evidence, bills and
/// live video only), so Post a flat sends each photo's file NAME as a reference in `photos_json`
/// and the file itself stays on the phone. Upgrade when a `listing_photo` media purpose exists.
abstract interface class ListingPhotoPicker {
  /// Opens the gallery for up to [limit] more photos; an empty list when the member cancels.
  Future<List<PickedPhoto>> pick({required int limit});
}

/// The `image_picker` implementation (gallery on phones, file chooser on the web).
class DeviceListingPhotoPicker implements ListingPhotoPicker {
  DeviceListingPhotoPicker([ImagePicker? picker])
    : _picker = picker ?? ImagePicker();

  final ImagePicker _picker;

  @override
  Future<List<PickedPhoto>> pick({required int limit}) async {
    final files = await _picker.pickMultiImage(limit: limit, imageQuality: 80);

    return [
      for (final file in files.take(limit))
        PickedPhoto(name: file.name, bytes: await file.readAsBytes()),
    ];
  }
}
