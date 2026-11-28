import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/explore/data/listing_models.dart';
import 'package:maigida_mobile/features/web/presentation/explore_workspace.dart';

import '../../support/fakes.dart';
import 'p2_harness.dart';

/// Filters the way the server does for the fields the tests use; returns the sample flats otherwise.
class FilteringExplore extends FakeExploreRepository {
  @override
  Future<List<Listing>> explore(ExploreFilters f) async {
    exploreCalls.add(f);
    if (exploreError != null) {
      throw exploreError!;
    }
    return [
      for (final l in listings)
        if ((f.state == null || l.state == f.state) &&
            (f.bedrooms == null || l.bedrooms == f.bedrooms) &&
            (!f.verifiedOnly || l.isVerified))
          l,
    ];
  }
}

Listing flat(
  int id, {
  String state = 'KD',
  int beds = 2,
  int total = 149000000,
  int rent = 120000000,
  String verification = 'verified',
  ListedBy? by,
  ListingLandlord? landlord,
}) {
  final l = sampleListing(
    id: id,
    title: '$beds-bed flat $id',
    verificationStatus: verification,
    listedBy: by,
    landlord: landlord,
  );
  return Listing(
    id: l.id,
    title: l.title,
    source: l.source,
    verificationStatus: l.verificationStatus,
    status: l.status,
    state: state,
    city: l.city,
    neighborhood: l.neighborhood,
    streetAddress: l.streetAddress,
    unitLabel: l.unitLabel,
    bedrooms: beds,
    rentMinor: rent,
    agencyFeeMinor: l.agencyFeeMinor,
    legalFeeMinor: l.legalFeeMinor,
    cautionMinor: l.cautionMinor,
    totalYearOneMinor: total,
    rentDisplay: l.rentDisplay,
    agencyFeeDisplay: l.agencyFeeDisplay,
    legalFeeDisplay: l.legalFeeDisplay,
    cautionDisplay: l.cautionDisplay,
    totalYearOneDisplay: l.totalYearOneDisplay,
    allInDisplay: '₦${total ~/ 100}',
    sourceName: '',
    sourceUrl: '',
    listedBy: by,
    landlord: landlord,
  );
}

void main() {
  group('sortListings', () {
    final a = flat(1, total: 300, rent: 10);
    final b = flat(2, total: 100, rent: 30);
    final c = flat(3, total: 200, rent: 20);
    test('verified keeps the server order', () {
      expect(sortListings([a, b, c], 'verified').map((l) => l.id), [1, 2, 3]);
    });
    test('lowest all-in and lowest rent', () {
      expect(sortListings([a, b, c], 'total_asc').map((l) => l.id), [2, 3, 1]);
      expect(sortListings([a, b, c], 'rent_asc').map((l) => l.id), [1, 3, 2]);
    });
  });

  group('Explore at each width', () {
    for (final w in widths.skip(1)) {
      testWidgets('${w.toInt()}: cards, count, lister line, no photo tile', (
        tester,
      ) async {
        final repo = FilteringExplore()
          ..listings = [
            flat(
              1,
              by: const ListedBy(name: 'Agent Musa', role: 'agent'),
              landlord: const ListingLandlord(
                name: 'Landlord Sani',
                linked: true,
              ),
            ),
            flat(2, verification: 'pending_verification'),
          ];
        await pumpAt(
          tester,
          width: w,
          path: '/explore',
          explore: repo,
          phase2: FakePhase2(),
        );
        expect(find.byKey(const Key('explore-count')), findsOneWidget);
        expect(find.text('2 flats'), findsOneWidget);
        expect(find.byKey(const Key('explore-card-1')), findsOneWidget);
        expect(find.text('No photo yet'), findsNWidgets(2));
        final lister = tester.widget<Text>(
          find.byKey(const Key('explore-lister-1')),
        );
        expect(
          lister.data,
          'Listed by Agent Musa (Agent) · Landlord Landlord Sani',
        );
        expect(find.byKey(const Key('explore-allin-1')), findsOneWidget);
      });
    }

    testWidgets('1440: the sidebar shows state counts', (tester) async {
      await pumpAt(tester, width: 1440, path: '/explore', phase2: FakePhase2());
      expect(find.byKey(const Key('explore-sidebar')), findsOneWidget);
      expect(find.text('12'), findsOneWidget);
      expect(find.byKey(const Key('explore-state-KD')), findsOneWidget);
    });

    testWidgets('390 stays the phone screen', (tester) async {
      await pumpAt(tester, width: 390, path: '/explore');
      expect(find.byKey(const Key('explore-sidebar')), findsNothing);
      expect(find.byKey(const Key('explore.filters')), findsOneWidget);
    });

    testWidgets('720: filters fold away behind a button', (tester) async {
      await pumpAt(tester, width: 720, path: '/explore', phase2: FakePhase2());
      expect(find.byKey(const Key('explore-sidebar')), findsNothing);
      await tester.tap(find.byKey(const Key('explore-filters-toggle')));
      await settle(tester);
      expect(find.byKey(const Key('explore-sidebar')), findsOneWidget);
    });

    testWidgets('1440 dark: card paper is the dark paper', (tester) async {
      await pumpAt(
        tester,
        width: 1440,
        path: '/explore',
        dark: true,
        phase2: FakePhase2(),
      );
      expect(find.byKey(const Key('explore-card-12')), findsOneWidget);
      final material = tester.widget<Material>(
        find
            .ancestor(
              of: find.byKey(const Key('explore-card-12')),
              matching: find.byType(Material),
            )
            .first,
      );
      expect(material.color, TubaliColors.dark.paper);
    });
  });

  group('Explore URL', () {
    testWidgets('a link opens with its filters applied', (tester) async {
      final repo = FilteringExplore()
        ..listings = [flat(1), flat(2, state: 'LA'), flat(3, beds: 3)];
      final ctx = await pumpAt(
        tester,
        width: 1440,
        path: '/explore?state=KD&beds=2',
        explore: repo,
        phase2: FakePhase2(),
      );
      expect(find.text('1 flat'), findsOneWidget);
      expect(find.byKey(const Key('explore-card-1')), findsOneWidget);
      expect(repo.exploreCalls.last.state, 'KD');
      expect(repo.exploreCalls.last.bedrooms, 2);
      expect(ctx.location, '/explore?state=KD&beds=2');
    });

    testWidgets('picking a filter writes it to the link, and back undoes it', (
      tester,
    ) async {
      final repo = FilteringExplore()
        ..listings = [flat(1), flat(2, state: 'LA')];
      final ctx = await pumpAt(
        tester,
        width: 1440,
        path: '/explore',
        explore: repo,
        phase2: FakePhase2(),
      );
      expect(find.text('2 flats'), findsOneWidget);
      await tester.tap(find.byKey(const Key('explore-state-LA')));
      await settle(tester);
      expect(ctx.location, '/explore?state=LA');
      expect(find.text('1 flat'), findsOneWidget);
      await tester.tap(find.byKey(const Key('explore-beds-3')));
      await settle(tester);
      expect(ctx.location, '/explore?state=LA&beds=3');
      await tester.tap(find.byKey(const Key('explore-verified')));
      await settle(tester);
      expect(ctx.location, contains('verified=1'));
      await tester.tap(find.byKey(const Key('explore-clear')));
      await settle(tester);
      expect(ctx.location, '/explore');
      expect(find.text('2 flats'), findsOneWidget);
    });

    testWidgets('sort goes to the link and reorders the cards', (tester) async {
      final repo = FilteringExplore()
        ..listings = [flat(1, total: 300), flat(2, total: 100)];
      final ctx = await pumpAt(
        tester,
        width: 1440,
        path: '/explore?sort=total_asc',
        explore: repo,
        phase2: FakePhase2(),
      );
      final first = tester.getTopLeft(find.byKey(const Key('explore-card-2')));
      final second = tester.getTopLeft(find.byKey(const Key('explore-card-1')));
      expect(first.dx < second.dx, isTrue);
      expect(ctx.location, '/explore?sort=total_asc');
    });

    testWidgets(
      'city and budget typed in the sidebar reach the server in kobo',
      (tester) async {
        final repo = FilteringExplore()..listings = [flat(1)];
        final ctx = await pumpAt(
          tester,
          width: 1440,
          path: '/explore',
          explore: repo,
          phase2: FakePhase2(),
        );
        await tester.enterText(
          find.byKey(const Key('explore-city')),
          'Barnawa',
        );
        await tester.enterText(find.byKey(const Key('explore-max')), '1500000');
        await tester.testTextInput.receiveAction(TextInputAction.done);
        await settle(tester, 8);
        expect(ctx.location, contains('city=Barnawa'));
        expect(ctx.location, contains('max=1500000'));
        expect(repo.exploreCalls.last.maxTotalYearOneMinor, 150000000);
      },
    );
  });

  group('Explore states', () {
    testWidgets('empty: honest note and a way out', (tester) async {
      final repo = FilteringExplore()..listings = [];
      await pumpAt(
        tester,
        width: 1440,
        path: '/explore?state=KD',
        explore: repo,
        phase2: FakePhase2(),
      );
      expect(find.byKey(const Key('explore-empty')), findsOneWidget);
      await tester.tap(find.byKey(const Key('explore-empty-clear')));
      await settle(tester);
      expect(find.byKey(const Key('explore-empty')), findsOneWidget);
      expect(repo.exploreCalls.last.state, isNull);
    });

    testWidgets('error: message and retry', (tester) async {
      final repo = FilteringExplore()
        ..exploreError = const ApiFailure(code: 'X', message: 'Server is down');
      await pumpAt(
        tester,
        width: 1024,
        path: '/explore',
        explore: repo,
        phase2: FakePhase2(),
      );
      expect(find.byKey(const Key('explore-error')), findsOneWidget);
      expect(find.text('Server is down'), findsOneWidget);
      repo.exploreError = null;
      repo.listings = [flat(1)];
      await tester.tap(find.byKey(const Key('explore-retry')));
      await settle(tester);
      expect(find.byKey(const Key('explore-card-1')), findsOneWidget);
    });

    testWidgets('the command bar jumps to a filtered Explore', (tester) async {
      final ctx = await pumpAt(
        tester,
        width: 1440,
        path: '/today',
        phase2: FakePhase2(),
      );
      await tester.tap(find.byKey(const Key('bar-search')));
      await settle(tester);
      await tester.enterText(
        find.byKey(const Key('command-field')),
        'flats in kad',
      );
      await settle(tester);
      await tester.sendKeyEvent(LogicalKeyboardKey.enter);
      await settle(tester, 8);
      expect(ctx.location, '/explore?state=KD');
    });
  });
}
