import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';

/// One of the landlord's linked letting agents (R23.9). No phone number: the app never shows it.
class LinkedAgent {
  const LinkedAgent({
    required this.id,
    required this.name,
    required this.isDefault,
    this.kind = 'agent',
  });

  final int id;
  final String name;
  final bool isDefault;

  /// `agent` or `caretaker`; `GET /agents` sends no kind yet, so every link reads agent until it does.
  final String kind;

  factory LinkedAgent.fromJson(Map<String, dynamic> json) => LinkedAgent(
    id: (json['id'] as num?)?.toInt() ?? 0,
    name: (json['name'] ?? '').toString(),
    isDefault: json['is_default'] == true,
    kind: json['kind'] == 'caretaker' ? 'caretaker' : 'agent',
  );
}

/// An invite a landlord sent to this member's phone, waiting for them to accept.
class AgentInvite {
  const AgentInvite({
    required this.id,
    required this.fromName,
    this.landlordName,
    this.kind = 'agent',
  });

  final int id;
  final String fromName;

  /// The landlord who sent it and what they ask for (`agent` or `caretaker`); an older server sends neither.
  final String? landlordName;
  final String kind;

  factory AgentInvite.fromJson(Map<String, dynamic> json) => AgentInvite(
    id: (json['id'] as num?)?.toInt() ?? 0,
    fromName: (json['from_name'] ?? '').toString(),
    landlordName: json['landlord_name']?.toString(),
    kind: json['kind'] == 'caretaker' ? 'caretaker' : 'agent',
  );
}

/// Landlord to agent links through `/api/v1/agents*` only (repository pattern; screens never call Dio).
class AgentsRepository {
  AgentsRepository(this._dio);

  final Dio _dio;

  /// `GET /api/v1/agents` — the landlord's linked agents; the first one accepted is the default.
  Future<List<LinkedAgent>> agents() => _guard(() async {
    final res = await _dio.get<Map<String, dynamic>>('/agents');
    return _list(res).map(LinkedAgent.fromJson).toList();
  });

  /// `GET /api/v1/agents/invites` — invites sent to this member's own phone.
  Future<List<AgentInvite>> invites() => _guard(() async {
    final res = await _dio.get<Map<String, dynamic>>('/agents/invites');
    return _list(res).map(AgentInvite.fromJson).toList();
  });

  /// `POST /api/v1/agents/invite` — the landlord invites their agent or caretaker (`kind`) by phone.
  Future<void> invite(String phone, {String kind = 'agent'}) =>
      _guard(() async {
        await _dio.post<Map<String, dynamic>>(
          '/agents/invite',
          data: {'phone': phone, 'kind': kind},
        );
      });

  /// `POST /api/v1/agents/invites/{id}/accept` — the agent accepts a landlord's invite.
  Future<void> accept(int inviteId) => _guard(() async {
    await _dio.post<Map<String, dynamic>>('/agents/invites/$inviteId/accept');
  });

  List<Map<String, dynamic>> _list(Response<Map<String, dynamic>> res) {
    final data = res.data?['data'];
    if (data is List) {
      return data
          .whereType<Map>()
          .map((e) => e.cast<String, dynamic>())
          .toList();
    }
    return const [];
  }

  Future<T> _guard<T>(Future<T> Function() body) async {
    try {
      return await body();
    } on ApiFailure {
      rethrow;
    } on DioException catch (e) {
      final failure = e.error;
      throw failure is ApiFailure
          ? failure
          : const ApiFailure(
              code: 'NETWORK_ERROR',
              message:
                  'Could not reach MaiGida. Check your connection and try again.',
            );
    }
  }
}
