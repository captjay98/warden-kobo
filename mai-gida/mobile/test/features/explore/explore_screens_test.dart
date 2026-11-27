import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/features/explore/presentation/explore_screen.dart';
import 'package:maigida_mobile/features/explore/presentation/flat_detail_screen.dart';
import 'package:maigida_mobile/features/explore/presentation/post_flat_screen.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:maigida_mobile/features/lettings/providers/lettings_providers.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import '../../support/screen_harness.dart';

/// A tall surface so the whole scrollable screen is laid out for assertions.
const Size _tall = Size(600, 3000);

void main() {
  group('06 Explore Flats', () {
    testWidgets('renders the two tiers with the honest all-in Year-1 total', (
      tester,
    ) async {
      final repo = FakeExploreRepository()
        ..listings = [sampleListing(), sampleExternalListing()];
      await pumpScreen(
        tester,
        const ExploreScreen(),
        overrides: [exploreRepositoryProvider.overrideWithValue(repo)],
        size: _tall,
      );

      expect(find.text('2-bed flat, Barnawa GRA'), findsOneWidget);
      expect(find.text('3-bed flat, Yaba (Jiji)'), findsOneWidget);
      // Honest all-in Year-1 total on both cards — mandatory fees never hidden (MG-R3.3).
      expect(find.text('₦1,490,000'), findsOneWidget);
      expect(find.text('₦3,325,000'), findsOneWidget);
      // Tier badges are labelled, never colour alone.
      expect(find.text('Verified Flat'), findsOneWidget);
      expect(find.text('External · Unverified'), findsOneWidget);
      expect(repo.exploreCalls.single.state, isNull);
    });

    testWidgets('a state filter re-queries the feed with that state', (
      tester,
    ) async {
      final repo = FakeExploreRepository();
      await pumpScreen(
        tester,
        const ExploreScreen(),
        overrides: [exploreRepositoryProvider.overrideWithValue(repo)],
        size: _tall,
      );

      await tester.tap(find.byKey(const Key('explore.state.LA')));
      await tester.pumpAndSettle();

      expect(repo.exploreCalls.length, 2);
      expect(repo.exploreCalls.last.state, 'LA');
    });

    testWidgets('tapping a card opens Flat Detail', (tester) async {
      final repo = FakeExploreRepository()..listings = [sampleListing(id: 12)];
      await pumpScreen(
        tester,
        const ExploreScreen(),
        overrides: [exploreRepositoryProvider.overrideWithValue(repo)],
        size: _tall,
      );

      await tester.tap(find.byKey(const Key('explore.card.12')));
      await tester.pumpAndSettle();

      expect(find.text('FLAT_DETAIL_NEXT'), findsOneWidget);
    });

    testWidgets('the dock posts a new flat', (tester) async {
      final repo = FakeExploreRepository();
      await pumpScreen(
        tester,
        const ExploreScreen(),
        overrides: [exploreRepositoryProvider.overrideWithValue(repo)],
        size: _tall,
      );

      await tester.tap(find.byKey(const Key('explore.postFlat')));
      await tester.pumpAndSettle();

      expect(find.text('POST_FLAT_NEXT'), findsOneWidget);
    });
  });

  group('07 Flat Detail', () {
    testWidgets(
      'a direct flat shows the breakdown and locks via the lettings repository',
      (tester) async {
        final explore = FakeExploreRepository()..found = sampleListing(id: 12);
        final lettings = FakeLettingsRepository();
        await pumpScreen(
          tester,
          const FlatDetailScreen(listingId: 12),
          overrides: [
            exploreRepositoryProvider.overrideWithValue(explore),
            lettingsRepositoryProvider.overrideWithValue(lettings),
            authSessionProvider.overrideWith(FakeAuthSession.new),
          ],
          size: _tall,
        );

        expect(explore.findCalls.single, 12);
        expect(find.text('₦1,490,000'), findsOneWidget);

        await tester.tap(find.byKey(const Key('flatDetail.lock')));
        await tester.pumpAndSettle();

        expect(lettings.draftCalls.single['listing_id'], 12);
        // No tenant is named: the server makes the signed-in member the tenant.
        expect(lettings.draftCalls.single['tenant_phone'], isNull);
        expect(find.byKey(const Key('flatDetail.locked')), findsOneWidget);
      },
    );

    testWidgets(
      'an external flat invites the agent and opens the shareable invite',
      (tester) async {
        final explore = FakeExploreRepository()
          ..found = sampleExternalListing(id: 44);
        final quotes = FakeQuotesRepository();
        await pumpScreen(
          tester,
          const FlatDetailScreen(listingId: 44),
          overrides: [
            exploreRepositoryProvider.overrideWithValue(explore),
            quotesRepositoryProvider.overrideWithValue(quotes),
          ],
          size: _tall,
        );

        expect(find.text('Invite agent to MaiGida Hold'), findsOneWidget);
        await tester.tap(find.byKey(const Key('flatDetail.invite')));
        await tester.pumpAndSettle();

        expect(quotes.importCalls.single['state'], 'LA');
        // The invite is made for this listing, so the server names its place and its landlord.
        expect(quotes.importCalls.single['listing_id'], '44');
        expect(find.text('INVITE_NEXT'), findsOneWidget);
      },
    );
  });

  group('08 Post a Flat', () {
    testWidgets('publishes a direct listing with integer-kobo amounts', (
      tester,
    ) async {
      final repo = FakeExploreRepository();
      await pumpScreen(
        tester,
        const PostFlatScreen(),
        overrides: [exploreRepositoryProvider.overrideWithValue(repo)],
        size: _tall,
      );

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
      await tester.enterText(find.byKey(const Key('postFlat.legal')), '120000');
      await tester.enterText(
        find.byKey(const Key('postFlat.caution')),
        '50000',
      );
      await tester.tap(find.byKey(const Key('postFlat.submit')));
      await tester.pumpAndSettle();

      final published = repo.publishCalls.single;
      expect(published.state, 'KD');
      expect(published.rentMinor, 120000000);
      expect(published.agencyFeeMinor, 12000000);
      expect(published.legalFeeMinor, 12000000);
      expect(published.cautionMinor, 5000000);
      expect(find.byKey(const Key('postFlat.published')), findsOneWidget);
    });

    testWidgets('refuses a non-numeric amount before calling the API', (
      tester,
    ) async {
      final repo = FakeExploreRepository();
      await pumpScreen(
        tester,
        const PostFlatScreen(),
        overrides: [exploreRepositoryProvider.overrideWithValue(repo)],
        size: _tall,
      );

      await tester.enterText(find.byKey(const Key('postFlat.title')), 'Flat');
      await tester.enterText(find.byKey(const Key('postFlat.city')), 'Kaduna');
      await tester.enterText(
        find.byKey(const Key('postFlat.street')),
        '1 Road',
      );
      await tester.enterText(find.byKey(const Key('postFlat.rent')), 'lots');
      await tester.enterText(
        find.byKey(const Key('postFlat.agency')),
        '120000',
      );
      await tester.enterText(find.byKey(const Key('postFlat.legal')), '120000');
      await tester.enterText(
        find.byKey(const Key('postFlat.caution')),
        '50000',
      );
      await tester.tap(find.byKey(const Key('postFlat.submit')));
      await tester.pumpAndSettle();

      expect(repo.publishCalls, isEmpty);
      expect(find.byKey(const Key('postFlat.error')), findsOneWidget);
    });
  });
}
