import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/core/widgets/tubali_glass.dart';
import 'package:maigida_mobile/features/web/presentation/adaptive_scaffold.dart';
import 'package:maigida_mobile/features/checkout/providers/checkout_providers.dart';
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
    this.location = '/holds',
  });

  final StatefulNavigationShell navigationShell;
  final bool showTabs;

  /// The path being shown, to tell the first tab's home from the screens inside it.
  final String location;

  /// Routes inside the shell whose mock screen has no tab bar.
  static bool tabless(String path) =>
      path.startsWith('/verify/') || path == '/check';

  @override
  ConsumerState<TubaliAppShell> createState() => _TubaliAppShellState();
}

class _TubaliAppShellState extends ConsumerState<TubaliAppShell> {
  Timer? _poll;
  DateTime? _askedToLeave;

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

  /// Android Back (and the browser's back button, which the web build leaves alone): from a screen inside the first tab
  /// or from another tab it goes to My lettings; on My lettings the first Back asks and a second one within two
  /// seconds leaves the app. A screen pushed over the tabs pops by itself and never reaches this.
  void _onBack() {
    final shell = _shell.navigationShell;
    if (shell.currentIndex != 0) {
      shell.goBranch(0);
      return;
    }
    if (_shell.location != '/holds') {
      context.go('/holds');
      return;
    }
    final now = ref.read(nowProvider)();
    final asked = _askedToLeave;
    if (asked != null && now.difference(asked) < const Duration(seconds: 2)) {
      SystemNavigator.pop();
      return;
    }
    _askedToLeave = now;
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        const SnackBar(
          content: Text('Press Back again to leave MaiGida'),
          duration: Duration(seconds: 2),
        ),
      );
  }

  @override
  Widget build(BuildContext context) {
    final navigationShell = _shell.navigationShell;
    if (LayoutClass.ofContext(context).isWide) {
      // 600 dp and wider: the dock, command bar and top bar. The phone layout below is untouched.
      return Scaffold(
        body: AdaptiveScaffold(
          location: _shell.location,
          unread: (ref.watch(inboxUnreadProvider).value ?? 0) > 0,
          child: navigationShell,
        ),
      );
    }
    final showTabs = _shell.showTabs;
    // The unread dot: shown on the Inbox tab while something is unread, not on the Inbox itself.
    final unread =
        (ref.watch(inboxUnreadProvider).value ?? 0) > 0 &&
        navigationShell.currentIndex != 1;
    // The bar slides under an open keyboard: pages must not keep its height as a gap above their dock.
    final keyboardOpen = MediaQuery.viewInsetsOf(context).bottom > 0;
    final page = Scaffold(
      // The bar floats over the page, so rows and the dark rent card scroll under its glass.
      extendBody: true,
      body: TubaliBottomInset(
        inset: showTabs && !keyboardOpen ? TubaliBottomNav.inset(context) : 0,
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
    // The browser handles its own back button; this is the phone's.
    return kIsWeb
        ? page
        : PopScope(
            canPop: false,
            onPopInvokedWithResult: (didPop, _) {
              if (!didPop) {
                _onBack();
              }
            },
            child: page,
          );
  }
}
