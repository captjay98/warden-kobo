/// Explore feed models over `/api/v1/listings` (design §8: `ListingResource`, MG-R3).
///
/// Every amount arrives as integer kobo (`*_minor`) with an honest pre-formatted Naira string
/// (`*_display`); the card shows the server's display string so screens never do money math.
library;

import 'package:maigida_mobile/features/quotes/data/quote_models.dart';

/// One Explore card — a Tier-1 direct listing or a Tier-2 external/unverified listing.
class Listing {
  const Listing({
    required this.id,
    required this.title,
    required this.source,
    required this.verificationStatus,
    required this.status,
    required this.state,
    required this.city,
    required this.neighborhood,
    required this.streetAddress,
    required this.unitLabel,
    required this.bedrooms,
    required this.rentMinor,
    required this.agencyFeeMinor,
    required this.legalFeeMinor,
    required this.cautionMinor,
    required this.totalYearOneMinor,
    required this.rentDisplay,
    required this.agencyFeeDisplay,
    required this.legalFeeDisplay,
    required this.cautionDisplay,
    required this.totalYearOneDisplay,
    required this.sourceName,
    required this.sourceUrl,
    this.allInDisplay = '',
    this.photos = const [],
    this.photoCount = 0,
    this.verified,
    this.listedBy,
    this.landlord,
  });

  factory Listing.fromJson(Map<String, dynamic> json) => Listing(
    id: (json['id'] as num?)?.toInt() ?? 0,
    title: (json['title'] ?? '').toString(),
    source: (json['source'] ?? 'direct').toString(),
    verificationStatus: (json['verification_status'] ?? 'pending_verification')
        .toString(),
    status: (json['status'] ?? 'available').toString(),
    state: (json['state'] ?? '').toString(),
    city: (json['city'] ?? '').toString(),
    neighborhood: (json['neighborhood'] ?? '').toString(),
    streetAddress: (json['street_address'] ?? '').toString(),
    unitLabel: (json['unit_label'] ?? '').toString(),
    bedrooms: (json['bedrooms'] as num?)?.toInt(),
    rentMinor: (json['rent_minor'] as num?)?.toInt() ?? 0,
    agencyFeeMinor: (json['agency_fee_minor'] as num?)?.toInt() ?? 0,
    legalFeeMinor: (json['legal_fee_minor'] as num?)?.toInt() ?? 0,
    cautionMinor: (json['caution_minor'] as num?)?.toInt() ?? 0,
    totalYearOneMinor: (json['total_year_one_minor'] as num?)?.toInt() ?? 0,
    rentDisplay: (json['rent_display'] ?? '').toString(),
    agencyFeeDisplay: (json['agency_fee_display'] ?? '').toString(),
    legalFeeDisplay: (json['legal_fee_display'] ?? '').toString(),
    cautionDisplay: (json['caution_display'] ?? '').toString(),
    totalYearOneDisplay: (json['total_year_one_display'] ?? '').toString(),
    sourceName: (json['source_name'] ?? '').toString(),
    sourceUrl: (json['source_url'] ?? '').toString(),
    allInDisplay:
        (json['all_in_display'] ?? json['total_year_one_display'] ?? '')
            .toString(),
    photos: ListingPhoto.listFrom(json['photos']),
    photoCount:
        (json['photo_count'] as num?)?.toInt() ??
        ListingPhoto.listFrom(json['photos']).length,
    verified: json['verified'] is Map
        ? VerifiedBy.fromJson((json['verified'] as Map).cast<String, dynamic>())
        : null,
    listedBy: json['listed_by'] is Map
        ? ListedBy.fromJson((json['listed_by'] as Map).cast<String, dynamic>())
        : null,
    landlord: json['landlord'] is Map
        ? ListingLandlord.fromJson(
            (json['landlord'] as Map).cast<String, dynamic>(),
          )
        : null,
  );

  final int id;
  final String title;
  final String source;
  final String verificationStatus;
  final String status;
  final String state;
  final String city;
  final String neighborhood;
  final String streetAddress;
  final String unitLabel;
  final int? bedrooms;
  final int rentMinor;
  final int agencyFeeMinor;
  final int legalFeeMinor;
  final int cautionMinor;
  final int totalYearOneMinor;
  final String rentDisplay;
  final String agencyFeeDisplay;
  final String legalFeeDisplay;
  final String cautionDisplay;
  final String totalYearOneDisplay;
  final String sourceName;
  final String sourceUrl;

  /// The server's all-in figure (`all_in_display`): rent plus every mandatory fee.
  final String allInDisplay;

  /// The uploaded photos, cover first (`photos`: `[{id, url, w, h}]`). Each `url` is signed and lasts 10 minutes.
  final List<ListingPhoto> photos;

  /// How many photos the flat has (`photo_count`).
  final int photoCount;

  /// Who stands behind the flat (single-listing reads only); null when no verified meter.
  final VerifiedBy? verified;

  /// Who listed it and who the landlord is (`listed_by`, `landlord`); null for external listings and older servers.
  final ListedBy? listedBy;
  final ListingLandlord? landlord;

  /// A Tier-2 listing that has not been verified by MaiGida (external feed or a pasted import).
  bool get isExternal => source == 'external_feed' || source == 'imported';

  /// The Verified Flat badge (`verification_status = verified`).
  bool get isVerified => verificationStatus == 'verified';

  /// The same status word for the picture tag and the chip, so they never disagree: Verified, Unverified
  /// (an external listing) or Pending verification (MaiGida has not finished checking it).
  String get statusWord => isVerified
      ? 'Verified'
      : (isExternal ? 'Unverified' : 'Pending verification');

  /// One honest badge word for the card: never colour alone (R16/§8 state rule).
  String get tierLabel {
    if (isVerified) {
      return 'Verified Flat';
    }
    if (isExternal) {
      return 'External · Unverified';
    }

    return 'Pending verification';
  }

  /// "Kaduna" for `KD`; the code itself for a state the app does not name.
  String get stateName => exploreStates[state] ?? state;

  /// The mock's picture tag: "2-Bed Flat · Barnawa GRA".
  String get pictureTag {
    final place = neighborhood.trim().isEmpty ? city : neighborhood;
    final flat = bedrooms == null ? 'Flat' : '$bedrooms-Bed Flat';

    return place.trim().isEmpty ? flat : '$flat · $place';
  }

  /// "Barnawa GRA, Kaduna" — the location line under the title.
  String get locationLine {
    final parts = [
      neighborhood,
      city,
    ].where((part) => part.trim().isNotEmpty).toList();

    return parts.isEmpty ? state : parts.join(', ');
  }

  /// The mock's row sub-line: "Barnawa GRA, Kaduna · 2 bed".
  String get rowLocationLine =>
      bedrooms == null ? locationLine : '$locationLine · $bedrooms bed';
}

/// One uploaded listing photo. The `url` is a signed link that needs no sign-in and expires after 10 minutes,
/// so it is never stored: a 403 means re-read the listing.
class ListingPhoto {
  const ListingPhoto({
    required this.id,
    required this.url,
    required this.w,
    required this.h,
  });

  final int id;
  final String url;
  final int w;
  final int h;

  /// Reads `photos`. An entry that is not an object with a url (an older server sent file names) is left out.
  static List<ListingPhoto> listFrom(Object? raw) => [
    for (final p in raw is List ? raw : const [])
      if (p is Map && (p['url'] ?? '').toString().isNotEmpty)
        ListingPhoto(
          id: (p['id'] as num?)?.toInt() ?? 0,
          url: p['url'].toString(),
          w: (p['w'] as num?)?.toInt() ?? 0,
          h: (p['h'] as num?)?.toInt() ?? 0,
        ),
  ];
}

/// State codes the Explore filter offers, with the word the mock shows.
const Map<String, String> exploreStates = {
  'KD': 'Kaduna',
  'FC': 'Abuja',
  'LA': 'Lagos',
};

/// Sort choices on the wide Explore page: link value and label.
const Map<String, String> exploreSorts = {
  'verified': 'Verified first',
  'total_asc': 'All-in total, lowest first',
  'rent_asc': 'Rent, lowest first',
};

/// The Explore feed filters (`GET /api/v1/listings` query, MG-R3.1). Only set fields are sent.
class ExploreFilters {
  const ExploreFilters({
    this.state,
    this.city,
    this.bedrooms,
    this.minTotalYearOneMinor,
    this.maxTotalYearOneMinor,
    this.verifiedOnly = false,
    this.sort = 'verified',
  });

  /// The filters from a page link (`/explore?state=KD&beds=2&min=500000`). The link carries whole naira, the
  /// server gets kobo. Anything that does not parse is left out.
  factory ExploreFilters.fromQuery(Map<String, String> q) {
    int? whole(String? v) {
      final n = int.tryParse(v ?? '');
      return n == null || n < 0 ? null : n;
    }

    final beds = whole(q['beds']);
    final min = whole(q['min']);
    final max = whole(q['max']);
    final state = (q['state'] ?? '').trim();
    final city = (q['city'] ?? '').trim();
    return ExploreFilters(
      state: state.isEmpty ? null : state.toUpperCase(),
      city: city.isEmpty ? null : city,
      bedrooms: beds == null || beds < 1 ? null : beds,
      minTotalYearOneMinor: min == null ? null : min * 100,
      maxTotalYearOneMinor: max == null ? null : max * 100,
      verifiedOnly: q['verified'] == '1',
      sort: exploreSorts.containsKey(q['sort']) ? q['sort']! : 'verified',
    );
  }

  final String? state;
  final String? city;
  final int? bedrooms;
  final int? minTotalYearOneMinor;
  final int? maxTotalYearOneMinor;
  final bool verifiedOnly;

  /// One of [exploreSorts]. Ordering only; the server sends verified flats first and this reorders the page.
  final String sort;

  /// The page link for these filters, so Back, Forward and a pasted link give the same list.
  String toUri() {
    final q = <String, String>{
      if (state != null && state!.isNotEmpty) 'state': state!,
      if (city != null && city!.isNotEmpty) 'city': city!,
      if (bedrooms != null) 'beds': '$bedrooms',
      if (minTotalYearOneMinor != null)
        'min': '${minTotalYearOneMinor! ~/ 100}',
      if (maxTotalYearOneMinor != null)
        'max': '${maxTotalYearOneMinor! ~/ 100}',
      if (verifiedOnly) 'verified': '1',
      if (sort != 'verified') 'sort': sort,
    };
    return q.isEmpty
        ? '/explore'
        : Uri(path: '/explore', queryParameters: q).toString();
  }

  @override
  bool operator ==(Object other) =>
      other is ExploreFilters && other.toUri() == toUri();

  @override
  int get hashCode => toUri().hashCode;

  Map<String, dynamic> toQuery() => {
    if (state != null && state!.isNotEmpty) 'state': state,
    if (city != null && city!.isNotEmpty) 'city': city,
    if (bedrooms != null) 'bedrooms': bedrooms,
    if (minTotalYearOneMinor != null)
      'min_total_year_one_minor': minTotalYearOneMinor,
    if (maxTotalYearOneMinor != null)
      'max_total_year_one_minor': maxTotalYearOneMinor,
    if (verifiedOnly) 'verified_only': 1,
  };

  /// Each `clear*` flag sets that field back to "any" (a null argument alone means "keep").
  ExploreFilters copyWith({
    String? state,
    bool clearState = false,
    String? city,
    bool clearCity = false,
    int? bedrooms,
    bool clearBedrooms = false,
    int? minTotalYearOneMinor,
    int? maxTotalYearOneMinor,
    bool clearBudget = false,
    bool? verifiedOnly,
    String? sort,
  }) => ExploreFilters(
    sort: sort ?? this.sort,
    minTotalYearOneMinor: clearBudget
        ? null
        : (minTotalYearOneMinor ?? this.minTotalYearOneMinor),
    state: clearState ? null : (state ?? this.state),
    city: clearCity ? null : (city ?? this.city),
    bedrooms: clearBedrooms ? null : (bedrooms ?? this.bedrooms),
    maxTotalYearOneMinor: clearBudget
        ? null
        : (maxTotalYearOneMinor ?? this.maxTotalYearOneMinor),
    verifiedOnly: verifiedOnly ?? this.verifiedOnly,
  );

  /// How many of the Filters-sheet controls are set (the badge on the Filters button). The state
  /// chips sit on the bar itself, so they are not counted.
  int get activeCount =>
      ((city ?? '').trim().isEmpty ? 0 : 1) +
      (bedrooms == null ? 0 : 1) +
      (maxTotalYearOneMinor == null && minTotalYearOneMinor == null ? 0 : 1) +
      (verifiedOnly ? 1 : 0);

  /// The mock's `.active-line`: "Kaduna · any bedrooms · any budget".
  String get summary {
    final place = [if ((city ?? '').trim().isNotEmpty) city!.trim()];
    final first = state == null
        ? (place.isEmpty ? 'All states' : place.join(', '))
        : [exploreStates[state] ?? state!, ...place].join(' · ');
    final beds = bedrooms == null
        ? 'any bedrooms'
        : (bedrooms! >= 4 ? '4+ bed' : '$bedrooms bed');
    final budget = maxTotalYearOneMinor == null
        ? 'any budget'
        : 'up to ${_short(maxTotalYearOneMinor!)}';

    return [first, beds, budget, if (verifiedOnly) 'Verified only'].join(' · ');
  }

  /// "₦1.5m" from kobo (the budget choices are whole or half millions).
  static String _short(int minor) {
    final millions = minor / 100 / 1000000;
    final text = millions == millions.roundToDouble()
        ? millions.toInt().toString()
        : millions.toString();

    return '₦${text}m';
  }
}

/// `listed_by`: the member who listed the flat and their role there (`landlord`, `agent` or `caretaker`).
class ListedBy {
  const ListedBy({required this.name, required this.role});

  factory ListedBy.fromJson(Map<String, dynamic> json) => ListedBy(
    name: (json['name'] ?? '').toString(),
    role: (json['role'] ?? '').toString(),
  );

  final String name;
  final String role;

  /// "Landlord", "Agent" or "Caretaker".
  String get roleLabel => switch (role) {
    'landlord' => 'Landlord',
    'agent' => 'Agent',
    'caretaker' => 'Caretaker',
    _ => '',
  };
}

/// `landlord`: the landlord's name and whether the lister is linked to them.
class ListingLandlord {
  const ListingLandlord({required this.name, required this.linked});

  factory ListingLandlord.fromJson(Map<String, dynamic> json) =>
      ListingLandlord(
        name: (json['name'] ?? '').toString(),
        linked: json['linked'] == true,
      );

  final String name;
  final bool linked;
}
