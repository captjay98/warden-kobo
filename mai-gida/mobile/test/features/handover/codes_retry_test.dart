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

class _Repo extends FakeHandoverRepository {
  bool offline = true;

  @override
  Future<CodePair> revealCodes(
    String ref, {
    bool confirmReplace = false,
  }) async {
    revealCalls++;
    if (offline) {
      throw const ApiFailure(
        code: 'NETWORK_ERROR',
        message:
            'Could not reach MaiGida. Check your connection and try again.',
      );
    }
    return codes;
  }
}

void main() {
  testWidgets('a failed codes fetch says it needs signal and retries', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(1200, 3200);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);
    final repo = _Repo();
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
    await tester.tap(find.byKey(const Key('codes-open')));
    await tester.pumpAndSettle();

    expect(
      find.text(
        'Codes need a connection. Move to a place with signal and try again.',
      ),
      findsOneWidget,
    );
    expect(find.text('Codes not open yet'), findsNothing);
    final before = repo.revealCalls;
    repo.offline = false;
    await tester.tap(find.byKey(const Key('codes-retry')));
    await tester.pumpAndSettle();
    expect(repo.revealCalls, greaterThan(before));
    expect(find.byKey(const Key('codes-retry')), findsNothing);
    expect(find.textContaining('4829'), findsWidgets);
  });
}
