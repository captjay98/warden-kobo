import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/files/file_saver_provider.dart';
import 'package:maigida_mobile/core/media/media_providers.dart';
import 'package:maigida_mobile/features/disputes/data/dispute_thread.dart';
import 'package:maigida_mobile/features/disputes/data/thread_file_picker.dart';
import 'package:maigida_mobile/features/disputes/providers/dispute_providers.dart';
import 'package:material_ui/material_ui.dart';

/// The dispute thread for one letting: messages oldest first with role chips, a composer with files,
/// the server notice above it, and a 20 second refresh while open. Used as a phone screen body and as
/// the resolver console's right pane. Text is rendered as plain text, never HTML, and links are not tapped.
class DisputeThreadView extends ConsumerStatefulWidget {
  const DisputeThreadView({
    super.key,
    required this.lettingRef,
    this.readOnly = false,
    this.refresh = const Duration(seconds: 20),
  });

  final String lettingRef;

  /// True once the dispute has ended: the thread can be read, not written.
  final bool readOnly;
  final Duration refresh;

  @override
  ConsumerState<DisputeThreadView> createState() => _DisputeThreadViewState();
}

class _DisputeThreadViewState extends ConsumerState<DisputeThreadView> {
  final _text = TextEditingController();
  final List<ThreadFile> _files = [];
  final Map<int, String> _keys = {};
  DisputeThread? _thread;
  String? _loadError;
  String? _sendError;
  bool _sending = false;
  bool _ended = false;
  double _progress = 0;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _load();
    _timer = Timer.periodic(widget.refresh, (_) => _load());
  }

  @override
  void dispose() {
    _timer?.cancel();
    _text.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    try {
      final t = await ref.read(disputeRepositoryProvider).thread(widget.lettingRef);
      if (mounted) {
        setState(() {
          _thread = t;
          _loadError = null;
        });
      }
    } on ApiFailure catch (e) {
      if (mounted) {
        setState(() => _loadError = e.message);
      }
    } catch (_) {
      if (mounted) {
        setState(() => _loadError = 'We could not load the messages. Please try again.');
      }
    }
  }

  Future<void> _pick({bool pdf = false}) async {
    final room = threadMaxPerMessage - _files.length;
    if (room <= 0) {
      setState(() => _sendError = 'A message can carry $threadMaxPerMessage files.');
      return;
    }
    final picker = ref.read(threadFilePickerProvider);
    final picked = pdf ? await picker.pickPdf(limit: room) : await picker.pick(limit: room);
    String? refusal;
    final ok = <ThreadFile>[];
    for (final f in picked) {
      final r = threadAttachmentRefusal(f.name, f.kind, f.bytes.length);
      if (r == null) {
        ok.add(f);
      } else {
        refusal = r;
      }
    }
    if (mounted) {
      setState(() {
        _files.addAll(ok);
        _sendError = refusal;
      });
    }
  }

  Future<void> _send() async {
    final body = _text.text.trim();
    if (body.isEmpty && _files.isEmpty) {
      return;
    }
    setState(() {
      _sending = true;
      _sendError = null;
    });
    try {
      final media = ref.read(mediaRepositoryProvider);
      for (var i = 0; i < _files.length; i++) {
        if (_keys.containsKey(i)) {
          continue;
        }
        _progress = 0;
        final up = await media.upload(
          purpose: 'dispute_attachment',
          filename: _files[i].name,
          bytes: _files[i].bytes,
          onProgress: (s, t) {
            if (mounted && t > 0) {
              setState(() => _progress = s / t);
            }
          },
        );
        _keys[i] = up.key;
      }
      await ref.read(disputeRepositoryProvider).postMessage(
        widget.lettingRef,
        body: body,
        attachmentKeys: [for (var i = 0; i < _files.length; i++) _keys[i]!],
      );
      if (mounted) {
        setState(() {
          _text.clear();
          _files.clear();
          _keys.clear();
        });
      }
      await _load();
    } on ApiFailure catch (e) {
      if (!mounted) {
        return;
      }
      final notDisputed = e.fields['reason']?.contains('not_disputed') ?? false;
      setState(() {
        if (notDisputed) {
          _ended = true;
        }
        _sendError = e.statusCode == 429
            ? 'You are sending too fast. Slow down; your message is kept.'
            : _words(e);
      });
    } catch (_) {
      if (mounted) {
        setState(() => _sendError = 'The message did not send. Try again; your text and files are kept.');
      }
    } finally {
      if (mounted) {
        setState(() => _sending = false);
      }
    }
  }

  static String _words(ApiFailure e) {
    for (final m in e.fields.values) {
      if (m.isNotEmpty && m.first.contains(' ')) {
        return m.first;
      }
    }

    return e.sentence;
  }

  Future<void> _open(ThreadAttachment a) async {
    if (a.isPhoto) {
      await showDialog<void>(
        context: context,
        builder: (_) => Dialog(
          child: InteractiveViewer(
            child: Image.network(
              a.url,
              errorBuilder: (_, _, _) => const Padding(
                padding: EdgeInsets.all(24),
                child: Text('This photo link has expired. Close it and open the thread again.'),
              ),
            ),
          ),
        ),
      );
      return;
    }
    try {
      final bytes = await ref.read(attachmentFetcherProvider).fetch(a.url);
      final saved = await ref.read(fileSaverProvider).save(
        filename: a.name.isEmpty ? 'attachment' : a.name,
        bytes: bytes,
        mime: a.kind == 'video' ? 'video/mp4' : 'application/pdf',
      );
      if (!saved && mounted) {
        setState(() => _sendError = 'This device cannot save files from here. Open the thread on the web to download it.');
      }
    } catch (_) {
      if (mounted) {
        setState(() => _sendError = 'The file did not open. The link may have expired; reload the thread.');
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = context.tubali;
    final thread = _thread;
    final readOnly = widget.readOnly || _ended;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Expanded(
          child: thread == null
              ? Center(
                  child: _loadError == null
                      ? const CircularProgressIndicator()
                      : Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(_loadError!, key: const Key('thread.error'), style: TextStyle(color: t.stopInk)),
                            TextButton(
                              key: const Key('thread.retry'),
                              onPressed: _load,
                              child: const Text('Try again'),
                            ),
                          ],
                        ),
                )
              : thread.messages.isEmpty
              ? Center(
                  child: Text(
                    'No messages yet.',
                    key: const Key('thread.empty'),
                    style: TextStyle(color: t.muted),
                  ),
                )
              : ListView.separated(
                  key: const Key('thread.list'),
                  padding: const EdgeInsets.all(12),
                  itemCount: thread.messages.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 10),
                  itemBuilder: (_, i) => _Bubble(
                    message: thread.messages[i],
                    onOpen: _open,
                  ),
                ),
        ),
        if (thread != null && thread.notice.isNotEmpty)
          Container(
            key: const Key('thread.notice'),
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            color: t.brassSoft,
            child: Text(
              thread.notice,
              style: TextStyle(fontSize: 12.5, height: 1.4, color: t.brassInk),
            ),
          ),
        if (readOnly)
          Padding(
            padding: const EdgeInsets.all(12),
            child: Text(
              'This dispute has ended, so the thread is read only.',
              key: const Key('thread.readonly'),
              style: TextStyle(fontSize: 13, color: t.muted),
            ),
          )
        else
          _composer(t),
      ],
    );
  }

  Widget _composer(TubaliColors t) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(12, 8, 12, 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 6,
        children: [
          if (_files.isNotEmpty)
            Wrap(
              spacing: 6,
              runSpacing: 6,
              children: [
                for (var i = 0; i < _files.length; i++)
                  InputChip(
                    key: Key('thread.file.$i'),
                    label: Text('${switch (_files[i].kind) { 'video' => 'Video', 'document' => 'PDF', _ => 'Photo' }} · ${_files[i].name}', overflow: TextOverflow.ellipsis),
                    onDeleted: _sending
                        ? null
                        : () => setState(() {
                            _files.removeAt(i);
                            _keys.clear();
                          }),
                  ),
              ],
            ),
          if (_sending && _files.isNotEmpty)
            LinearProgressIndicator(key: const Key('thread.progress'), value: _progress),
          if (_sendError != null)
            Text(_sendError!, key: const Key('thread.sendError'), style: TextStyle(fontSize: 12.5, color: t.stopInk)),
          Row(
            crossAxisAlignment: CrossAxisAlignment.end,
            spacing: 8,
            children: [
              IconButton(
                key: const Key('thread.attach'),
                tooltip: 'Add a photo or video (photo 8 MB, video 20 MB)',
                onPressed: _sending ? null : _pick,
                icon: const Icon(Icons.attach_file),
              ),
              IconButton(
                key: const Key('thread.attach-pdf'),
                tooltip: 'Add a PDF (at most 5 MB)',
                onPressed: _sending ? null : () => _pick(pdf: true),
                icon: const Icon(Icons.picture_as_pdf_outlined),
              ),
              Expanded(
                child: TextField(
                  key: const Key('thread.input'),
                  controller: _text,
                  maxLength: threadMaxBody,
                  maxLines: 4,
                  minLines: 1,
                  decoration: const InputDecoration(
                    hintText: 'Write a message',
                    isDense: true,
                  ),
                ),
              ),
              IconButton.filled(
                key: const Key('thread.send'),
                tooltip: _sendError != null && _files.isNotEmpty ? 'Try again' : 'Send',
                onPressed: _sending ? null : _send,
                icon: const Icon(Icons.send),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _Bubble extends StatelessWidget {
  const _Bubble({required this.message, required this.onOpen});

  final ThreadMessage message;
  final ValueChanged<ThreadAttachment> onOpen;

  static String _when(DateTime? at) {
    if (at == null) {
      return '';
    }
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    final l = at.toLocal();
    String two(int n) => n.toString().padLeft(2, '0');

    return '${l.day} ${months[l.month - 1]}, ${two(l.hour)}:${two(l.minute)}';
  }

  @override
  Widget build(BuildContext context) {
    final t = context.tubali;
    final resolver = message.authorRole == 'resolver';
    return Align(
      alignment: message.mine ? Alignment.centerRight : Alignment.centerLeft,
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 420),
        child: Container(
          key: Key('thread.message.${message.id}'),
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(
            color: message.mine ? t.brandSoft : t.paper,
            border: Border.all(color: t.hair),
            borderRadius: BorderRadius.circular(14),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            spacing: 4,
            children: [
              Wrap(
                spacing: 8,
                crossAxisAlignment: WrapCrossAlignment.center,
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 1),
                    decoration: BoxDecoration(
                      color: resolver ? t.brassSoft : t.okSoft,
                      borderRadius: BorderRadius.circular(99),
                    ),
                    child: Text(
                      message.roleLabel,
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                        color: resolver ? t.brassInk : t.okInk,
                      ),
                    ),
                  ),
                  Text(message.authorName, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: t.ink)),
                  Text(_when(message.at), style: TextStyle(fontSize: 11.5, color: t.muted)),
                ],
              ),
              if (message.body.isNotEmpty)
                // Plain Text: no HTML, no Markdown, no auto-links.
                Text(message.body, style: TextStyle(fontSize: 14, height: 1.4, color: t.ink)),
              for (final a in message.attachments)
                Align(
                  alignment: Alignment.centerLeft,
                  child: ActionChip(
                    key: Key('thread.attachment.${a.id}'),
                    avatar: Icon(
                      a.kind == 'photo'
                          ? Icons.image_outlined
                          : a.kind == 'video'
                          ? Icons.videocam_outlined
                          : Icons.picture_as_pdf_outlined,
                      size: 16,
                    ),
                    label: Text('${a.name.isEmpty ? a.kind : a.name} · ${(a.sizeBytes / 1048576).toStringAsFixed(1)} MB'),
                    onPressed: () => onOpen(a),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}
