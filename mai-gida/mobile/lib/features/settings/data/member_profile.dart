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
  );

  static bool _flag(Object? settings, String key) =>
      settings is Map && settings[key] is bool ? settings[key] as bool : true;

  /// "gtbank ••••6789" from the server becomes "GTBank ••••6789" (names for the sandbox bank keys).
  String? get payoutDisplay {
    final label = payoutLabel;
    if (label == null) {
      return null;
    }
    const names = {
      'access': 'Access Bank',
      'gtbank': 'GTBank',
      'zenith': 'Zenith Bank',
      'kuda': 'Kuda',
      'uba': 'UBA',
      'firstbank': 'First Bank',
    };
    final i = label.indexOf(' ');
    final key = i < 0 ? label : label.substring(0, i);
    return '${names[key.toLowerCase()] ?? key}${i < 0 ? '' : label.substring(i)}';
  }

  String get verifiedLabel => phoneVerified ? 'Verified' : 'Not verified yet';
}
