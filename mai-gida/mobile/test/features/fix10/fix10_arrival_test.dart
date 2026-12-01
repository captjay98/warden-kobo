import 'dart:typed_data';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/files/file_saver_provider.dart';
import 'package:maigida_mobile/core/media/media_providers.dart';
import 'package:maigida_mobile/features/disputes/data/thread_file_picker.dart';
import 'package:maigida_mobile/features/disputes/data/dispute_detail.dart';
import 'package:maigida_mobile/features/disputes/presentation/resolver_screen.dart';
import 'package:maigida_mobile/features/disputes/providers/dispute_providers.dart';
import 'package:maigida_mobile/features/handover/presentation/agent_keypad_screen.dart';
import 'package:maigida_mobile/features/handover/presentation/key_handover_screen.dart';
import 'package:maigida_mobile/features/handover/providers/handover_providers.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/media_fakes.dart';
import '../m3_5_handover_dispute_hub_screens_test.dart'
    show
        FakeDisputeRepository,
        FakeHandoverRepository,
        FakeLockRepository,
        host;

class _FakeFetcher implements AttachmentFetcher {
  @override
  Future<Uint8List> fetch(String url) async => Uint8List.fromList([1, 2, 3]);
}

const _question = 'Did the keys get handed over? If not, report a problem now.';

LettingView _view({
  String deal = 'arrived',
  String role = 'tenant',
  String? confirmed,
  Map<String, dynamic>? evidence,
}) => LettingView.fromJson({
  'ref': 'MG-8F3K',
  'deal_state': deal,
  'my_role': role,
  'tenant_user_id': 2,
  'total_hold_display': '₦1,490,000',
  'arrival_confirmed_by_tenant': confirmed,
  'arrival': {'confirmed_by_tenant_at': confirmed, 'evidence': evidence},
});

void _big(WidgetTester t) {
  t.view.physicalSize = const Size(1200, 3200);
  t.view.devicePixelRatio = 1.0;
  addTearDown(t.view.reset);
}

Future<FakeHandoverRepository> _tenant(WidgetTester t, LettingView v) async {
  _big(t);
  final handover = FakeHandoverRepository();
  await t.pumpWidget(
    host(
      ProviderScope(
        overrides: [
          lockRepositoryProvider.overrideWithValue(FakeLockRepository(v)),
          handoverRepositoryProvider.overrideWithValue(handover),
        ],
        child: const KeyHandoverScreen(ref: 'MG-8F3K'),
      ),
    ),
  );
  await t.pumpAndSettle();
  return handover;
}

void main() {
  group('tenant arrival question', () {
    testWidgets('asks the question with Keys received and Report a problem', (
      t,
    ) async {
      await _tenant(t, _view());
      expect(find.text(_question), findsOneWidget);
      expect(find.byKey(const Key('arrival-keys-received')), findsOneWidget);
      expect(find.text('Report a problem'), findsOneWidget);
    });

    testWidgets('Keys received posts once', (t) async {
      final handover = await _tenant(t, _view());
      await t.tap(find.byKey(const Key('arrival-keys-received')));
      await t.pumpAndSettle();
      expect(handover.keysReceivedCalls, 1);
    });

    testWidgets('hidden once the tenant has confirmed', (t) async {
      await _tenant(t, _view(confirmed: '2026-12-01T10:05:00Z'));
      expect(find.text(_question), findsNothing);
      expect(find.byKey(const Key('arrival-keys-received')), findsNothing);
    });

    testWidgets('not shown to the landlord', (t) async {
      await _tenant(t, _view(role: 'landlord'));
      expect(find.text(_question), findsNothing);
    });

    testWidgets('shows the carrier evidence', (t) async {
      await _tenant(
        t,
        _view(
          evidence: {
            'kind': 'photo',
            'purpose': 'arrival_photo',
            'url': 'https://x.test/m/1',
            'at': '2026-12-01T10:00:00+01:00',
          },
        ),
      );
      expect(find.byKey(const Key('arrival-evidence')), findsOneWidget);
    });

    testWidgets(
      'a video is offered with the no-location line and an open button, never drawn as a photo',
      (t) async {
        final saver = FakeFileSaver();
        _big(t);
        await t.pumpWidget(
          host(
            ProviderScope(
              overrides: [
                lockRepositoryProvider.overrideWithValue(
                  FakeLockRepository(
                    _view(
                      evidence: {
                        'kind': 'video',
                        'purpose': 'arrival_video',
                        'url': 'https://x.test/m/2',
                        'at': '2026-12-01T10:00:00+01:00',
                      },
                    ),
                  ),
                ),
                handoverRepositoryProvider.overrideWithValue(
                  FakeHandoverRepository(),
                ),
                fileSaverProvider.overrideWithValue(saver),
                attachmentFetcherProvider.overrideWithValue(_FakeFetcher()),
              ],
              child: const KeyHandoverScreen(ref: 'MG-8F3K'),
            ),
          ),
        );
        await t.pumpAndSettle();
        expect(
          find.text(
            'Video from the person who handed over the keys. It shows no location.',
          ),
          findsOneWidget,
        );
        expect(find.byType(Image), findsNothing);
        await t.tap(find.byKey(const Key('arrival-video-open')));
        await t.pumpAndSettle();
        expect(saver.saved, ['keys-video.mp4']);
        expect(saver.lastMime, 'video/mp4');
      },
    );
  });

  group('carrier evidence picker', () {
    Future<(FakeHandoverRepository, FakeMediaRepository)> carrier(
      WidgetTester t,
      FakeMediaPicker picker,
    ) async {
      _big(t);
      final handover = FakeHandoverRepository();
      final media = FakeMediaRepository();
      await t.pumpWidget(
        host(
          ProviderScope(
            overrides: [
              lockRepositoryProvider.overrideWithValue(
                FakeLockRepository(_view(deal: 'dispatched', role: 'agent')),
              ),
              handoverRepositoryProvider.overrideWithValue(handover),
              mediaRepositoryProvider.overrideWithValue(media),
              mediaPickerProvider.overrideWithValue(picker),
            ],
            child: const AgentKeypadScreen(ref: 'MG-8F3K'),
          ),
        ),
      );
      await t.pumpAndSettle();
      return (handover, media);
    }

    testWidgets(
      'a photo is uploaded as arrival_photo and its key is sent, no location',
      (t) async {
        final (handover, media) = await carrier(
          t,
          FakeMediaPicker(samplePhoto('door.jpg')),
        );
        await t.tap(find.byKey(const Key('arrival-add-photo')));
        await t.pumpAndSettle();
        expect(find.textContaining('door.jpg'), findsOneWidget);
        await t.tap(find.byKey(const Key('keys-on-site')));
        await t.pumpAndSettle();

        expect(media.calls.single.purpose, 'arrival_photo');
        expect(media.calls.single.lat, isNull);
        expect(media.calls.single.captureSource, isNull);
        expect(handover.lastMediaKey, isNotNull);
        expect(handover.lastMediaPurpose, 'arrival_photo');
      },
    );

    testWidgets(
      'a video is uploaded as arrival_video with no location, and replaces nothing else',
      (t) async {
        final picker = FakeMediaPicker(samplePhoto('door.jpg'))
          ..nextVideo = sampleVideo('keys.mp4');
        final (handover, media) = await carrier(t, picker);
        expect(find.text('Add a video'), findsOneWidget);
        expect(
          find.textContaining('Your location is not sent.'),
          findsOneWidget,
        );

        await t.tap(find.byKey(const Key('arrival-add-video')));
        await t.pumpAndSettle();
        // One piece of evidence: the chip names the video and both Add buttons are gone.
        expect(find.byKey(const Key('arrival-photo-chip')), findsOneWidget);
        expect(find.textContaining('Video · keys.mp4'), findsOneWidget);
        expect(find.byKey(const Key('arrival-add-photo')), findsNothing);
        expect(find.byKey(const Key('arrival-add-video')), findsNothing);

        await t.tap(find.byKey(const Key('keys-on-site')));
        await t.pumpAndSettle();
        expect(media.calls.single.purpose, 'arrival_video');
        expect(media.calls.single.filename, 'keys.mp4');
        expect(media.calls.single.lat, isNull);
        expect(media.calls.single.lng, isNull);
        expect(media.calls.single.captureSource, isNull);
        expect(handover.lastMediaPurpose, 'arrival_video');
      },
    );

    testWidgets('the remove X clears the video and brings both buttons back', (
      t,
    ) async {
      final picker = FakeMediaPicker()..nextVideo = sampleVideo('keys.mp4');
      await carrier(t, picker);
      await t.tap(find.byKey(const Key('arrival-add-video')));
      await t.pumpAndSettle();
      await t.tap(find.byTooltip('Delete'));
      await t.pumpAndSettle();
      expect(find.byKey(const Key('arrival-photo-chip')), findsNothing);
      expect(find.byKey(const Key('arrival-add-photo')), findsOneWidget);
      expect(find.byKey(const Key('arrival-add-video')), findsOneWidget);
    });

    testWidgets('cancelling the video chooser keeps the buttons', (t) async {
      await carrier(t, FakeMediaPicker());
      await t.tap(find.byKey(const Key('arrival-add-video')));
      await t.pumpAndSettle();
      expect(find.byKey(const Key('arrival-add-video')), findsOneWidget);
    });

    testWidgets('the photo is optional: no photo sends no media', (t) async {
      final (handover, media) = await carrier(t, FakeMediaPicker());
      await t.tap(find.byKey(const Key('keys-on-site')));
      await t.pumpAndSettle();
      expect(media.calls, isEmpty);
      expect(handover.keysReadyCalls, 1);
      expect(handover.lastMediaKey, isNull);
    });

    // Round 9 B4: once the keys are confirmed the screen said nothing and left a ~300 px blank band at the top.
    testWidgets('after the keys are confirmed it says so and the code wells sit near the top', (
      t,
    ) async {
      t.view.physicalSize = const Size(390, 844);
      t.view.devicePixelRatio = 1.0;
      addTearDown(t.view.reset);
      await t.pumpWidget(
        host(
          ProviderScope(
            overrides: [
              lockRepositoryProvider.overrideWithValue(
                FakeLockRepository(_view(deal: 'arrived', role: 'agent')),
              ),
              handoverRepositoryProvider.overrideWithValue(
                FakeHandoverRepository(),
              ),
            ],
            child: const AgentKeypadScreen(ref: 'MG-8F3K'),
          ),
        ),
      );
      await t.pumpAndSettle();

      expect(find.byKey(const Key('keys-confirmed')), findsOneWidget);
      expect(find.text('Keys confirmed at the flat'), findsOneWidget);
      expect(find.byKey(const Key('keys-on-site')), findsNothing);
      final wells = t.getTopLeft(find.byKey(const Key('code-wells'))).dy;
      expect(wells, lessThan(260), reason: 'no blank band above the wells');
    });
  });

  group('resolver flag', () {
    Future<void> open(WidgetTester t, DisputeDetail d) async {
      _big(t);
      await t.pumpWidget(
        host(
          ProviderScope(
            overrides: [
              lockRepositoryProvider.overrideWithValue(
                FakeLockRepository(
                  _view(deal: 'disputed_pending_resolution', role: 'resolver'),
                ),
              ),
              disputeRepositoryProvider.overrideWithValue(
                FakeDisputeRepository()..dispute = d,
              ),
            ],
            child: const ResolverScreen(ref: 'MG-8F3K'),
          ),
        ),
      );
      await t.pumpAndSettle();
    }

    testWidgets('shows Tenant had not confirmed the keys', (t) async {
      await open(
        t,
        const DisputeDetail(
          reasons: ['keys_do_not_open'],
          evidenceCount: 0,
          summary: ['a'],
          remainingMinor: 100,
          remainingDisplay: '₦1',
          arrivalUnconfirmed: true,
          arrivalEvidenceKind: 'photo',
        ),
      );
      expect(find.text('Tenant had not confirmed the keys'), findsOneWidget);
    });

    testWidgets('no flag when the tenant had confirmed', (t) async {
      await open(
        t,
        const DisputeDetail(
          reasons: ['keys_do_not_open'],
          evidenceCount: 0,
          summary: ['a'],
          remainingMinor: 100,
          remainingDisplay: '₦1',
        ),
      );
      expect(find.text('Tenant had not confirmed the keys'), findsNothing);
    });
  });
}
