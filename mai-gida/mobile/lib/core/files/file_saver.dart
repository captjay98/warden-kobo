import 'dart:typed_data';

import 'file_saver_stub.dart'
    if (dart.library.js_interop) 'file_saver_web.dart'
    as impl;

/// Saves bytes as a file the member can open. Returns true only when a save really started.
abstract interface class FileSaver {
  Future<bool> save({
    required String filename,
    required Uint8List bytes,
    required String mime,
  });
}

FileSaver createFileSaver() => impl.platformFileSaver();
