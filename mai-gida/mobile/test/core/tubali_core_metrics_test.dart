import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/core/widgets/tubali_rows.dart';

Widget _host(Widget child) => MaterialApp(
  theme: AppTheme.light(),
  home: Scaffold(
    body: Align(
      alignment: Alignment.topLeft,
      child: SizedBox(width: 358, child: SingleChildScrollView(child: child)),
    ),
  ),
);

void main() {
  testWidgets(
    'row item with a mono sub-line is the mock\'s 61.4 px (.row-item)',
    (t) async {
      await t.pumpWidget(
        _host(
          const TubaliRowItem(
            title: 'Barnawa GRA, Kaduna',
            subtitle: 'N1,320,000 · Tenant',
            monoSubtitle: true,
            leading: TubaliHouseIcon(),
          ),
        ),
      );
      expect(t.getSize(find.byType(TubaliRowItem)).height, closeTo(61.4, 1));
    },
  );

  testWidgets('rule strip title is 14 px bold (.rule-strip strong)', (t) async {
    await t.pumpWidget(
      _host(const TubaliRuleStrip(title: 'In-app SMS', detail: 'Simulated')),
    );
    final style = t.widget<Text>(find.text('In-app SMS')).style!;
    expect(style.fontSize, 14);
    expect(style.fontWeight, FontWeight.w700);
  });

  testWidgets('primary button draws the mock\'s 0 6px 16px shadow', (t) async {
    await t.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: FilledButton(onPressed: () {}, child: const Text('Go')),
        ),
      ),
    );
    final boxes = t.widgetList<DecoratedBox>(
      find.descendant(
        of: find.byType(FilledButton),
        matching: find.byType(DecoratedBox),
      ),
    );
    final shadows = boxes
        .map((b) => b.decoration)
        .whereType<BoxDecoration>()
        .expand((d) => d.boxShadow ?? <BoxShadow>[]);
    expect(shadows.single.offset, const Offset(0, 6));
    expect(shadows.single.blurRadius, 16);
  });

  testWidgets('row house icon is an 18 px arch glyph, not a 36 px stretch', (
    t,
  ) async {
    await t.pumpWidget(_host(const TubaliHouseIcon()));
    final paint = find.descendant(
      of: find.byType(TubaliHouseIcon),
      matching: find.byType(CustomPaint),
    );
    expect(t.getSize(paint.last), const Size.square(18));
  });
}
