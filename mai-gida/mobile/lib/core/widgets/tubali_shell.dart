import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/core/widgets/tubali_glass.dart';
import 'package:maigida_mobile/core/widgets/tubali_nav.dart';
import 'package:maigida_mobile/features/inbox/providers/inbox_providers.dart';

/// The bottom bar (nav B of the glass mock): Lettings, Inbox, Bank, Settings. Explore and Check have no mock tab, so
/// their routes (`/explore`, `/check`) live inside the Lettings branch and stay reachable from it.
///
/// The mock shows the tab bar only on the hub screens (18-20). Screens 01-11 (including the Bank
/// tab's bank form and the quote checker) have none, so [TubaliAppShell.tabless] hides it there.
class TubaliAppShell extends ConsumerStatefulWidget {
  const TubaliAppShell({
    super.key,
    required this.navigationShell,
    this.showTabs = true,
  });

  final StatefulNavigationShell navigationShell;
  final bool showTabs;

  /// Routes inside the shell whose mock screen has no tab bar.
  static bool tabless(String path) =>
      path.startsWith('/verify/') || path == '/check';

  @override
  ConsumerState<TubaliAppShell> createState() => _TubaliAppShellState();
}

class _TubaliAppShellState extends ConsumerState<TubaliAppShell> {
  Timer? _poll;

  @override
  void initState() {
    super.initState();
    // The unread count is fetched once and then cached, so a count read before sign-in, or a notice
    // that arrives while the member sits on another tab, never lit the dot. Re-read it when the
    // shell opens (after sign-in) and every minute.
    // shortcut: a one-minute poll, not a push; upgrade when the API has a stream.
    Future.microtask(() => ref.invalidate(inboxUnreadProvider));
    _poll = Timer.periodic(
      const Duration(minutes: 1),
      (_) => ref.invalidate(inboxUnreadProvider),
    );
  }

  @override
  void dispose() {
    _poll?.cancel();
    super.dispose();
  }

  TubaliAppShell get _shell => widget;

  void _onTabTap(int index) {
    ref.invalidate(inboxUnreadProvider);
    HapticFeedback.selectionClick();
    _shell.navigationShell.goBranch(
      index,
      initialLocation: index == _shell.navigationShell.currentIndex,
    );
  }

  @override
  Widget build(BuildContext context) {
    final navigationShell = _shell.navigationShell;
    final showTabs = _shell.showTabs;
    // The unread dot: shown on the Inbox tab while something is unread, not on the Inbox itself.
    final unread =
        (ref.watch(inboxUnreadProvider).value ?? 0) > 0 &&
        navigationShell.currentIndex != 1;
    return Scaffold(
      // The bar floats over the page, so rows and the dark rent card scroll under its glass.
      extendBody: true,
      body: TubaliBottomInset(
        inset: showTabs ? TubaliBottomNav.inset(context) : 0,
        child: navigationShell,
      ),
      bottomNavigationBar: !showTabs
          ? null
          : TubaliBottomNav(
              selectedIndex: navigationShell.currentIndex,
              unread: unread,
              onTap: _onTabTap,
            ),
    );
  }
}
