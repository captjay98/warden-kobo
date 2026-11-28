import 'dart:ui';

import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/widgets/tubali_glass.dart';
import 'package:maigida_mobile/features/explore/presentation/explore_screen.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import '../../support/screen_harness.dart';

/// Round 5 realism: on a 360 x 640 phone the dock must never hide the last card or the empty state's WhatsApp strip,
/// and an open keyboard must never sit on top of the dock.
Future<void> _pump(WidgetTester tester, {required bool empty}) => pumpScreen(
  tester,
  // The shell's floating tab bar is 80 px tall here.
  const TubaliBottomInset(inset: 80, child: ExploreScreen()),
  overrides: [
    exploreRepositoryProvider.overrideWithValue(
      FakeExploreRepository()..listings = empty ? [] : [sampleListing()],
    ),
  ],
  size: const Size(360, 640),
);

void main() {
  testWidgets('the empty state\'s WhatsApp strip can scroll clear of the dock', (
    tester,
  ) async {
    await _pump(tester, empty: true);
    await tester.drag(find.byType(SingleChildScrollView).first, const Offset(0, -2000));
    await tester.pumpAndSettle();

    final strip = tester.getRect(find.textContaining('WhatsApp quote instead'));
    final dock = tester.getRect(find.byKey(const Key('explore.postFlat')));
    expect(strip.bottom, lessThanOrEqualTo(dock.top - 8));
  });

  testWidgets('an open keyboard never covers the dock and leaves no tab-bar gap', (tester) async {
    await _pump(tester, empty: true);
    tester.view.viewInsets = const FakeViewPadding(bottom: 280);
    addTearDown(tester.view.resetViewInsets);
    await tester.pumpAndSettle();

    final dock = tester.getRect(find.byKey(const Key('explore.checkQuote')));
    // Flush with the keyboard: the tab bar is hidden behind it, so its 80 px is not left as a gap.
    expect(dock.bottom, closeTo(640 - 280, 2));
  });
}
