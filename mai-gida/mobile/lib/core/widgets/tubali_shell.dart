import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';

/// The mock's `.p-tabs`: Lettings, Inbox, Bank, Settings. Explore and Check have no mock tab, so
/// their routes (`/explore`, `/check`) live inside the Lettings branch and stay reachable from it.
class TubaliAppShell extends StatelessWidget {
  const TubaliAppShell({super.key, required this.navigationShell});

  final StatefulNavigationShell navigationShell;

  static const _tabs = [
    (Icons.home_work_outlined, Icons.home_work, 'Lettings'),
    (Icons.chat_bubble_outline, Icons.chat_bubble, 'Inbox'),
    (Icons.account_balance_outlined, Icons.account_balance, 'Bank'),
    (Icons.settings_outlined, Icons.settings, 'Settings'),
  ];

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
        padding: const EdgeInsets.fromLTRB(8, 6, 8, 14),
        decoration: const BoxDecoration(
          color: TubaliTokens.paper,
          border: Border(top: BorderSide(color: TubaliTokens.hair)),
        ),
        child: IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              for (var i = 0; i < _tabs.length; i++)
                Expanded(
                  child: _Tab(
                    icon: i == navigationShell.currentIndex
                        ? _tabs[i].$2
                        : _tabs[i].$1,
                    label: _tabs[i].$3,
                    selected: i == navigationShell.currentIndex,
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
    required this.icon,
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final bool selected;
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
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(icon, size: 20, color: color),
                const SizedBox(height: 2),
                Text(
                  label,
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    color: color,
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
