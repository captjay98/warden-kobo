/// One file on a thread message. [url] is signed for the reader and lasts 10 minutes (never stored).
class ThreadAttachment {
  const ThreadAttachment({
    required this.id,
    required this.kind,
    required this.name,
    required this.sizeBytes,
    required this.url,
  });

  factory ThreadAttachment.fromJson(Map<String, dynamic> json) =>
      ThreadAttachment(
        id: (json['id'] as num?)?.toInt() ?? 0,
        kind: (json['kind'] ?? 'document').toString(),
        name: (json['name'] ?? '').toString(),
        sizeBytes: (json['size_bytes'] as num?)?.toInt() ?? 0,
        url: (json['url'] ?? '').toString(),
      );

  final int id;

  /// `photo`, `video`, or `document` (the thread shows a document as a PDF).
  final String kind;
  final String name;
  final int sizeBytes;
  final String url;

  bool get isPhoto => kind == 'photo';
}

/// One message in the dispute thread. [body] is plain text and is never parsed as HTML or Markdown.
class ThreadMessage {
  const ThreadMessage({
    required this.id,
    required this.authorName,
    required this.authorRole,
    required this.mine,
    required this.body,
    required this.at,
    this.attachments = const [],
  });

  factory ThreadMessage.fromJson(Map<String, dynamic> json) => ThreadMessage(
    id: (json['id'] as num?)?.toInt() ?? 0,
    authorName: (json['author_name'] ?? '').toString(),
    authorRole: (json['author_role'] ?? '').toString(),
    mine: json['mine'] == true,
    body: (json['body'] ?? '').toString(),
    at: DateTime.tryParse((json['at'] ?? '').toString()),
    attachments: [
      for (final a in json['attachments'] is List ? json['attachments'] as List : const [])
        if (a is Map) ThreadAttachment.fromJson(a.cast<String, dynamic>()),
    ],
  );

  final int id;
  final String authorName;
  final String authorRole;
  final bool mine;
  final String body;
  final DateTime? at;
  final List<ThreadAttachment> attachments;

  /// The chip word for the author's role.
  String get roleLabel => switch (authorRole) {
    'tenant' => 'Tenant',
    'landlord' => 'Landlord',
    'agent' => 'Agent',
    'caretaker' => 'Caretaker',
    'resolver' => 'Resolver',
    _ => authorRole,
  };
}

/// `GET /lettings/{ref}/dispute/messages`: oldest first, plus the server's notice for the composer.
class DisputeThread {
  const DisputeThread({
    required this.messages,
    required this.notice,
    required this.hasMore,
  });

  factory DisputeThread.fromEnvelope(Map<String, dynamic> body) {
    final data = body['data'] is Map ? (body['data'] as Map).cast<String, dynamic>() : const <String, dynamic>{};
    final meta = body['meta'] is Map ? (body['meta'] as Map).cast<String, dynamic>() : const <String, dynamic>{};
    final page = data['page'] is Map ? (data['page'] as Map) : const {};

    return DisputeThread(
      messages: [
        for (final m in data['messages'] is List ? data['messages'] as List : const [])
          if (m is Map) ThreadMessage.fromJson(m.cast<String, dynamic>()),
      ],
      notice: (meta['notice'] ?? '').toString(),
      hasMore: page['has_more'] == true,
    );
  }

  final List<ThreadMessage> messages;
  final String notice;
  final bool hasMore;
}

/// Limits the server enforces on a thread attachment, shown before upload.
const int threadMaxBody = 2000;
const int threadPhotoMaxBytes = 8 * 1048576;
const int threadVideoMaxBytes = 20 * 1048576;
const int threadPdfMaxBytes = 5 * 1048576;
const int threadMaxPerMessage = 5;

/// A refusal in plain words when [bytes] of [kind] is over the server limit, else null.
String? threadAttachmentRefusal(String name, String kind, int bytes) {
  final (limit, word) = switch (kind) {
    'video' => (threadVideoMaxBytes, 'A video'),
    'document' => (threadPdfMaxBytes, 'A PDF'),
    _ => (threadPhotoMaxBytes, 'A photo'),
  };
  if (bytes <= limit) {
    return null;
  }

  return '$name is ${((bytes / 1048576 * 10).ceil() / 10).toStringAsFixed(1)} MB. $word can be at most ${limit ~/ 1048576} MB.';
}
