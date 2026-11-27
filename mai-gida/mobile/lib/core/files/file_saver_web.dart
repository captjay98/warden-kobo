import 'dart:js_interop';
import 'dart:typed_data';

import 'package:web/web.dart' as web;

import 'file_saver.dart';

/// The browser download: a Blob behind a temporary link with the real filename.
FileSaver platformFileSaver() => const _BrowserFileSaver();

class _BrowserFileSaver implements FileSaver {
  const _BrowserFileSaver();

  @override
  Future<bool> save({
    required String filename,
    required Uint8List bytes,
    required String mime,
  }) async {
    final blob = web.Blob([bytes.toJS].toJS, web.BlobPropertyBag(type: mime));
    final url = web.URL.createObjectURL(blob);
    final link = web.HTMLAnchorElement()
      ..href = url
      ..download = filename;
    web.document.body!.append(link);
    link.click();
    link.remove();
    web.URL.revokeObjectURL(url);

    return true;
  }
}
