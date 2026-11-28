import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/media/media_providers.dart';
import 'package:maigida_mobile/features/verification/providers/verification_providers.dart';
import 'package:maigida_mobile/features/verification/presentation/bank_kyc_screen.dart';
import 'package:maigida_mobile/features/verification/presentation/property_proof_screen.dart';
import 'package:maigida_mobile/features/verification/presentation/widgets/proof_parts.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import '../../support/media_fakes.dart';
import '../../support/screen_harness.dart';

void main() {
  group('04 Payout Bank (NUBAN + NIN)', () {
    testWidgets(
      'verifies the NUBAN/NIN, shows the matched owner, then continues to proof',
      (tester) async {
        final repo = FakeVerificationRepository()..resolvedName = 'Aisha Bello';
        await pumpScreen(
          tester,
          const BankKycScreen(),
          overrides: [verificationRepositoryProvider.overrideWithValue(repo)],
        );

        expect(find.text('Payout Bank'), findsOneWidget);
        await tester.tap(find.byKey(const Key('bank.pill.058')));
        await tester.pumpAndSettle();
        await tester.enterText(
          find.byKey(const Key('bank.accountNumber')),
          '0123456789',
        );
        await tester.pumpAndSettle();
        // The name resolves from the NUBAN alone, before anything is saved.
        expect(repo.resolveCalls.single, {
          'bank': '058',
          'account_number': '0123456789',
        });
        expect(find.text('Aisha Bello'), findsOneWidget);
        expect(find.text('Matched'), findsOneWidget);
        expect(repo.bankCalls, isEmpty);
        await tester.enterText(
          find.byKey(const Key('bank.nin')),
          '12345678901',
        );
        await tester.tap(find.byKey(const Key('bank.submit')));
        await tester.pumpAndSettle();

        expect(repo.bankCalls.single, {
          'bank': '058',
          'account_number': '0123456789',
          'nin': '12345678901',
        });

        // The matched strip appears (masked account, never the full NUBAN) and Continue advances.
        expect(find.byKey(const Key('bank.matched')), findsOneWidget);
        expect(
          find.descendant(
            of: find.byKey(const Key('bank.matched')),
            matching: find.text('Aisha Bello'),
          ),
          findsOneWidget,
        );
        expect(find.text('AB'), findsOneWidget);
        expect(find.text('Matched'), findsOneWidget);
        await tester.tap(find.byKey(const Key('bank.continue')));
        await tester.pumpAndSettle();
        expect(find.text('PROOF_NEXT'), findsOneWidget);
      },
    );

    testWidgets(
      'a name that is not the member\'s is flagged, and a refused save is shown',
      (tester) async {
        final repo = FakeVerificationRepository()
          ..resolvedName = 'Someone Else'
          ..resolvedMatchesProfile = false;
        await pumpScreen(
          tester,
          const BankKycScreen(),
          overrides: [verificationRepositoryProvider.overrideWithValue(repo)],
        );

        await tester.tap(find.byKey(const Key('bank.pill.058')));
        await tester.pumpAndSettle();
        await tester.enterText(
          find.byKey(const Key('bank.accountNumber')),
          '0123456789',
        );
        await tester.pumpAndSettle();
        expect(find.text('Someone Else'), findsOneWidget);
        expect(find.text('Matched'), findsNothing);
        expect(find.text('Not your name'), findsOneWidget);

        repo.bankError = const ApiFailure(
          code: 'VALIDATION_ERROR',
          message: 'The account name does not match the NIN holder.',
        );
        await tester.enterText(
          find.byKey(const Key('bank.nin')),
          '12345678901',
        );
        await tester.tap(find.byKey(const Key('bank.submit')));
        await tester.pumpAndSettle();

        expect(
          find.text('The account name does not match the NIN holder.'),
          findsOneWidget,
        );
        expect(find.byKey(const Key('bank.continue')), findsNothing);
      },
    );

    group('bank picker (R-01) and wording (R-02, R-03)', () {
      Future<FakeVerificationRepository> pump(WidgetTester tester) async {
        final repo = FakeVerificationRepository()..resolvedName = 'Aisha Bello';
        await pumpScreen(
          tester,
          const BankKycScreen(),
          overrides: [verificationRepositoryProvider.overrideWithValue(repo)],
        );
        return repo;
      }

      testWidgets(
        'shows the popular banks as chips, none preselected, and a More banks chip',
        (tester) async {
          await pump(tester);
          expect(find.byKey(const Key('bank.pill.044')), findsOneWidget);
          expect(find.byKey(const Key('bank.pill.999991')), findsOneWidget);
          expect(find.byKey(const Key('bank.pill.301')), findsNothing);
          expect(find.byKey(const Key('bank.more')), findsOneWidget);
          // Typing a NUBAN with no bank chosen looks nothing up.
          final repo = await pump(tester);
          await tester.enterText(
            find.byKey(const Key('bank.accountNumber')),
            '0123456789',
          );
          await tester.pumpAndSettle();
          expect(repo.resolveCalls, isEmpty);
          expect(find.text('Choose your bank first.'), findsOneWidget);
        },
      );

      testWidgets(
        'More banks opens a searchable list of every bank and the pick is used',
        (tester) async {
          final repo = await pump(tester);
          await tester.tap(find.byKey(const Key('bank.more')));
          await tester.pumpAndSettle();
          expect(find.byKey(const Key('bank.row.301')), findsOneWidget);
          await tester.enterText(find.byKey(const Key('bank.search')), 'taj');
          await tester.pumpAndSettle();
          expect(find.byKey(const Key('bank.row.301')), findsNothing);
          await tester.tap(find.byKey(const Key('bank.row.000026')));
          await tester.pumpAndSettle();
          // The pick shows as its own selected chip.
          expect(find.byKey(const Key('bank.pill.000026')), findsOneWidget);
          await tester.enterText(
            find.byKey(const Key('bank.accountNumber')),
            '0123456789',
          );
          await tester.pumpAndSettle();
          expect(repo.resolveCalls.single['bank'], '000026');
        },
      );

      testWidgets(
        'says Bank name matched from the server label, never NIN verified',
        (tester) async {
          final repo = await pump(tester);
          repo.identityLabel = 'Bank name matched';
          await tester.tap(find.byKey(const Key('bank.pill.058')));
          await tester.pumpAndSettle();
          await tester.enterText(
            find.byKey(const Key('bank.accountNumber')),
            '0123456789',
          );
          await tester.pumpAndSettle();
          await tester.enterText(
            find.byKey(const Key('bank.nin')),
            '12345678901',
          );
          await tester.tap(find.byKey(const Key('bank.submit')));
          await tester.pumpAndSettle();
          expect(find.text('Bank name matched'), findsOneWidget);
          expect(find.textContaining('NIN verified'), findsNothing);
        },
      );

      testWidgets(
        'the mismatch is red, spaced, on one line, with the next step',
        (tester) async {
          final repo = await pump(tester);
          repo
            ..resolvedMatchesProfile = false
            ..resolvedNameMatch = 'mismatch'
            ..resolvedNextStep = 'Use an account in your own name.';
          await tester.tap(find.byKey(const Key('bank.pill.058')));
          await tester.pumpAndSettle();
          await tester.enterText(
            find.byKey(const Key('bank.accountNumber')),
            '0123456789',
          );
          await tester.pumpAndSettle();

          final chip = tester.widget<TubaliStatusChip>(
            find.widgetWithText(TubaliStatusChip, 'Not your name'),
          );
          expect(chip.ok, isFalse);
          expect(find.text('Use an account in your own name.'), findsOneWidget);
          final reason = tester.getTopLeft(
            find.byKey(const Key('bank.nameReason')),
          );
          final strip = tester.getBottomLeft(
            find.byKey(const Key('bank.matched')),
          );
          expect(reason.dy - strip.dy, greaterThanOrEqualTo(8));
          final detail = tester.renderObject<RenderBox>(
            find.textContaining('· 0123456789'),
          );
          expect(detail.size.height, lessThan(20)); // one line
        },
      );

      testWidgets('shows the server reason when the name does not match', (
        tester,
      ) async {
        final repo = await pump(tester);
        repo
          ..resolvedMatchesProfile = false
          ..resolvedNameMatch = 'mismatch';
        await tester.tap(find.byKey(const Key('bank.pill.058')));
        await tester.pumpAndSettle();
        await tester.enterText(
          find.byKey(const Key('bank.accountNumber')),
          '0123456789',
        );
        await tester.pumpAndSettle();
        expect(find.byKey(const Key('bank.nameReason')), findsOneWidget);
        expect(find.textContaining('mismatch'), findsOneWidget);
        repo.bankError = const ApiFailure(
          code: 'STATE_RULE_VIOLATION',
          message:
              'verification refused: name_mismatch the account name does not match the NIN/BVN holder',
        );
        await tester.enterText(
          find.byKey(const Key('bank.nin')),
          '12345678901',
        );
        await tester.tap(find.byKey(const Key('bank.submit')));
        await tester.pumpAndSettle();
        expect(
          find.text('The account name does not match the NIN/BVN holder'),
          findsOneWidget,
        );
      });

      testWidgets(
        'shows the server next_step when the account is not in the member\'s name',
        (tester) async {
          final repo = await pump(tester);
          await tester.tap(find.byKey(const Key('bank.pill.058')));
          await tester.pumpAndSettle();
          await tester.enterText(
            find.byKey(const Key('bank.accountNumber')),
            '0123456789',
          );
          await tester.pumpAndSettle();
          repo.bankError = const ApiFailure(
            code: 'STATE_RULE_VIOLATION',
            message: 'This account is not in your own name.',
            fields: {
              'reason': ['name_mismatch'],
              'next_step': [
                'Use an account in your own name, or ask the holder to sign up.',
              ],
            },
          );
          await tester.enterText(
            find.byKey(const Key('bank.nin')),
            '12345678901',
          );
          await tester.tap(find.byKey(const Key('bank.submit')));
          await tester.pumpAndSettle();
          expect(
            find.text(
              'Use an account in your own name, or ask the holder to sign up.',
            ),
            findsOneWidget,
          );
          expect(repo.bankCalls.single.containsKey('account_name'), isFalse);
        },
      );
    });
  });

  group('05 Flexible 3-Path Property Proof', () {
    testWidgets(
      'Option A — the prepaid meter path verifies and shows the bound flat',
      (tester) async {
        final repo = FakeVerificationRepository();
        await pumpScreen(
          tester,
          const PropertyProofScreen(),
          overrides: [verificationRepositoryProvider.overrideWithValue(repo)],
        );

        // The meter card is the mock's; the other two MG-R4.2 paths sit beside it.
        expect(find.text('KAEDCO'), findsWidgets);
        expect(find.text('Use a utility bill instead'), findsOneWidget);
        expect(find.text('Use a live video instead'), findsOneWidget);
        expect(find.text('Not done'), findsOneWidget);

        await tester.enterText(
          find.byKey(const Key('proof.meterNumber')),
          '4501-8829-310',
        );
        await tester.tap(find.byKey(const Key('proof.submit')));
        await tester.pumpAndSettle();

        expect(repo.meterCalls.single, {
          'disco': 'kaduna-electric',
          'meter_number': '4501-8829-310',
        });
        expect(find.byKey(const Key('proof.result')), findsOneWidget);
        expect(find.textContaining('Aisha Bello'), findsOneWidget);
      },
    );

    testWidgets('a flat in a block sends its unit with the meter (R-08)', (
      tester,
    ) async {
      final repo = FakeVerificationRepository();
      await pumpScreen(
        tester,
        const PropertyProofScreen(),
        overrides: [verificationRepositoryProvider.overrideWithValue(repo)],
      );
      await tester.enterText(
        find.byKey(const Key('proof.meterNumber')),
        '4501-8829-310',
      );
      await tester.enterText(
        find.byKey(const Key('proof.meter.unit')),
        'Flat B',
      );
      await tester.tap(find.byKey(const Key('proof.submit')));
      await tester.pumpAndSettle();

      expect(repo.meterCalls.single['unit_label'], 'Flat B');
      expect(repo.lookupCalls.last['unit_label'], 'Flat B');
    });

    testWidgets(
      'typing a meter shows who it is registered to and its active lettings before anything is bound',
      (tester) async {
        final repo = FakeVerificationRepository()..lookupActiveLettings = 1;
        await pumpScreen(
          tester,
          const PropertyProofScreen(),
          overrides: [verificationRepositoryProvider.overrideWithValue(repo)],
        );

        await tester.enterText(
          find.byKey(const Key('proof.meterNumber')),
          '4501',
        );
        await tester.pumpAndSettle();
        expect(repo.lookupCalls, isEmpty);
        expect(find.byKey(const Key('proof.result')), findsNothing);

        await tester.enterText(
          find.byKey(const Key('proof.meterNumber')),
          '4501-8829-310',
        );
        await tester.pumpAndSettle();

        expect(repo.lookupCalls.last['meter_number'], '4501-8829-310');
        expect(repo.meterCalls, isEmpty);
        expect(
          find.text('Meter matched · 12 Barnawa GRA, Kaduna'),
          findsOneWidget,
        );
        expect(
          find.text(
            'Registered to Aisha Bello · 1 active letting on this meter.',
          ),
          findsOneWidget,
        );
      },
    );

    testWidgets('the NIN + bank name row says Verified once the bank matched', (
      tester,
    ) async {
      final repo = FakeVerificationRepository()..bankIsMatched = true;
      await pumpScreen(
        tester,
        const PropertyProofScreen(),
        overrides: [verificationRepositoryProvider.overrideWithValue(repo)],
      );
      expect(find.text('NIN + Bank Name Match'), findsOneWidget);
      expect(find.text('Verified'), findsOneWidget);
    });

    testWidgets('initials skip a leading title', (tester) async {
      expect(TubaliPersonStrip.initials('Alhaji Musa Bello'), 'MB');
      expect(TubaliPersonStrip.initials('Chinedu Eze'), 'CE');
      expect(TubaliPersonStrip.initials('Ngozi'), 'N');
    });

    testWidgets(
      'Option B — a picked bill photo is uploaded, then its key verifies the address',
      (tester) async {
        final repo = FakeVerificationRepository();
        final media = FakeMediaRepository();
        await pumpScreen(
          tester,
          const PropertyProofScreen(),
          overrides: [
            verificationRepositoryProvider.overrideWithValue(repo),
            mediaRepositoryProvider.overrideWithValue(media),
            mediaPickerProvider.overrideWithValue(
              FakeMediaPicker(samplePhoto('bill.jpg')),
            ),
          ],
        );

        await tester.tap(find.byKey(const Key('proof.tab.bill')));
        await tester.pumpAndSettle();

        // No typed key field any more: a key the member types cannot be a real upload.
        expect(find.byKey(const Key('proof.bill.mediaKey')), findsNothing);
        await tester.tap(find.byKey(const Key('proof.bill.pick')));
        await tester.pumpAndSettle();
        expect(media.calls.single.purpose, 'utility_bill');
        expect(find.text('bill.jpg'), findsOneWidget);

        await tester.enterText(find.byKey(const Key('proof.bill.state')), 'KD');
        await tester.enterText(
          find.byKey(const Key('proof.bill.lga')),
          'Kaduna North',
        );
        await tester.enterText(
          find.byKey(const Key('proof.bill.street')),
          '12 Kachia Road',
        );
        await tester.enterText(
          find.byKey(const Key('proof.bill.unit')),
          'Flat 2B',
        );
        await tester.tap(find.byKey(const Key('proof.submit')));
        await tester.pumpAndSettle();

        expect(
          repo.billCalls.single['media_key'],
          'media/utility_bill/1/abc.jpg',
        );
        expect(repo.billCalls.single['state'], 'KD');
        expect(repo.billCalls.single['street_address'], '12 Kachia Road');
        expect(repo.billCalls.single['unit_label'], 'Flat 2B');
        expect(find.byKey(const Key('proof.result')), findsOneWidget);
      },
    );

    testWidgets('Option B — submitting with no photo picked asks for one', (
      tester,
    ) async {
      final repo = FakeVerificationRepository();
      await pumpScreen(
        tester,
        const PropertyProofScreen(),
        overrides: [verificationRepositoryProvider.overrideWithValue(repo)],
      );
      await tester.tap(find.byKey(const Key('proof.tab.bill')));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('proof.submit')));
      await tester.pumpAndSettle();

      expect(repo.billCalls, isEmpty);
      expect(find.textContaining('Choose a photo of the bill'), findsOneWidget);
    });
  });
}
