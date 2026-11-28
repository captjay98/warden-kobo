/// Quote-check and link-importer models over `/api/v1/quotes/check` and `/api/v1/listings/import`
/// (design §8, §9; MG-R2/R3.5/R8). Deterministic server output only — the app never computes fees.
library;

/// One refused fee from a State Rule Pack audit (`quote_checks.violations_json`).
class QuoteViolation {
  const QuoteViolation({
    required this.code,
    required this.message,
    this.label,
    this.legalStatus,
    this.detail,
  });

  factory QuoteViolation.fromJson(Map<String, dynamic> json) => QuoteViolation(
    code: (json['code'] ?? '').toString(),
    message: (json['message'] ?? '').toString(),
    label: json['label']?.toString(),
    legalStatus: json['legal_status']?.toString(),
    detail: json['detail']?.toString(),
  );

  final String code;
  final String message;

  /// The server's short chip text ("Over 10% Lagos law"); null from an older server.
  final String? label;

  /// "law" or "platform_rule": red or brass in the mock.
  final String? legalStatus;

  bool get isLaw => legalStatus == 'law';

  /// The server's sentence under the flagged fee ("Lagos law bans this fee. ..."); null from an older server.
  final String? detail;

  bool get isRefused =>
      code == 'caution_deposit_refused' || code == 'inspection_fee_refused';

  /// [detail] as the server wrote it; the same wording rules when an older server sent none.
  String stripDetail(String state) {
    final d = detail;
    if (d != null && d.isNotEmpty) {
      return d;
    }
    const tail = 'The fee check ran when you opened this listing.';
    if (isLaw) {
      return '$state law ${isRefused ? 'bans' : 'caps'} this fee. $tail';
    }
    return '$state is a platform rule, not state law${isRefused ? ', and it refuses this fee' : ''}. $tail';
  }
}

/// One parsed line of a quote: what it says, and whether it may stand ("ok", "over_cap", "refused").
class QuoteLine {
  const QuoteLine({
    required this.key,
    required this.label,
    required this.display,
    required this.status,
    this.amountMinor = 0,
    this.legalMinor = 0,
  });

  factory QuoteLine.fromJson(Map<String, dynamic> json) => QuoteLine(
    key: (json['key'] ?? '').toString(),
    label: (json['label'] ?? '').toString(),
    display: (json['display'] ?? '').toString(),
    status: (json['status'] ?? 'ok').toString(),
    amountMinor: (json['amount_minor'] as num?)?.toInt() ?? 0,
    legalMinor: (json['legal_minor'] as num?)?.toInt() ?? 0,
  );

  /// What the quote asks for, and what may stay of it (0 when refused), in integer kobo.
  final int amountMinor;
  final int legalMinor;

  bool get isRefused => status == 'refused';

  final String key;
  final String label;
  final String display;
  final String status;
}

/// A caution the server attaches to a check (`rent_period_assumed`, `rent_period_unsupported`, ...): its own words.
class QuoteWarning {
  const QuoteWarning({required this.code, required this.message});

  factory QuoteWarning.fromJson(Map<String, dynamic> json) => QuoteWarning(
    code: (json['code'] ?? '').toString(),
    message: (json['message'] ?? '').toString(),
  );

  final String code;
  final String message;
}

/// The audit result: a `clean` or `flagged` verdict and the exact blocked-fee total in kobo.
class QuoteAudit {
  const QuoteAudit({
    required this.id,
    required this.verdict,
    required this.violations,
    required this.blockedFeesMinor,
    this.lines = const [],
    this.legalTotalDisplay,
    this.savingsDisplay,
    this.savingsMinor,
    this.ruleLegalStatus,
    this.message,
    this.warnings = const [],
    this.rentPeriod,
    this.rentPeriodAnnualDisplay,
    this.stateSource,
    this.ruleName,
  });

  factory QuoteAudit.fromJson(Map<String, dynamic> json) => QuoteAudit(
    id: (json['id'] as num?)?.toInt() ?? 0,
    verdict: (json['verdict'] ?? '').toString(),
    violations: (json['violations'] as List? ?? const [])
        .cast<Map<dynamic, dynamic>>()
        .map((row) => QuoteViolation.fromJson(row.cast<String, dynamic>()))
        .toList(growable: false),
    blockedFeesMinor: (json['blocked_fees_minor'] as num?)?.toInt() ?? 0,
    lines: (json['lines'] as List? ?? const [])
        .cast<Map<dynamic, dynamic>>()
        .map((row) => QuoteLine.fromJson(row.cast<String, dynamic>()))
        .toList(growable: false),
    legalTotalDisplay: json['legal_total_display']?.toString(),
    savingsDisplay: json['savings_display']?.toString(),
    savingsMinor: (json['savings_minor'] as num?)?.toInt(),
    ruleLegalStatus: (json['rule'] as Map?)?['legal_status']?.toString(),
    message: json['message']?.toString(),
    warnings: (json['warnings'] as List? ?? const [])
        .whereType<Map<dynamic, dynamic>>()
        .map((row) => QuoteWarning.fromJson(row.cast<String, dynamic>()))
        .toList(growable: false),
    rentPeriod: (json['rent_period'] as Map?)?['period']?.toString(),
    rentPeriodAnnualDisplay: (json['rent_period'] as Map?)?['annual_display']
        ?.toString(),
    stateSource: json['state_source']?.toString(),
    ruleName: (json['rule'] as Map?)?['name']?.toString(),
  );

  /// Set when the verdict is `unclear`: the server's words for "we could not read this".
  final String? message;
  final List<QuoteWarning> warnings;

  /// `annual`, `monthly`, `quarterly`, `half_year`, `assumed_annual` or `unsupported`; null when no rent was read.
  final String? rentPeriod;
  final String? rentPeriodAnnualDisplay;

  /// `request`, `text` or `default`: where the state came from.
  final String? stateSource;

  /// The pack the check ran under ("Nigeria" for the default rule, "Lagos").
  final String? ruleName;

  final int id;
  final List<QuoteLine> lines;

  /// What the quote comes to once every refused fee is cut ("₦3,000,000"); null from an older server.
  final String? legalTotalDisplay;

  /// The "Saves you" figure (₦340,000): the server's sum of what each line asks minus what may stay.
  /// Null from an older server, which only sent the blocked-fee total.
  final String? savingsDisplay;
  final int? savingsMinor;

  /// True when there is something to save: the server's savings if it sends one, else the blocked-fee total.
  bool get hasSavings => (savingsMinor ?? blockedFeesMinor) > 0;

  /// The state pack's own status: "law" (Lagos) or "platform_rule" (Kaduna, Abuja).
  final String? ruleLegalStatus;
  final String verdict;
  final List<QuoteViolation> violations;
  final int blockedFeesMinor;

  bool get isClean => verdict == 'clean';

  /// Fewer than two money lines were read: say so, never show it as clean.
  bool get isUnclear => verdict == 'unclear';
}

/// A pasted external listing turned into a structured card (design §5).
class ImportedCard {
  const ImportedCard({
    required this.title,
    required this.sourceName,
    required this.sourceUrl,
    required this.verdict,
    required this.city,
    required this.neighborhood,
    required this.bedrooms,
    required this.rentDisplay,
    required this.agencyDisplay,
    required this.legalDisplay,
    required this.cautionDisplay,
  });

  factory ImportedCard.fromJson(Map<String, dynamic> json) => ImportedCard(
    title: (json['title'] ?? '').toString(),
    sourceName: (json['source_name'] ?? '').toString(),
    sourceUrl: json['source_url']?.toString(),
    verdict: (json['verdict'] ?? '').toString(),
    city: json['city']?.toString(),
    neighborhood: json['neighborhood']?.toString(),
    bedrooms: (json['bedrooms'] as num?)?.toInt(),
    rentDisplay: json['rent_display']?.toString(),
    agencyDisplay: json['agency_display']?.toString(),
    legalDisplay: json['legal_display']?.toString(),
    cautionDisplay: json['caution_display']?.toString(),
  );

  final String title;
  final String sourceName;
  final String? sourceUrl;
  final String verdict;
  final String? city;
  final String? neighborhood;
  final int? bedrooms;
  final String? rentDisplay;
  final String? agencyDisplay;
  final String? legalDisplay;
  final String? cautionDisplay;

  String get locationLine {
    final parts = <String>[];
    for (final part in [neighborhood, city]) {
      if (part != null && part.trim().isNotEmpty) {
        parts.add(part);
      }
    }

    return parts.join(', ');
  }
}

/// The one-tap WhatsApp invite payload: a `/l/{token}` onboarding link and its message (MG-R3.6).
class ImportedInvite {
  const ImportedInvite({
    required this.token,
    required this.url,
    required this.message,
    this.verified,
    this.location,
    this.flat,
  });

  factory ImportedInvite.fromJson(Map<String, dynamic> json) => ImportedInvite(
    token: (json['token'] ?? '').toString(),
    url: (json['url'] ?? '').toString(),
    message: (json['message'] ?? '').toString(),
    verified: json['verified'] is Map
        ? VerifiedBy.fromJson((json['verified'] as Map).cast<String, dynamic>())
        : null,
    location: (json['location'] as String?)?.trim().isNotEmpty == true
        ? (json['location'] as String).trim()
        : null,
    flat: (json['flat'] as String?)?.trim().isNotEmpty == true
        ? (json['flat'] as String).trim()
        : null,
  );

  /// The flat in a few words ("2-Bed Flat") for the picture tag.
  final String? flat;

  /// Where the flat is ("Barnawa GRA, Kaduna"), when the paste or the listing names a place.
  final String? location;

  /// Who verified the flat, when the member sharing the invite has a verified meter.
  final VerifiedBy? verified;
  final String token;
  final String url;
  final String message;
}

/// The whole import response: card + audit + invite (design §5).
class ImportResult {
  const ImportResult({
    required this.card,
    required this.audit,
    required this.invite,
  });

  factory ImportResult.fromJson(Map<String, dynamic> json) => ImportResult(
    card: ImportedCard.fromJson((json['card'] as Map).cast<String, dynamic>()),
    audit: QuoteAudit.fromJson(
      (json['quote_check'] as Map).cast<String, dynamic>(),
    ),
    invite: ImportedInvite.fromJson(
      (json['invite'] as Map).cast<String, dynamic>(),
    ),
  );

  final ImportedCard card;
  final QuoteAudit audit;
  final ImportedInvite invite;
}

/// Who stands behind a flat: the verified landlord's name, the meter with all but four digits hidden, and how many
/// tenants already hold a letting on it (screen 08).
class VerifiedBy {
  const VerifiedBy({
    required this.landlordName,
    required this.meterMasked,
    required this.otherTenants,
    this.role,
  });

  factory VerifiedBy.fromJson(Map<String, dynamic> json) => VerifiedBy(
    role: json['role']?.toString(),
    landlordName: (json['landlord_name'] ?? '').toString(),
    meterMasked: (json['meter_masked'] ?? '').toString(),
    otherTenants: (json['other_tenants'] as num?)?.toInt() ?? 0,
  );

  final String landlordName;
  final String meterMasked;
  final int otherTenants;

  /// What the verified member is on this listing: `landlord`, `agent` or `caretaker`. Null when the server does not
  /// say; the app then claims no role. shortcut: the server sends no `role` yet, so today every listing reads neutral.
  final String? role;

  bool get isLandlord => role == 'landlord';
  bool get isAgentSide => role == 'agent' || role == 'caretaker';

  /// "Meter •••••••4455 verified · 0 other tenants".
  String get detail =>
      'Meter $meterMasked verified · $otherTenants other tenant${otherTenants == 1 ? '' : 's'}';
}
