import 'package:maigida_mobile/core/widgets/ring_ink_well.dart';
import 'dart:async';

import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/features/web/data/web_models.dart';
import 'package:maigida_mobile/features/web/providers/web_providers.dart';
import 'package:material_ui/material_ui.dart';

/// One place "Where to?" can go. Navigates only: nothing here pays, locks or releases.
class CommandTarget {
  const CommandTarget(this.label, this.hint, this.path, this.icon);

  final String label;
  final String hint;
  final String path;
  final IconData icon;
}

const _screens = [
  CommandTarget('Today', 'What needs you now', '/today', Icons.today_outlined),
  CommandTarget(
    'My lettings',
    'Every letting you are on',
    '/lettings',
    Icons.home_outlined,
  ),
  CommandTarget('Inbox', 'Notices', '/inbox', Icons.mail_outline),
  CommandTarget(
    'Explore flats',
    'Browse and filter',
    '/explore',
    Icons.explore_outlined,
  ),
  CommandTarget(
    'Check a quote',
    'Check fees against the rules',
    '/check',
    Icons.rule,
  ),
  CommandTarget(
    'Bank',
    'Your payout account',
    '/verify/bank',
    Icons.account_balance_outlined,
  ),
  CommandTarget(
    'Settings',
    'Appearance and account',
    '/settings',
    Icons.settings_outlined,
  ),
  CommandTarget('New letting', 'Draft a letting', '/lettings/new', Icons.add),
  CommandTarget(
    'Dispute cases',
    'Resolver console: disputed lettings',
    '/resolver',
    Icons.balance_outlined,
  ),
  // Explore filter jumps: each is a plain link, the same one the page writes when you pick the filter.
  CommandTarget(
    'Explore flats in Kaduna',
    'Filter by state',
    '/explore?state=KD',
    Icons.explore_outlined,
  ),
  CommandTarget(
    'Explore flats in Abuja',
    'Filter by state',
    '/explore?state=FC',
    Icons.explore_outlined,
  ),
  CommandTarget(
    'Explore flats in Lagos',
    'Filter by state',
    '/explore?state=LA',
    Icons.explore_outlined,
  ),
  CommandTarget(
    'Explore verified flats',
    'Only flats MaiGida has verified',
    '/explore?verified=1',
    Icons.verified_outlined,
  ),
  CommandTarget(
    'Explore 2-bed flats',
    'Filter by bedrooms',
    '/explore?beds=2',
    Icons.explore_outlined,
  ),
];

/// The "Where to?" panel (opened with `/` or Cmd/Ctrl+K). Arrow keys move, Enter opens, Escape closes.
/// Lettings come from the member's own data through the server's visibility rules; no codes are ever searched.
class CommandBar extends ConsumerStatefulWidget {
  const CommandBar({super.key, required this.onGo, required this.onClose});

  final void Function(String path) onGo;
  final VoidCallback onClose;

  @override
  ConsumerState<CommandBar> createState() => _CommandBarState();
}

class _CommandBarState extends ConsumerState<CommandBar> {
  final _text = TextEditingController();
  final _focus = FocusNode(debugLabel: 'command-field');
  int _active = 0;

  @override
  void initState() {
    super.initState();
    // On Flutter web the hidden text-input host only takes focus once the overlay is built and the
    // semantics tree has the field; ask again a moment later if the first request did not stick.
    WidgetsBinding.instance.addPostFrameCallback((_) => _grab());
    _retry = Timer(const Duration(milliseconds: 120), _grab);
  }

  Timer? _retry;

  void _grab() {
    if (mounted && !_focus.hasPrimaryFocus) {
      _focus.requestFocus();
    }
  }

  @override
  void dispose() {
    _retry?.cancel();
    _focus.dispose();
    _text.dispose();
    super.dispose();
  }

  List<CommandTarget> _results(String q) {
    final lower = q.trim().toLowerCase();
    final screens = _screens
        .where(
          (s) =>
              lower.isEmpty ||
              s.label.toLowerCase().contains(lower) ||
              s.hint.toLowerCase().contains(lower),
        )
        .toList();
    final lettings =
        ref.watch(commandSearchProvider(q)).value ?? const <BoardRow>[];
    return [
      for (final r in lettings)
        CommandTarget(
          r.title,
          '${r.view.ref}${(r.myRole ?? '').isEmpty ? '' : ' · ${r.myRole}'}',
          '/lettings/${r.view.ref}',
          Icons.description_outlined,
        ),
      ...screens,
    ];
  }

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    final results = _results(_text.text);
    if (_active >= results.length) {
      _active = results.isEmpty ? 0 : results.length - 1;
    }
    return Stack(
      children: [
        Positioned.fill(
          child: GestureDetector(
            key: const Key('command-scrim'),
            onTap: widget.onClose,
            child: ColoredBox(color: c.scrim),
          ),
        ),
        Align(
          alignment: Alignment.topCenter,
          child: Padding(
            padding: const EdgeInsets.only(top: Space.s7 + Space.s4),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 640),
              child: Semantics(
                scopesRoute: true,
                explicitChildNodes: true,
                namesRoute: true,
                label: 'Where to?',
                child: Material(
                  color: c.paper,
                  elevation: 12,
                  borderRadius: BorderRadius.circular(TubaliTokens.rLg),
                  clipBehavior: Clip.antiAlias,
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Focus(
                        onKeyEvent: (node, e) {
                          if (e is KeyUpEvent) {
                            return KeyEventResult.ignored;
                          }
                          final k = e.logicalKey;
                          if (k == LogicalKeyboardKey.escape) {
                            widget.onClose();
                            return KeyEventResult.handled;
                          }
                          if (k == LogicalKeyboardKey.arrowDown) {
                            setState(
                              () => _active = (_active + 1).clamp(
                                0,
                                results.length - 1,
                              ),
                            );
                            return KeyEventResult.handled;
                          }
                          if (k == LogicalKeyboardKey.arrowUp) {
                            setState(
                              () => _active = (_active - 1).clamp(
                                0,
                                results.length - 1,
                              ),
                            );
                            return KeyEventResult.handled;
                          }
                          if (k == LogicalKeyboardKey.enter &&
                              results.isNotEmpty) {
                            widget.onGo(results[_active].path);
                            return KeyEventResult.handled;
                          }
                          return KeyEventResult.ignored;
                        },
                        child: Padding(
                          padding: const EdgeInsets.all(Space.s4),
                          child: TextField(
                            key: const Key('command-field'),
                            controller: _text,
                            focusNode: _focus,
                            autofocus: true,
                            onChanged: (_) => setState(() => _active = 0),
                            decoration: const InputDecoration(
                              hintText: 'letting, flat, person, screen',
                              prefixIcon: Icon(Icons.search),
                            ),
                          ),
                        ),
                      ),
                      ConstrainedBox(
                        constraints: const BoxConstraints(maxHeight: 360),
                        child: results.isEmpty
                            ? Padding(
                                padding: const EdgeInsets.all(Space.s5),
                                child: Text(
                                  'Nothing matches',
                                  style: TextStyle(color: c.muted),
                                ),
                              )
                            : ListView(
                                shrinkWrap: true,
                                padding: const EdgeInsets.only(
                                  bottom: Space.s2,
                                ),
                                children: [
                                  for (var i = 0; i < results.length; i++)
                                    _Row(
                                      target: results[i],
                                      active: i == _active,
                                      onTap: () => widget.onGo(results[i].path),
                                    ),
                                ],
                              ),
                      ),
                      Padding(
                        padding: const EdgeInsets.fromLTRB(
                          Space.s4,
                          Space.s2,
                          Space.s4,
                          Space.s3,
                        ),
                        child: Text(
                          'This only takes you somewhere. Nothing here pays, locks or releases.',
                          style: TextStyle(fontSize: 12, color: c.muted),
                        ),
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

class _Row extends StatelessWidget {
  const _Row({required this.target, required this.active, required this.onTap});

  final CommandTarget target;
  final bool active;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    return Semantics(
      button: true,
      focusable: true,
      selected: active,
      label: '${target.label}, ${target.hint}',
      excludeSemantics: true,
      child: MouseRegion(
        cursor: SystemMouseCursors.click,
        child: RingInkWell(
          onTap: onTap,
          child: Container(
            color: active ? c.brandSoft : null,
            padding: const EdgeInsets.symmetric(
              horizontal: Space.s4,
              vertical: Space.s3,
            ),
            child: Row(
              spacing: Space.s3,
              children: [
                Icon(target.icon, size: 20, color: c.brandInk),
                Expanded(
                  child: Text(
                    target.label,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(fontWeight: FontWeight.w700, color: c.ink),
                  ),
                ),
                Text(
                  target.hint,
                  style: TextStyle(fontSize: 12, color: c.muted),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
