import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/app_container.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/features/holds/data/holds_repository.dart';
import 'package:maigida_mobile/features/holds/presentation/my_holds_screen.dart';
import 'package:maigida_mobile/features/holds/providers/holds_providers.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:material_ui/material_ui.dart';

class _Repo extends HoldsRepository {
  _Repo(this.rows) : super(Dio());
  final List<LettingView> rows;

  @override
  Future<List<LettingView>> mine() async => rows;
}

LettingView _row(String ref, {bool? holds}) => LettingView.fromJson({
  'ref': ref,
  'state': 'KD',
  'deal_state': 'funded',
  'tenant_user_id': 2,
  'rent_minor': 100000000,
  'total_hold_minor': 100000000,
  'total_hold_display': '₦1,000,000',
  'is_open': true,
  'holds_money': ?holds,
});

void main() {
  Future<void> open(WidgetTester tester, List<LettingView> rows) async {
    tester.view.physicalSize = const Size(720, 1400);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);
    await tester.pumpWidget(
      UncontrolledProviderScope(
        container: createAppContainer(
          overrides: [holdsRepositoryProvider.overrideWithValue(_Repo(rows))],
        ),
        child: MaterialApp(
          theme: AppTheme.light(),
          home: const MyHoldsScreen(),
        ),
      ),
    );
    await tester.pumpAndSettle();
  }

  String total(WidgetTester tester) => tester
      .widgetList<Text>(
        find.descendant(
          of: find.byKey(const Key('holds-total')),
          matching: find.byType(Text),
        ),
      )
      .map((t) => t.data)
      .firstWhere((s) => s != null && s.contains('₦'))!;

  testWidgets('only lettings that hold money are in the protected total', (
    tester,
  ) async {
    await open(tester, [
      _row('A', holds: true),
      _row('B', holds: false), // open, but nothing paid in yet
      _row('C', holds: true),
    ]);
    expect(total(tester), '₦2,000,000');
  });

  testWidgets('a server that sends no holds_money keeps the old total', (
    tester,
  ) async {
    await open(tester, [_row('A'), _row('B')]);
    expect(total(tester), '₦2,000,000');
  });
}
