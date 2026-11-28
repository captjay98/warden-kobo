import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/handover/data/code_pair.dart';
import 'package:maigida_mobile/features/handover/presentation/key_handover_screen.dart';
import 'package:maigida_mobile/features/handover/providers/handover_providers.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../m3_5_handover_dispute_hub_screens_test.dart'
    show FakeHandoverRepository, FakeLockRepository, host;

const _said =
    'You already opened your codes. Opening them again makes a new pair and the old pair stops working.';

/// The server's rule: a second reveal without `confirm_replace` is a 422 `codes_already_revealed`.
class _Repo extends FakeHandoverRepository {
  _Repo({this.opened = false});
  bool opened;
  final sent = <bool>[];

  @override
  Future<CodePair> revealCodes(
    String ref, {
    bool confirmReplace = false,
  }) async {
    sent.add(confirmReplace);
    if (opened && !confirmReplace) {
      throw const ApiFailure(
        code: 'LETTING_REFUSED',
        message: _said,
        violations: [
          ApiViolation(code: 'codes_already_revealed', message: _said),
        ],
      );
    }
    opened = true;
    return codes;
  }
}

Future<void> _open(WidgetTester tester, _Repo repo, {String? at}) async {
  tester.view.physicalSize = const Size(1200, 3200);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);
  await tester.pumpWidget(
    host(
      ProviderScope(
        overrides: [
          lockRepositoryProvider.overrideWithValue(
            FakeLockRepository(
              LettingView.fromJson({
                'ref': 'MG-8F3K',
                'state': 'KD',
                'deal_state': 'arrived',
                'total_hold_display': '₦1,200,000',
                'codes_revealed_at': ?at,
              }),
            ),
          ),
          handoverRepositoryProvider.overrideWithValue(repo),
        ],
        child: const KeyHandoverScreen(ref: 'MG-8F3K'),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

void main() {
  testWidgets(
    'first reveal: nothing on open, one tap, no prompt, no confirm_replace',
    (tester) async {
      final repo = _Repo();
      await _open(tester, repo);
      expect(repo.sent, isEmpty);
      await tester.tap(find.byKey(const Key('codes-open')));
      await tester.pumpAndSettle();
      expect(repo.sent, [false]);
      expect(find.byKey(const Key('codes-confirm-sentence')), findsNothing);
      expect(find.text('4829'), findsOneWidget);
    },
  );

  testWidgets(
    'already opened: says when, asks first, replaces only after Yes',
    (tester) async {
      final repo = _Repo(opened: true);
      final at = DateTime(2026, 11, 28, 9, 5).toUtc().toIso8601String();
      await _open(tester, repo, at: at);
      expect(repo.sent, isEmpty, reason: 'no auto reveal');
      expect(
        find.text('You opened your codes at 09:05. Show them again?'),
        findsOneWidget,
      );
      await tester.tap(find.byKey(const Key('codes-open-again')));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('codes-confirm-sentence')), findsOneWidget);
      expect(find.text(_said), findsOneWidget);
      expect(
        repo.sent,
        isEmpty,
        reason: 'nothing sent before the tenant says yes',
      );

      await tester.tap(find.text('Keep the old pair'));
      await tester.pumpAndSettle();
      expect(repo.sent, isEmpty);
      expect(find.text('4829'), findsNothing);

      await tester.tap(find.byKey(const Key('codes-open-again')));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('codes-confirm')));
      await tester.pumpAndSettle();
      expect(repo.sent, [true]);
      expect(find.text('4829'), findsOneWidget);
    },
  );

  testWidgets(
    'a 422 codes_already_revealed on a first tap turns into the same question',
    (tester) async {
      final repo = _Repo(opened: true);
      await _open(
        tester,
        repo,
      ); // this screen thinks they are unopened (another device opened them)
      await tester.tap(find.byKey(const Key('codes-open')));
      await tester.pumpAndSettle();
      expect(repo.sent, [false]);
      expect(find.text(_said), findsOneWidget);
      await tester.tap(find.byKey(const Key('codes-confirm')));
      await tester.pumpAndSettle();
      expect(repo.sent, [false, true]);
      expect(find.text('4829'), findsOneWidget);
    },
  );
}
