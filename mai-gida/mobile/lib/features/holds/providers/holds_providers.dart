import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';

import '../data/holds_repository.dart';

/// Repository for the My Holds dashboard (Screen 21).
final holdsRepositoryProvider = Provider<HoldsRepository>(
  (ref) => HoldsRepository(ref.watch(dioProvider)),
);

/// The member's own lettings — fetched live from `GET /api/v1/lettings`.
final myHoldsProvider = FutureProvider<List<LettingView>>(
  (ref) => ref.watch(holdsRepositoryProvider).mine(),
);
