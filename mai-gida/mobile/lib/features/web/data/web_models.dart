import 'package:maigida_mobile/features/lock/data/letting_view.dart';

/// One card of `GET /api/v1/today`. Nothing here pays, locks or releases; a card only opens a screen.
class TodayItem {
  const TodayItem({
    required this.lettingRef,
    required this.title,
    required this.kind,
    required this.label,
    this.dueAt,
    this.amountDisplay,
  });

  factory TodayItem.fromJson(Map<String, dynamic> json) => TodayItem(
    lettingRef: json['letting_ref']?.toString(),
    title: (json['title'] ?? '').toString(),
    kind: (json['kind'] ?? '').toString(),
    label: (json['label'] ?? '').toString(),
    dueAt: DateTime.tryParse((json['due_at'] ?? '').toString()),
    amountDisplay: json['amount_display']?.toString(),
  );

  /// Null for an invite card (it opens the invite list, not a letting).
  final String? lettingRef;
  final String title;
  final String kind;
  final String label;
  final DateTime? dueAt;
  final String? amountDisplay;

  /// Who the card is for, in the mock's small caps line.
  String get roleLabel => switch (kind) {
    'resolve_dispute' => 'Resolver',
    'pay_rest' || 'test_keys' || 'extend_window' => 'Tenant',
    'lock_bank' => 'Landlord',
    'mark_keys_ready' => 'Landlord or agent',
    'enter_code' => 'Agent',
    'accept_invite' => 'Invite',
    _ => '',
  };

  /// The screen that does this step. Existing screens only; the route is the same one the phone uses.
  String get route {
    final ref = lettingRef;
    if (ref == null) {
      return '/holds';
    }
    return switch (kind) {
      'lock_bank' => '/lettings/$ref/lock',
      'pay_rest' => '/lettings/$ref/checkout',
      'mark_keys_ready' => '/lettings/$ref/keys-ready',
      'test_keys' || 'extend_window' => '/lettings/$ref/codes',
      'enter_code' => '/lettings/$ref/keypad',
      'resolve_dispute' => '/lettings/$ref/resolve',
      _ => '/lettings/$ref',
    };
  }
}

class TodayBoard {
  const TodayBoard({required this.items});

  factory TodayBoard.fromJson(Map<String, dynamic> json) {
    final raw = json['items'];
    return TodayBoard(
      items: raw is List
          ? raw
                .whereType<Map<String, dynamic>>()
                .map(TodayItem.fromJson)
                .toList()
          : const [],
    );
  }

  final List<TodayItem> items;
}

/// A letting row of the workspace list: the shared [LettingView] plus the two new fields.
class BoardRow {
  const BoardRow({required this.view, this.estate, this.myRole});

  final LettingView view;
  final String? estate;
  final String? myRole;

  /// The list's two-line title: unit and estate; the ref when the server sent neither.
  String get title {
    final parts = [
      if ((view.unitLabel ?? '').isNotEmpty) view.unitLabel!,
      if ((estate ?? '').isNotEmpty) estate!,
    ];
    return parts.isEmpty ? view.ref : parts.join(', ');
  }
}

class LettingsBoard {
  const LettingsBoard({
    required this.rows,
    required this.counts,
    required this.estates,
  });

  factory LettingsBoard.fromJson(Map<String, dynamic> json) {
    final raw = json['lettings'];
    final counts = json['counts'];
    final estates = json['estates'];
    return LettingsBoard(
      rows: raw is List
          ? raw
                .whereType<Map<String, dynamic>>()
                .map(
                  (j) => BoardRow(
                    view: LettingView.fromJson(j),
                    estate: j['estate']?.toString(),
                    myRole: j['my_role']?.toString(),
                  ),
                )
                .toList()
          : const [],
      counts: counts is Map
          ? {
              for (final e in counts.entries)
                e.key.toString(): (e.value as num?)?.toInt() ?? 0,
            }
          : const {},
      estates: estates is List
          ? [
              for (final e in estates.whereType<Map>())
                if (e['estate'] != null) e['estate'].toString(),
            ]
          : const [],
    );
  }

  final List<BoardRow> rows;
  final Map<String, int> counts;
  final List<String> estates;
}

class TimelineEvent {
  const TimelineEvent({
    required this.at,
    required this.actorName,
    required this.actorRole,
    required this.label,
    this.eventKey = '',
  });

  factory TimelineEvent.fromJson(Map<String, dynamic> j) => TimelineEvent(
    eventKey: (j['event_key'] ?? '').toString(),
    at: DateTime.tryParse((j['at'] ?? '').toString()),
    actorName: (j['actor_name'] ?? '').toString(),
    actorRole: (j['actor_role'] ?? '').toString(),
    label: (j['label'] ?? '').toString(),
  );

  final DateTime? at;
  final String actorName;
  final String actorRole;
  final String label;

  /// `event_key`: `window_auto_extended`, `keys_received`, `arrival_evidence` and the older keys.
  final String eventKey;

  /// The server's label; when it sends none, the plain words for the three fix 10 rows.
  String get displayLabel {
    if (label.isNotEmpty) {
      return label;
    }
    return switch (eventKey) {
      'window_auto_extended' =>
        'No response from the tenant: the window was extended once',
      'keys_received' => 'Tenant confirmed the keys were handed over',
      'arrival_evidence' => 'Keys confirmed with a photo or video',
      _ => '',
    };
  }
}

class PartPayment {
  const PartPayment({
    required this.at,
    required this.amountMinor,
    required this.amountDisplay,
    required this.matched,
    this.sourceBankLast4,
  });

  factory PartPayment.fromJson(Map<String, dynamic> j) => PartPayment(
    at: DateTime.tryParse((j['at'] ?? '').toString()),
    amountMinor: (j['amount_minor'] as num?)?.toInt() ?? 0,
    amountDisplay: (j['amount_display'] ?? '').toString(),
    matched: j['matched'] == true,
    sourceBankLast4: j['source_bank_last4']?.toString(),
  );

  final DateTime? at;
  final int amountMinor;
  final String amountDisplay;
  final bool matched;
  final String? sourceBankLast4;
}

class EvidenceItem {
  const EvidenceItem({required this.kind, required this.label});

  factory EvidenceItem.fromJson(Map<String, dynamic> j) => EvidenceItem(
    kind: (j['kind'] ?? '').toString(),
    label: (j['label'] ?? '').toString(),
  );

  final String kind;
  final String label;
}

/// `GET /lettings/{ref}`: the letting plus what only the single read carries.
class LettingDetail {
  const LettingDetail({
    required this.view,
    required this.timeline,
    required this.partPayments,
    required this.evidence,
    this.myRole,
    this.estate,
    this.title,
  });

  factory LettingDetail.fromJson(Map<String, dynamic> json, {String? title}) {
    List<T> list<T>(String key, T Function(Map<String, dynamic>) f) {
      final raw = json[key];
      return raw is List
          ? raw.whereType<Map<String, dynamic>>().map(f).toList()
          : <T>[];
    }

    return LettingDetail(
      view: LettingView.fromJson(json),
      timeline: list('timeline', TimelineEvent.fromJson),
      partPayments: list('part_payments', PartPayment.fromJson),
      evidence: list('evidence', EvidenceItem.fromJson),
      myRole: json['my_role']?.toString(),
      estate: json['estate']?.toString(),
      title: title,
    );
  }

  /// The flat's listing title when the listing resolved.
  final String? title;
  final LettingView view;
  final List<TimelineEvent> timeline;
  final List<PartPayment> partPayments;
  final List<EvidenceItem> evidence;
  final String? myRole;
  final String? estate;
}

/// The workspace list's filters. `status` is one of `all`, `needs_me`, `held`, `disputed`, `done`.
class BoardFilter {
  const BoardFilter({this.status = 'all', this.role, this.estate, this.q = ''});

  final String status;
  final String? role;
  final String? estate;
  final String q;

  BoardFilter copyWith({
    String? status,
    String? Function()? role,
    String? Function()? estate,
    String? q,
  }) => BoardFilter(
    status: status ?? this.status,
    role: role != null ? role() : this.role,
    estate: estate != null ? estate() : this.estate,
    q: q ?? this.q,
  );

  Map<String, String> toQuery() => {
    if (status != 'all') 'status': status,
    if (role != null) 'role': role!,
    if (estate != null) 'estate': estate!,
    if (q.trim().isNotEmpty) 'q': q.trim(),
  };

  @override
  bool operator ==(Object other) =>
      other is BoardFilter &&
      other.status == status &&
      other.role == role &&
      other.estate == estate &&
      other.q == q;

  @override
  int get hashCode => Object.hash(status, role, estate, q);
}
