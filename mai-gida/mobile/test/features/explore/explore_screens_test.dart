import 'dart:typed_data';

import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/media/media_providers.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/features/explore/data/listing_photo_picker.dart';
import 'package:maigida_mobile/features/explore/presentation/explore_screen.dart';
import 'package:maigida_mobile/features/explore/presentation/flat_detail_screen.dart';
import 'package:maigida_mobile/features/explore/presentation/post_flat_screen.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:maigida_mobile/features/lettings/providers/lettings_providers.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import '../../support/media_fakes.dart';
import '../../support/screen_harness.dart';

/// A tall surface, wide enough for the test font (every glyph is a full-size square), so the whole scrollable screen is laid out for assertions.
const Size _tall = Size(599, 2400);

/// A quote audit with nothing wrong (the fee check on a Kaduna flat that passes).
const _cleanAudit = QuoteAudit(
  id: 2,
  verdict: 'clean',
  violations: [],
  blockedFeesMinor: 0,
  ruleLegalStatus: 'platform_rule',
);

class _FakePhotoPicker implements ListingPhotoPicker {
  _FakePhotoPicker(this.photos);

  final List<PickedPhoto> photos;
  final List<int> limits = [];

  @override
  Future<List<PickedPhoto>> pick({
    required int limit,
    bool camera = false,
  }) async {
    limits.add(limit);

    return photos.take(limit).toList();
  }
}

// A 1x1 transparent PNG, enough for Image.memory to decode.
final Uint8List _png = Uint8List.fromList([
  0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A, 0x00, 0x00, 0x00, 0x0D, //
  0x49, 0x48, 0x44, 0x52, 0x00, 0x00, 0x00, 0x01, 0x00, 0x00, 0x00, 0x01,
  0x08, 0x06, 0x00, 0x00, 0x00, 0x1F, 0x15, 0xC4, 0x89, 0x00, 0x00, 0x00,
  0x0D, 0x49, 0x44, 0x41, 0x54, 0x78, 0x9C, 0x63, 0xF8, 0xFF, 0xFF, 0x3F,
  0x00, 0x05, 0xFE, 0x02, 0xFE, 0xA7, 0x35, 0x81, 0x84, 0x00, 0x00, 0x00,
  0x00, 0x49, 0x45, 0x4E, 0x44, 0xAE, 0x42, 0x60, 0x82,
]);

Future<void> _pumpExplore(WidgetTester tester, FakeExploreRepository repo) =>
    pumpScreen(
      tester,
      const ExploreScreen(),
      overrides: [exploreRepositoryProvider.overrideWithValue(repo)],
      size: _tall,
    );

void main() {
  group('Explore flats', () {
    testWidgets('renders both tiers with the honest all-in Year-1 total', (
      tester,
    ) async {
      final repo = FakeExploreRepository()
        ..listings = [sampleListing(), sampleExternalListing()];
      await _pumpExplore(tester, repo);

      expect(find.text('2-bed flat, Barnawa GRA'), findsOneWidget);
      expect(find.text('3-bed flat, Yaba (Jiji)'), findsOneWidget);
      // The mock's row grammar: "place · N bed", the all-in figure and "Rent …" beside it.
      expect(find.text('Barnawa GRA, Kaduna · 2 bed'), findsOneWidget);
      expect(find.text('₦1,490,000'), findsOneWidget);
      expect(find.text('₦3,325,000'), findsOneWidget);
      expect(find.text('Rent ₦1,200,000'), findsOneWidget);
      expect(find.text('All-in, Year 1'), findsNWidgets(2));
      // Tier chips are labelled, never colour alone.
      expect(find.text('Verified Flat'), findsOneWidget);
      expect(find.text('External · Unverified'), findsOneWidget);
      expect(repo.exploreCalls.single.state, isNull);
    });

    testWidgets(
      'the head pill counts the flats and the line says what is filtered',
      (tester) async {
        final repo = FakeExploreRepository()
          ..listings = [sampleListing(), sampleExternalListing()];
        await _pumpExplore(tester, repo);

        expect(find.text('2 flats'), findsOneWidget);
        expect(
          find.text('All states · any bedrooms · any budget'),
          findsOneWidget,
        );
        expect(find.text('Verified first'), findsOneWidget);

        await tester.tap(find.byKey(const Key('explore.state.KD')));
        await tester.pumpAndSettle();

        expect(find.text('Kaduna · any bedrooms · any budget'), findsOneWidget);
      },
    );

    testWidgets(
      'a state chip re-queries the feed and tapping it again clears it',
      (tester) async {
        final repo = FakeExploreRepository();
        await _pumpExplore(tester, repo);

        await tester.tap(find.byKey(const Key('explore.state.LA')));
        await tester.pumpAndSettle();
        expect(repo.exploreCalls.last.state, 'LA');

        await tester.tap(find.byKey(const Key('explore.state.LA')));
        await tester.pumpAndSettle();
        expect(repo.exploreCalls.last.state, isNull);
      },
    );

    testWidgets(
      'the Filters sheet sends city, bedrooms, budget and Verified only',
      (tester) async {
        final repo = FakeExploreRepository();
        await _pumpExplore(tester, repo);

        await tester.tap(find.byKey(const Key('explore.filters')));
        await tester.pumpAndSettle();

        expect(find.text('Filter flats'), findsOneWidget);
        expect(find.text('City or neighbourhood (optional)'), findsOneWidget);
        expect(find.text('Max all-in, Year 1'), findsOneWidget);
        expect(find.text('Verified only'), findsOneWidget);
        // The browse mock's `.field input` is min-height 40 (the other screens keep 46).
        expect(
          tester
              .getSize(
                find.descendant(
                  of: find.byKey(const Key('filters.city')),
                  matching: find.byType(TextField),
                ),
              )
              .height,
          40,
        );

        await tester.enterText(
          find.byKey(const Key('filters.city')),
          'Barnawa',
        );
        await tester.tap(find.byKey(const Key('filters.beds.2')));
        await tester.tap(find.byKey(const Key('filters.budget.150000000')));
        await tester.tap(find.byKey(const Key('filters.verified')));
        await tester.pumpAndSettle();
        await tester.tap(find.byKey(const Key('filters.apply')));
        await tester.pumpAndSettle();

        final sent = repo.exploreCalls.last;
        expect(sent.city, 'Barnawa');
        expect(sent.bedrooms, 2);
        expect(sent.maxTotalYearOneMinor, 150000000);
        expect(sent.verifiedOnly, isTrue);
        // The sheet closed, the Filters button shows how many are set.
        expect(find.text('Filter flats'), findsNothing);
        expect(find.byKey(const Key('explore.filterCount')), findsOneWidget);
        expect(find.text('4'), findsOneWidget);
        expect(
          find.text('Barnawa · 2 bed · up to ₦1.5m · Verified only'),
          findsOneWidget,
        );
      },
    );

    testWidgets('the sheet button says how many flats the choices would show', (
      tester,
    ) async {
      final repo = FakeExploreRepository()
        ..listings = [sampleListing(), sampleExternalListing()];
      await _pumpExplore(tester, repo);

      await tester.tap(find.byKey(const Key('explore.filters')));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('filters.beds.3')));
      await tester.pumpAndSettle();

      expect(find.text('Show 2 flats'), findsOneWidget);
      expect(repo.exploreCalls.last.bedrooms, 3);
    });

    testWidgets('Clear all in the sheet resets the choices it holds', (
      tester,
    ) async {
      final repo = FakeExploreRepository();
      await _pumpExplore(tester, repo);

      await tester.tap(find.byKey(const Key('explore.filters')));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('filters.beds.2')));
      await tester.tap(find.byKey(const Key('filters.clearAll')));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('filters.apply')));
      await tester.pumpAndSettle();

      expect(repo.exploreCalls.last.bedrooms, isNull);
      expect(find.byKey(const Key('explore.filterCount')), findsNothing);
    });

    testWidgets('empty: says so, offers Clear filters and the quote checker', (
      tester,
    ) async {
      final repo = FakeExploreRepository()..listings = [];
      await _pumpExplore(tester, repo);
      await tester.tap(find.byKey(const Key('explore.filters')));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('filters.beds.3')));
      await tester.tap(find.byKey(const Key('filters.apply')));
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('explore.empty')), findsOneWidget);
      expect(find.text('No flats match yet'), findsOneWidget);
      expect(find.text('0 flats'), findsOneWidget);
      expect(find.text('No flats'), findsOneWidget);
      expect(
        find.text("Have an agent's WhatsApp quote instead?"),
        findsOneWidget,
      );

      await tester.tap(find.byKey(const Key('explore.clear')));
      await tester.pumpAndSettle();

      expect(repo.exploreCalls.last.bedrooms, isNull);
      expect(find.byKey(const Key('explore.filterCount')), findsNothing);
    });

    testWidgets('loading shows a quiet line, error offers Try again', (
      tester,
    ) async {
      final repo = FakeExploreRepository()
        ..exploreError = const ApiFailure(
          code: 'test',
          message: 'Could not reach MaiGida.',
        );
      await _pumpExplore(tester, repo);

      expect(find.byKey(const Key('explore.error')), findsOneWidget);
      expect(find.text('Could not reach MaiGida.'), findsOneWidget);

      repo.exploreError = null;
      await tester.tap(find.byKey(const Key('explore.retry')));
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('explore.error')), findsNothing);
      expect(find.text('2-bed flat, Barnawa GRA'), findsOneWidget);
    });

    testWidgets('tapping a row opens Flat Detail; the dock posts or checks', (
      tester,
    ) async {
      final repo = FakeExploreRepository()..listings = [sampleListing(id: 12)];
      await _pumpExplore(tester, repo);

      await tester.tap(find.byKey(const Key('explore.card.12')));
      await tester.pumpAndSettle();
      expect(find.text('FLAT_DETAIL_NEXT'), findsOneWidget);
    });

    testWidgets('the dock posts a new flat', (tester) async {
      final repo = FakeExploreRepository();
      await _pumpExplore(tester, repo);

      expect(find.text('Check a WhatsApp quote'), findsOneWidget);
      await tester.tap(find.byKey(const Key('explore.postFlat')));
      await tester.pumpAndSettle();

      expect(find.text('POST_FLAT_NEXT'), findsOneWidget);
    });
  });

  group('Flat detail', () {
    Future<void> pumpDetail(
      WidgetTester tester, {
      required FakeExploreRepository explore,
      FakeLettingsRepository? lettings,
      FakeQuotesRepository? quotes,
      int id = 12,
    }) => pumpScreen(
      tester,
      FlatDetailScreen(listingId: id),
      overrides: [
        exploreRepositoryProvider.overrideWithValue(explore),
        lettingsRepositoryProvider.overrideWithValue(
          lettings ?? FakeLettingsRepository(),
        ),
        quotesRepositoryProvider.overrideWithValue(
          quotes ?? (FakeQuotesRepository()..audit = _cleanAudit),
        ),
        authSessionProvider.overrideWith(FakeAuthSession.new),
      ],
      size: _tall,
    );

    testWidgets(
      'a verified flat shows the picture, the breakdown and who stands behind it',
      (tester) async {
        final explore = FakeExploreRepository()
          ..found = sampleListing(
            verified: const VerifiedBy(
              landlordName: 'Alhaji Musa Bello',
              meterMasked: '•••••••310',
              otherTenants: 0,
              role: 'landlord',
            ),
          );
        await pumpDetail(tester, explore: explore);

        expect(explore.findCalls.single, 12);
        expect(find.text('Verified Flat'), findsWidgets);
        expect(find.text('2-Bed Flat · Barnawa GRA'), findsOneWidget);
        expect(find.text('Annual rent'), findsOneWidget);
        expect(find.text('Agency fee'), findsOneWidget);
        expect(find.text('Legal fee'), findsOneWidget);
        expect(find.text('Caution deposit'), findsOneWidget);
        expect(find.text('All-in, Year 1'), findsOneWidget);
        expect(find.text('₦1,490,000'), findsOneWidget);
        expect(find.byKey(const Key('flatDetail.person')), findsOneWidget);
        expect(find.text('Alhaji Musa Bello'), findsOneWidget);
        expect(find.text('Landlord · meter •••••••310'), findsOneWidget);
        expect(find.text('MB'), findsOneWidget);
        expect(find.text('One-tap lock this flat'), findsOneWidget);
        expect(find.text('Back to Explore'), findsOneWidget);
      },
    );

    testWidgets('an agent is never labelled Landlord', (tester) async {
      for (final role in ['agent', null]) {
        final explore = FakeExploreRepository()
          ..found = sampleListing(
            verified: VerifiedBy(
              landlordName: 'Agent Bala',
              meterMasked: '•••••5889',
              otherTenants: 0,
              role: role,
            ),
          );
        await pumpDetail(tester, explore: explore);

        expect(find.textContaining('Landlord ·'), findsNothing);
        expect(
          find.text(
            role == 'agent'
                ? 'Landlord not yet linked · meter •••••5889'
                : 'Listed by this member · meter •••••5889',
          ),
          findsOneWidget,
        );
        if (role == 'agent') {
          expect(find.text('Listed by Agent Bala'), findsOneWidget);
        }
      }
    });

    testWidgets(
      'no verified meter, no person strip (the app never claims one)',
      (tester) async {
        final explore = FakeExploreRepository()..found = sampleListing();
        await pumpDetail(tester, explore: explore);

        expect(find.byKey(const Key('flatDetail.person')), findsNothing);
      },
    );

    testWidgets('the fee check runs on open and its answer sits in the strip', (
      tester,
    ) async {
      final explore = FakeExploreRepository()..found = sampleListing();
      final quotes = FakeQuotesRepository()..audit = _cleanAudit;
      await pumpDetail(tester, explore: explore, quotes: quotes);

      expect(quotes.checkCalls.single['state'], 'KD');
      expect(find.byKey(const Key('flatDetail.directNote')), findsOneWidget);
      expect(find.text('Kaduna · fees pass the platform rule'), findsOneWidget);
    });

    testWidgets('a fee over the cap is called out in red with the server words', (
      tester,
    ) async {
      final explore = FakeExploreRepository()
        ..found = sampleExternalListing(id: 44);
      final quotes = FakeQuotesRepository()
        ..audit = const QuoteAudit(
          id: 3,
          verdict: 'flagged',
          violations: [
            QuoteViolation(
              code: 'agency_over_cap',
              message: 'Agency fee is over the 10% cap',
              label: 'Over 10% platform rule',
              legalStatus: 'platform_rule',
            ),
          ],
          blockedFeesMinor: 12500000,
          ruleLegalStatus: 'platform_rule',
        );
      await pumpDetail(tester, explore: explore, quotes: quotes, id: 44);

      expect(find.byKey(const Key('flatDetail.feeFlag')), findsOneWidget);
      expect(find.text('Agency fee is over the 10% cap'), findsOneWidget);
      expect(
        find.text(
          'Lagos is a platform rule, not state law. The fee check ran when you opened this listing.',
        ),
        findsOneWidget,
      );
    });

    testWidgets('a banned fee says banned, in the server own sentence', (
      tester,
    ) async {
      final explore = FakeExploreRepository()
        ..found = sampleExternalListing(id: 44);
      final quotes = FakeQuotesRepository()
        ..audit = const QuoteAudit(
          id: 3,
          verdict: 'flagged',
          violations: [
            QuoteViolation(
              code: 'caution_deposit_refused',
              message: 'Caution deposits are banned in Kaduna.',
              label: 'Banned in Kaduna',
              legalStatus: 'law',
              detail: 'Kaduna law bans this fee. The fee check ran.',
            ),
            QuoteViolation(
              code: 'inspection_fee_refused',
              message: 'Inspection fees are banned in Kaduna.',
              legalStatus: 'law',
            ),
          ],
          blockedFeesMinor: 12500000,
          ruleLegalStatus: 'law',
        );
      await pumpDetail(tester, explore: explore, quotes: quotes, id: 44);

      // The server's own sentence is shown as written.
      expect(
        find.text('Kaduna law bans this fee. The fee check ran.'),
        findsOneWidget,
      );
      // An older server sends no sentence: a refused fee is still called banned, never capped.
      expect(find.textContaining('law bans this fee'), findsNWidgets(2));
      expect(find.textContaining('caps this fee'), findsNothing);
    });

    testWidgets('a failed fee check never blocks the page', (tester) async {
      final explore = FakeExploreRepository()..found = sampleListing();
      final quotes = FakeQuotesRepository()
        ..checkError = const ApiFailure(code: 'test', message: 'down');
      await pumpDetail(tester, explore: explore, quotes: quotes);

      expect(find.text('One-tap lock this flat'), findsOneWidget);
      expect(find.byKey(const Key('flatDetail.feeFlag')), findsNothing);
    });

    testWidgets(
      'One-tap lock drafts through lettings and turns the page to Locked',
      (tester) async {
        final explore = FakeExploreRepository()..found = sampleListing(id: 12);
        final lettings = FakeLettingsRepository();
        await pumpDetail(tester, explore: explore, lettings: lettings);

        await tester.tap(find.byKey(const Key('flatDetail.lock')));
        await tester.pumpAndSettle();

        expect(lettings.draftCalls.single['listing_id'], 12);
        // No tenant is named: the server makes the signed-in member the tenant.
        expect(lettings.draftCalls.single['tenant_phone'], isNull);
        expect(find.byKey(const Key('flatDetail.locked')), findsOneWidget);
        expect(find.text('Locked'), findsOneWidget);
        expect(find.text('LOCKED'), findsOneWidget);
        expect(find.text('Locked · landlord signs next'), findsOneWidget);
        expect(find.byKey(const Key('doneCheck')), findsOneWidget);
      },
    );

    testWidgets(
      'an external flat shows source and Invite to Hold, and opens the invite',
      (tester) async {
        final explore = FakeExploreRepository()
          ..found = sampleExternalListing(id: 44);
        final quotes = FakeQuotesRepository()..audit = _cleanAudit;
        await pumpDetail(tester, explore: explore, quotes: quotes, id: 44);

        expect(find.text('External'), findsOneWidget);
        expect(find.text('External · Unverified'), findsOneWidget);
        expect(find.text('Source: Jiji (pasted)'), findsOneWidget);
        expect(
          find.text('External listing — not verified by MaiGida'),
          findsOneWidget,
        );
        expect(
          find.text('Sends a WhatsApp invite with a link. Nothing is charged.'),
          findsOneWidget,
        );
        // No picture on an external flat, as in the mock.
        expect(find.text('3-Bed Flat · Yaba'), findsNothing);

        await tester.tap(find.byKey(const Key('flatDetail.invite')));
        await tester.pumpAndSettle();

        expect(quotes.importCalls.single['state'], 'LA');
        // The invite is made for this listing, so the server names its place and its landlord.
        expect(quotes.importCalls.single['listing_id'], '44');
        expect(find.text('INVITE_NEXT'), findsOneWidget);
      },
    );

    testWidgets(
      'loading and error states keep the same header and offer Try again',
      (tester) async {
        final explore = FakeExploreRepository()
          ..findError = const ApiFailure(
            code: 'test',
            message: 'Could not open it.',
          );
        await pumpDetail(tester, explore: explore);

        expect(find.byKey(const Key('flatDetail.error')), findsOneWidget);
        expect(find.text('Could not open it.'), findsOneWidget);

        explore
          ..findError = null
          ..found = sampleListing();
        await tester.tap(find.byKey(const Key('flatDetail.retry')));
        await tester.pumpAndSettle();

        expect(find.byKey(const Key('flatDetail.error')), findsNothing);
        expect(find.text('One-tap lock this flat'), findsOneWidget);
      },
    );
  });

  group('Post a flat', () {
    Future<void> pumpPost(
      WidgetTester tester,
      FakeExploreRepository repo, {
      _FakePhotoPicker? picker,
      FakeMediaRepository? media,
    }) => pumpScreen(
      tester,
      const PostFlatScreen(),
      overrides: [
        exploreRepositoryProvider.overrideWithValue(repo),
        mediaRepositoryProvider.overrideWithValue(
          media ?? FakeMediaRepository(),
        ),
        listingPhotoPickerProvider.overrideWithValue(
          picker ?? _FakePhotoPicker(const []),
        ),
      ],
      size: _tall,
    );

    Future<void> fillAll(WidgetTester tester) async {
      await tester.enterText(
        find.byKey(const Key('postFlat.title')),
        '2-bed flat, Barnawa GRA',
      );
      await tester.enterText(find.byKey(const Key('postFlat.city')), 'Kaduna');
      await tester.enterText(
        find.byKey(const Key('postFlat.street')),
        '12 Kachia Road',
      );
      await tester.enterText(
        find.byKey(const Key('postFlat.rent')),
        '1,200,000',
      );
      await tester.enterText(
        find.byKey(const Key('postFlat.agency')),
        '120000',
      );
      await tester.enterText(find.byKey(const Key('postFlat.legal')), '60000');
      await tester.enterText(
        find.byKey(const Key('postFlat.caution')),
        '50000',
      );
      await tester.pump();
    }

    testWidgets('Post a flat: clearing an amount and typing again starts clean', (
      tester,
    ) async {
      await pumpPost(tester, FakeExploreRepository());
      final rent = find.byKey(const Key('postFlat.rent'));
      String typed() => tester
          .widget<EditableText>(
            find.descendant(of: rent, matching: find.byType(EditableText)),
          )
          .controller
          .text;

      await tester.enterText(rent, '2000000');
      expect(typed(), '2,000,000');
      await tester.enterText(rent, '');
      expect(typed(), '');
      for (final step in [
        '1',
        '12',
        '120',
        '1200',
        '12000',
        '120000',
        '1200000',
      ]) {
        await tester.enterText(rent, step);
      }
      expect(typed(), '1,200,000');
      // Typing one more digit after the commas keeps counting digits, not the old value.
      await tester.enterText(rent, '1,200,0000');
      expect(typed(), '12,000,000');
    });

    testWidgets('Post a flat: typed amounts group thousands as the mock does', (
      tester,
    ) async {
      final repo = FakeExploreRepository();
      await pumpPost(tester, repo);
      await tester.enterText(find.byKey(const Key('postFlat.rent')), '1200000');
      await tester.enterText(
        find.byKey(const Key('postFlat.agency')),
        '120000',
      );
      await tester.pump();

      String typed(String key) => tester
          .widget<EditableText>(
            find.descendant(
              of: find.byKey(Key(key)),
              matching: find.byType(EditableText),
            ),
          )
          .controller
          .text;
      expect(
        tester
            .getSize(
              find.descendant(
                of: find.byKey(const Key('postFlat.rent')),
                matching: find.byType(TextField),
              ),
            )
            .height,
        40,
      );
      expect(typed('postFlat.rent'), '1,200,000');
      expect(typed('postFlat.agency'), '120,000');
    });

    testWidgets(
      'the empty form has the photos row, the head pill and the helper',
      (tester) async {
        await pumpPost(tester, FakeExploreRepository());

        expect(find.text('Photos'), findsOneWidget);
        expect(find.text('up to 8 · first is the cover'), findsOneWidget);
        expect(find.byKey(const Key('postFlat.addPhotos')), findsOneWidget);
        expect(find.text('Add photos'), findsOneWidget);
        expect(find.text('Kaduna'), findsWidgets);
        expect(find.text('Honest amounts'), findsOneWidget);
        expect(
          find.text('Live on Explore right away as pending verification.'),
          findsOneWidget,
        );
        expect(find.byKey(const Key('postFlat.allIn')), findsNothing);
      },
    );

    testWidgets('picked photos show as tiles with Cover, Remove and Add', (
      tester,
    ) async {
      final picker = _FakePhotoPicker([
        PickedPhoto(name: 'front.jpg', bytes: _png),
        PickedPhoto(name: 'lounge.jpg', bytes: _png),
        PickedPhoto(name: 'kitchen.jpg', bytes: _png),
      ]);
      await pumpPost(tester, FakeExploreRepository(), picker: picker);

      await tester.tap(find.byKey(const Key('postFlat.addPhotos')));
      await tester.pumpAndSettle();

      expect(picker.limits.single, 8);
      expect(find.text('3 of 8 · first is the cover'), findsOneWidget);
      expect(find.text('Cover'), findsOneWidget);
      expect(find.byKey(const Key('postFlat.photo.remove.2')), findsOneWidget);
      expect(find.byKey(const Key('postFlat.addMore')), findsOneWidget);

      await tester.tap(find.byKey(const Key('postFlat.photo.remove.0')));
      await tester.pumpAndSettle();

      expect(find.text('2 of 8 · first is the cover'), findsOneWidget);
      // Only room for four more now.
      await tester.tap(find.byKey(const Key('postFlat.addMore')));
      await tester.pumpAndSettle();
      expect(picker.limits.last, 6);
    });

    testWidgets('the photos note says they are shrunk and uploaded when you post', (
      tester,
    ) async {
      final picker = _FakePhotoPicker([
        PickedPhoto(name: 'front.jpg', bytes: _png),
      ]);
      await pumpPost(tester, FakeExploreRepository(), picker: picker);
      await tester.tap(find.byKey(const Key('postFlat.addPhotos')));
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('postFlat.photoNote')), findsOneWidget);
    });

    testWidgets(
      'typing the four amounts shows the all-in total, and the state pill moves the head',
      (tester) async {
        await pumpPost(tester, FakeExploreRepository());
        await fillAll(tester);

        expect(find.text('All-in ₦1,430,000'), findsOneWidget);

        await tester.tap(find.byKey(const Key('postFlat.pill.LA')));
        await tester.pumpAndSettle();
        expect(find.text('Lagos'), findsWidgets);
      },
    );

    testWidgets(
      'publishes integer-kobo amounts, uploads each photo as listing_photo, then attaches the keys in order',
      (tester) async {
        final repo = FakeExploreRepository();
        final media = FakeMediaRepository();
        final picker = _FakePhotoPicker([
          PickedPhoto(name: 'front.jpg', bytes: _png),
          PickedPhoto(name: 'lounge.jpg', bytes: _png),
        ]);
        await pumpPost(tester, repo, picker: picker, media: media);
        await tester.tap(find.byKey(const Key('postFlat.addPhotos')));
        await tester.pumpAndSettle();
        await fillAll(tester);

        await tester.tap(find.byKey(const Key('postFlat.submit')));
        await tester.pumpAndSettle();

        final sent = repo.publishCalls.single;
        expect(sent.state, 'KD');
        expect(sent.rentMinor, 120000000);
        expect(sent.agencyFeeMinor, 12000000);
        expect(sent.legalFeeMinor, 6000000);
        expect(sent.cautionMinor, 5000000);
        expect(sent.toJson().containsKey('photos_json'), isFalse);
        expect(media.calls.map((c) => c.purpose), [
          'listing_photo',
          'listing_photo',
        ]);
        expect(media.calls.map((c) => c.filename), ['front.jpg', 'lounge.jpg']);
        expect(repo.attachCalls.single.length, 2);
        expect(find.text('Posted'), findsOneWidget);
        expect(find.byKey(const Key('postFlat.published')), findsOneWidget);
        expect(find.text('Pending verification'), findsOneWidget);
        expect(find.text('2 photos'), findsOneWidget);
        expect(find.byKey(const Key('postFlat.photoError')), findsNothing);
      },
    );

    testWidgets(
      'a refused photo shows the server words, keeps the flat posted, and retry sends only what is left',
      (tester) async {
        final repo = FakeExploreRepository();
        final media = FakeMediaRepository()
          ..failOnce = true
          ..failure = const ApiFailure(
            code: 'VALIDATION_ERROR',
            message: 'The given data was invalid.',
            fields: {
              'file': [
                'Your photo storage is full (25 MB). Remove a photo you no longer need, then try again.',
              ],
            },
          );
        final picker = _FakePhotoPicker([
          PickedPhoto(name: 'front.jpg', bytes: _png),
        ]);
        await pumpPost(tester, repo, picker: picker, media: media);
        await tester.tap(find.byKey(const Key('postFlat.addPhotos')));
        await tester.pumpAndSettle();
        await fillAll(tester);
        await tester.tap(find.byKey(const Key('postFlat.submit')));
        await tester.pumpAndSettle();

        expect(find.text('Posted'), findsOneWidget);
        expect(
          find.textContaining('Your photo storage is full (25 MB)'),
          findsOneWidget,
        );
        expect(repo.attachCalls, isEmpty);

        await tester.tap(find.byKey(const Key('postFlat.retryPhotos')));
        await tester.pumpAndSettle();

        expect(repo.attachCalls.single.length, 1);
        expect(find.byKey(const Key('postFlat.photoError')), findsNothing);
        expect(find.text('1 photo'), findsOneWidget);
      },
    );

    testWidgets('the arrow moves a photo earlier, so it becomes the cover', (
      tester,
    ) async {
      final repo = FakeExploreRepository();
      final media = FakeMediaRepository();
      final picker = _FakePhotoPicker([
        PickedPhoto(name: 'a.jpg', bytes: _png),
        PickedPhoto(name: 'b.jpg', bytes: _png),
      ]);
      await pumpPost(tester, repo, picker: picker, media: media);
      await tester.tap(find.byKey(const Key('postFlat.addPhotos')));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('postFlat.photo.earlier.0')), findsNothing);
      await tester.tap(find.byKey(const Key('postFlat.photo.earlier.1')));
      await tester.pumpAndSettle();
      await fillAll(tester);
      await tester.tap(find.byKey(const Key('postFlat.submit')));
      await tester.pumpAndSettle();

      expect(media.calls.map((c) => c.filename), ['b.jpg', 'a.jpg']);
    });

    testWidgets('a photo over the server limit is refused before upload', (
      tester,
    ) async {
      final picker = _FakePhotoPicker([
        PickedPhoto(name: 'huge.jpg', bytes: Uint8List(1600000)),
      ]);
      await pumpPost(tester, FakeExploreRepository(), picker: picker);
      await tester.tap(find.byKey(const Key('postFlat.addPhotos')));
      await tester.pumpAndSettle();

      expect(find.textContaining('huge.jpg is 1.5 MB'), findsOneWidget);
      expect(find.byKey(const Key('postFlat.photo.remove.0')), findsNothing);
    });

    testWidgets(
      'a state outside the three chips is chosen from More states and is what is published',
      (tester) async {
        final repo = FakeExploreRepository()
          ..published = sampleListing(
            id: 98,
            verificationStatus: 'pending_verification',
          );
        await pumpPost(tester, repo);
        await fillAll(tester);
        expect(find.byKey(const Key('postFlat.pill.KN')), findsNothing);
        await tester.tap(find.byKey(const Key('postFlat.more')));
        await tester.pumpAndSettle();
        // The sheet lists every state the server sent, and says which ones use the default rule.
        expect(find.text('MaiGida default rule, not state law'), findsWidgets);
        await tester.enterText(find.byKey(const Key('postFlat.search')), 'kan');
        await tester.pumpAndSettle();
        expect(find.byKey(const Key('postFlat.row.AB')), findsNothing);
        await tester.tap(find.byKey(const Key('postFlat.row.KN')));
        await tester.pumpAndSettle();
        expect(find.byKey(const Key('postFlat.pill.KN')), findsOneWidget);
        await tester.tap(find.byKey(const Key('postFlat.submit')));
        await tester.pumpAndSettle();
        expect(repo.publishCalls.single.state, 'KN');
      },
    );

    testWidgets('refuses a non-numeric amount before calling the API', (
      tester,
    ) async {
      final repo = FakeExploreRepository();
      await pumpPost(tester, repo);
      await fillAll(tester);
      await tester.enterText(find.byKey(const Key('postFlat.rent')), 'lots');
      await tester.pump();

      expect(find.byKey(const Key('postFlat.allIn')), findsNothing);
      await tester.tap(find.byKey(const Key('postFlat.submit')));
      await tester.pumpAndSettle();

      expect(repo.publishCalls, isEmpty);
      expect(find.byKey(const Key('postFlat.error')), findsOneWidget);
    });

    testWidgets('a server refusal is shown and nothing is marked posted', (
      tester,
    ) async {
      final repo = FakeExploreRepository()
        ..publishError = const ApiFailure(
          code: 'test',
          message: 'That state has no rule pack yet.',
        );
      await pumpPost(tester, repo);
      await fillAll(tester);

      await tester.tap(find.byKey(const Key('postFlat.submit')));
      await tester.pumpAndSettle();

      expect(find.text('That state has no rule pack yet.'), findsOneWidget);
      expect(find.byKey(const Key('postFlat.published')), findsNothing);
    });
  });
}
