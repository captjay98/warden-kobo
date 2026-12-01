import 'package:maigida_mobile/core/format/bank_label.dart';
import 'package:maigida_mobile/core/format/day_first.dart';

/// The running dispatch or pickup window (`window` on `GET /lettings/{ref}`), or absent when none runs.
class LettingWindow {
  const LettingWindow({
    required this.kind,
    required this.endsAt,
    required this.canExtend,
    required this.extended,
    this.labelEn,
  });

  factory LettingWindow.fromJson(Map<String, dynamic> json) => LettingWindow(
    kind: (json['kind'] ?? '').toString(),
    endsAt: DateTime.tryParse((json['ends_at'] ?? '').toString()),
    canExtend: json['can_extend'] == true,
    extended: json['extended'] == true,
    labelEn: json['label_en']?.toString(),
  );

  /// `dispatch` (the landlord has until then to mark the flat ready) or `pickup` (the tenant tests the keys).
  final String kind;
  final DateTime? endsAt;

  /// True only for the tenant, once, while a pickup window runs.
  final bool canExtend;
  final bool extended;

  /// The end in one sentence, in the server's words (`label_en`); null from an older server.
  final String? labelEn;

  bool get isPickup => kind == 'pickup';
}

/// The photo or video the person who handed over the keys attached (`arrival.evidence`). [url] is signed and
/// short-lived; the stored key is never sent. No location comes with it.
class ArrivalEvidence {
  const ArrivalEvidence({
    required this.kind,
    required this.url,
    this.purpose,
    this.at,
  });

  factory ArrivalEvidence.fromJson(Map<String, dynamic> json) =>
      ArrivalEvidence(
        kind: (json['kind'] ?? '').toString(),
        purpose: json['purpose']?.toString(),
        url: (json['url'] ?? '').toString(),
        at: DateTime.tryParse((json['at'] ?? '').toString()),
      );

  /// `photo` or `video`.
  final String kind;
  final String? purpose;
  final String url;
  final DateTime? at;

  bool get isPhoto => kind == 'photo';
}

/// The terms of one letting the Lock / Deed / Keys-ready screens render (MG-R6, MG-R7, MG-R11).
///
/// Every figure is the server's own: `/api/v1` sends integer kobo **and** a ready Naira display
/// string for each amount, so the client lays the figures out and never does kobo arithmetic
/// (design §10, MG-R11.4). Plain user copy only — no ledger words leave the server.
class LettingView {
  const LettingView({
    required this.ref,
    required this.state,
    required this.dealState,
    required this.rentMinor,
    required this.agencyFeeMinor,
    required this.legalFeeMinor,
    required this.cautionMinor,
    required this.totalHoldMinor,
    required this.rentDisplay,
    required this.agencyFeeDisplay,
    required this.legalFeeDisplay,
    required this.cautionDisplay,
    required this.totalHoldDisplay,
    this.tenancyStartDate,
    this.tenancyEndDate,
    this.tenantUserId,
    this.landlordUserId,
    this.agentUserId,
    this.tenantName,
    this.landlordName,
    this.listingTitle,
    this.listingNeighborhood,
    this.listingCity,
    this.receiptReady = false,
    this.codesRevealedAt,
    this.landlordPayout,
    this.landlordVerified = false,
    this.window,
    this.unitLabel,
    this.nextAction,
    this.isOpen = true,
    this.holdsMoney,
    this.myRole,
    this.arrivalConfirmedByTenant,
    this.arrivalEvidence,
    this.holdMonthsEstimate,
  });

  final String ref;
  final String state;
  final String dealState;

  final int rentMinor;
  final int agencyFeeMinor;
  final int legalFeeMinor;
  final int cautionMinor;
  final int totalHoldMinor;

  final String rentDisplay;
  final String agencyFeeDisplay;
  final String legalFeeDisplay;
  final String cautionDisplay;
  final String totalHoldDisplay;

  final String? tenancyStartDate;
  final String? tenancyEndDate;
  final int? tenantUserId;
  final int? landlordUserId;
  final int? agentUserId;

  /// Display names of the two principals (`tenant_name`, `landlord_name`); null on an older server.
  final String? tenantName;
  final String? landlordName;

  /// Best-effort property identity from `GET /api/v1/listings/{id}` (public browse).
  final String? listingTitle;
  final String? listingNeighborhood;
  final String? listingCity;

  /// `receipt_ready` — true once the stamped PDF receipt exists for a terminal letting.
  final bool receiptReady;

  /// `codes_revealed_at`: when the tenant first opened the codes; null until then. Opening them again replaces the pair.
  final DateTime? codesRevealedAt;

  /// "Access Bank ••••8821": the landlord's locked payout account, last four digits only. Sent to the letting's
  /// own parties once the landlord has signed; null before that.
  final String? landlordPayout;

  /// True once the landlord has signed the deed and the payout account is locked.
  final bool landlordVerified;

  /// The running dispatch or pickup window; null when none runs.
  final LettingWindow? window;

  /// The flat's unit ("Flat B") and the one label for what the viewer does next, both in the server's words.
  final String? unitLabel;
  final String? nextAction;

  /// `is_open`: false once the letting is finished, cancelled, expired or refund-due. True when the server sends none.
  /// Counts on My lettings use this; `isTerminal` is unchanged (the receipt screen uses it).
  final bool isOpen;

  /// `holds_money`: true while paid-in money sits in the hold. Null from a server that does not send it (the total then falls back to [isOpen]).
  final bool? holdsMoney;

  /// `my_role`: tenant, landlord, agent, caretaker or resolver; null from an older server.
  final String? myRole;

  /// `arrival_confirmed_by_tenant`: when the tenant said the keys were handed over; null until then.
  final DateTime? arrivalConfirmedByTenant;

  /// `arrival.evidence`: the photo or video attached when the keys were marked here; null when none.
  final ArrivalEvidence? arrivalEvidence;

  /// `hold_months_estimate`: about how many months the rent will be held. An estimate only, never a gate.
  final int? holdMonthsEstimate;

  factory LettingView.fromJson(
    Map<String, dynamic> json, {
    Map<String, dynamic>? listing,
  }) {
    int asInt(Object? value) =>
        value is int ? value : int.tryParse('$value') ?? 0;
    int? asIntOrNull(Object? value) =>
        value is int ? value : int.tryParse('$value');
    String asString(Object? value, String fallback) =>
        value is String && value.isNotEmpty ? value : fallback;

    return LettingView(
      ref: asString(json['ref'], ''),
      state: asString(json['state'], 'draft'),
      dealState: asString(json['deal_state'], 'draft'),
      rentMinor: asInt(json['rent_minor']),
      agencyFeeMinor: asInt(json['agency_fee_minor']),
      legalFeeMinor: asInt(json['legal_fee_minor']),
      cautionMinor: asInt(json['caution_minor']),
      totalHoldMinor: asInt(json['total_hold_minor']),
      rentDisplay: asString(json['rent_display'], '₦0'),
      agencyFeeDisplay: asString(json['agency_fee_display'], '₦0'),
      legalFeeDisplay: asString(json['legal_fee_display'], '₦0'),
      cautionDisplay: asString(json['caution_display'], '₦0'),
      totalHoldDisplay: asString(json['total_hold_display'], '₦0'),
      tenancyStartDate: json['tenancy_start_date'] as String?,
      tenancyEndDate: json['tenancy_end_date'] as String?,
      tenantUserId: asIntOrNull(json['tenant_user_id']),
      landlordUserId: asIntOrNull(json['landlord_user_id']),
      agentUserId: asIntOrNull(json['agent_user_id']),
      tenantName: json['tenant_name'] as String?,
      landlordName: json['landlord_name'] as String?,
      listingTitle: listing?['title'] as String?,
      listingNeighborhood: listing?['neighborhood'] as String?,
      listingCity: listing?['city'] as String?,
      receiptReady: json['receipt_ready'] == true,
      codesRevealedAt: DateTime.tryParse(
        json['codes_revealed_at']?.toString() ?? '',
      )?.toLocal(),
      landlordPayout: json['landlord_payout'] as String?,
      landlordVerified: json['landlord_verified'] == true,
      unitLabel: json['unit_label'] as String?,
      nextAction: json['next_action'] as String?,
      isOpen: json['is_open'] as bool? ?? true,
      holdsMoney: json['holds_money'] as bool?,
      myRole: json['my_role'] as String?,
      arrivalConfirmedByTenant: DateTime.tryParse(
        (json['arrival_confirmed_by_tenant'] ?? json['tenant_keys_received_at'] ?? '')
            .toString(),
      )?.toLocal(),
      arrivalEvidence: _arrivalEvidenceOf(json['arrival']),
      holdMonthsEstimate: asIntOrNull(json['hold_months_estimate']),
      window: json['window'] is Map<String, dynamic>
          ? LettingWindow.fromJson(json['window'] as Map<String, dynamic>)
          : null,
    );
  }

  static ArrivalEvidence? _arrivalEvidenceOf(Object? arrival) {
    final evidence = arrival is Map ? arrival['evidence'] : null;
    return evidence is Map<String, dynamic>
        ? ArrivalEvidence.fromJson(evidence)
        : null;
  }

  /// The payout line as the mock sets it, "Access Bank · ••••8821"; null before the landlord has locked.
  String? get landlordPayoutLine {
    final raw = landlordPayout;
    if (raw == null || raw.isEmpty) {
      return null;
    }
    final i = raw.indexOf(' ••••');
    if (i < 0) {
      return raw;
    }
    final (name, last4) = bankLabelParts(raw);
    return '$name · ••••$last4';
  }

  /// "2-bed flat · Barnawa GRA" when the listing resolved, otherwise the letting's own ref.
  String get propertyLabel {
    final title = listingTitle ?? '';
    final area = listingNeighborhood ?? '';
    final parts = <String>[
      if (title.isNotEmpty) title,
      // A title like "2-bed flat, Barnawa GRA" already names the area; the mock prints it once.
      if (area.isNotEmpty && !title.toLowerCase().contains(area.toLowerCase()))
        area,
      if (listingNeighborhood == null &&
          listingCity != null &&
          listingCity!.isNotEmpty)
        listingCity!,
    ];
    return parts.isEmpty
        ? 'Letting ${ref.isEmpty ? '' : ref}'.trim()
        : parts.join(' · ');
  }

  /// The flat as the listing titles it ("2-Bed, Barnawa GRA"), else the place, else the ref.
  String get flatTitle => listingTitle != null && listingTitle!.isNotEmpty
      ? listingTitle!
      : propertyLabel;

  String get placeLabel {
    if (listingNeighborhood != null && listingNeighborhood!.isNotEmpty) {
      return listingNeighborhood!;
    }
    if (listingCity != null && listingCity!.isNotEmpty) {
      return listingCity!;
    }
    return ref;
  }

  /// Plain words for the state word the API returns (MG-R11.4 — never ledger jargon).
  String get dealStateLabel => switch (dealState) {
    'draft' => 'Waiting for the landlord',
    'funded' => 'Rent held safely',
    'dispatched' => 'Flat & keys marked ready',
    'arrived' => 'Keys ready to test',
    'completed_released' => 'Completed',
    'completed_rejected_refunded' => 'Refunded',
    'disputed_pending_resolution' => 'In review',
    _ => 'In progress',
  };

  bool get isFunded => dealState == 'funded';
  bool get isDispatched => dealState == 'dispatched';
  bool get isArrived => dealState == 'arrived';
  bool get isTerminal =>
      dealState.startsWith('completed') || dealState == 'resolved';

  /// "2027-01-01 – 2027-12-31" for the letting's term, or a plain fallback.
  String get tenancyLabel {
    final parts = [
      tenancyStartDate,
      tenancyEndDate,
    ].whereType<String>().where((d) => d.isNotEmpty).toList();
    return parts.isEmpty
        ? 'On this letting'
        : parts.map((d) => dayFirstIso(d) ?? d).join(' – ');
  }

  /// The landlord's slice of the hold vs the agent's, for the split bar (bar only, not money math).
  double get landlordShare {
    final denom = rentMinor + agencyFeeMinor;
    if (denom <= 0) {
      return 1;
    }
    return rentMinor / denom;
  }

  double get agentShare => 1 - landlordShare;

  /// "10%" — the agency fee as a whole-percent of the rent, for the chip on the lock screen.
  String get agencyFeePercentLabel {
    if (rentMinor <= 0) {
      return '';
    }
    final pct = (agencyFeeMinor * 100 / rentMinor).round();
    return 'Agent $pct%';
  }

  /// The member's role on this letting ("Tenant", "Landlord", "Agent"), or '' when unknown.
  String roleFor(int userId) {
    if (tenantUserId == userId) {
      return 'Tenant';
    }
    if (landlordUserId == userId) {
      return 'Landlord';
    }
    if (agentUserId == userId) {
      return 'Agent';
    }
    return '';
  }
}
