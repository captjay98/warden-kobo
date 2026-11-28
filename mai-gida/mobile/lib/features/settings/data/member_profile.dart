import 'package:maigida_mobile/core/format/bank_label.dart';

/// One of the member's own accepted carrier links (`carrier_links` on `GET /me`): which landlord, and `agent` or
/// `caretaker`. The server sends no id or phone, so a landlord is matched by name.
class CarrierLink {
  const CarrierLink({required this.landlordName, required this.kind});

  factory CarrierLink.fromJson(Map<String, dynamic> json) => CarrierLink(
    landlordName: (json['landlord_name'] ?? '').toString(),
    kind: (json['kind'] ?? 'agent').toString(),
  );

  final String landlordName;
  final String kind;

  bool get isCaretaker => kind == 'caretaker';
}

extension CarrierLinks on List<CarrierLink> {
  /// True when the links hold both kinds, so the landlord must be known before the fee rule can be told.
  bool get isMixed => any((l) => l.isCaretaker) && any((l) => !l.isCaretaker);

  /// Whether this member is a caretaker (no fee) for [landlordName]. An empty list or no match reads agent, the
  /// server's own default. shortcut: with no name known, a member whose links are all caretaker links reads
  /// caretaker (an agent link elsewhere cannot apply); the server enforces the rule either way.
  bool isCaretakerFor(String? landlordName) {
    if (isEmpty) {
      return false;
    }
    for (final link in this) {
      if (landlordName != null && link.landlordName == landlordName) {
        return link.isCaretaker;
      }
    }

    return !isMixed && first.isCaretaker;
  }
}

/// The member's own account view (Screen 23) from `GET /api/v1/me` — never a password or token.
class MemberProfile {
  const MemberProfile({
    required this.id,
    required this.name,
    required this.phone,
    required this.phoneVerified,
    required this.kind,
    required this.workspaceId,
    this.payoutLabel,
    this.meterLabel,
    this.renewalReminder = true,
    this.haptics = true,
    this.carrierLinks = const [],
  });

  final int id;
  final String name;
  final String phone;
  final bool phoneVerified;
  final String kind;
  final int workspaceId;

  /// Masked payout account ("Access Bank ••••8821") and verified meter ("KAEDCO 4501-8829-310"), or null.
  final String? payoutLabel;
  final String? meterLabel;

  /// `settings` on `GET /me`: the member's saved switches (both default on for a member who never saved).
  final bool renewalReminder;
  final bool haptics;

  /// The member's own accepted links as agent or caretaker; empty when none (or an older server).
  final List<CarrierLink> carrierLinks;

  factory MemberProfile.fromJson(Map<String, dynamic> json) => MemberProfile(
    id: json['id'] is int
        ? json['id'] as int
        : int.tryParse('${json['id']}') ?? 0,
    name: (json['name'] ?? '').toString(),
    phone: (json['phone'] ?? '').toString(),
    phoneVerified: json['phone_verified'] == true,
    kind: (json['kind'] ?? 'member').toString(),
    workspaceId: json['workspace_id'] is int ? json['workspace_id'] as int : 0,
    payoutLabel: json['payout_label'] as String?,
    meterLabel: json['meter_label'] as String?,
    renewalReminder: _flag(json['settings'], 'renewal_reminder'),
    haptics: _flag(json['settings'], 'haptics'),
    carrierLinks: [
      for (final l in json['carrier_links'] as List? ?? const [])
        if (l is Map) CarrierLink.fromJson(l.cast<String, dynamic>()),
    ],
  );

  static bool _flag(Object? settings, String key) =>
      settings is Map && settings[key] is bool ? settings[key] as bool : true;

  /// "gtbank ••••6789" from the server becomes "GTBank ••••6789" (names for the sandbox bank keys).
  String? get payoutDisplay {
    final label = payoutLabel;
    return label == null ? null : bankLabel(label);
  }

  String get verifiedLabel => phoneVerified ? 'Verified' : 'Not verified yet';
}
