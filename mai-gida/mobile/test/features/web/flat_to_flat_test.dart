import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';

import '../../support/fakes.dart';
import 'p2_harness.dart';

void main() {
  // Hash navigation (the address bar) from one flat to another in one session left the first flat on screen.
  for (final w in [390.0, 1440.0]) {
    testWidgets('${w.toInt()}: going from flat 12 to flat 13 opens flat 13', (
      tester,
    ) async {
      final e = FakeExploreRepository();
      final p = await pumpAt(
        tester,
        width: w,
        path: '/explore/12',
        explore: e,
        extra: [
          quotesRepositoryProvider.overrideWithValue(FakeQuotesRepository()),
        ],
      );
      expect(e.findCalls, [12]);
      p.router.go('/explore/13');
      await settle(tester);
      expect(e.findCalls, [12, 13]);
    });
  }
}
