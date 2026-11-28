import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/features/explore/data/listing_models.dart';

void main() {
  group('Explore filters in the URL', () {
    test('a full filter set survives URL and back', () {
      const f = ExploreFilters(
        state: 'KD',
        city: 'Kaduna',
        bedrooms: 2,
        minTotalYearOneMinor: 50000000,
        maxTotalYearOneMinor: 150000000,
        verifiedOnly: true,
        sort: 'total_asc',
      );
      final uri = Uri.parse(f.toUri());
      expect(uri.path, '/explore');
      final back = ExploreFilters.fromQuery(uri.queryParameters);
      expect(back.state, 'KD');
      expect(back.city, 'Kaduna');
      expect(back.bedrooms, 2);
      expect(back.minTotalYearOneMinor, 50000000);
      expect(back.maxTotalYearOneMinor, 150000000);
      expect(back.verifiedOnly, isTrue);
      expect(back.sort, 'total_asc');
      expect(back.toUri(), f.toUri());
    });

    test('naira in the link, kobo to the server', () {
      final f = ExploreFilters.fromQuery({'min': '500000', 'max': '1500000'});
      expect(f.minTotalYearOneMinor, 50000000);
      expect(f.maxTotalYearOneMinor, 150000000);
      expect(f.toQuery()['min_total_year_one_minor'], 50000000);
      expect(f.toUri(), contains('max=1500000'));
    });

    test('no filters is a bare /explore', () {
      expect(const ExploreFilters().toUri(), '/explore');
    });

    test('junk in the link is ignored, not thrown', () {
      final f = ExploreFilters.fromQuery({
        'beds': 'abc',
        'max': '-5',
        'sort': 'rm -rf',
        'verified': 'maybe',
      });
      expect(f, const ExploreFilters());
    });
  });
}
