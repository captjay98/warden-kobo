import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';

import '../data/dispute_detail.dart';
import '../data/dispute_repository.dart';

/// Repository for the dispute screens (Screens 15, 16).
final disputeRepositoryProvider = Provider<DisputeRepository>(
  (ref) => DisputeRepository(ref.watch(dioProvider)),
);

/// The dispute block of one letting: reasons, evidence count and the resolver's neutral timeline.
final disputeDetailProvider = FutureProvider.autoDispose
    .family<DisputeDetail, String>(
      (ref, lettingRef) =>
          ref.watch(disputeRepositoryProvider).detail(lettingRef),
    );
