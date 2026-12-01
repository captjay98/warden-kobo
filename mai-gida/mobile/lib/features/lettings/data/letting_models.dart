/// One letting over `/api/v1/lettings` (design §8: `LettingResource`, MG-R5).
///
/// The draft the agent sends to the landlord to lock. Money is integer kobo with honest Naira
/// display strings; never a code, hash or token.
library;

import 'package:maigida_mobile/features/quotes/data/quote_models.dart';

/// A drafted letting: the deal the landlord will sign and the tenant will fund.
class Letting {
  const Letting({
    required this.ref,
    required this.state,
    required this.dealState,
    required this.listingId,
    required this.rentDisplay,
    required this.agencyFeeDisplay,
    required this.legalFeeDisplay,
    required this.cautionDisplay,
    required this.totalHoldDisplay,
    required this.tenancyStartDate,
    required this.tenancyEndDate,
    this.holdMonthsEstimate,
  });

  factory Letting.fromJson(Map<String, dynamic> json) => Letting(
    ref: (json['ref'] ?? '').toString(),
    state: (json['state'] ?? '').toString(),
    dealState: json['deal_state']?.toString(),
    listingId: (json['listing_id'] as num?)?.toInt() ?? 0,
    rentDisplay: (json['rent_display'] ?? '').toString(),
    agencyFeeDisplay: (json['agency_fee_display'] ?? '').toString(),
    legalFeeDisplay: (json['legal_fee_display'] ?? '').toString(),
    cautionDisplay: (json['caution_display'] ?? '').toString(),
    totalHoldDisplay: (json['total_hold_display'] ?? '').toString(),
    tenancyStartDate: json['tenancy_start_date']?.toString(),
    tenancyEndDate: json['tenancy_end_date']?.toString(),
    holdMonthsEstimate: (json['hold_months_estimate'] as num?)?.toInt(),
  );

  final String ref;
  final String state;
  final String? dealState;

  /// About how many months the rent will be held (`hold_months_estimate`). An estimate only, never a gate.
  final int? holdMonthsEstimate;
  final int listingId;
  final String rentDisplay;
  final String agencyFeeDisplay;
  final String legalFeeDisplay;
  final String cautionDisplay;
  final String totalHoldDisplay;
  final String? tenancyStartDate;
  final String? tenancyEndDate;
}

/// The payload the Shareable Invite screen (11) renders: the `/l/{token}` link and the honest card
/// summary that came with it (an imported external listing or a freshly drafted let).
class InviteShare {
  const InviteShare({
    required this.url,
    required this.token,
    required this.message,
    this.title,
    this.amountDisplay,
    this.amountLabel = 'All-in, year one',
    this.factLine,
    this.location,
    this.verified,
    this.flat,
  });

  final String url;
  final String token;
  final String message;
  final String? title;
  final String? amountDisplay;

  /// What [amountDisplay] is: the all-in year-one total from a listing, or just the rent of a paste.
  final String amountLabel;
  final String? factLine;

  /// Who verified the flat (the landlord, the masked meter, the other tenants on it); null when nobody has.
  final VerifiedBy? verified;

  /// The flat in a few words ("2-Bed Flat") for the picture tag; falls back to [title].
  final String? flat;

  /// Where the flat is ("Yaba, Lagos"), shown on the picture tag.
  final String? location;

  /// The last path segment of the `/l/{token}` URL, for a link with no explicit token.
  String get displayToken => token.isNotEmpty ? token : url.split('/').last;
}
