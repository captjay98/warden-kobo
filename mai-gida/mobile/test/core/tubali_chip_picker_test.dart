import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/core/widgets/tubali_chip_picker.dart';
import 'package:maigida_mobile/core/widgets/tubali_rows.dart';
import 'package:material_ui/material_ui.dart';

Widget _host(List<PickOption> options, List<PickOption> top) => MaterialApp(
  theme: AppTheme.light(),
  home: Scaffold(
    body: TubaliChipPicker(
      keyPrefix: 'p',
      options: options,
      top: top,
      selected: null,
      onChanged: (_) {},
      moreLabel: 'More things',
      sheetTitle: 'Choose one',
      searchHint: 'Search',
    ),
  ),
);

const _a = PickOption(code: 'a', label: 'Alpha');
const _b = PickOption(code: 'b', label: 'Beta');
const _c = PickOption(code: 'c', label: 'Gamma', group: 'Fintech');
const _d = PickOption(code: 'd', label: 'Delta', group: 'Fintech');

void main() {
  testWidgets('no More chip while the list has nothing beyond the chips', (
    tester,
  ) async {
    await tester.pumpWidget(_host([_a, _b], [_a, _b]));
    expect(find.byKey(const Key('p.more')), findsNothing);
  });

  testWidgets('the sheet has a serif title, row cards and group labels', (
    tester,
  ) async {
    await tester.pumpWidget(_host([_a, _b, _c, _d], [_a, _b]));
    await tester.tap(find.byKey(const Key('p.more')));
    await tester.pumpAndSettle();

    final title = tester.widget<Text>(find.text('Choose one'));
    expect(title.style?.fontFamily, 'Besley');
    expect(find.byType(TubaliRowItem), findsNWidgets(4));
    expect(find.byKey(const Key('p.group.Fintech')), findsOneWidget);
    // Banks with no group get no label; the hint is not repeated on every row.
    expect(find.byKey(const Key('p.group.Banks')), findsNothing);

    await tester.enterText(find.byKey(const Key('p.search')), 'gam');
    await tester.pumpAndSettle();
    expect(find.byType(TubaliRowItem), findsOneWidget);
    expect(find.byKey(const Key('p.group.Fintech')), findsOneWidget);
    await tester.tap(find.byKey(const Key('p.row.c')));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('p.search')), findsNothing);
  });
}
