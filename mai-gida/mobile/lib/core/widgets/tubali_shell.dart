import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';

/// 4-tab thumb-zone shell (`Explore`, `Holds`, `Check`, `Inbox`) with header profile entry.
class TubaliAppShell extends StatelessWidget {
  const TubaliAppShell({super.key, required this.navigationShell});

  final StatefulNavigationShell navigationShell;

  void _onTabTap(int index) {
    HapticFeedback.selectionClick();
    navigationShell.goBranch(
      index,
      initialLocation: index == navigationShell.currentIndex,
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: navigationShell,
      bottomNavigationBar: Container(
        decoration: const BoxDecoration(
          color: TubaliTokens.paper,
          border: Border(top: BorderSide(color: TubaliTokens.hair)),
        ),
        child: NavigationBar(
          backgroundColor: TubaliTokens.paper,
          indicatorColor: TubaliTokens.brandSoft,
          selectedIndex: navigationShell.currentIndex,
          onDestinationSelected: _onTabTap,
          destinations: const [
            NavigationDestination(
              icon: Icon(Icons.home_work_outlined),
              selectedIcon: Icon(Icons.home_work, color: TubaliTokens.brand),
              label: 'Explore',
            ),
            NavigationDestination(
              icon: Icon(Icons.verified_user_outlined),
              selectedIcon: Icon(
                Icons.verified_user,
                color: TubaliTokens.brand,
              ),
              label: 'Holds',
            ),
            NavigationDestination(
              icon: Icon(Icons.fact_check_outlined),
              selectedIcon: Icon(Icons.fact_check, color: TubaliTokens.brand),
              label: 'Check',
            ),
            NavigationDestination(
              icon: Icon(Icons.mark_chat_unread_outlined),
              selectedIcon: Icon(
                Icons.mark_chat_unread,
                color: TubaliTokens.brand,
              ),
              label: 'Inbox',
            ),
          ],
        ),
      ),
    );
  }
}
