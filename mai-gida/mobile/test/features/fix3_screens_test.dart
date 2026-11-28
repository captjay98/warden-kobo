import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/features/auth/presentation/verify_otp_screen.dart';
import 'package:maigida_mobile/features/lettings/presentation/mock_parts.dart';
import 'package:maigida_mobile/features/handover/presentation/handover_parts.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/verification/presentation/bank_kyc_screen.dart';
import 'package:maigida_mobile/features/verification/providers/verification_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../support/fakes.dart';
import '../support/screen_harness.dart';

/// Fix round 3 for screens 01-10, 12, 14, 17 (docs/ui/flutter-web/rebuild/fix-3-screens.md).
void main() {
  group('03 · verify number', () {
    testWidgets('a phone typed without its leading 0 reads 0803 563 4515', (
      tester,
    ) async {
      await pumpScreen(tester, const VerifyOtpScreen(phone: '8035634515'));

      expect(find.text('0803 563 4515'), findsOneWidget);
    });
  });

  group('04 · payout bank', () {
    testWidgets('the strip shows the number the member typed, in full', (
      tester,
    ) async {
      final repo = FakeVerificationRepository()..resolvedName = 'Aisha Bello';
      await pumpScreen(
        tester,
        const BankKycScreen(),
        overrides: [verificationRepositoryProvider.overrideWithValue(repo)],
      );
      await tester.tap(find.byKey(const Key('bank.pill.044')));
      await tester.pumpAndSettle();
      await tester.enterText(
        find.byKey(const Key('bank.accountNumber')),
        '0041928821',
      );
      await tester.pumpAndSettle();

      expect(find.textContaining('· 0041928821'), findsOneWidget);
    });
  });

  group('dock caption (05, 06, 07, 08)', () {
    testWidgets('is 12 px on the page line height 1.4, as the mock', (
      tester,
    ) async {
      await pumpScreen(
        tester,
        Scaffold(
          body: MockDock(label: 'Go', onPressed: () {}, caption: 'A caption'),
        ),
      );

      final style = tester.widget<Text>(find.text('A caption')).style!;
      expect(style.fontSize, 12);
      expect(style.height, 1.4);
    });
  });

  group('17 · receipt chip', () {
    testWidgets('the Stamped chip is 3 + 16.8 + 3 px tall, as the mock .chip', (
      tester,
    ) async {
      await pumpScreen(
        tester,
        const Scaffold(body: Center(child: HChip('Stamped'))),
      );

      expect(tester.getSize(find.byType(HChip)).height, closeTo(22.8, 0.3));
    });
  });

  group('10 · picture tag', () {
    LettingView view({String title = '2-bed flat, Barnawa GRA'}) =>
        LettingView.fromJson(
          {'ref': 'MG-1'},
          listing: {'title': title, 'neighborhood': 'Barnawa GRA'},
        );

    test('prints the area once when the title already names it', () {
      expect(view().propertyLabel, '2-bed flat, Barnawa GRA');
    });

    test('adds the area when the title does not name it', () {
      expect(
        view(title: '2-bed flat').propertyLabel,
        '2-bed flat · Barnawa GRA',
      );
    });
  });
}
