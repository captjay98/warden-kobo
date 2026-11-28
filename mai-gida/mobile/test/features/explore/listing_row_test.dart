import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/features/explore/presentation/widgets/browse_parts.dart';
import 'package:material_ui/material_ui.dart';

Future<double> _titleHeight(WidgetTester tester, String title) async {
  tester.view.physicalSize = const Size(390, 800);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);
  await tester.pumpWidget(
    MaterialApp(
      theme: AppTheme.light(),
      home: Scaffold(
        body: Padding(
          padding: const EdgeInsets.all(16),
          child: BrowseListingRow(
            title: title,
            location: 'Barnawa, Kaduna',
            chip: const BrowseChip('Verified'),
            allIn: '1',
            rent: '2',
            onTap: () {},
          ),
        ),
      ),
    ),
  );
  return tester.getSize(find.text(title)).height;
}

void main() {
  testWidgets('a long title is cut with an ellipsis, never wrapped', (
    tester,
  ) async {
    expect(
      await _titleHeight(
        tester,
        'Spacious 3-bed flat with a boys quarters, Ungwan Rimi GRA Kaduna',
      ),
      lessThan(20),
    );
  });
}
