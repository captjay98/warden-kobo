import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/app_container.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/network/error_interceptor.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/features/checkout/data/checkout_repository.dart';
import 'package:maigida_mobile/features/checkout/presentation/nip_checkout_screen.dart';
import 'package:maigida_mobile/features/checkout/providers/checkout_providers.dart';
import 'package:maigida_mobile/features/explore/data/listing_models.dart';
import 'package:maigida_mobile/features/explore/presentation/flat_detail_screen.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:maigida_mobile/features/holds/data/holds_repository.dart';
import 'package:maigida_mobile/features/holds/presentation/my_holds_screen.dart';
import 'package:maigida_mobile/features/holds/providers/holds_providers.dart';
import 'package:maigida_mobile/features/lettings/presentation/agent_draft_screen.dart';
import 'package:maigida_mobile/features/lettings/providers/lettings_providers.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:maigida_mobile/features/settings/data/member_profile.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../support/fakes.dart';
import '../support/screen_harness.dart';

/// Fix round 7 (Flutter). JSON shapes are the ones in fix-7-server.md and fix-7b-server.md.

const _clean = QuoteAudit(
  id: 2,
  verdict: 'clean',
  violations: [],
  blockedFeesMinor: 0,
  ruleLegalStatus: 'platform_rule',
);

Map<String, dynamic> _me(List<Map<String, String>> links) => {
  'id': 41,
  'name': 'Musa Ibrahim',
  'phone': '08030000041',
  'phone_verified': true,
  'kind': 'member',
  'workspace_id': 1,
  'carrier_links': links,
};

MemberProfile _profile(List<Map<String, String>> links) =>
    MemberProfile.fromJson(_me(links));

const _care = {'landlord_name': 'Landlord Bala', 'kind': 'caretaker'};
const _agent = {'landlord_name': 'Landlord Aisha', 'kind': 'agent'};

void main() {
  group('N2 · caretaker never sees a fee', () {
    Future<({FakeExploreRepository explore, FakeLettingsRepository letting})>
    open(
      WidgetTester tester,
      List<Map<String, String>> links, {
      ApiFailure? draftError,
    }) async {
      final explore = FakeExploreRepository();
      final letting = FakeLettingsRepository()..draftError = draftError;
      await pumpScreen(
        tester,
        const AgentDraftScreen(),
        overrides: [
          lettingsRepositoryProvider.overrideWithValue(letting),
          exploreRepositoryProvider.overrideWithValue(explore),
          quotesRepositoryProvider.overrideWithValue(
            FakeQuotesRepository()..audit = _clean,
          ),
          meProvider.overrideWith((ref) async => _profile(links)),
        ],
        size: const Size(599, 3000),
      );
      await tester.pumpAndSettle();

      return (explore: explore, letting: letting);
    }

    Future<void> fillAndSend(WidgetTester tester) async {
      for (final (key, text) in [
        ('rent', '1200000'),
        ('landlordPhone', '08039999999'),
        ('city', 'Kaduna'),
        ('street', '12 Barnawa GRA'),
        ('tenantPhone', '08031234567'),
      ]) {
        await tester.enterText(find.byKey(Key('agentDraft.$key')), text);
      }
      await tester.tap(find.byKey(const Key('agentDraft.start')));
      await tester.pumpAndSettle();
      await tester.tap(find.text('OK'));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('agentDraft.submit')));
      await tester.pumpAndSettle();
    }

    testWidgets('a caretaker: no chips, the plain line, fee 0 on the wire', (
      tester,
    ) async {
      final r = await open(tester, [_care]);

      expect(find.byKey(const Key('agentDraft.pct.10')), findsNothing);
      expect(find.byKey(const Key('agentDraft.pct.15')), findsNothing);
      expect(find.text('Caretaker: no agency fee (₦0)'), findsOneWidget);
      expect(find.text('Caretaker'), findsOneWidget);
      expect(
        tester.widget<Text>(find.byKey(const Key('agentDraft.fee'))).data,
        '₦0',
      );

      await fillAndSend(tester);

      final sent = r.letting.draftCalls.single['listing'] as Map;
      expect(sent['agency_fee_minor'], 0);
      expect(sent['agency_fee_bps'], 0);
      expect(r.explore.publishCalls, isEmpty);
    });

    testWidgets('no links, or an agent link: the chips stay and 10% is sent', (
      tester,
    ) async {
      for (final links in [
        <Map<String, String>>[],
        [_agent],
      ]) {
        final r = await open(tester, links);
        expect(find.byKey(const Key('agentDraft.pct.10')), findsOneWidget);
        expect(find.textContaining('no agency fee'), findsNothing);

        await fillAndSend(tester);
        expect(
          (r.letting.draftCalls.single['listing'] as Map)['agency_fee_bps'],
          1000,
        );
      }
    });

    testWidgets(
      'agent for A and caretaker for B: the landlord decides, and a change re-decides',
      (tester) async {
        final r = await open(tester, [_agent, _care]);

        // Both kinds: the landlord must be named before the rule can be told.
        expect(
          find.byKey(const Key('agentDraft.landlord.Landlord Bala')),
          findsOneWidget,
        );
        // Item 4: no fee chips until the landlord is known.
        expect(find.byKey(const Key('agentDraft.pct.10')), findsNothing);

        await tester.tap(
          find.byKey(const Key('agentDraft.landlord.Landlord Bala')),
        );
        await tester.pumpAndSettle();
        expect(find.byKey(const Key('agentDraft.pct.10')), findsNothing);
        expect(find.text('Caretaker: no agency fee (₦0)'), findsOneWidget);

        await tester.tap(
          find.byKey(const Key('agentDraft.landlord.Landlord Aisha')),
        );
        await tester.pumpAndSettle();
        expect(find.byKey(const Key('agentDraft.pct.10')), findsOneWidget);
        expect(find.textContaining('no agency fee'), findsNothing);

        await tester.tap(
          find.byKey(const Key('agentDraft.landlord.Landlord Bala')),
        );
        await tester.pumpAndSettle();
        await fillAndSend(tester);
        expect(
          (r.letting.draftCalls.single['listing'] as Map)['agency_fee_bps'],
          0,
        );
      },
    );

    testWidgets('mixed links and no landlord picked: nothing is sent', (
      tester,
    ) async {
      final r = await open(tester, [_agent, _care]);
      await fillAndSend(tester);

      expect(r.explore.publishCalls, isEmpty);
      expect(find.byKey(const Key('agentDraft.error')), findsOneWidget);
    });

    testWidgets('a 422 caretaker_fee shows violations[0].message', (
      tester,
    ) async {
      const words =
          'A caretaker hands over the keys and is not paid an agency fee. Set the fee to ₦0, or ask the landlord to link this person as their agent.';
      await open(
        tester,
        const [],
        draftError: const ApiFailure(
          code: 'STATE_RULE_VIOLATION',
          message: 'Refused',
          statusCode: 422,
          violations: [ApiViolation(code: 'caretaker_fee', message: words)],
        ),
      );
      await fillAndSend(tester);

      expect(find.text(words), findsOneWidget);
    });

    test('the member JSON of fix 7b parses; an older server gives none', () {
      expect(_profile([_agent, _care]).carrierLinks.length, 2);
      expect(_profile([_agent, _care]).carrierLinks.isMixed, isTrue);
      expect(
        MemberProfile.fromJson({'id': 1, 'name': 'x'}).carrierLinks,
        isEmpty,
      );
      expect(_profile([_care]).carrierLinks.isCaretakerFor('Anyone'), isTrue);
      expect(_profile([_agent]).carrierLinks.isCaretakerFor('Anyone'), isFalse);
      expect(
        _profile([_agent, _care]).carrierLinks.isCaretakerFor('Landlord Bala'),
        isTrue,
      );
      // Both kinds and a landlord that matches nothing: agent, whichever link comes first.
      expect(
        _profile([_care, _agent]).carrierLinks.isCaretakerFor('Nobody'),
        isFalse,
      );
      expect(
        _profile([_care, _agent]).carrierLinks.isCaretakerFor(null),
        isFalse,
      );
    });
  });

  group('N1 · flat detail names who listed it', () {
    Future<void> open(WidgetTester tester, Listing listing) => pumpScreen(
      tester,
      const FlatDetailScreen(listingId: 12),
      overrides: [
        exploreRepositoryProvider.overrideWithValue(
          FakeExploreRepository()..found = listing,
        ),
        lettingsRepositoryProvider.overrideWithValue(FakeLettingsRepository()),
        quotesRepositoryProvider.overrideWithValue(
          FakeQuotesRepository()..audit = _clean,
        ),
        authSessionProvider.overrideWith(FakeAuthSession.new),
      ],
      size: const Size(600, 2400),
    );

    const verified = VerifiedBy(
      landlordName: 'Alhaji Musa',
      meterMasked: '••••••9310',
      otherTenants: 0,
      role: 'caretaker',
    );

    testWidgets('lister and role on one line, the landlord on the next', (
      tester,
    ) async {
      for (final (role, word) in [
        ('caretaker', 'Caretaker'),
        ('agent', 'Agent'),
      ]) {
        await open(
          tester,
          sampleListing(
            verified: verified,
            listedBy: ListedBy.fromJson({'name': 'Musa Ibrahim', 'role': role}),
            landlord: ListingLandlord.fromJson({
              'name': 'Alhaji Musa',
              'linked': true,
            }),
          ),
        );
        await tester.pumpAndSettle();

        expect(find.text('Listed by Musa Ibrahim · $word'), findsOneWidget);
        expect(
          find.text('Landlord Alhaji Musa · meter ••••••9310'),
          findsOneWidget,
        );
        expect(find.textContaining('not yet linked'), findsNothing);
      }
    });

    testWidgets('a landlord who listed it reads Landlord, not twice', (
      tester,
    ) async {
      await open(
        tester,
        sampleListing(
          verified: const VerifiedBy(
            landlordName: 'Alhaji Musa',
            meterMasked: '••••••9310',
            otherTenants: 0,
            role: 'landlord',
          ),
          listedBy: ListedBy.fromJson({
            'name': 'Alhaji Musa',
            'role': 'landlord',
          }),
          landlord: ListingLandlord.fromJson({
            'name': 'Alhaji Musa',
            'linked': true,
          }),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Listed by Alhaji Musa · Landlord'), findsOneWidget);
      expect(find.text('Landlord · meter ••••••9310'), findsOneWidget);
    });
  });

  group('N4 · counts use is_open', () {
    Map<String, dynamic> row(String ref, String deal, {bool? open}) => {
      'ref': ref,
      'state': 'KD',
      'deal_state': deal,
      'tenant_user_id': 2,
      'total_hold_minor': 100000000,
      'total_hold_display': '₦1,000,000',
      'tenancy_start_date': '2026-12-12',
      'unit_label': 'Flat B',
      'is_open': ?open,
    };

    LettingView view(Map<String, dynamic> json) => LettingView.fromJson(
      json,
      listing: {'neighborhood': 'Barnawa GRA', 'city': 'Kaduna'},
    );

    test('is_open defaults to true and never changes isTerminal', () {
      final absent = view(row('A', 'funded'));
      expect(absent.isOpen, isTrue);
      final closed = view(row('B', 'cancelled_refunded', open: false));
      expect(closed.isOpen, isFalse);
      // `cancelled_refunded` is not terminal to the receipt screen: that rule stays as it was.
      expect(closed.isTerminal, isFalse);
    });

    testWidgets('the pill and the protected total count only open lettings', (
      tester,
    ) async {
      tester.view.physicalSize = const Size(390, 1400);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.reset);
      final rows = [
        view(row('A', 'funded', open: true)),
        view(row('B', 'cancelled_refunded', open: false)),
        view(
          row('C', 'funded', open: false),
        ), // refund_due: the server says closed
      ];
      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: createAppContainer(
            overrides: [
              holdsRepositoryProvider.overrideWithValue(_Holds(rows)),
            ],
          ),
          child: MaterialApp(
            theme: AppTheme.light(),
            home: const MyHoldsScreen(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('1 Active'), findsOneWidget);
      expect(find.text('₦1,000,000'), findsOneWidget); // the total card only
    });
  });

  group('N5 · long place and unit', () {
    testWidgets('the unit moves to its own line and is never cut', (
      tester,
    ) async {
      tester.view.physicalSize = const Size(390, 1400);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.reset);
      LettingView r(String ref, String hood, String unit) =>
          LettingView.fromJson(
            {
              'ref': ref,
              'state': 'KD',
              'deal_state': 'funded',
              'total_hold_minor': 132000000,
              'total_hold_display': '₦1,320,000',
              'tenancy_start_date': '2026-12-12',
              'unit_label': unit,
            },
            listing: {'neighborhood': hood, 'city': 'Kaduna'},
          );
      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: createAppContainer(
            overrides: [
              holdsRepositoryProvider.overrideWithValue(
                _Holds([
                  r('A', 'Barnawa GRA', 'Flat B'),
                  r('B', 'Barnawa Extension Phase Two Estate', 'Flat b24c'),
                ]),
              ),
            ],
          ),
          child: MaterialApp(
            theme: AppTheme.light(),
            home: const MyHoldsScreen(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      // A short place keeps the one-line title the mock draws.
      expect(find.text('Barnawa GRA, Kaduna'), findsOneWidget);
      expect(find.text('· Flat B'), findsOneWidget);
      // A long one: place on the first line, the whole unit on a second line.
      expect(find.text('· Flat b24c'), findsOneWidget);
      final place = tester.getRect(
        find.textContaining('Barnawa Extension Phase Two Estate'),
      );
      final unit = tester.getRect(find.text('· Flat b24c'));
      expect(unit.top, greaterThanOrEqualTo(place.bottom - 1));
    });
  });

  group('N3 · refund_due says it once', () {
    const message =
        '₦1,320,000.00 could not be used because another tenancy now holds the flat. All of it will be returned to you.';

    Future<void> open(WidgetTester tester, {String? refundMessage}) async {
      final transfer = {
        'state': 'refund_due',
        'refund_message': refundMessage,
        'expected_minor': 132000000,
        'pending_minor': 0,
        'pending_display': '₦0',
        'remaining_minor': 0,
        'remaining_display': '₦0',
        'account_status': 'expired',
        'expires_at': null,
        'refunds': [
          {
            'reason': 'cannot_fund',
            'status': 'open',
            'amount_minor': 132000000,
            'amount_display': '₦1,320,000',
          },
        ],
      };
      final dio = Dio(BaseOptions(baseUrl: 'http://x/api/v1'))
        ..interceptors.add(ApiErrorInterceptor())
        ..httpClientAdapter = _Adapter({
          'ref': 'MG-KD-1',
          'total_hold_minor': 132000000,
          'total_hold_display': '₦1,320,000',
          'transfer': transfer,
        });
      tester.view.physicalSize = const Size(390, 1400);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.reset);
      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: createAppContainer(
            overrides: [
              checkoutRepositoryProvider.overrideWithValue(
                CheckoutRepository(dio),
              ),
            ],
          ),
          child: MaterialApp(
            theme: AppTheme.light(),
            home: const NipCheckoutScreen(ref: 'MG-KD-1'),
          ),
        ),
      );
      await tester.pumpAndSettle();
    }

    testWidgets('the server sentence once; no repeats, trustee row or clock', (
      tester,
    ) async {
      await open(tester, refundMessage: message);

      expect(find.text(message), findsOneWidget);
      expect(find.textContaining('Nothing more to send'), findsOneWidget);
      expect(find.textContaining('inbox as well'), findsNothing);
      expect(
        find.text('Held in licensed trustee partner account'),
        findsNothing,
      );
      expect(find.textContaining('15 seconds'), findsNothing);
      expect(find.text('Refund on its way'), findsOneWidget);
      // The pill has no clock on a closed account.
      expect(find.textContaining(RegExp(r'\d+h \d+m|\d\d:\d\d')), findsNothing);
    });
  });
}

class _Holds extends HoldsRepository {
  _Holds(this.rows) : super(Dio());
  final List<LettingView> rows;

  @override
  Future<List<LettingView>> mine() async => rows;
}

class _Adapter implements HttpClientAdapter {
  _Adapter(this.letting);
  final Map<String, dynamic> letting;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async => ResponseBody.fromString(
    jsonEncode({
      'ok': options.method != 'POST',
      'data': letting,
      'error': {'code': 'X', 'message': 'refused', 'fields': {}},
    }),
    options.method == 'POST' ? 422 : 200,
    headers: {
      Headers.contentTypeHeader: ['application/json'],
    },
  );

  @override
  void close({bool force = false}) {}
}
