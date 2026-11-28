import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/checkout/data/checkout_repository.dart';
import 'package:maigida_mobile/features/checkout/data/virtual_account.dart';
import 'package:maigida_mobile/features/checkout/presentation/nip_checkout_screen.dart';
import 'package:maigida_mobile/features/checkout/providers/checkout_providers.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/lock/data/lock_repository.dart';
import 'package:maigida_mobile/features/lock/presentation/keys_ready_screen.dart';
import 'package:maigida_mobile/features/lock/presentation/landlord_lock_screen.dart';
import 'package:maigida_mobile/features/lock/presentation/pay_parts.dart';
import 'package:maigida_mobile/features/lock/presentation/tenant_deed_review_screen.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';
import 'package:maigida_mobile/features/settings/data/member_profile.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';
import 'package:material_ui/material_ui.dart';

/// A letting exactly as the API shapes it (the ApiV1ContractTest fixtures).
LettingView sampleLetting({String dealState = 'draft'}) => LettingView.fromJson(
  {
    'ref': 'MG-8F3K',
    'state': 'draft',
    'deal_state': dealState,
    'listing_id': 7,
    'tenant_user_id': 2,
    'landlord_user_id': 1,
    'agent_user_id': 3,
    'rent_minor': 120000000,
    'agency_fee_minor': 12000000,
    'legal_fee_minor': 12000000,
    'caution_minor': 5000000,
    'total_hold_minor': 149000000,
    'rent_display': '₦1,200,000',
    'agency_fee_display': '₦120,000',
    'legal_fee_display': '₦120,000',
    'caution_display': '₦50,000',
    'total_hold_display': '₦1,490,000',
    'tenancy_start_date': '2027-01-01',
    'tenancy_end_date': '2027-12-31',
  },
  listing: {
    'title': '2-bed flat, Barnawa GRA',
    'neighborhood': 'Barnawa GRA',
    'city': 'Kaduna',
  },
);

class FakeLockRepository extends LockRepository {
  FakeLockRepository(this.view) : super(Dio());

  LettingView view;
  bool fail = false;
  int approveCalls = 0;
  int flatReadyCalls = 0;

  @override
  Future<LettingView> show(String ref) async {
    if (fail) {
      throw const ApiFailure(
        code: 'NOT_FOUND',
        message: 'This letting was not found.',
      );
    }
    return view;
  }

  @override
  Future<LettingView> approveDeed(String ref) async {
    approveCalls++;
    return view;
  }

  @override
  Future<void> markFlatReady(String ref) async {
    flatReadyCalls++;
  }
}

class FakeCheckoutRepository extends CheckoutRepository {
  FakeCheckoutRepository(this.account) : super(Dio());

  VirtualAccount account;
  int issueCalls = 0;

  @override
  Future<VirtualAccount> issue(String ref) async {
    issueCalls++;
    return account;
  }
}

/// Host an already-scoped screen in a themed MaterialApp.
Widget host(ProviderScope scope) =>
    MaterialApp(theme: AppTheme.light(), home: scope);

void main() {
  group('Screen 12 · Landlord Dagi lock', () {
    testWidgets('shows the deed terms and signs the deed on lock', (
      tester,
    ) async {
      final repo = FakeLockRepository(sampleLetting());
      await tester.pumpWidget(
        host(
          ProviderScope(
            overrides: [
              lockRepositoryProvider.overrideWithValue(repo),
              meProvider.overrideWith(
                (ref) async => const MemberProfile(
                  id: 1,
                  name: 'Alhaji Musa Bello',
                  phone: '08030000002',
                  phoneVerified: true,
                  kind: 'member',
                  workspaceId: 1,
                  payoutLabel: 'access ••••8821',
                  meterLabel: 'KAEDCO 45011111222',
                ),
              ),
            ],
            child: const LandlordLockScreen(ref: 'MG-8F3K'),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('lock-rent')), findsOneWidget);
      expect(find.text('₦1,200,000'), findsOneWidget);
      expect(find.text('Agent 10%'), findsOneWidget);
      // The payout card shows the member's own masked account, not a lock explainer.
      expect(find.text('YOUR PAYOUT ACCOUNT'), findsOneWidget);
      expect(find.text('ACCESS BANK'), findsOneWidget);
      expect(find.bySemanticsLabel('•••• •••• •••• 8821'), findsOneWidget);
      expect(find.text('Alhaji Musa Bello'), findsOneWidget);
      expect(find.text('Barnawa GRA · Meter 4501…222'), findsOneWidget);
      expect(find.text('LOCKED'), findsNothing);

      await tester.tap(find.text('Lock account & approve'));
      await tester.pumpAndSettle();

      expect(repo.approveCalls, 1);
      expect(
        find.text('Deed signed. Your payout account is locked.'),
        findsOneWidget,
      );
      // After signing the stamp appears and the primary button turns into the done state.
      expect(find.text('LOCKED'), findsOneWidget);
      expect(find.text('Account locked · Ready for tenant'), findsOneWidget);
    });

    testWidgets('surfaces a load failure with a retry', (tester) async {
      final repo = FakeLockRepository(sampleLetting())..fail = true;
      await tester.pumpWidget(
        host(
          ProviderScope(
            overrides: [lockRepositoryProvider.overrideWithValue(repo)],
            child: const LandlordLockScreen(ref: 'MG-8F3K'),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('This letting was not found.'), findsOneWidget);
      expect(find.text('Try again'), findsOneWidget);
    });
  });

  group('Screen 13 · Tenant deed review', () {
    testWidgets('shows the split bar, the terms and the En/Ha/Pcm highlights', (
      tester,
    ) async {
      tester.view.physicalSize = const Size(1200, 3200);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.reset);

      final repo = FakeLockRepository(sampleLetting());
      final router = GoRouter(
        initialLocation: '/lettings/MG-8F3K/deed',
        routes: [
          GoRoute(
            path: '/lettings/:ref/deed',
            builder: (context, state) =>
                TenantDeedReviewScreen(ref: state.pathParameters['ref']!),
          ),
          GoRoute(
            path: '/lettings/:ref/checkout',
            builder: (context, state) =>
                const Scaffold(body: Text('checkout-stub')),
          ),
        ],
      );

      await tester.pumpWidget(
        ProviderScope(
          overrides: [lockRepositoryProvider.overrideWithValue(repo)],
          child: MaterialApp.router(
            theme: AppTheme.light(),
            routerConfig: router,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('deed-total')), findsOneWidget);
      expect(tester.getSize(find.byType(PayPropArt)).height, 118);
      expect(find.text('₦1,490,000'), findsWidgets);
      expect(find.text('Landlord ₦1,200,000'), findsOneWidget);
      expect(find.text('Agent ₦120,000'), findsOneWidget);
      expect(find.text('2-bed flat, Barnawa GRA'), findsOneWidget);
      expect(find.text('12 months'), findsOneWidget);
      expect(find.text('Kaduna'), findsOneWidget);

      // The highlights sit behind the "In plain words" row, English first.
      await tester.tap(find.byKey(const Key('deed-plain-words')));
      await tester.pumpAndSettle();
      expect(find.textContaining('MaiGida holds ₦1,490,000'), findsOneWidget);
      expect(find.text('Legal fee'), findsOneWidget);

      // The Hausa toggle swaps the three highlights for the Hausa wording.
      await tester.tap(find.text('Hausa'));
      await tester.pumpAndSettle();
      expect(find.textContaining('MaiGida na rike ₦1,490,000'), findsOneWidget);
      await tester.tapAt(const Offset(10, 10)); // dismiss the sheet
      await tester.pumpAndSettle();

      // Rejecting shows the full refund to the tenant and nothing for the agent.
      await tester.tap(find.text('If you reject'));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('deed-legend-all')), findsOneWidget);
      expect(find.text('Back to you ₦1,490,000'), findsOneWidget);
      expect(find.text('Agent ₦0'), findsOneWidget);

      await tester.tap(find.text('Continue to bank transfer'));
      await tester.pumpAndSettle();
      expect(find.text('checkout-stub'), findsOneWidget);
    });
  });

  group('Screen 14 · NIP virtual account checkout', () {
    testWidgets('shows the dedicated account, the amount and the CBN note', (
      tester,
    ) async {
      final repo = FakeCheckoutRepository(
        const VirtualAccount(
          bankName: 'Wema Bank',
          accountNumber: '9910283741',
          accountName: 'MaiGida Escrow / MG-8F3K',
          expectedMinor: 149000000,
          expectedDisplay: '₦1,490,000.00',
          status: 'pending',
        ),
      );

      await tester.pumpWidget(
        host(
          ProviderScope(
            overrides: [checkoutRepositoryProvider.overrideWithValue(repo)],
            child: const NipCheckoutScreen(ref: 'MG-8F3K'),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(repo.issueCalls, 1);
      expect(find.byKey(const Key('nip-account-number')), findsOneWidget);
      expect(find.text('9910 283 741'), findsOneWidget);
      expect(find.text('₦1,490,000.00'), findsOneWidget);
      expect(
        find.text('Held in licensed trustee partner account'),
        findsOneWidget,
      );
      expect(find.text('Pending'), findsOneWidget);
      expect(
        find.textContaining('CBN-licensed bank or trustee partner account'),
        findsOneWidget,
      );
      expect(find.textContaining('no real money moves'), findsOneWidget);

      // Sending is not confirming: the button asks to re-check until the server says funded.
      await tester.tap(find.text('I have sent ₦1,490,000.00'));
      await tester.pumpAndSettle();
      expect(find.text('Check my transfer'), findsOneWidget);
      expect(find.text('Transfer received'), findsNothing);

      repo.account = const VirtualAccount(
        bankName: 'Wema Bank',
        accountNumber: '9910283741',
        accountName: 'MaiGida Escrow / MG-8F3K',
        expectedMinor: 149000000,
        expectedDisplay: '₦1,490,000.00',
        status: 'funded',
      );
      await tester.tap(find.text('Check my transfer'));
      await tester.pumpAndSettle();
      expect(find.text('Transfer received'), findsOneWidget);
      expect(find.text('₦1,490,000.00 confirmed in hold'), findsOneWidget);
      expect(find.byKey(const Key('doneCheck')), findsOneWidget);
    });
  });

  group('Screen 15 · Landlord marks keys ready', () {
    testWidgets('confirms the flat and keys ready through the API', (
      tester,
    ) async {
      final repo = FakeLockRepository(sampleLetting());
      await tester.pumpWidget(
        host(
          ProviderScope(
            overrides: [lockRepositoryProvider.overrideWithValue(repo)],
            child: const KeysReadyScreen(ref: 'MG-8F3K'),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(
        find.text('Confirm keys are ready for inspection'),
        findsOneWidget,
      );
      expect(find.text('2-bed flat, Barnawa GRA'), findsOneWidget);

      await tester.tap(find.text('Mark keys ready for inspection'));
      await tester.pumpAndSettle();

      expect(repo.flatReadyCalls, 1);
      expect(find.text('Keys marked ready'), findsOneWidget);
    });
  });
}
