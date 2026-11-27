import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';

import '../data/agents_repository.dart';

final agentsRepositoryProvider = Provider<AgentsRepository>(
  (ref) => AgentsRepository(ref.watch(dioProvider)),
);

/// The landlord's linked agents.
final linkedAgentsProvider = FutureProvider<List<LinkedAgent>>(
  (ref) => ref.watch(agentsRepositoryProvider).agents(),
);

/// Invites waiting for this member to accept as an agent.
final agentInvitesProvider = FutureProvider<List<AgentInvite>>(
  (ref) => ref.watch(agentsRepositoryProvider).invites(),
);
