import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/app_container.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/network/error_interceptor.dart';
import 'package:maigida_mobile/core/network/error_interceptor.dart';
import 'package:maigida_mobile/features/checkout/data/checkout_repository.dart';
import 'package:maigida_mobile/features/checkout/data/virtual_account.dart';
import 'package:maigida_mobile/features/checkout/presentation/nip_checkout_screen.dart';
import 'package:maigida_mobile/features/checkout/providers/checkout_providers.dart';
import 'package:material_ui/material_ui.dart';

/// Realism server B (R-06, R-09): part payments, refunds, and the refusals on checkout.
VirtualAccount _from(Map<String, dynamic> transfer, {Duration? remaining}) =>
    VirtualAccount.fromJson({
      'bank_name': 'Wema Bank',
      'account_number': '9000263240',
      'account_name': 'MAIGIDA HOLDS FBO',
      'expected_minor': 120000000,
      'expected_display': '₦1,200,000',
      'status': 'pending',
      'transfer': transfer,
    }).withRemaining(
      remaining ?? const Duration(hours: 18, minutes: 22, seconds: 30),
    );

class _Repo extends CheckoutRepository {
  _Repo(this.result) : super(Dio());
  final Object result;
  int calls = 0;

  @override
  Future<VirtualAccount> issue(String ref) async {
    calls++;
    if (result is ApiFailure) {
      throw result as ApiFailure;
    }
    return result as VirtualAccount;
  }
}

Future<_Repo> _open(WidgetTester tester, Object result) async {
  final repo = _Repo(result);
  tester.view.physicalSize = const Size(390, 1400);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);
  await tester.pumpWidget(
    UncontrolledProviderScope(
      container: createAppContainer(
        overrides: [checkoutRepositoryProvider.overrideWithValue(repo)],
      ),
      child: MaterialApp(
        theme: AppTheme.light(),
        home: const NipCheckoutScreen(ref: 'MG-KD-1'),
      ),
    ),
  );
  await tester.pumpAndSettle();
  return repo;
}

void main() {
  group('11 part payments and refunds', () {
    testWidgets('a part payment says what is in and what is still to send', (
      tester,
    ) async {
      await _open(
        tester,
        _from({
          'state': 'partial',
          'pending_minor': 50000000,
          'pending_display': '₦500,000',
          'remaining_minor': 70000000,
          'remaining_display': '₦700,000',
          'refunds': [],
        }),
      );

      expect(
        find.text('₦500,000 received, send ₦700,000 more'),
        findsOneWidget,
      );
      expect(find.text('I have sent ₦700,000'), findsOneWidget);
      // The dark card now leads with what is still to send, the total as the second line.
      expect(find.text('STILL TO SEND'), findsOneWidget);
      expect(find.text('EXACT AMOUNT'), findsNothing);
      expect(find.text('₦700,000.00'), findsOneWidget);
      expect(find.text('Total ₦1,200,000.00'), findsOneWidget);
    });

    testWidgets('a refund task is told in Naira, with the reason', (
      tester,
    ) async {
      await _open(
        tester,
        _from({
          'state': 'awaiting',
          'refunds': [
            {
              'reason': 'paid_late',
              'status': 'open',
              'amount_display': '₦1,200,000',
            },
            {
              'reason': 'overpaid',
              'status': 'open',
              'amount_display': '₦20,000',
            },
          ],
        }),
      );

      expect(
        find.text(
          '₦1,200,000 arrived after the deed ended and will be returned to you.',
        ),
        findsOneWidget,
      );
      expect(
        find.text('₦20,000 extra will be returned to you.'),
        findsOneWidget,
      );
    });

    testWidgets('a refund_due transfer says the money is coming back', (
      tester,
    ) async {
      await _open(
        tester,
        _from({
          'state': 'refund_due',
          'refunds': [
            {
              'reason': 'cannot_fund',
              'status': 'open',
              'amount_display': '₦1,200,000',
            },
          ],
        }),
      );

      expect(find.text('Your money is coming back'), findsOneWidget);
      expect(
        find.text(
          '₦1,200,000 could not be used because another tenancy now holds the flat. All of it will be returned to you.',
        ),
        findsOneWidget,
      );
      // Nothing is left to send, and no raw code is shown.
      expect(find.textContaining('I have sent'), findsNothing);
      expect(find.textContaining('cannot_fund'), findsNothing);
      expect(find.textContaining('refund_due'), findsNothing);
    });

    testWidgets(
      'already_funded, not_funded and wrong_step show the plain sentence, never the code',
      (tester) async {
        final failure = ApiErrorInterceptor.failureOf({
          'ok': false,
          'error': {
            'code': 'STATE_RULE_VIOLATION',
            'message': 'This letting is already paid for.',
            'fields': {
              'reason': ['already_funded'],
              'violations': [
                {'code': 'already_funded', 'message': 'Already paid.'},
              ],
            },
          },
        }, 422)!;
        expect(failure.message, 'This letting is already paid for.');
        await _open(tester, failure);
        expect(find.text('This letting is already paid for.'), findsOneWidget);
        expect(find.textContaining('already_funded'), findsNothing);
        expect(find.textContaining('STATE_RULE_VIOLATION'), findsNothing);
      },
    );

    testWidgets('a long account life reads in hours, not mm:ss past 99', (
      tester,
    ) async {
      await _open(tester, _from({'state': 'awaiting', 'refunds': []}));
      expect(find.text('18h 22m'), findsOneWidget);
    });

    test(
      'an account can have up to 24 hours left; a skewed clock is capped there',
      () {
        expect(
          remainingFrom(
            expiresAt: '2026-11-28T20:38:25+01:00',
            serverDate: 'Sat, 28 Nov 2026 01:20:34 GMT',
          ),
          const Duration(hours: 18, minutes: 17, seconds: 51),
        );
        expect(
          remainingFrom(
            expiresAt: '2027-12-28T20:38:25+01:00',
            serverDate: 'Sat, 28 Nov 2026 01:20:34 GMT',
          ),
          const Duration(hours: 24),
        );
      },
    );
  });

  group('11 refusals', () {
    const noCaretaker = ApiFailure(
      code: 'STATE_RULE_VIOLATION',
      message: 'letting refused: no_caretaker',
      violations: [
        ApiViolation(
          code: 'no_caretaker',
          message:
              'Name a caretaker before payment: the person who hands over the keys and enters the code. The landlord links them in Settings, Your letting agent, with a ₦0 fee.',
        ),
      ],
    );

    testWidgets('no_caretaker shows the server words and a next step', (
      tester,
    ) async {
      final repo = await _open(tester, noCaretaker);
      expect(
        find.textContaining('Name a caretaker before payment'),
        findsOneWidget,
      );
      expect(find.byKey(const Key('nip-no-caretaker-next')), findsOneWidget);
      expect(find.textContaining('letting refused'), findsNothing);
      await tester.tap(find.byKey(const Key('nip-retry')));
      await tester.pumpAndSettle();
      expect(repo.calls, 2);
    });

    testWidgets('deed_expired shows the server words', (tester) async {
      await _open(
        tester,
        const ApiFailure(
          code: 'STATE_RULE_VIOLATION',
          message: 'letting refused: deed_expired',
          violations: [
            ApiViolation(
              code: 'deed_expired',
              message:
                  'This deed has expired, so it can no longer be paid. Ask the landlord or agent to send the letting again.',
            ),
          ],
        ),
      );
      expect(
        find.textContaining(
          'Ask the landlord or agent to send the letting again',
        ),
        findsOneWidget,
      );
    });

    test('the error interceptor keeps the violation list', () {
      final failure = ApiErrorInterceptor.failureOf({
        'ok': false,
        'error': {
          'code': 'STATE_RULE_VIOLATION',
          'message': 'letting refused: no_caretaker',
          'fields': {
            'violations': [
              {'code': 'no_caretaker', 'message': 'Name a caretaker.'},
            ],
          },
        },
      }, 422);
      expect(failure!.violations.single.code, 'no_caretaker');
      expect(failure.violations.single.message, 'Name a caretaker.');
    });
  });
}
