import 'dart:typed_data';

import 'file_saver.dart';

/// shortcut: no share or path plugin is in the app yet, so a phone build cannot save a file and says
/// so (false). Upgrade with `share_plus` or `open_filex` when the Android build ships.
FileSaver platformFileSaver() => const _UnsupportedFileSaver();

class _UnsupportedFileSaver implements FileSaver {
  const _UnsupportedFileSaver();

  @override
  Future<bool> save({
    required String filename,
    required Uint8List bytes,
    required String mime,
  }) async => false;
}
