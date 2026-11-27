import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/features/checkout/presentation/nip_checkout_screen.dart'
    show withKobo;
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/lock/presentation/tenant_deed_review_screen.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';

import 'm3_4_lock_checkout_screens_test.dart'
    show FakeLockRepository, sampleLetting;

/// Fix round 1 for screens 08 to 13 (docs/ui/flutter-web/rebuild/fix-1-08-13.md).
Future<void> pumpDeed(WidgetTester tester, LettingView view) async {
  tester.view.physicalSize = const Size(1200, 3200);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);
  final router = GoRouter(
    initialLocation: '/d',
    routes: [
      GoRoute(
        path: '/d',
        builder: (context, state) =>
            const TenantDeedReviewScreen(ref: 'MG-8F3K'),
      ),
    ],
  );
  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        lockRepositoryProvider.overrideWithValue(FakeLockRepository(view)),
      ],
      child: MaterialApp.router(theme: AppTheme.light(), routerConfig: router),
    ),
  );
  await tester.pumpAndSettle();
}

LettingView lockedLetting() => LettingView.fromJson({
  'ref': 'MG-8F3K',
  'state': 'draft',
  'deal_state': 'draft',
  'rent_minor': 120000000,
  'agency_fee_minor': 12000000,
  'total_hold_minor': 132000000,
  'rent_display': '₦1,200,000',
  'agency_fee_display': '₦120,000',
  'total_hold_display': '₦1,320,000',
  'landlord_name': 'Alhaji Musa Bello',
  'landlord_payout': 'Access Bank ••••8821',
  'landlord_verified': true,
});

void main() {
  group('10 · tenant pay and hold', () {
    testWidgets('the split bar draws both its segments, 11 px tall', (
      tester,
    ) async {
      await pumpDeed(tester, sampleLetting());

      expect(
        tester.getSize(find.byKey(const Key('deed-split-landlord'))).height,
        11,
      );
      expect(
        tester.getSize(find.byKey(const Key('deed-split-agent'))).height,
        11,
      );
      // 1,200,000 of 1,320,000: the green part is the larger one.
      expect(
        tester.getSize(find.byKey(const Key('deed-split-landlord'))).width,
        greaterThan(
          tester.getSize(find.byKey(const Key('deed-split-agent'))).width,
        ),
      );
    });

    testWidgets(
      'once the landlord has locked, the strip shows the masked payout and a Verified flag',
      (tester) async {
        await pumpDeed(tester, lockedLetting());

        expect(find.text('Access Bank · ••••8821'), findsOneWidget);
        expect(find.text('Verified'), findsOneWidget);
        expect(
          find.text('Rent goes only to their locked account'),
          findsNothing,
        );
      },
    );

    testWidgets(
      'before the landlord has locked, the strip states the rule and shows no flag',
      (tester) async {
        await pumpDeed(tester, sampleLetting());

        expect(
          find.text('Rent goes only to their locked account'),
          findsOneWidget,
        );
        expect(find.text('Verified'), findsNothing);
      },
    );
  });

  group('11 · transfer amount', () {
    test(
      'a whole-naira display gets the mock\'s .00, a figure with kobo is left alone',
      () {
        expect(withKobo('₦1,320,000'), '₦1,320,000.00');
        expect(withKobo('₦1,320,000.50'), '₦1,320,000.50');
      },
    );
  });

  group('08 · invite payload', () {
    test(
      'the invite keeps the place the server names, and none when it names none',
      () {
        final named = ImportedInvite.fromJson({
          'token': 't',
          'url': 'u',
          'message': 'm',
          'location': ' Barnawa GRA, Kaduna ',
        });
        final none = ImportedInvite.fromJson({
          'token': 't',
          'url': 'u',
          'message': 'm',
          'location': null,
        });

        expect(named.location, 'Barnawa GRA, Kaduna');
        expect(none.location, isNull);
      },
    );
  });
}
