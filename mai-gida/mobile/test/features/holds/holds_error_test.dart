import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/app_container.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/holds/data/holds_repository.dart';
import 'package:maigida_mobile/features/holds/presentation/my_holds_screen.dart';
import 'package:maigida_mobile/features/holds/providers/holds_providers.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:material_ui/material_ui.dart';

class _FailingThenOk extends HoldsRepository {
  _FailingThenOk() : super(Dio());
  int calls = 0;
  @override
  Future<List<LettingView>> mine() async {
    calls++;
    if (calls == 1) {
      throw const ApiFailure(
        code: 'NETWORK_ERROR',
        message:
            'Could not reach MaiGida. Check your connection and try again.',
        statusCode: 500,
      );
    }
    return const [];
  }
}

void main() {
  testWidgets(
    'a failed load says so and offers Try again, never "Loading your holds"',
    (tester) async {
      tester.view.physicalSize = const Size(1200, 3200);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.reset);
      final repo = _FailingThenOk();
      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: createAppContainer(
            overrides: [holdsRepositoryProvider.overrideWithValue(repo)],
          ),
          child: MaterialApp(
            theme: AppTheme.light(),
            home: const MyHoldsScreen(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.textContaining('Loading your holds'), findsNothing);
      expect(find.textContaining('Could not reach MaiGida'), findsOneWidget);
      await tester.tap(find.text('Try again'));
      await tester.pumpAndSettle();
      expect(repo.calls, 2);
      expect(find.textContaining('No holds yet'), findsOneWidget);
    },
  );

  test(
    'a letting with the new server fields (null deal_state, transfer, window) parses',
    () {
      final v = LettingView.fromJson({
        'ref': 'MG-KD-61ABDD',
        'state': 'KD',
        'deal_state': null,
        'rent_minor': 120000000,
        'total_hold_minor': 132000000,
        'transfer': {'state': 'awaiting', 'refunds': []},
        'window': null,
      });
      expect(v.ref, 'MG-KD-61ABDD');
      expect(v.dealState, 'draft');
    },
  );
}
