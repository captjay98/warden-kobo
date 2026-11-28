import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/app.dart';

void main() {
  Future<double> widthAt(WidgetTester tester, double logical) async {
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = Size(logical, 800);
    addTearDown(tester.view.reset);
    await tester.pumpWidget(
      Directionality(
        textDirection: TextDirection.ltr,
        child: MediaQuery(
          data: MediaQueryData.fromView(tester.view),
          child: const AppFrame(child: SizedBox.expand(key: Key('content'))),
        ),
      ),
    );
    return tester.getSize(find.byKey(const Key('content'))).width;
  }

  for (final w in [360.0, 390.0, 412.0, 430.0]) {
    testWidgets('a ${w.toInt()} wide phone is filled edge to edge', (t) async {
      expect(await widthAt(t, w), w);
    });
  }

  testWidgets('600 and wider keeps the centred 390 column', (tester) async {
    expect(await widthAt(tester, 600), 390);
    expect(await widthAt(tester, 800), 390);
  });
}
