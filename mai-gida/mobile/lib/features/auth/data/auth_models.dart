/// The member's own account view over `/api/v1` (design §8: `UserResource`).
///
/// Never carries a password, token or OTP — those exist only in the response that issues them.
class AuthUser {
  const AuthUser({
    required this.id,
    required this.name,
    required this.phone,
    required this.phoneVerified,
    required this.kind,
    required this.workspaceId,
  });

  factory AuthUser.fromJson(Map<String, dynamic> json) => AuthUser(
        id: (json['id'] as num).toInt(),
        name: (json['name'] ?? '').toString(),
        phone: (json['phone'] ?? '').toString(),
        phoneVerified: json['phone_verified'] == true,
        kind: (json['kind'] ?? 'member').toString(),
        workspaceId: (json['workspace_id'] as num?)?.toInt() ?? 0,
      );

  final int id;
  final String name;
  final String phone;
  final bool phoneVerified;
  final String kind;
  final int workspaceId;
}

/// A signed-in session: the one response that carries the Sanctum Bearer token (R20.8).
class AuthSession {
  const AuthSession({required this.token, required this.user});

  factory AuthSession.fromJson(Map<String, dynamic> json) => AuthSession(
        token: (json['token'] ?? '').toString(),
        user: AuthUser.fromJson((json['user'] as Map).cast<String, dynamic>()),
      );

  final String token;
  final AuthUser user;
}