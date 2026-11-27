import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';

import '../data/inbox_message.dart';
import '../data/inbox_repository.dart';

/// Repository for the clean inbox (Screen 22).
final inboxRepositoryProvider = Provider<InboxRepository>(
  (ref) => InboxRepository(ref.watch(dioProvider)),
);

/// The member's own inbox page — fetched live from `GET /api/v1/inbox`.
final inboxProvider = FutureProvider<InboxPage>(
  (ref) => ref.watch(inboxRepositoryProvider).fetch(),
);

/// How many notices are unread, for the Inbox tab's dot. Never opens the inbox (that marks read).
final inboxUnreadProvider = FutureProvider<int>(
  (ref) => ref.watch(inboxRepositoryProvider).unreadCount(),
);
