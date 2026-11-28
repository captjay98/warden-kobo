import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/features/states/states.dart';
import 'package:material_ui/material_ui.dart';

Future<void> _pump(
  WidgetTester tester,
  Future<List<NgState>> Function() load,
) => tester.pumpWidget(
  ProviderScope(
    overrides: [statesProvider.overrideWith((ref) => load())],
    child: MaterialApp(
      theme: AppTheme.light(),
      home: Scaffold(
        body: StatePicker(keyPrefix: 's', selected: null, onChanged: (_) {}),
      ),
    ),
  ),
);

void main() {
  testWidgets(
    'a list that did not load shows the three packs and no More states',
    (tester) async {
      await _pump(tester, () async => throw Exception('offline'));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('s.pill.KD')), findsOneWidget);
      expect(find.byKey(const Key('s.more')), findsNothing);
      expect(find.byKey(const Key('s.retry')), findsOneWidget);
    },
  );

  testWidgets(
    'the full list brings More states, with every state in the sheet',
    (tester) async {
      await _pump(
        tester,
        () async => [
          ...kTopStates,
          const NgState(code: 'KN', name: 'Kano'),
          const NgState(code: 'OG', name: 'Ogun'),
        ],
      );
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('s.more')));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('s.row.KN')), findsOneWidget);
      expect(find.byKey(const Key('s.row.OG')), findsOneWidget);
    },
  );
}
