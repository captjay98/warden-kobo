import 'package:maigida_mobile/core/widgets/ring_ink_well.dart';
import 'package:maigida_mobile/core/widgets/skeleton.dart';
import 'dart:async';

import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/features/lettings/presentation/mock_parts.dart';
import 'package:maigida_mobile/features/web/data/web_models.dart';
import 'package:maigida_mobile/features/web/providers/web_providers.dart';
import 'package:material_ui/material_ui.dart';

import 'letting_detail_pane.dart';
import 'today_board.dart' show compactOutlined;

/// The route and chip of a list row's next step.
(String, MockChipTone) rowChip(BoardRow r) {
  final label = (r.view.nextAction ?? '').isNotEmpty
      ? r.view.nextAction!
      : _stateWord(r.view.dealState);
  final tone = switch (r.view.dealState) {
    'completed_released' || 'arrived' || 'dispatched' => MockChipTone.ok,
    'completed_rejected_refunded' ||
    'disputed_pending_resolution' => MockChipTone.stop,
    _ => MockChipTone.brass,
  };
  return (label, tone);
}

String _stateWord(String s) => switch (s) {
  'completed_released' => 'Released',
  'completed_rejected_refunded' => 'Rejected',
  'disputed_pending_resolution' => 'Disputed',
  'draft' => 'Draft',
  _ => 'Open',
};

/// My lettings. 960 dp and wider: the list on the left and the selected letting on the right. Narrower: one pane,
/// the list or (with `/lettings/:ref`) the letting. The selected letting is the URL.
class LettingsWorkspace extends ConsumerWidget {
  const LettingsWorkspace({super.key, this.lettingRef, this.pane});

  final String? lettingRef;

  /// A step open beside the letting (`?pane=lock` and so on).
  final String? pane;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final layout = LayoutClass.ofContext(context);
    if (layout == LayoutClass.workspace) {
      return Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(width: 430, child: LettingsList(selected: lettingRef)),
          VerticalDivider(width: 1, color: context.tubali.hair),
          Expanded(
            child: lettingRef == null
                ? const _PickOne()
                : LettingDetailPane(
                    key: ValueKey(lettingRef),
                    lettingRef: lettingRef!,
                    pane: pane,
                  ),
          ),
        ],
      );
    }
    if (lettingRef != null) {
      return Column(
        children: [
          Align(
            alignment: Alignment.centerLeft,
            child: TextButton.icon(
              key: const Key('back-to-list'),
              onPressed: () => context.go('/lettings'),
              icon: const Icon(Icons.arrow_back),
              label: const Text('All lettings'),
            ),
          ),
          Expanded(
            child: LettingDetailPane(
              key: ValueKey(lettingRef),
              lettingRef: lettingRef!,
              pane: pane,
            ),
          ),
        ],
      );
    }
    return const LettingsList();
  }
}

class _PickOne extends StatelessWidget {
  const _PickOne();

  @override
  Widget build(BuildContext context) => Center(
    child: Text(
      'Pick a letting to see it here',
      style: TextStyle(
        fontFamily: 'Besley',
        fontSize: 20,
        color: context.tubali.muted,
      ),
    ),
  );
}

/// Remembers the list's scroll position while the route changes under it.
final _listOffset = <int, double>{};

class LettingsList extends ConsumerStatefulWidget {
  const LettingsList({super.key, this.selected});

  final String? selected;

  @override
  ConsumerState<LettingsList> createState() => _LettingsListState();
}

class _LettingsListState extends ConsumerState<LettingsList> {
  static const double rowHeight = 82;
  late final ScrollController _scroll = ScrollController(
    initialScrollOffset: _listOffset[0] ?? 0,
  )..addListener(() => _listOffset[0] = _scroll.offset);
  final _search = TextEditingController();
  final _focus = FocusNode(debugLabel: 'lettings-list');
  Timer? _debounce;
  bool _more = false;
  int _cursor = 0;

  @override
  void dispose() {
    _debounce?.cancel();
    _scroll.dispose();
    _search.dispose();
    _focus.dispose();
    super.dispose();
  }

  void _setFilter(BoardFilter f) =>
      ref.read(boardFilterProvider.notifier).set(f);

  KeyEventResult _key(FocusNode n, KeyEvent e, List<BoardRow> rows) {
    if (e is KeyUpEvent || rows.isEmpty) {
      return KeyEventResult.ignored;
    }
    final k = e.logicalKey;
    if (k == LogicalKeyboardKey.arrowDown || k == LogicalKeyboardKey.arrowUp) {
      setState(() {
        _cursor = (_cursor + (k == LogicalKeyboardKey.arrowDown ? 1 : -1))
            .clamp(0, rows.length - 1);
      });
      final top = _cursor * rowHeight;
      if (_scroll.hasClients) {
        final vp = _scroll.position.viewportDimension;
        if (top < _scroll.offset) {
          _scroll.jumpTo(top);
        } else if (top + rowHeight > _scroll.offset + vp) {
          _scroll.jumpTo(top + rowHeight - vp);
        }
      }
      return KeyEventResult.handled;
    }
    if (k == LogicalKeyboardKey.enter || k == LogicalKeyboardKey.numpadEnter) {
      context.go('/lettings/${rows[_cursor].view.ref}');
      return KeyEventResult.handled;
    }
    return KeyEventResult.ignored;
  }

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    final filter = ref.watch(boardFilterProvider);
    final board = ref.watch(boardProvider);
    final data = board.value;
    int n(String k) => data?.counts[k] ?? 0;

    Widget chip(String key, String label, {int? count}) {
      final on = filter.status == key;
      return Semantics(
        button: true,
        selected: on,
        child: MouseRegion(
          cursor: SystemMouseCursors.click,
          child: RingInkWell(
            key: Key('chip-$key'),
            borderRadius: BorderRadius.circular(TubaliTokens.rPill),
            onTap: () => _setFilter(filter.copyWith(status: key)),
            child: Container(
              padding: const EdgeInsets.symmetric(
                horizontal: Space.s3,
                vertical: Space.s2,
              ),
              decoration: BoxDecoration(
                color: on ? c.ink : c.paper,
                border: Border.all(color: on ? c.ink : c.hair),
                borderRadius: BorderRadius.circular(TubaliTokens.rPill),
              ),
              child: Text(
                count == null ? label : '$label  $count',
                style: TextStyle(
                  fontWeight: FontWeight.w700,
                  color: on ? c.onInk : c.ink,
                ),
              ),
            ),
          ),
        ),
      );
    }

    final rows = data?.rows ?? const <BoardRow>[];
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.all(Space.s4),
          child: Column(
            spacing: Space.s3,
            children: [
              TextField(
                key: const Key('lettings-search'),
                controller: _search,
                onChanged: (v) {
                  _debounce?.cancel();
                  _debounce = Timer(
                    const Duration(milliseconds: 300),
                    () => _setFilter(filter.copyWith(q: v)),
                  );
                },
                decoration: const InputDecoration(
                  hintText: 'Search by address, tenant or ref',
                  prefixIcon: Icon(Icons.search),
                ),
              ),
              Align(
                alignment: Alignment.centerLeft,
                child: Wrap(
                  spacing: Space.s2,
                  runSpacing: Space.s2,
                  children: [
                    chip('all', 'All', count: n('all')),
                    chip('needs_me', 'Needs me', count: n('needs_me')),
                    chip('held', 'Held', count: n('held')),
                    chip('disputed', 'Disputed', count: n('disputed')),
                  ],
                ),
              ),
              Row(
                children: [
                  OutlinedButton.icon(
                    style: compactOutlined,
                    key: const Key('more-filters'),
                    onPressed: () => setState(() => _more = !_more),
                    icon: Icon(_more ? Icons.expand_less : Icons.expand_more),
                    label: const Text('More filters'),
                  ),
                  const Spacer(),
                  Text(
                    'Role, estate, status',
                    style: TextStyle(fontSize: 12, color: c.muted),
                  ),
                ],
              ),
              if (_more)
                Column(
                  key: const Key('more-filters-panel'),
                  crossAxisAlignment: CrossAxisAlignment.start,
                  spacing: Space.s2,
                  children: [
                    Wrap(
                      spacing: Space.s2,
                      runSpacing: Space.s2,
                      children: [
                        for (final r in const [
                          'tenant',
                          'landlord',
                          'agent',
                          'resolver',
                        ])
                          FilterChip(
                            key: Key('role-$r'),
                            label: Text(r[0].toUpperCase() + r.substring(1)),
                            selected: filter.role == r,
                            onSelected: (on) => _setFilter(
                              filter.copyWith(role: () => on ? r : null),
                            ),
                          ),
                        chip('done', 'Done', count: n('done')),
                      ],
                    ),
                    if ((data?.estates ?? const []).isNotEmpty)
                      DropdownButton<String?>(
                        key: const Key('estate-filter'),
                        isExpanded: true,
                        value: filter.estate,
                        hint: const Text('Any estate'),
                        items: [
                          const DropdownMenuItem(
                            value: null,
                            child: Text('Any estate'),
                          ),
                          for (final e in data!.estates)
                            DropdownMenuItem(value: e, child: Text(e)),
                        ],
                        onChanged: (v) =>
                            _setFilter(filter.copyWith(estate: () => v)),
                      ),
                  ],
                ),
            ],
          ),
        ),
        Divider(height: 1, color: c.hair),
        Expanded(
          child: board.hasError && data == null
              ? Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    spacing: Space.s3,
                    children: [
                      Text(
                        board.error is ApiFailure
                            ? (board.error as ApiFailure).message
                            : 'Could not load your lettings.',
                      ),
                      OutlinedButton(
                        style: compactOutlined,
                        key: const Key('board-retry'),
                        onPressed: () => ref.invalidate(boardProvider),
                        child: const Text('Try again'),
                      ),
                    ],
                  ),
                )
              : data == null
              ? const ListSkeleton()
              : rows.isEmpty
              ? Center(
                  child: Text(
                    'No lettings match',
                    style: TextStyle(
                      fontFamily: 'Besley',
                      fontSize: 18,
                      color: c.muted,
                    ),
                  ),
                )
              : Focus(
                  focusNode: _focus,
                  onKeyEvent: (n, e) => _key(n, e, rows),
                  child: ListView.builder(
                    key: const Key('lettings-list'),
                    controller: _scroll,
                    itemExtent: rowHeight,
                    padding: const EdgeInsets.only(bottom: Space.dockSafe),
                    itemCount: rows.length,
                    itemBuilder: (context, i) => _Row(
                      row: rows[i],
                      selected: rows[i].view.ref == widget.selected,
                      cursor: _focus.hasFocus && i == _cursor,
                      onTap: () {
                        _cursor = i;
                        _focus.requestFocus();
                        context.go('/lettings/${rows[i].view.ref}');
                      },
                    ),
                  ),
                ),
        ),
      ],
    );
  }
}

class _Row extends StatelessWidget {
  const _Row({
    required this.row,
    required this.selected,
    required this.cursor,
    required this.onTap,
  });

  final BoardRow row;
  final bool selected;
  final bool cursor;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.tubali;
    final (label, tone) = rowChip(row);
    final who = [
      if ((row.view.tenantName ?? '').isNotEmpty) row.view.tenantName!,
      if ((row.myRole ?? '').isNotEmpty) row.myRole!,
    ].join(' · ');
    return Semantics(
      button: true,
      selected: selected,
      label: '${row.title}, ${row.view.totalHoldDisplay}, $label',
      excludeSemantics: true,
      child: MouseRegion(
        cursor: SystemMouseCursors.click,
        child: RingInkWell(
          key: Key('row-${row.view.ref}'),
          onTap: onTap,
          hoverColor: c.brandSoft.withValues(alpha: .5),
          child: Container(
            padding: const EdgeInsets.symmetric(
              horizontal: Space.s4,
              vertical: Space.s3,
            ),
            decoration: BoxDecoration(
              color: selected ? c.brandSoft : null,
              border: Border(
                bottom: BorderSide(color: c.hair),
                left: BorderSide(
                  color: selected ? c.brandInk : Colors.transparent,
                  width: 3,
                ),
              ),
              boxShadow: cursor
                  ? [BoxShadow(color: c.ring, spreadRadius: 2)]
                  : null,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisAlignment: MainAxisAlignment.center,
              spacing: Space.s2,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        row.title,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontWeight: FontWeight.w700,
                          color: c.ink,
                        ),
                      ),
                    ),
                    const SizedBox(width: Space.s2),
                    Text(
                      row.view.totalHoldDisplay.replaceFirst(
                        RegExp(r'\.00$'),
                        '',
                      ),
                      style: TextStyle(
                        fontFamily: 'IBM Plex Mono',
                        fontFamilyFallback: const ['Noto Sans Naira'],
                        fontWeight: FontWeight.w700,
                        color: c.ink,
                      ),
                    ),
                  ],
                ),
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        who.isEmpty ? row.view.ref : who,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(fontSize: 12, color: c.muted),
                      ),
                    ),
                    const SizedBox(width: Space.s2),
                    ConstrainedBox(
                      constraints: const BoxConstraints(maxWidth: 220),
                      child: MockChip(label, tone: tone),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
