import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/features/holds/providers/holds_providers.dart';
import 'package:maigida_mobile/features/inbox/providers/inbox_providers.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';
import 'package:maigida_mobile/features/web/providers/web_providers.dart';

/// After any action on a letting (lock, pay check, keys ready, keypad, extend, reveal, settle, receipt) every
/// place that shows it re-reads: the letting itself, the open detail pane, the list row, the Today card and
/// the inbox with its unread dot. Families are invalidated whole, so no stale kind or filter survives.
void refreshLetting(WidgetRef ref, String lettingRef) {
  ref
    ..invalidate(lettingProvider(lettingRef))
    ..invalidate(lettingDetailProvider(lettingRef))
    ..invalidate(boardProvider)
    ..invalidate(todayProvider)
    ..invalidate(myHoldsProvider)
    ..invalidate(inboxProvider)
    ..invalidate(inboxViewProvider)
    ..invalidate(inboxUnreadProvider);
}
