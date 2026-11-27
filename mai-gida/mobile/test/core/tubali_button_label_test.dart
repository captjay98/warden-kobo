import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';

TextStyle _label(WidgetTester t, String text) =>
    DefaultTextStyle.of(t.element(find.text(text))).style;

void main() {
  // Material's default label style (14 / w500 / 0.1) used to win over the theme's textStyle, so the
  // button drew a medium weight and lost the naira fallback face.
  testWidgets('primary button label is Hanken 15 / 700 with the naira face', (
    t,
  ) async {
    await t.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: Column(
            children: [
              FilledButton(onPressed: () {}, child: const Text('Go')),
              OutlinedButton(onPressed: () {}, child: const Text('Back')),
            ],
          ),
        ),
      ),
    );
    final cta = _label(t, 'Go');
    expect(cta.fontSize, 15);
    expect(cta.fontWeight, FontWeight.w700);
    expect(cta.letterSpacing, 0);
    expect(cta.fontFamilyFallback, contains('Noto Sans Naira'));
    final soft = _label(t, 'Back');
    expect(soft.fontSize, 14);
    expect(soft.fontWeight, FontWeight.w700);
    expect(soft.fontFamilyFallback, contains('Noto Sans Naira'));
  });
}
