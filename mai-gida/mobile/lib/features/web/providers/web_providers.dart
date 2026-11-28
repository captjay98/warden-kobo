import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';

import 'package:maigida_mobile/features/explore/data/listing_models.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:maigida_mobile/features/inbox/providers/inbox_providers.dart';

import '../data/phase2_repository.dart';
import '../data/web_models.dart';
import '../data/web_repository.dart';

final webRepositoryProvider = Provider<WebRepository>(
  (ref) => WebRepository(ref.watch(dioProvider)),
);

/// True while the window is 600 dp or wider. `AppFrame` writes it; the router reads it to send the wide
/// screens to Today and the phone to My holds.
final wideScreenProvider = Provider<ValueNotifier<bool>>((ref) {
  final n = ValueNotifier<bool>(false);
  ref.onDispose(n.dispose);
  return n;
});

/// The path on screen, for `AppFrame`. The router tells it after the current build (a delegate may notify mid-build).
final routePathProvider = Provider<ValueNotifier<String>>((ref) {
  final n = ValueNotifier<String>('/holds');
  ref.onDispose(n.dispose);
  return n;
});

final todayProvider = FutureProvider.autoDispose<TodayBoard>(
  (ref) => ref.watch(webRepositoryProvider).today(),
);

class BoardFilterNotifier extends Notifier<BoardFilter> {
  @override
  BoardFilter build() => const BoardFilter();

  void set(BoardFilter f) => state = f;
}

final boardFilterProvider = NotifierProvider<BoardFilterNotifier, BoardFilter>(
  BoardFilterNotifier.new,
);

/// The list reads with the current filters; the previous list stays on screen while a new one loads, so the
/// list keeps its place.
final boardProvider = FutureProvider<LettingsBoard>(
  (ref) =>
      ref.watch(webRepositoryProvider).board(ref.watch(boardFilterProvider)),
);

final lettingDetailProvider = FutureProvider.autoDispose
    .family<LettingDetail, String>(
      (ref, lettingRef) => ref.watch(webRepositoryProvider).detail(lettingRef),
    );

/// Command bar search: the member's own lettings only (the server scopes the read), never a code.
final commandSearchProvider = FutureProvider.autoDispose
    .family<List<BoardRow>, String>((ref, q) async {
      if (q.trim().length < 2) {
        return const [];
      }
      final b = await ref.watch(webRepositoryProvider).board(BoardFilter(q: q));
      return b.rows.take(6).toList();
    });

final phase2RepositoryProvider = Provider<Phase2Repository>(
  (ref) => Phase2Repository(ref.watch(dioProvider)),
);

/// Flats available per state, for the Explore sidebar. Ignores the other filters (the server says so).
final stateCountsProvider = FutureProvider<List<StateCount>>(
  (ref) => ref.watch(phase2RepositoryProvider).stateCounts(),
);

/// The Explore list for one set of filters (keyed by the filters' link, so the same link is the same read).
final exploreFeedProvider = FutureProvider.autoDispose
    .family<List<Listing>, ExploreFilters>(
      (ref, f) => ref.watch(exploreRepositoryProvider).explore(f),
    );

/// The inbox for one kind (`null` = every kind). The server marks only the notices it returns as read, and
/// says how many were unread when the request arrived.
final inboxViewProvider = FutureProvider.autoDispose.family<InboxView, String?>(
  (ref, kind) async {
    final repo = ref.watch(phase2RepositoryProvider);
    final view = kind == null
        ? await repo.inboxAll()
        : await repo.inbox(kind: kind);
    // The bell and the dock dot read their own count; it is stale now.
    Future.microtask(() => ref.invalidate(inboxUnreadProvider));
    return view;
  },
);
