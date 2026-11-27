/// Quote-check and link-importer models over `/api/v1/quotes/check` and `/api/v1/listings/import`
/// (design §8, §9; MG-R2/R3.5/R8). Deterministic server output only — the app never computes fees.
library;

/// One refused fee from a State Rule Pack audit (`quote_checks.violations_json`).
class QuoteViolation {
  const QuoteViolation({required this.code, required this.message});

  factory QuoteViolation.fromJson(Map<String, dynamic> json) => QuoteViolation(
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
  });

  factory QuoteAudit.fromJson(Map<String, dynamic> json) => QuoteAudit(
        id: (json['id'] as num?)?.toInt() ?? 0,
        verdict: (json['verdict'] ?? '').toString(),
        violations: (json['violations'] as List? ?? const [])
            .cast<Map<dynamic, dynamic>>()
            .map((row) => QuoteViolation.fromJson(row.cast<String, dynamic>()))
            .toList(growable: false),
        blockedFeesMinor: (json['blocked_fees_minor'] as num?)?.toInt() ?? 0,
      );

  final int id;
  final String verdict;
  final List<QuoteViolation> violations;
  final int blockedFeesMinor;

  bool get isClean => verdict == 'clean';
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
  const ImportedInvite({required this.token, required this.url, required this.message});

  factory ImportedInvite.fromJson(Map<String, dynamic> json) => ImportedInvite(
        token: (json['token'] ?? '').toString(),
        url: (json['url'] ?? '').toString(),
        message: (json['message'] ?? '').toString(),
      );

  final String token;
  final String url;
  final String message;
}

/// The whole import response: card + audit + invite (design §5).
class ImportResult {
  const ImportResult({required this.card, required this.audit, required this.invite});

  factory ImportResult.fromJson(Map<String, dynamic> json) => ImportResult(
        card: ImportedCard.fromJson((json['card'] as Map).cast<String, dynamic>()),
        audit: QuoteAudit.fromJson((json['quote_check'] as Map).cast<String, dynamic>()),
        invite: ImportedInvite.fromJson((json['invite'] as Map).cast<String, dynamic>()),
      );

  final ImportedCard card;
  final QuoteAudit audit;
  final ImportedInvite invite;
}