/// What the server says about a letting's dispute (`data.dispute` on `GET /lettings/{ref}`): the
/// reasons the tenant ticked, how much evidence is attached, and, for the human resolver only, the
/// neutral three-bullet timeline (MG-R9.3d). The server composes the bullets; the app never does.
class DisputeDetail {
  const DisputeDetail({
    required this.reasons,
    required this.evidenceCount,
    required this.summary,
    this.remainingMinor,
    this.remainingDisplay,
    this.arrivalUnconfirmed = false,
    this.arrivalEvidenceKind,
  });

  static const Map<String, String> reasonLabels = {
    'another_tenant_inside': 'Another tenant is inside',
    'keys_do_not_open': 'Keys do not open the flat',
    'flat_does_not_match_photos': 'Flat does not match photos',
  };

  /// Reason keys in the order the tenant's screen lists them.
  static List<String> get reasonKeys => reasonLabels.keys.toList();

  final List<String> reasons;
  final int evidenceCount;

  /// Empty for anyone who is not the resolver.
  final List<String> summary;

  /// What the hold has left to allocate (resolver only); not the letting's total, which includes
  /// the agent's fee. Null when the server does not say.
  final int? remainingMinor;
  final String? remainingDisplay;

  /// Resolver only: the dispute opened before the tenant said the keys were handed over.
  final bool arrivalUnconfirmed;

  /// Resolver only: `photo` or `video` when the person who handed over the keys attached one.
  final String? arrivalEvidenceKind;

  List<String> get reasonLabelList => [
    for (final r in reasons) reasonLabels[r] ?? r,
  ];

  factory DisputeDetail.fromJson(Map<String, dynamic>? json) {
    List<String> strings(Object? v) =>
        v is List ? v.whereType<String>().toList() : const [];
    final evidence = json?['evidence'];
    return DisputeDetail(
      reasons: strings(json?['reasons']),
      evidenceCount: evidence is List ? evidence.length : 0,
      summary: strings(json?['summary']),
      remainingMinor: json?['remaining_minor'] is int
          ? json!['remaining_minor'] as int
          : null,
      remainingDisplay: json?['remaining_display'] as String?,
      arrivalUnconfirmed: json?['arrival_unconfirmed'] == true,
      arrivalEvidenceKind: json?['arrival_evidence_kind'] as String?,
    );
  }
}
