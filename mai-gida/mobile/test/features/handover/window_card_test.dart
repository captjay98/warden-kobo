import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/handover/presentation/key_handover_screen.dart';
import 'package:maigida_mobile/features/handover/presentation/window_card.dart';
import 'package:maigida_mobile/features/handover/providers/handover_providers.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';
import 'package:maigida_mobile/features/settings/data/member_profile.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../m3_5_handover_dispute_hub_screens_test.dart'
    show
        FakeHandoverRepository,
        FakeLockRepository,
        FakeSettingsRepository,
        host;

/// Realism server B (R-07): the window card and the one 48 hour extension, tenant only.
LettingView _letting({bool canExtend = true, bool extended = false}) =>
    LettingView.fromJson({
      'ref': 'MG-8F3K',
      'state': 'KD',
      'deal_state': 'arrived',
      'tenant_user_id': 2,
      'landlord_user_id': 1,
      'agent_user_id': 3,
      'rent_minor': 120000000,
      'total_hold_minor': 120000000,
      'total_hold_display': '₦1,200,000',
      'window': {
        'kind': 'pickup',
        'starts_at': '2026-11-27T20:18:32+01:00',
        'ends_at': '2026-11-29T20:19:32+01:00',
        'label_en': 'Pick up by Sun 29 Nov, 8:19 pm (Lagos time)',
        'can_extend': canExtend,
        'extended': extended,
      },
    });

class _Lock extends FakeLockRepository {
  _Lock(super.view);
  int extendCalls = 0;
  ApiFailure? failure;

  @override
  Future<void> extend(String ref) async {
    extendCalls++;
    if (failure != null) {
      throw failure!;
    }
    view = _letting(canExtend: false, extended: true);
  }
}

Future<_Lock> _open(
  WidgetTester tester,
  LettingView view, {
  int meId = 2,
}) async {
  tester.view.physicalSize = const Size(1200, 3200);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);
  final lock = _Lock(view);
  await tester.pumpWidget(
    host(
      ProviderScope(
        overrides: [
          lockRepositoryProvider.overrideWithValue(lock),
          handoverRepositoryProvider.overrideWithValue(
            FakeHandoverRepository(),
          ),
          settingsRepositoryProvider.overrideWithValue(
            FakeSettingsRepository(
              MemberProfile(
                id: meId,
                name: 'Someone',
                phone: '+2348031234567',
                phoneVerified: true,
                kind: 'member',
                workspaceId: 1,
              ),
            ),
          ),
        ],
        child: const KeyHandoverScreen(ref: 'MG-8F3K'),
      ),
    ),
  );
  await tester.pumpAndSettle();
  return lock;
}

void main() {
  test('Lagos time is UTC+1 whatever zone the input carries', () {
    expect(
      lagosTime(DateTime.utc(2026, 11, 29, 19, 19)),
      'Sun 29 Nov, 8:19 pm',
    );
    expect(
      lagosTime(DateTime.parse('2026-11-29T20:19:32+01:00')),
      'Sun 29 Nov, 8:19 pm',
    );
    expect(lagosTime(DateTime.utc(2026, 12, 1, 23, 5)), 'Wed 2 Dec, 12:05 am');
  });

  testWidgets('the card names the window and its end in Lagos time', (
    tester,
  ) async {
    await _open(tester, _letting());
    expect(find.byKey(const Key('window-card')), findsOneWidget);
    expect(find.text('Pickup window'), findsOneWidget);
    expect(find.textContaining('Sun 29 Nov, 8:19 pm'), findsOneWidget);
    expect(find.textContaining('Lagos time'), findsOneWidget);
  });

  testWidgets(
    'the card shows the server sentence, never 48 hours after arrival',
    (tester) async {
      await _open(tester, _letting());
      expect(
        find.text('Pick up by Sun 29 Nov, 8:19 pm (Lagos time)'),
        findsOneWidget,
      );
      expect(find.textContaining('Time left'), findsOneWidget);
      // Only the extension button may name 48 hours.
      final texts = tester
          .widgetList<Text>(find.byType(Text))
          .map((t) => t.data ?? '');
      expect(texts.where((t) => RegExp(r'48 ?h').hasMatch(t)).toList(), [
        'Extend by 48 hours',
      ]);
      expect(find.textContaining('after arrival'), findsNothing);
    },
  );

  testWidgets('the tenant extends once; the button is gone after', (
    tester,
  ) async {
    final lock = await _open(tester, _letting());
    await tester.tap(find.byKey(const Key('window-extend')));
    await tester.pumpAndSettle();
    expect(lock.extendCalls, 1);
    expect(find.byKey(const Key('window-extend')), findsNothing);
    expect(find.text('Extended once'), findsOneWidget);
  });

  testWidgets('no button once extended', (tester) async {
    await _open(tester, _letting(canExtend: false, extended: true));
    expect(find.byKey(const Key('window-extend')), findsNothing);
    expect(find.byKey(const Key('window-card')), findsOneWidget);
  });

  testWidgets('the landlord sees the window but not the extend button', (
    tester,
  ) async {
    await _open(tester, _letting(), meId: 1);
    expect(find.byKey(const Key('window-card')), findsOneWidget);
    expect(find.byKey(const Key('window-extend')), findsNothing);
  });

  testWidgets('a refused extension shows the server words', (tester) async {
    final lock = await _open(tester, _letting());
    lock.failure = const ApiFailure(
      code: 'STATE_RULE_VIOLATION',
      message: 'You already extended this window.',
    );
    await tester.tap(find.byKey(const Key('window-extend')));
    await tester.pumpAndSettle();
    expect(find.text('You already extended this window.'), findsOneWidget);
  });
}
