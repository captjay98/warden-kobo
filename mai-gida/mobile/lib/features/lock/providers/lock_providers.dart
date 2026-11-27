import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';

import '../data/deed_highlights.dart';
import '../data/letting_view.dart';
import '../data/lock_repository.dart';

/// Repository for the lock / deed / keys-ready screens (Screen 12, 13, 15).
final lockRepositoryProvider = Provider<LockRepository>(
  (ref) => LockRepository(ref.watch(dioProvider)),
);

/// The letting terms for one ref — fetched live from `GET /api/v1/lettings/{ref}`.
final lettingProvider = FutureProvider.autoDispose.family<LettingView, String>(
  (ref, lettingRef) => ref.watch(lockRepositoryProvider).show(lettingRef),
);

/// The tenant's chosen deed-highlight language (Screen 13), default English.
final deedLocaleProvider = NotifierProvider<DeedLocaleNotifier, DeedLocale>(
  DeedLocaleNotifier.new,
);

class DeedLocaleNotifier extends Notifier<DeedLocale> {
  @override
  DeedLocale build() => DeedLocale.en;

  void set(DeedLocale locale) => state = locale;
}
