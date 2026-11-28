import 'package:flutter/painting.dart';
import 'package:flutter_test/flutter_test.dart';

/// A 390 x 844 phone window. The test window is 800 wide, which is the tablet layout since the wide shell landed.
void phoneView(WidgetTester tester) {
  tester.view.devicePixelRatio = 1;
  tester.view.physicalSize = const Size(390, 844);
  addTearDown(tester.view.reset);
}
