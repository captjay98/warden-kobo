import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/media/live_capture.dart';
import 'package:maigida_mobile/core/media/media_providers.dart';
import 'package:maigida_mobile/features/verification/presentation/property_proof_screen.dart';
import 'package:maigida_mobile/features/verification/providers/verification_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import '../../support/live_fakes.dart';
import '../../support/media_fakes.dart';
import '../../support/screen_harness.dart';

Future<void> _open(
  WidgetTester tester, {
  required FakeLiveCapture live,
  FakeVerificationRepository? repo,
  FakeMediaRepository? media,
}) async {
  await pumpScreen(
    tester,
    const PropertyProofScreen(),
    overrides: [
      verificationRepositoryProvider.overrideWithValue(
        repo ?? FakeVerificationRepository(),
      ),
      mediaRepositoryProvider.overrideWithValue(media ?? FakeMediaRepository()),
      liveCaptureProvider.overrideWithValue(live),
    ],
  );
  await tester.tap(find.byKey(const Key('proof.tab.liveVideo')));
  await tester.pumpAndSettle();
}

Future<void> _record(WidgetTester tester) async {
  await tester.ensureVisible(find.byKey(const Key('proof.live.record')));
  await tester.tap(find.byKey(const Key('proof.live.record')));
  await tester.pumpAndSettle();
}

void main() {
  group('05 Option C: live video with place', () {
    testWidgets('says why, in one plain sentence, before anything is asked', (
      tester,
    ) async {
      await _open(tester, live: FakeLiveCapture());
      expect(
        find.text(
          'The tenant and the resolver can see this video and where you recorded it.',
        ),
        findsOneWidget,
      );
      expect(find.textContaining('your own claim'), findsOneWidget);
      expect(find.textContaining('30 seconds'), findsOneWidget);
    });

    testWidgets(
      'success sends the capture source and place with the upload, then the same claim with the proof',
      (tester) async {
        final repo = FakeVerificationRepository();
        final media = FakeMediaRepository();
        final live = FakeLiveCapture();
        await _open(tester, live: live, repo: repo, media: media);

        await _record(tester);
        final call = media.calls.single;
        expect(call.purpose, 'live_video');
        expect(call.filename, 'walk.mp4');
        expect(call.captureSource, 'live_camera');
        expect(call.lat, 10.5105);
        expect(call.lng, 7.4165);
        expect(find.byKey(const Key('proof.live.clip')), findsOneWidget);

        await tester.enterText(find.byKey(const Key('proof.bill.state')), 'KD');
        await tester.enterText(
          find.byKey(const Key('proof.bill.lga')),
          'Kaduna North',
        );
        await tester.enterText(
          find.byKey(const Key('proof.bill.street')),
          '12 Kachia Road',
        );
        await tester.tap(find.byKey(const Key('proof.submit')));
        await tester.pumpAndSettle();

        expect(
          repo.liveCalls.single['media_key'],
          'media/live_video/1/abc.jpg',
        );
        expect(repo.liveCalls.single['capture_source'], 'live_camera');
        expect(repo.liveCalls.single['lat'], 10.5105);
        expect(repo.liveCalls.single['lng'], 7.4165);
        expect(repo.liveCalls.single['street_address'], '12 Kachia Road');
        // The camera and place are a claim: the screen never calls them verified.
        expect(find.textContaining('erified'), findsNothing);
      },
    );

    testWidgets('submit stays off until a clip is uploaded', (tester) async {
      await _open(tester, live: FakeLiveCapture());
      final submit = tester.widget<FilledButton>(
        find.byKey(const Key('proof.submit')),
      );
      expect(submit.onPressed, isNull);
    });

    for (final c in [
      (LiveCaptureProblem.cameraDenied, 'camera'),
      (LiveCaptureProblem.locationDenied, 'place'),
    ]) {
      testWidgets(
        '${c.$1.name}: says what is refused, offers settings and the other proofs',
        (tester) async {
          final media = FakeMediaRepository();
          final live = FakeLiveCapture()..problem = c.$1;
          await _open(tester, live: live, media: media);
          await _record(tester);

          expect(find.byKey(const Key('proof.live.problem')), findsOneWidget);
          expect(find.textContaining(c.$2), findsWidgets);
          expect(
            find.textContaining('meter or a utility bill'),
            findsOneWidget,
          );
          await tester.ensureVisible(
            find.byKey(const Key('proof.live.settings')),
          );
          await tester.tap(find.byKey(const Key('proof.live.settings')));
          expect(live.settingsOpened, 1);
          expect(media.calls, isEmpty);
          // The other paths stay open.
          await tester.tap(find.byKey(const Key('proof.tab.meter')));
          await tester.pumpAndSettle();
          expect(find.byKey(const Key('proof.meterNumber')), findsOneWidget);
        },
      );
    }

    testWidgets(
      'no place fix: says the place is needed and nothing is uploaded',
      (tester) async {
        final media = FakeMediaRepository();
        final live = FakeLiveCapture()
          ..problem = LiveCaptureProblem.locationUnavailable;
        await _open(tester, live: live, media: media);
        await _record(tester);

        expect(find.textContaining('needs the place'), findsOneWidget);
        expect(media.calls, isEmpty);
      },
    );

    testWidgets('a cancelled recording is said so and nothing is uploaded', (
      tester,
    ) async {
      final media = FakeMediaRepository();
      final live = FakeLiveCapture()..cancel = true;
      await _open(tester, live: live, media: media);
      await _record(tester);

      expect(
        find.text('Recording cancelled. Nothing was sent.'),
        findsOneWidget,
      );
      expect(media.calls, isEmpty);
    });

    testWidgets(
      'a failed upload keeps the clip and retries it without recording again',
      (tester) async {
        final media = FakeMediaRepository()
          ..failure = const ApiFailure(
            code: 'NETWORK_ERROR',
            message: 'Could not reach MaiGida.',
          )
          ..failOnce = true;
        final live = FakeLiveCapture();
        await _open(tester, live: live, media: media);
        await _record(tester);

        expect(find.text('Could not reach MaiGida.'), findsOneWidget);
        await tester.ensureVisible(find.byKey(const Key('proof.live.retry')));
        await tester.tap(find.byKey(const Key('proof.live.retry')));
        await tester.pumpAndSettle();

        expect(live.captures, 1);
        expect(media.calls.length, 2);
        expect(media.calls.last.lat, 10.5105);
        expect(find.byKey(const Key('proof.live.retry')), findsNothing);
        expect(find.byKey(const Key('proof.live.clip')), findsOneWidget);
      },
    );

    testWidgets('the web build explains itself and offers no recording', (
      tester,
    ) async {
      final live = FakeLiveCapture(supported: false);
      await _open(tester, live: live);

      expect(find.byKey(const Key('proof.live.web')), findsOneWidget);
      expect(find.byKey(const Key('proof.live.record')), findsNothing);
      expect(live.captures, 0);
    });
  });
}
