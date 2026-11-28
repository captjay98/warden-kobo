import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/features/handover/providers/handover_providers.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../m3_5_handover_dispute_hub_screens_test.dart'
    show FakeHandoverRepository, FakeLockRepository, sampleLetting;
import 'p2_harness.dart';

void main() {
  for (final step in ['lock', 'keypad', 'codes']) {
    testWidgets('$step pane: no phone title band, content starts at the top', (
      tester,
    ) async {
      await pumpAt(
        tester,
        width: 1440,
        height: 1000,
        path: '/lettings/MG-8F3K/$step',
        extra: [
          lockRepositoryProvider.overrideWithValue(
            FakeLockRepository(sampleLetting(dealState: 'arrived')),
          ),
          handoverRepositoryProvider.overrideWithValue(
            FakeHandoverRepository(),
          ),
        ],
      );
      // The phone's red band titles are gone; the pane's own heading stays.
      expect(find.text('Verify House'), findsNothing);
      expect(find.text('Enter Code'), findsNothing);
      expect(find.text('Test the Keys'), findsNothing);
      final pane = tester.getRect(find.byKey(Key('pane-$step')));
      final heading = tester.getRect(find.byKey(const Key('pane-close')));
      // The first content widget sits close under the pane heading, not at the bottom of a tall box.
      final first = switch (step) {
        'lock' => find.byKey(const Key('lock-rent')),
        'keypad' => find.text('·').first,
        _ => find.text('Keys open every door'),
      };
      expect(tester.getRect(first).top - heading.bottom, lessThan(260));
      expect(pane.height, greaterThan(500));
    });
  }
}
