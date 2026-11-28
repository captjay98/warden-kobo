import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/media/live_capture.dart';

import '../support/live_fakes.dart';

void main() {
  group('DeviceLiveCapture', () {
    test(
      'asks for the place first, records, then reads the place at the end',
      () async {
        final rec = FakeVideoRecorder();
        final loc = FakeLocationReader();
        final clip = await DeviceLiveCapture(
          recorder: rec,
          location: loc,
          web: false,
        ).capture();

        expect(loc.order, ['access', 'current']);
        expect(rec.records, 1);
        expect(clip!.name, 'v.mp4');
        expect(clip.lat, 10.5);
        expect(clip.lng, 7.4);
      },
    );

    test('a refused place never opens the camera', () async {
      final rec = FakeVideoRecorder();
      final loc = FakeLocationReader()..access = PlaceAccess.deniedForever;
      await expectLater(
        DeviceLiveCapture(recorder: rec, location: loc, web: false).capture(),
        throwsA(
          isA<LiveCaptureException>().having(
            (e) => e.problem,
            'problem',
            LiveCaptureProblem.locationDenied,
          ),
        ),
      );
      expect(rec.records, 0);
    });

    test('a cancelled recording returns null and reads no place', () async {
      final rec = FakeVideoRecorder()..next = null;
      final loc = FakeLocationReader();
      final clip = await DeviceLiveCapture(
        recorder: rec,
        location: loc,
        web: false,
      ).capture();

      expect(clip, isNull);
      expect(loc.reads, 0);
    });

    test('no fix after recording throws locationUnavailable', () async {
      final loc = FakeLocationReader()
        ..currentProblem = LiveCaptureProblem.locationUnavailable;
      await expectLater(
        DeviceLiveCapture(
          recorder: FakeVideoRecorder(),
          location: loc,
          web: false,
        ).capture(),
        throwsA(isA<LiveCaptureException>()),
      );
    });

    test('the web build makes no live claim and touches nothing', () async {
      final rec = FakeVideoRecorder();
      final loc = FakeLocationReader();
      final c = DeviceLiveCapture(recorder: rec, location: loc, web: true);

      expect(c.supported, isFalse);
      await expectLater(c.capture(), throwsA(isA<LiveCaptureException>()));
      expect(rec.records, 0);
      expect(loc.order, isEmpty);
    });
  });
}
