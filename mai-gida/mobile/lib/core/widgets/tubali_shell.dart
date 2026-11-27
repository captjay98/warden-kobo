import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/features/inbox/providers/inbox_providers.dart';

/// The mock's `.p-tabs`: Lettings, Inbox, Bank, Settings. Explore and Check have no mock tab, so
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

  /// Text only, as in the mock's `.ptab`.
  static const _tabs = ['Lettings', 'Inbox', 'Bank', 'Settings'];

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
    // The mock's `.badge-dot`: shown on the Inbox tab while something is unread, not on the Inbox itself.
    final unread =
        (ref.watch(inboxUnreadProvider).value ?? 0) > 0 &&
        navigationShell.currentIndex != 1;
    return Scaffold(
      body: navigationShell,
      bottomNavigationBar: !showTabs
          ? null
          : Container(
              padding: const EdgeInsets.fromLTRB(8, 6, 8, 14),
              decoration: const BoxDecoration(
                color: TubaliTokens.paper,
                border: Border(top: BorderSide(color: TubaliTokens.hair)),
              ),
              child: IntrinsicHeight(
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    for (var i = 0; i < TubaliAppShell._tabs.length; i++)
                      Expanded(
                        child: _Tab(
                          label: TubaliAppShell._tabs[i],
                          selected: i == navigationShell.currentIndex,
                          dot: i == 1 && unread,
                          onTap: () => _onTabTap(i),
                        ),
                      ),
                  ],
                ),
              ),
            ),
    );
  }
}

class _Tab extends StatelessWidget {
  const _Tab({
    required this.label,
    required this.selected,
    required this.dot,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final bool dot;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final color = selected ? TubaliTokens.brand : TubaliTokens.muted;
    return Semantics(
      button: true,
      selected: selected,
      label: label,
      excludeSemantics: true,
      child: Material(
        color: selected ? TubaliTokens.brandSoft : Colors.transparent,
        borderRadius: BorderRadius.circular(10),
        child: InkWell(
          borderRadius: BorderRadius.circular(10),
          onTap: onTap,
          child: ConstrainedBox(
            constraints: const BoxConstraints(minHeight: 48),
            child: Stack(
              alignment: Alignment.center,
              children: [
                Text(
                  label,
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    color: color,
                  ),
                ),
                if (dot)
                  Positioned(
                    key: const Key('inbox-tab-dot'),
                    top: 6,
                    right: 22,
                    child: Container(
                      width: 7,
                      height: 7,
                      decoration: const BoxDecoration(
                        color: TubaliTokens.brand,
                        shape: BoxShape.circle,
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
