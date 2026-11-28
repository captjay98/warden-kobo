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

LettingView _row(
  String ref, {
  String? unit,
  String? next,
  String start = '2026-12-12',
}) => LettingView.fromJson(
  {
    'ref': ref,
    'state': 'KD',
    'deal_state': null,
    'tenant_user_id': 2,
    'rent_minor': 120000000,
    'total_hold_minor': 132000000,
    'total_hold_display': '₦1,320,000',
    'tenancy_start_date': start,
    'unit_label': unit,
    'next_action': next,
  },
  listing: {'neighborhood': 'Barnawa GRA', 'city': 'Kaduna'},
);

void main() {
  testWidgets(
    'rows tell two flats in one estate apart, with the server next action',
    (tester) async {
      // Wider than the phone: the test font draws every letter 14 px wide, so at 390 px the unit would drop to a second line (N5).
      tester.view.physicalSize = const Size(720, 1400);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.reset);
      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: createAppContainer(
            overrides: [
              holdsRepositoryProvider.overrideWithValue(
                _Repo([
                  _row(
                    'A',
                    unit: 'Flat B',
                    next: 'Waiting for landlord to lock',
                  ),
                  _row(
                    'B',
                    unit: 'Flat C',
                    next: 'Pay by transfer',
                    start: '2027-01-05',
                  ),
                ]),
              ),
            ],
          ),
          child: MaterialApp(
            theme: AppTheme.light(),
            home: const MyHoldsScreen(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.textContaining('Flat B'), findsOneWidget);
      expect(find.textContaining('Flat C'), findsOneWidget);
      expect(find.textContaining('from 12 Dec 2026'), findsOneWidget);
      expect(find.textContaining('from 5 Jan 2027'), findsOneWidget);
      expect(find.text('Waiting for landlord to lock'), findsOneWidget);
      expect(find.text('Pay by transfer'), findsOneWidget);
      expect(find.text('Lock bank'), findsNothing);
      expect(tester.takeException(), isNull);
      // Same height as the mock's row (pitch 73.5 with the 12 px gap).
      final a = tester.getRect(find.textContaining('Flat B'));
      final b = tester.getRect(find.textContaining('Flat C'));
      expect(b.top - a.top, closeTo(73.5, 0.6));
    },
  );
}
