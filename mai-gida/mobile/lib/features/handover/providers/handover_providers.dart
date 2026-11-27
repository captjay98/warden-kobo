import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';

import '../data/code_pair.dart';
import '../data/handover_repository.dart';

/// Repository for the handover / keypad / receipt screens (Screens 16, 17, 20).
final handoverRepositoryProvider = Provider<HandoverRepository>(
  (ref) => HandoverRepository(ref.watch(dioProvider)),
);

/// The tenant's single-use codes for one letting — fetched when the handover screen opens
/// (MG-R7.1) and kept only in that screen's state, never logged.
final revealedCodesProvider = FutureProvider.autoDispose
    .family<CodePair, String>(
      (ref, lettingRef) =>
          ref.watch(handoverRepositoryProvider).revealCodes(lettingRef),
    );
