import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/app.dart';

void main() {
  testWidgets('MaiGidaApp renders 4-tab Tubali shell cleanly', (tester) async {
    await tester.pumpWidget(const ProviderScope(child: MaiGidaApp()));
    await tester.pumpAndSettle();

    expect(find.text('Explore'), findsOneWidget);
    expect(find.text('Holds'), findsOneWidget);
    expect(find.text('Check'), findsOneWidget);
    expect(find.text('Inbox'), findsOneWidget);
  });
}
