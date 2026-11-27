/// The member's own account view (Screen 23) from `GET /api/v1/me` — never a password or token.
class MemberProfile {
  const MemberProfile({
    required this.id,
    required this.name,
    required this.phone,
    required this.phoneVerified,
    required this.kind,
    required this.workspaceId,
  });

  final int id;
  final String name;
  final String phone;
  final bool phoneVerified;
  final String kind;
  final int workspaceId;

  factory MemberProfile.fromJson(Map<String, dynamic> json) => MemberProfile(
        id: json['id'] is int ? json['id'] as int : int.tryParse('${json['id']}') ?? 0,
        name: (json['name'] ?? '').toString(),
        phone: (json['phone'] ?? '').toString(),
        phoneVerified: json['phone_verified'] == true,
        kind: (json['kind'] ?? 'member').toString(),
        workspaceId: json['workspace_id'] is int ? json['workspace_id'] as int : 0,
      );

  String get verifiedLabel => phoneVerified ? 'Verified' : 'Not verified yet';
}