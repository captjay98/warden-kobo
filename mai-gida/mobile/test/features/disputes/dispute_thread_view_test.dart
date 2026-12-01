import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/media/media_providers.dart';
import 'package:maigida_mobile/features/disputes/data/dispute_repository.dart';
import 'package:maigida_mobile/features/disputes/data/dispute_thread.dart';
import 'package:maigida_mobile/features/disputes/data/thread_file_picker.dart';
import 'package:maigida_mobile/features/disputes/presentation/dispute_thread_view.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';
import 'package:maigida_mobile/features/disputes/presentation/dispute_thread_screen.dart';
import 'package:maigida_mobile/features/disputes/providers/dispute_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/media_fakes.dart';
import '../../support/screen_harness.dart';

const _notice = 'Never share a release or reject code in this thread. MaiGida will never ask for one.';

class _FakeDisputes extends DisputeRepository {
  _FakeDisputes() : super(Dio());

  List<ThreadMessage> messages = [
    ThreadMessage(
      id: 7,
      authorName: 'Tenant Aisha',
      authorRole: 'tenant',
      mine: true,
      body: 'The keys do not open <b>the gate</b>.',
      at: DateTime.utc(2026, 11, 29, 9, 2),
      attachments: const [
        ThreadAttachment(id: 3, kind: 'photo', name: 'door.jpg', sizeBytes: 183422, url: 'https://x.test/a'),
      ],
    ),
    ThreadMessage(
      id: 8,
      authorName: 'MaiGida Dispute Resolver',
      authorRole: 'resolver',
      mine: false,
      body: 'Please send a photo of the lock.',
      at: DateTime.utc(2026, 11, 29, 9, 10),
    ),
  ];
  int loads = 0;
  final List<(String, List<String>)> posts = [];
  ApiFailure? postError;

  @override
  Future<DisputeThread> thread(String ref) async {
    loads++;
    return DisputeThread(messages: messages, notice: _notice, hasMore: false);
  }

  @override
  Future<void> postMessage(String ref, {required String body, List<String> attachmentKeys = const []}) async {
    if (postError != null) {
      throw postError!;
    }
    posts.add((body, attachmentKeys));
  }
}

class _Picker implements ThreadFilePicker {
  _Picker(this.files, {this.pdfs = const []});
  final List<ThreadFile> files;
  final List<ThreadFile> pdfs;
  int pdfCalls = 0;
  @override
  Future<List<ThreadFile>> pick({required int limit}) async => files;
  @override
  Future<List<ThreadFile>> pickPdf({required int limit}) async {
    pdfCalls++;
    return pdfs;
  }
}

Future<void> _pump(WidgetTester t, _FakeDisputes repo, {FakeMediaRepository? media, ThreadFilePicker? picker, bool readOnly = false}) =>
    pumpScreen(
      t,
      Scaffold(body: DisputeThreadView(lettingRef: 'L1', readOnly: readOnly)),
      overrides: [
        disputeRepositoryProvider.overrideWithValue(repo),
        mediaRepositoryProvider.overrideWithValue(media ?? FakeMediaRepository()),
        if (picker != null) threadFilePickerProvider.overrideWithValue(picker),
      ],
      size: const Size(420, 800),
    );

void main() {
  testWidgets('shows messages oldest first with role chips, the notice, and body as plain text', (t) async {
    await _pump(t, _FakeDisputes());
    await t.pumpAndSettle();

    expect(find.text('Tenant'), findsOneWidget);
    expect(find.text('Resolver'), findsOneWidget);
    expect(find.text('The keys do not open <b>the gate</b>.'), findsOneWidget);
    expect(find.text(_notice), findsOneWidget);
    expect(t.getTopLeft(find.byKey(const Key('thread.message.7'))).dy,
        lessThan(t.getTopLeft(find.byKey(const Key('thread.message.8'))).dy));
  });

  testWidgets('sends text plus an uploaded dispute_attachment and keeps the draft on a 429', (t) async {
    final repo = _FakeDisputes()..postError = const ApiFailure(code: 'RATE_LIMITED', message: 'Too many', statusCode: 429);
    final media = FakeMediaRepository();
    await _pump(t, repo, media: media, picker: _Picker([ThreadFile(name: 'a.jpg', kind: 'photo', bytes: Uint8List(10))]));
    await t.pumpAndSettle();
    await t.tap(find.byKey(const Key('thread.attach')));
    await t.pumpAndSettle();
    await t.enterText(find.byKey(const Key('thread.input')), 'Here is the lock');
    await t.tap(find.byKey(const Key('thread.send')));
    await t.pumpAndSettle();

    expect(media.calls.single.purpose, 'dispute_attachment');
    expect(find.textContaining('too fast'), findsOneWidget);
    expect(find.byKey(const Key('thread.file.0')), findsOneWidget);

    repo.postError = null;
    await t.tap(find.byKey(const Key('thread.send')));
    await t.pumpAndSettle();

    expect(repo.posts.single.$1, 'Here is the lock');
    expect(repo.posts.single.$2.length, 1);
    expect(media.calls.length, 1, reason: 'the uploaded file is not sent twice');
    expect(find.byKey(const Key('thread.file.0')), findsNothing);
  });

  testWidgets('a video over 20 MB is refused before upload, with the limit', (t) async {
    final media = FakeMediaRepository();
    await _pump(t, _FakeDisputes(), media: media, picker: _Picker([ThreadFile(name: 'big.mp4', kind: 'video', bytes: Uint8List(21 * 1048576))]));
    await t.pumpAndSettle();
    await t.tap(find.byKey(const Key('thread.attach')));
    await t.pumpAndSettle();

    expect(find.textContaining('big.mp4 is 21.0 MB. A video can be at most 20 MB.'), findsOneWidget);
    expect(find.byKey(const Key('thread.file.0')), findsNothing);
    expect(media.calls, isEmpty);
  });

  testWidgets('a PDF up to 5 MB is attached and uploaded as a dispute_attachment', (t) async {
    final media = FakeMediaRepository();
    final picker = _Picker(const [], pdfs: [ThreadFile(name: 'lease.pdf', kind: 'document', bytes: Uint8List(5 * 1048576))]);
    final repo = _FakeDisputes();
    await _pump(t, repo, media: media, picker: picker);
    await t.pumpAndSettle();
    await t.tap(find.byKey(const Key('thread.attach-pdf')));
    await t.pumpAndSettle();

    expect(picker.pdfCalls, 1);
    expect(find.text('PDF · lease.pdf'), findsOneWidget);
    await t.tap(find.byKey(const Key('thread.send')));
    await t.pumpAndSettle();

    expect(media.calls.single.purpose, 'dispute_attachment');
    expect(media.calls.single.filename, 'lease.pdf');
    expect(repo.posts.single.$2.length, 1);
  });

  testWidgets('a PDF over 5 MB is refused before upload, with the limit', (t) async {
    final media = FakeMediaRepository();
    await _pump(t, _FakeDisputes(), media: media, picker: _Picker(const [], pdfs: [ThreadFile(name: 'big.pdf', kind: 'document', bytes: Uint8List(5 * 1048576 + 1))]));
    await t.pumpAndSettle();
    await t.tap(find.byKey(const Key('thread.attach-pdf')));
    await t.pumpAndSettle();

    expect(find.textContaining('big.pdf is 5.1 MB. A PDF can be at most 5 MB.'), findsOneWidget);
    expect(find.byKey(const Key('thread.file.0')), findsNothing);
    expect(media.calls, isEmpty);
  });

  testWidgets('read only after the dispute ends: no composer', (t) async {
    await _pump(t, _FakeDisputes(), readOnly: true);
    await t.pumpAndSettle();

    expect(find.byKey(const Key('thread.readonly')), findsOneWidget);
    expect(find.byKey(const Key('thread.send')), findsNothing);
  });

  testWidgets('refreshes every 20 seconds while open', (t) async {
    final repo = _FakeDisputes();
    await _pump(t, repo);
    await t.pumpAndSettle();
    final before = repo.loads;
    await t.pump(const Duration(seconds: 21));

    expect(repo.loads, before + 1);
  });

  // Round 9 B3: the phone thread screen wears the same MaiGida header as the other screens, not a plain app bar.
  testWidgets('the phone thread screen carries the MaiGida screen header and no app bar', (t) async {
    await pumpScreen(
      t,
      const DisputeThreadScreen(lettingRef: 'L1'),
      overrides: [
        disputeRepositoryProvider.overrideWithValue(_FakeDisputes()),
        mediaRepositoryProvider.overrideWithValue(FakeMediaRepository()),
      ],
      size: const Size(390, 800),
    );
    await t.pumpAndSettle();

    expect(find.byType(TubaliScreenHead), findsOneWidget);
    expect(find.byType(AppBar), findsNothing);
    expect(find.text('Dispute messages'), findsOneWidget);
    expect(find.byKey(const Key('thread.input')), findsOneWidget);
  });
}
