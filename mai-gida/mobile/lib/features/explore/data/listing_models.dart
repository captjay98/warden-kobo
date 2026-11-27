/// Explore feed models over `/api/v1/listings` (design §8: `ListingResource`, MG-R3).
///
/// Every amount arrives as integer kobo (`*_minor`) with an honest pre-formatted Naira string
/// (`*_display`); the card shows the server's display string so screens never do money math.
library;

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
  });

  factory Listing.fromJson(Map<String, dynamic> json) => Listing(
        id: (json['id'] as num?)?.toInt() ?? 0,
        title: (json['title'] ?? '').toString(),
        source: (json['source'] ?? 'direct').toString(),
        verificationStatus: (json['verification_status'] ?? 'pending_verification').toString(),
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

  /// A Tier-2 listing that has not been verified by MaiGida (external feed or a pasted import).
  bool get isExternal => source == 'external_feed' || source == 'imported';

  /// The Verified Flat badge (`verification_status = verified`).
  bool get isVerified => verificationStatus == 'verified';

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

  /// "Barnawa GRA, Kaduna" — the location line under the title.
  String get locationLine {
    final parts = [neighborhood, city]
        .where((part) => part.trim().isNotEmpty)
        .toList();

    return parts.isEmpty ? state : parts.join(', ');
  }
}

/// The Explore feed filters (`GET /api/v1/listings` query, MG-R3.1). Only set fields are sent.
class ExploreFilters {
  const ExploreFilters({
    this.state,
    this.city,
    this.bedrooms,
    this.maxTotalYearOneMinor,
    this.verifiedOnly = false,
  });

  final String? state;
  final String? city;
  final int? bedrooms;
  final int? maxTotalYearOneMinor;
  final bool verifiedOnly;

  Map<String, dynamic> toQuery() => {
        if (state != null && state!.isNotEmpty) 'state': state,
        if (city != null && city!.isNotEmpty) 'city': city,
        if (bedrooms != null) 'bedrooms': bedrooms,
        if (maxTotalYearOneMinor != null) 'max_total_year_one_minor': maxTotalYearOneMinor,
        if (verifiedOnly) 'verified_only': 1,
      };

  ExploreFilters copyWith({
    String? state,
    bool clearState = false,
    String? city,
    bool verifiedOnly = false,
  }) =>
      ExploreFilters(
        state: clearState ? null : (state ?? this.state),
        city: city ?? this.city,
        bedrooms: bedrooms,
        maxTotalYearOneMinor: maxTotalYearOneMinor,
        verifiedOnly: verifiedOnly,
      );
}