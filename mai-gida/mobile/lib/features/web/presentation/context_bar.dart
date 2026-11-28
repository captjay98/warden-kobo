import 'package:maigida_mobile/core/widgets/ring_ink_well.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/features/web/providers/web_providers.dart';
import 'package:material_ui/material_ui.dart';

import 'today_board.dart' show compactButton;

/// The top bar of the wide shell: wordmark, "Where to?" trigger, sandbox pill, role switcher (only with several
/// roles) and the bell with its unread dot.
class ContextBar extends ConsumerWidget {
  const ContextBar({
    super.key,
    required this.onSearch,
    required this.onHelp,
    required this.onHome,
    required this.onBell,
    required this.unread,
  });

  final VoidCallback onSearch;
  final VoidCallback onHelp;
  final VoidCallback onHome;
  final VoidCallback onBell;
  final bool unread;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.tubali;
    final w = MediaQuery.sizeOf(context).width;
    final narrow = w < 960;
    // Roles come from the member's own lettings (the server's my_role); only a member on several sees the switcher.
    final board = ref.watch(boardProvider).value;
    final roles = {
      for (final r in board?.rows ?? const [])
        if ((r.myRole ?? '').isNotEmpty) r.myRole!,
    }.toList()..sort();
    final role = ref.watch(boardFilterProvider).role;

    return Padding(
      padding: const EdgeInsets.fromLTRB(
        Space.s5,
        Space.s4,
        Space.s5,
        Space.s2,
      ),
      child: Row(
        spacing: Space.s4,
        children: [
          Semantics(
            button: true,
            focusable: true,
            label: 'MaiGida, home',
            child: RingInkWell(
              key: const Key('bar-home'),
              borderRadius: BorderRadius.circular(TubaliTokens.rMd),
              onTap: onHome,
              child: Row(
                spacing: Space.s2,
                children: [
                  Container(
                    width: 36,
                    height: 36,
                    decoration: BoxDecoration(
                      color: c.band,
                      borderRadius: BorderRadius.circular(TubaliTokens.rMd),
                    ),
                    child: Icon(Icons.home_outlined, color: c.onBand, size: 20),
                  ),
                  if (!narrow)
                    Text(
                      'MaiGida',
                      style: TextStyle(
                        fontFamily: 'Besley',
                        fontSize: 20,
                        fontWeight: FontWeight.w700,
                        color: c.ink,
                      ),
                    ),
                ],
              ),
            ),
          ),
          Expanded(
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 560),
                child: Semantics(
                  button: true,
                  focusable: true,
                  label:
                      'Where to? Search lettings, screens. Shortcut slash or Command K',
                  excludeSemantics: true,
                  child: MouseRegion(
                    cursor: SystemMouseCursors.click,
                    child: RingInkWell(
                      key: const Key('bar-search'),
                      borderRadius: BorderRadius.circular(TubaliTokens.rPill),
                      onTap: onSearch,
                      child: Container(
                        height: 44,
                        padding: const EdgeInsets.symmetric(
                          horizontal: Space.s4,
                        ),
                        decoration: BoxDecoration(
                          color: c.paper,
                          border: Border.all(color: c.hair),
                          borderRadius: BorderRadius.circular(
                            TubaliTokens.rPill,
                          ),
                        ),
                        child: Row(
                          spacing: Space.s2,
                          children: [
                            Icon(Icons.search, size: 20, color: c.muted),
                            Text(
                              'Where to?',
                              style: TextStyle(
                                fontWeight: FontWeight.w700,
                                color: c.ink,
                              ),
                            ),
                            if (!narrow)
                              Expanded(
                                child: Text(
                                  'letting, flat, person, screen',
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(color: c.placeholder),
                                ),
                              )
                            else
                              const Spacer(),
                            _Key('/'),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ),
          Container(
            key: const Key('sandbox-pill'),
            padding: const EdgeInsets.symmetric(
              horizontal: Space.s3,
              vertical: Space.s2,
            ),
            decoration: BoxDecoration(
              color: c.brassSoft,
              borderRadius: BorderRadius.circular(TubaliTokens.rPill),
            ),
            child: Text(
              narrow ? 'Sandbox' : 'Sandbox · simulated',
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: c.brassInk,
              ),
            ),
          ),
          if (roles.length > 1)
            PopupMenuButton<String?>(
              key: const Key('role-switcher'),
              tooltip: 'Show lettings for one role',
              onSelected: (r) => ref
                  .read(boardFilterProvider.notifier)
                  .set(ref.read(boardFilterProvider).copyWith(role: () => r)),
              itemBuilder: (_) => [
                const PopupMenuItem(value: null, child: Text('All roles')),
                for (final r in roles)
                  PopupMenuItem(value: r, child: Text(_cap(r))),
              ],
              child: Container(
                height: 44,
                padding: const EdgeInsets.symmetric(horizontal: Space.s3),
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  border: Border.all(color: c.hair),
                  color: c.paper,
                  borderRadius: BorderRadius.circular(TubaliTokens.rMd),
                ),
                child: Text(
                  narrow
                      ? '${roles.length} roles'
                      : '${role == null ? 'All roles' : _cap(role)} · ${roles.length} roles',
                  style: TextStyle(fontWeight: FontWeight.w700, color: c.ink),
                ),
              ),
            ),
          Semantics(
            button: true,
            focusable: true,
            label: unread ? 'Notifications, unread' : 'Notifications',
            excludeSemantics: true,
            child: MouseRegion(
              cursor: SystemMouseCursors.click,
              child: RingInkWell(
                key: const Key('bar-bell'),
                borderRadius: BorderRadius.circular(TubaliTokens.rMd),
                onTap: onBell,
                child: SizedBox(
                  width: 44,
                  height: 44,
                  child: Stack(
                    alignment: Alignment.center,
                    children: [
                      Icon(Icons.notifications_none, color: c.ink),
                      if (unread)
                        Positioned(
                          key: const Key('bell-dot'),
                          top: 10,
                          right: 11,
                          child: Container(
                            width: 9,
                            height: 9,
                            decoration: BoxDecoration(
                              color: c.brandInk,
                              shape: BoxShape.circle,
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  static String _cap(String s) =>
      s.isEmpty ? s : s[0].toUpperCase() + s.substring(1);
}

class _Key extends StatelessWidget {
  const _Key(this.label);

  final String label;

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
      decoration: BoxDecoration(
        border: Border.all(color: c.hair),
        borderRadius: BorderRadius.circular(4),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontFamily: 'IBM Plex Mono',
          fontSize: 11,
          color: c.muted,
        ),
      ),
    );
  }
}

/// Crumb, page title, the New letting button and the `?` shortcuts button.
class TitleRow extends StatelessWidget {
  const TitleRow({
    super.key,
    required this.crumb,
    required this.title,
    required this.onNew,
  });

  final String crumb;
  final String title;
  final VoidCallback onNew;

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    return Container(
      decoration: BoxDecoration(
        border: Border(bottom: BorderSide(color: c.hair)),
      ),
      padding: const EdgeInsets.fromLTRB(
        Space.s5,
        Space.s2,
        Space.s5,
        Space.s3,
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(crumb, style: TextStyle(fontSize: 12, color: c.muted)),
                Semantics(
                  header: true,
                  child: Text(
                    title,
                    style: TextStyle(
                      fontFamily: 'Besley',
                      fontSize: 28,
                      fontWeight: FontWeight.w700,
                      color: c.ink,
                    ),
                  ),
                ),
              ],
            ),
          ),
          if (title == 'My lettings')
            Padding(
              padding: const EdgeInsets.only(right: Space.s3),
              child: FilledButton.icon(
                style: compactButton,
                key: const Key('title-new-letting'),
                onPressed: onNew,
                icon: const Icon(Icons.add),
                label: const Text('New letting'),
              ),
            ),
        ],
      ),
    );
  }
}

/// The `?` popover: every shortcut in one list.
class ShortcutsPopover extends StatelessWidget {
  const ShortcutsPopover({super.key, required this.onClose});

  final VoidCallback onClose;

  static const rows = [
    ('/ or Cmd/Ctrl K', 'Where to?'),
    ('g then t', 'Today'),
    ('g then l', 'My lettings'),
    ('g then i', 'Inbox'),
    ('g then b', 'Bank'),
    ('g then s', 'Settings'),
    ('Up, Down, Enter', 'Move in a list, open'),
    ('Esc', 'Close'),
    ('?', 'This list'),
  ];

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    return Stack(
      children: [
        Positioned.fill(
          child: GestureDetector(
            onTap: onClose,
            child: const SizedBox.expand(),
          ),
        ),
        Align(
          alignment: Alignment.topRight,
          child: Padding(
            padding: const EdgeInsets.only(
              top: Space.s7 + Space.s6,
              right: Space.s5,
            ),
            child: Semantics(
              label: 'Keyboard shortcuts',
              scopesRoute: true,
              explicitChildNodes: true,
              child: Material(
                key: const Key('shortcuts'),
                color: c.paper,
                elevation: 8,
                borderRadius: BorderRadius.circular(TubaliTokens.rLg),
                child: Padding(
                  padding: const EdgeInsets.all(Space.s4),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    spacing: Space.s2,
                    children: [
                      Text(
                        'Keyboard',
                        style: TextStyle(
                          fontFamily: 'Besley',
                          fontSize: 18,
                          color: c.ink,
                        ),
                      ),
                      for (final (k, v) in rows)
                        Row(
                          mainAxisSize: MainAxisSize.min,
                          spacing: Space.s4,
                          children: [
                            SizedBox(
                              width: 140,
                              child: Text(
                                k,
                                style: TextStyle(
                                  fontFamily: 'IBM Plex Mono',
                                  fontSize: 12,
                                  color: c.brandInk,
                                ),
                              ),
                            ),
                            Text(v, style: TextStyle(color: c.ink)),
                          ],
                        ),
                      Text(
                        'No bulk money actions: every payment is one letting at a time.',
                        style: TextStyle(fontSize: 12, color: c.muted),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }
}
