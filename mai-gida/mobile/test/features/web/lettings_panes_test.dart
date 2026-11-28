import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/files/file_saver_provider.dart';
import 'package:maigida_mobile/features/checkout/data/checkout_repository.dart';
import 'package:maigida_mobile/features/checkout/data/virtual_account.dart';
import 'package:maigida_mobile/features/checkout/providers/checkout_providers.dart';
import 'package:maigida_mobile/features/handover/providers/handover_providers.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:material_ui/material_ui.dart';

import '../m3_5_handover_dispute_hub_screens_test.dart'
    show FakeHandoverRepository, FakeLockRepository, sampleLetting;
import '../../support/media_fakes.dart' show FakeFileSaver;
import 'p2_harness.dart';

class _Checkout extends CheckoutRepository {
  _Checkout() : super(Dio());

  @override
  Future<VirtualAccount> issue(String ref) async => VirtualAccount.fromJson({
    'bank_name': 'Wema Bank',
    'account_number': '9000263240',
    'account_name': 'MAIGIDA HOLDS FBO',
    'expected_minor': 120000000,
    'expected_display': '₦1,200,000',
    'status': 'pending',
    'transfer': {
      'state': 'partial',
      'pending_minor': 50000000,
      'pending_display': '₦500,000',
      'remaining_minor': 70000000,
      'remaining_display': '₦700,000',
      'refunds': [],
    },
  }).withRemaining(const Duration(hours: 18));
}

void main() {
  keypadBadgeTests();
  const ref = 'MG-8F3K';

  Future<(P2, FakeHandoverRepository)> open(
    WidgetTester tester,
    double w,
    String step, {
    bool dark = false,
    String deal = 'arrived',
    bool receipt = false,
    FakeFileSaver? saver,
  }) async {
    final h = FakeHandoverRepository();
    final p = await pumpAt(
      tester,
      width: w,
      height: 1000,
      path: '/lettings/$ref/$step',
      dark: dark,
      extra: [
        lockRepositoryProvider.overrideWithValue(
          FakeLockRepository(
            sampleLetting(dealState: deal, receiptReady: receipt),
          ),
        ),
        handoverRepositoryProvider.overrideWithValue(h),
        checkoutRepositoryProvider.overrideWithValue(_Checkout()),
        if (saver != null) fileSaverProvider.overrideWithValue(saver),
      ],
    );
    return (p, h);
  }

  for (final w in [720.0, 1024.0, 1440.0]) {
    for (final dark in [false, true]) {
      testWidgets('${w.toInt()}${dark ? ' dark' : ''}: lock opens as a pane', (
        tester,
      ) async {
        final (p, _) = await open(tester, w, 'lock', dark: dark);
        expect(p.location, '/lettings/$ref?pane=lock');
        expect(find.byKey(const Key('pane-lock')), findsOneWidget);
        // The letting stays beside it on a full workspace.
        expect(
          find.byKey(const Key('detail-title')),
          w >= 1280 ? findsOneWidget : findsNothing,
        );
      });
    }
  }

  testWidgets('the pane closes back to the letting', (tester) async {
    final (p, _) = await open(tester, 1440, 'lock');
    await tester.tap(find.byKey(const Key('pane-close')));
    await settle(tester);
    expect(p.location, '/lettings/$ref');
    expect(find.byKey(const Key('pane-lock')), findsNothing);
  });

  testWidgets('390 keeps the phone route', (tester) async {
    final (p, _) = await open(tester, 390, 'lock');
    expect(p.location, '/lettings/$ref/lock');
    expect(find.byKey(const Key('pane-lock')), findsNothing);
  });

  testWidgets('pay by transfer: account card and what is still to send', (
    tester,
  ) async {
    await open(tester, 1440, 'checkout');
    expect(find.byKey(const Key('pane-checkout')), findsOneWidget);
    expect(find.textContaining('₦700,000'), findsWidgets);
  });

  testWidgets(
    'the keypad pane has empty wells and never shows or fetches a code',
    (tester) async {
      final (_, h) = await open(tester, 1440, 'keypad', deal: 'arrived');
      expect(find.byKey(const Key('pane-keypad')), findsOneWidget);
      expect(find.byKey(const Key('key-1')), findsOneWidget);
      expect(find.text('·'), findsNWidgets(4));
      expect(h.revealCalls, 0);
      expect(find.text('4829'), findsNothing);
      expect(find.text('7314'), findsNothing);
      for (final d in ['4', '8', '2', '9']) {
        await tester.tap(find.byKey(Key('key-$d')));
        await settle(tester);
      }
      expect(h.submitCalls, 1);
      expect(h.lastKind, 'release');
      expect(h.revealCalls, 0);
    },
  );

  testWidgets('the tenant sees the codes, and they hide after 30 seconds', (
    tester,
  ) async {
    final (_, h) = await open(tester, 1440, 'codes');
    expect(find.byKey(const Key('pane-codes')), findsOneWidget);
    expect(h.revealCalls, 0);
    await tester.tap(find.byKey(const Key('codes-open')));
    await settle(tester);
    expect(find.byKey(const Key('code-release')), findsOneWidget);
    expect(find.text('4829'), findsOneWidget);
    await tester.pump(const Duration(seconds: 29));
    expect(find.text('4829'), findsOneWidget);
    await tester.pump(const Duration(seconds: 2));
    expect(find.byKey(const Key('codes-hidden')), findsOneWidget);
    expect(find.text('4829'), findsNothing);
    expect(find.text('7314'), findsNothing);
    await tester.tap(find.byKey(const Key('codes-show')));
    await settle(tester);
    expect(find.text('4829'), findsOneWidget);
    expect(h.revealCalls, greaterThan(0));
  });

  testWidgets('the phone keeps the codes up', (tester) async {
    await open(tester, 390, 'codes');
    await tester.tap(find.byKey(const Key('codes-open')));
    await settle(tester);
    await tester.pump(const Duration(seconds: 35));
    expect(find.byKey(const Key('codes-hidden')), findsNothing);
    expect(find.text('4829'), findsOneWidget);
  });

  testWidgets('the receipt pane downloads the PDF', (tester) async {
    final saver = FakeFileSaver();
    await open(
      tester,
      1440,
      'receipt',
      deal: 'completed_released',
      receipt: true,
      saver: saver,
    );
    expect(find.byKey(const Key('pane-receipt')), findsOneWidget);
    await tester.tap(find.byKey(const Key('download-receipt')));
    await settle(tester);
    expect(saver.saved, hasLength(1));
  });
}

void keypadBadgeTests() {
  Future<void> open(WidgetTester tester, String? role) async {
    final view = LettingView.fromJson({
      'ref': 'MG-8F3K',
      'state': 'draft',
      'deal_state': 'arrived',
      'rent_minor': 120000000,
      'total_hold_minor': 120000000,
      'rent_display': '₦1,200,000',
      'total_hold_display': '₦1,200,000',
      'my_role': ?role,
    });
    await pumpAt(
      tester,
      width: 1440,
      height: 1000,
      path: '/lettings/MG-8F3K/keypad',
      extra: [
        lockRepositoryProvider.overrideWithValue(FakeLockRepository(view)),
        handoverRepositoryProvider.overrideWithValue(FakeHandoverRepository()),
      ],
    );
  }

  testWidgets('Enter Code says Caretaker for a caretaker', (tester) async {
    await open(tester, 'caretaker');
    expect(find.text('Caretaker'), findsWidgets);
    expect(find.text('Agent'), findsNothing);
  });

  testWidgets('Enter Code says Agent for an agent or an older server', (
    tester,
  ) async {
    await open(tester, 'agent');
    expect(find.text('Agent'), findsWidgets);
    await open(tester, null);
    expect(find.text('Agent'), findsWidgets);
  });
}
