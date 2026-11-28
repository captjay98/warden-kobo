import 'package:flutter/semantics.dart' show OrdinalSortKey;
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/core/widgets/tubali_glyphs.dart';
import 'package:maigida_mobile/core/widgets/tubali_nav.dart';
import 'package:material_ui/material_ui.dart';

import 'command_bar.dart';
import 'context_bar.dart';
import 'dock_visibility.dart';

const _explorePaths = [
  'M3 12a9 9 0 1 0 18 0a9 9 0 1 0-18 0',
  'm15.5 8.5-2 5-5 2 2-5z',
];

/// The dock's five tabs and where each goes (the phone bar keeps its own four).
const dockPaths = [
  '/lettings',
  '/inbox',
  '/explore',
  '/verify/bank',
  '/settings',
];

int dockIndexFor(String path) {
  if (path == '/today' ||
      path.startsWith('/lettings') ||
      path == '/new-letting' ||
      path == '/resolver') {
    return 0;
  }
  if (path.startsWith('/inbox')) {
    return 1;
  }
  if (path.startsWith('/explore') ||
      path == '/check' ||
      path == '/post-flat' ||
      path.startsWith('/flat/')) {
    return 2;
  }
  if (path.startsWith('/verify')) {
    return 3;
  }
  return 4;
}

(String, String) titleFor(String path) {
  if (path == '/today') {
    return ('Home', 'Today');
  }
  if (path.startsWith('/lettings')) {
    return ('Lettings', 'My lettings');
  }
  if (path == '/post-flat') {
    return ('Explore', 'Post a flat');
  }
  if (path == '/new-letting') {
    return ('Lettings', 'New letting');
  }
  if (path.startsWith('/flat/')) {
    return ('Explore', 'Flat detail');
  }
  if (path == '/resolver') {
    return ('Lettings', 'Resolve disputes');
  }
  if (path.startsWith('/inbox')) {
    return ('Inbox', 'Inbox');
  }
  if (path == '/check') {
    return ('Explore', 'Check a quote');
  }
  if (path.startsWith('/explore')) {
    return ('Explore', 'Explore flats');
  }
  if (path.startsWith('/verify')) {
    return ('Bank', 'Bank');
  }
  return ('Account', 'Settings');
}

/// Pages that use the whole width. Every other screen stays a single phone-width pane in the middle.
bool usesFullWidth(String path) =>
    path == '/today' ||
    path == '/check' ||
    path == '/settings' ||
    path == '/explore' ||
    path == '/inbox' ||
    path == '/resolver' ||
    path == '/new-letting' ||
    path == '/post-flat' ||
    path.startsWith('/flat/') ||
    path == '/lettings' ||
    (path.startsWith('/lettings/') &&
        !path.substring(10).contains('/') &&
        path != '/lettings/new');

/// The shell for 600 dp and wider: top context bar, the page, a floating dock that gets out of the way
/// while you scroll, the "Where to?" command bar and the keyboard shortcuts.
class AdaptiveScaffold extends ConsumerStatefulWidget {
  const AdaptiveScaffold({
    super.key,
    required this.location,
    required this.child,
    required this.unread,
  });

  final String location;
  final Widget child;
  final bool unread;

  @override
  ConsumerState<AdaptiveScaffold> createState() => _AdaptiveScaffoldState();
}

class _AdaptiveScaffoldState extends ConsumerState<AdaptiveScaffold> {
  final _dock = DockVisibility();
  final _content = FocusNode(debugLabel: 'page content', skipTraversal: true);
  bool _command = false;
  bool _help = false;
  bool _chord = false;

  @override
  void initState() {
    super.initState();
    // Shortcuts work wherever the focus is (after a route change nothing may hold it), except while typing.
    HardwareKeyboard.instance.addHandler(_global);
  }

  bool _global(KeyEvent e) => _onKey(e) == KeyEventResult.handled;

  @override
  void dispose() {
    HardwareKeyboard.instance.removeHandler(_global);
    _dock.dispose();
    _content.dispose();
    super.dispose();
  }

  bool get _typing {
    final f = FocusManager.instance.primaryFocus;
    return f?.context?.findAncestorWidgetOfExactType<EditableText>() != null ||
        f?.context?.widget is EditableText;
  }

  void _go(String path) {
    setState(() {
      _command = false;
      _help = false;
    });
    context.go(path);
  }

  KeyEventResult _onKey(KeyEvent e) {
    if (e is! KeyDownEvent) {
      return KeyEventResult.ignored;
    }
    final k = e.logicalKey;
    final kb = HardwareKeyboard.instance;
    if (k == LogicalKeyboardKey.keyK &&
        (kb.isMetaPressed || kb.isControlPressed)) {
      setState(() => _command = !_command);
      return KeyEventResult.handled;
    }
    if (k == LogicalKeyboardKey.escape && (_command || _help)) {
      setState(() {
        _command = false;
        _help = false;
      });
      return KeyEventResult.handled;
    }
    if (_typing || _command) {
      return KeyEventResult.ignored;
    }
    if (k == LogicalKeyboardKey.slash && !kb.isShiftPressed) {
      setState(() => _command = true);
      return KeyEventResult.handled;
    }
    if (e.character == '?') {
      setState(() => _help = !_help);
      return KeyEventResult.handled;
    }
    if (_chord) {
      _chord = false;
      final target = {
        LogicalKeyboardKey.keyT: '/today',
        LogicalKeyboardKey.keyL: '/lettings',
        LogicalKeyboardKey.keyI: '/inbox',
        LogicalKeyboardKey.keyB: '/verify/bank',
        LogicalKeyboardKey.keyS: '/settings',
      }[k];
      if (target != null) {
        _go(target);
        return KeyEventResult.handled;
      }
      return KeyEventResult.ignored;
    }
    if (k == LogicalKeyboardKey.keyG &&
        !kb.isMetaPressed &&
        !kb.isControlPressed) {
      _chord = true;
      return KeyEventResult.handled;
    }
    return KeyEventResult.ignored;
  }

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    final size = MediaQuery.sizeOf(context);
    final (crumb, title) = titleFor(widget.location);
    final full = usesFullWidth(widget.location);
    // The mock: 560 wide, but the full width less 16 on each side on a tablet.
    final dockWidth = size.width < LayoutClass.workspaceFrom
        ? size.width - 32
        : 560.0;
    final unreadDot = widget.unread && dockIndexFor(widget.location) != 1;
    final fullWidthPage = full;

    final page = fullWidthPage
        ? widget.child
        : Align(
            alignment: Alignment.topCenter,
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 560),
              child: widget.child,
            ),
          );

    return Title(
      title: '$title · MaiGida',
      color: c.brand,
      child: Focus(
        child: FocusTraversalGroup(
          policy: OrderedTraversalPolicy(
            secondary: ReadingOrderTraversalPolicy(),
          ),
          child: SelectionArea(
            child: Stack(
              children: [
                Column(
                  children: [
                    // Tab order: skip link, dock, top bar, then the page (the sort keys set it).
                    _order(
                      2,
                      Semantics(
                        container: true,
                        sortKey: const OrdinalSortKey(2),
                        label: 'Top bar',
                        child: ContextBar(
                          onSearch: () => setState(() => _command = true),
                          onHelp: () => setState(() => _help = !_help),
                          onHome: () => _go('/today'),
                          onBell: () => _go('/inbox'),
                          unread: widget.unread,
                        ),
                      ),
                    ),
                    _order(
                      2.5,
                      Semantics(
                        container: true,
                        sortKey: const OrdinalSortKey(2.5),
                        child: TitleRow(
                          crumb: crumb,
                          title: title,
                          onNew: () => _go('/lettings/new'),
                        ),
                      ),
                    ),
                    Expanded(
                      child: NotificationListener<UserScrollNotification>(
                        onNotification: (n) {
                          if (n.metrics.axis == Axis.vertical) {
                            _dock.onScroll(n.direction, typing: _typing);
                          }
                          return false;
                        },
                        child: Semantics(
                          container: true,
                          sortKey: const OrdinalSortKey(3),
                          label: 'Page content',
                          child: _order(
                            3,
                            Focus(focusNode: _content, child: page),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
                // Pointer at the bottom edge brings the dock back.
                Positioned(
                  left: 0,
                  right: 0,
                  bottom: 0,
                  height: Space.s5,
                  child: MouseRegion(
                    key: const Key('dock-edge'),
                    opaque: false,
                    onEnter: (_) => _dock.show(),
                    onHover: (_) => _dock.show(),
                  ),
                ),
                Positioned(
                  left: 0,
                  right: 0,
                  bottom: Space.s5,
                  child: ListenableBuilder(
                    listenable: _dock,
                    builder: (context, _) => Center(
                      child: AnimatedSlide(
                        duration: MediaQuery.disableAnimationsOf(context)
                            ? Duration.zero
                            : const Duration(milliseconds: 220),
                        curve: Curves.easeOut,
                        offset: _dock.hidden
                            ? const Offset(0, 1.4)
                            : Offset.zero,
                        child: IgnorePointer(
                          ignoring: _dock.hidden,
                          // Never removed from the accessibility tree; focus into it shows it.
                          child: Focus(
                            canRequestFocus: false,
                            skipTraversal: true,
                            onFocusChange: (f) {
                              if (f) {
                                _dock.show();
                              }
                            },
                            child: ClipRRect(
                              key: const Key('dock'),
                              borderRadius: const BorderRadius.vertical(
                                bottom: Radius.circular(32),
                              ),
                              child: Semantics(
                                container: true,
                                sortKey: const OrdinalSortKey(1),
                                label: 'Main navigation',
                                child: _order(
                                  1,
                                  TubaliBottomNav(
                                    dockWidth: dockWidth,
                                    selectedIndex: dockIndexFor(
                                      widget.location,
                                    ),
                                    unread: unreadDot,
                                    items: const [
                                      TubaliNavItem(
                                        'Lettings',
                                        TubaliGlyphs.navLettings,
                                      ),
                                      TubaliNavItem(
                                        'Inbox',
                                        TubaliGlyphs.navInbox,
                                      ),
                                      TubaliNavItem('Explore', _explorePaths),
                                      TubaliNavItem(
                                        'Bank',
                                        TubaliGlyphs.navBank,
                                      ),
                                      TubaliNavItem(
                                        'Settings',
                                        TubaliGlyphs.navSettings,
                                      ),
                                    ],
                                    onTap: (i) => _go(dockPaths[i]),
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
                ListenableBuilder(
                  listenable: _dock,
                  builder: (context, _) => _dock.hidden
                      ? Positioned(
                          left: 0,
                          right: 0,
                          bottom: 4,
                          child: Center(
                            child: IgnorePointer(
                              child: Container(
                                key: const Key('dock-handle'),
                                width: 48,
                                height: 6,
                                decoration: BoxDecoration(
                                  color: c.brandLine,
                                  borderRadius: BorderRadius.circular(3),
                                ),
                              ),
                            ),
                          ),
                        )
                      : const SizedBox.shrink(),
                ),
                SkipLink(onSkip: _content.requestFocus),
                if (_help)
                  ShortcutsPopover(
                    onClose: () => setState(() => _help = false),
                  ),
                if (_command)
                  CommandBar(
                    onGo: _go,
                    onClose: () => setState(() => _command = false),
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// The first Tab stop: hidden until it has focus, then a pill at the top left that jumps to the page content.
Widget _order(double n, Widget child) =>
    FocusTraversalOrder(order: NumericFocusOrder(n), child: child);

class SkipLink extends StatefulWidget {
  const SkipLink({super.key, required this.onSkip});

  final VoidCallback onSkip;

  @override
  State<SkipLink> createState() => _SkipLinkState();
}

class _SkipLinkState extends State<SkipLink> {
  bool _focused = false;

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    return Positioned(
      left: Space.s4,
      top: _focused ? Space.s3 : -80,
      child: Semantics(
        container: true,
        sortKey: const OrdinalSortKey(0),
        child: _order(
          0,
          FilledButton(
            key: const Key('skip-link'),
            onFocusChange: (f) => setState(() => _focused = f),
            style: FilledButton.styleFrom(
              minimumSize: const Size(0, 40),
              backgroundColor: c.ink,
              foregroundColor: c.paper,
            ),
            onPressed: widget.onSkip,
            child: const Text('Skip to content'),
          ),
        ),
      ),
    );
  }
}
