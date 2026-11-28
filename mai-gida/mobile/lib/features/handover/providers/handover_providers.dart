import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';

import '../data/handover_repository.dart';

/// Repository for the handover / keypad / receipt screens (Screens 16, 17, 20).
final handoverRepositoryProvider = Provider<HandoverRepository>(
  (ref) => HandoverRepository(ref.watch(dioProvider)),
);
