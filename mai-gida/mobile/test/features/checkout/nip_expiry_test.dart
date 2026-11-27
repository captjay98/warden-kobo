import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/checkout/data/checkout_repository.dart';
import 'package:maigida_mobile/features/checkout/data/virtual_account.dart';
import 'package:maigida_mobile/features/checkout/presentation/nip_checkout_screen.dart';
import 'package:maigida_mobile/features/checkout/providers/checkout_providers.dart';
import 'package:material_ui/material_ui.dart';

/// Screen 11 header countdown (fix-3-server-rules.md section 2): `expires_at` is 30 minutes after issue.
VirtualAccount _account(
  String number, {
  Duration? remaining = const Duration(minutes: 30),
  String status = 'pending',
}) => VirtualAccount(
  bankName: 'Wema Bank',
  accountNumber: number,
  accountName: 'MaiGida Escrow / MG-8F3K',
  expectedMinor: 132000000,
  expectedDisplay: '₦1,320,000',
  status: status,
  remaining: remaining,
);

class _Repo extends CheckoutRepository {
  _Repo(this.accounts) : super(Dio());

  /// Handed out one per `issue` call; the last one repeats.
  final List<Object> accounts;
  int issueCalls = 0;

  @override
  Future<VirtualAccount> issue(String ref) async {
    final next =
        accounts[issueCalls < accounts.length
            ? issueCalls
            : accounts.length - 1];
    issueCalls++;
    if (next is ApiFailure) {
      throw next;
    }

    return next as VirtualAccount;
  }
}

Future<void> _open(
  WidgetTester tester,
  _Repo repo,
  DateTime Function() now,
) async {
  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        checkoutRepositoryProvider.overrideWithValue(repo),
        nowProvider.overrideWithValue(now),
      ],
      child: MaterialApp(
        theme: AppTheme.light(),
        home: const NipCheckoutScreen(ref: 'MG-8F3K'),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

void main() {
  group('11 NIP transfer expiry', () {
    testWidgets('the header pill counts down mm:ss from the server expiry', (
      tester,
    ) async {
      var now = DateTime(2026, 11, 27, 20);
      final repo = _Repo([
        _account(
          '9910283741',
          remaining: const Duration(minutes: 29, seconds: 45),
        ),
      ]);
      await _open(tester, repo, () => now);

      expect(find.text('29:45'), findsOneWidget);
      expect(find.text('Pending'), findsNothing);

      now = now.add(const Duration(minutes: 1, seconds: 5));
      await tester.pump(const Duration(seconds: 1));
      expect(find.text('28:40'), findsOneWidget);
      expect(repo.issueCalls, 1);
    });

    testWidgets('at zero it asks checkout again and shows the fresh account', (
      tester,
    ) async {
      var now = DateTime(2026, 11, 27, 20);
      final repo = _Repo([
        _account('9910283741', remaining: const Duration(seconds: 2)),
        _account('7720194456'),
      ]);
      await _open(tester, repo, () => now);
      expect(find.text('9910 283 741'), findsOneWidget);

      now = now.add(const Duration(seconds: 2));
      await tester.pump(const Duration(seconds: 1));
      await tester.pumpAndSettle();

      expect(repo.issueCalls, 2);
      expect(find.text('7720 194 456'), findsOneWidget);
      expect(find.text('9910 283 741'), findsNothing);
      expect(find.text('30:00'), findsOneWidget);
      expect(
        find.byKey(const Key('nip-expired-notice')),
        findsOneWidget,
        reason: 'the tenant is told why the number changed',
      );
    });

    testWidgets('a refresh that still reports zero is not retried in a loop', (
      tester,
    ) async {
      var now = DateTime(2026, 11, 27, 20);
      final repo = _Repo([_account('9910283741', remaining: Duration.zero)]);
      await _open(tester, repo, () => now);

      for (var i = 0; i < 5; i++) {
        now = now.add(const Duration(seconds: 1));
        await tester.pump(const Duration(seconds: 1));
      }
      await tester.pumpAndSettle();

      expect(repo.issueCalls, 2, reason: 'one refresh, then it waits');
      expect(find.text('00:00'), findsOneWidget);
    });

    testWidgets('a funded account shows Received and no countdown', (
      tester,
    ) async {
      final repo = _Repo([_account('9910283741', status: 'funded')]);
      await _open(tester, repo, DateTime.now);

      expect(find.text('Received'), findsOneWidget);
      expect(find.text('30:00'), findsNothing);
    });

    testWidgets('shows the server message when the fresh account is refused', (
      tester,
    ) async {
      var now = DateTime(2026, 11, 27, 20);
      final repo = _Repo([
        _account('9910283741', remaining: const Duration(seconds: 1)),
        const ApiFailure(
          code: 'ACCOUNT_EXPIRED',
          message:
              'This account expired after 30 minutes. No money was taken in.',
        ),
      ]);
      await _open(tester, repo, () => now);

      now = now.add(const Duration(seconds: 1));
      await tester.pump(const Duration(seconds: 1));
      await tester.pumpAndSettle();

      expect(
        find.text(
          'This account expired after 30 minutes. No money was taken in.',
        ),
        findsOneWidget,
      );
    });

    test('repository turns the Date header and expires_at into time left', () {
      final left = remainingFrom(
        expiresAt: '2026-11-27T21:00:00+01:00',
        serverDate: 'Fri, 27 Nov 2026 19:30:15 GMT',
      );
      expect(left, const Duration(minutes: 29, seconds: 45));

      // A skewed server clock (Time Machine) can never show more than the 30-minute window or less than zero.
      expect(
        remainingFrom(
          expiresAt: '2026-12-27T21:00:00+01:00',
          serverDate: 'Fri, 27 Nov 2026 19:30:15 GMT',
        ),
        const Duration(minutes: 30),
      );
      expect(
        remainingFrom(
          expiresAt: '2026-11-27T21:00:00+01:00',
          serverDate: 'Fri, 27 Nov 2026 22:00:00 GMT',
        ),
        Duration.zero,
      );
      expect(remainingFrom(expiresAt: null, serverDate: null), isNull);
    });
  });
}
