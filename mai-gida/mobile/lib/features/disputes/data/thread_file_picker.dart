import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:file_picker/file_picker.dart';
import 'package:image_picker/image_picker.dart';

/// A file chosen for a thread message. [kind] is `photo`, `video` or `document` (a PDF).
class ThreadFile {
  const ThreadFile({required this.name, required this.kind, required this.bytes});

  final String name;
  final String kind;
  final Uint8List bytes;
}

/// Chooses photos and videos for a thread message. Screens depend on this interface only (tests swap it).
/// Photos and videos come from `image_picker`; a PDF comes from `file_picker`.
abstract interface class ThreadFilePicker {
  Future<List<ThreadFile>> pick({required int limit});

  /// One or more PDFs (kind `document`). The size is checked by the caller before upload.
  Future<List<ThreadFile>> pickPdf({required int limit});
}

class DeviceThreadFilePicker implements ThreadFilePicker {
  DeviceThreadFilePicker([ImagePicker? picker]) : _picker = picker ?? ImagePicker();

  final ImagePicker _picker;

  @override
  Future<List<ThreadFile>> pick({required int limit}) async {
    final files = await _picker.pickMultipleMedia(
      limit: limit,
      maxWidth: 1600,
      maxHeight: 1600,
      imageQuality: 80,
    );
    final out = <ThreadFile>[];
    for (final f in files.take(limit)) {
      final lower = f.name.toLowerCase();
      final video = (f.mimeType ?? '').startsWith('video/') ||
          const ['.mp4', '.mov', '.webm', '.m4v'].any(lower.endsWith);
      out.add(
        ThreadFile(
          name: f.name,
          kind: video ? 'video' : 'photo',
          bytes: await f.readAsBytes(),
        ),
      );
    }

    return out;
  }

  @override
  Future<List<ThreadFile>> pickPdf({required int limit}) async {
    final result = await FilePicker.pickFiles(
      type: FileType.custom,
      allowedExtensions: const ['pdf'],
      allowMultiple: limit > 1,
      withData: true,
    );
    if (result == null) {
      return const [];
    }
    return [
      for (final f in result.files.take(limit))
        if (f.bytes != null)
          ThreadFile(name: f.name, kind: 'document', bytes: f.bytes!),
    ];
  }
}

final threadFilePickerProvider = Provider<ThreadFilePicker>(
  (ref) => DeviceThreadFilePicker(),
);

/// Fetches a signed attachment url (no sign-in header; the signature is the authority).
abstract interface class AttachmentFetcher {
  Future<Uint8List> fetch(String url);
}

class DioAttachmentFetcher implements AttachmentFetcher {
  @override
  Future<Uint8List> fetch(String url) async {
    final res = await Dio().get<List<int>>(
      url,
      options: Options(responseType: ResponseType.bytes),
    );

    return Uint8List.fromList(res.data ?? const []);
  }
}

final attachmentFetcherProvider = Provider<AttachmentFetcher>(
  (ref) => DioAttachmentFetcher(),
);
