import 'package:maigida_mobile/core/widgets/ring_ink_well.dart';
import 'dart:async';

import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/features/explore/data/listing_models.dart';
import 'package:maigida_mobile/features/states/states.dart';
import 'package:maigida_mobile/features/web/data/phase2_repository.dart';
import 'package:maigida_mobile/features/explore/presentation/widgets/listing_photo_view.dart';
import 'package:maigida_mobile/features/web/presentation/today_board.dart';
import 'package:maigida_mobile/features/web/providers/web_providers.dart';
import 'package:material_ui/material_ui.dart';

/// The server ranks verified flats first. The wide page can reorder what it was sent; it never prices anything.
List<Listing> sortListings(List<Listing> rows, String sort) {
  final copy = [...rows];
  switch (sort) {
    case 'total_asc':
      copy.sort((a, b) => a.totalYearOneMinor.compareTo(b.totalYearOneMinor));
    case 'rent_asc':
      copy.sort((a, b) => a.rentMinor.compareTo(b.rentMinor));
  }
  return copy;
}

/// Explore Flats at 600 dp and up: a filter sidebar and a grid of cards. The filters live in the page link
/// (`/explore?state=KD&beds=2`), so Back, Forward and a pasted link give the same list. Reads only.
class ExploreWorkspace extends ConsumerWidget {
  const ExploreWorkspace({super.key, required this.filters});

  final ExploreFilters filters;

  void _go(BuildContext context, ExploreFilters next) =>
      context.go(next.toUri());

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final layout = LayoutClass.ofContext(context);
    final feed = ref.watch(exploreFeedProvider(filters));
    final sidebar = _Sidebar(
      filters: filters,
      onChanged: (f) => _go(context, f),
    );
    final results = _Results(
      filters: filters,
      feed: feed,
      onChanged: (f) => _go(context, f),
      onRetry: () => ref.invalidate(exploreFeedProvider(filters)),
    );
    if (layout == LayoutClass.workspace) {
      return Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(width: 300, child: sidebar),
          Expanded(child: results),
        ],
      );
    }
    // Tablet: the filters sit above the grid and fold away.
    return Column(
      children: [
        _FoldedFilters(filters: filters, child: sidebar),
        Expanded(child: results),
      ],
    );
  }
}

class _FoldedFilters extends StatefulWidget {
  const _FoldedFilters({required this.filters, required this.child});

  final ExploreFilters filters;
  final Widget child;

  @override
  State<_FoldedFilters> createState() => _FoldedFiltersState();
}

class _FoldedFiltersState extends State<_FoldedFilters> {
  bool _open = false;

  @override
  Widget build(BuildContext context) {
    final n =
        widget.filters.activeCount + (widget.filters.state == null ? 0 : 1);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(Space.s5, 0, Space.s5, Space.s2),
          child: OutlinedButton.icon(
            key: const Key('explore-filters-toggle'),
            style: compactOutlined,
            onPressed: () => setState(() => _open = !_open),
            icon: const Icon(Icons.tune),
            label: Text(n == 0 ? 'Filters' : 'Filters ($n)'),
          ),
        ),
        if (_open)
          ConstrainedBox(
            constraints: const BoxConstraints(maxHeight: 420),
            child: widget.child,
          ),
      ],
    );
  }
}

class _Sidebar extends ConsumerStatefulWidget {
  const _Sidebar({required this.filters, required this.onChanged});

  final ExploreFilters filters;
  final ValueChanged<ExploreFilters> onChanged;

  @override
  ConsumerState<_Sidebar> createState() => _SidebarState();
}

class _SidebarState extends ConsumerState<_Sidebar> {
  late final _city = TextEditingController(text: widget.filters.city ?? '');
  late final _min = TextEditingController(
    text: _naira(widget.filters.minTotalYearOneMinor),
  );
  late final _max = TextEditingController(
    text: _naira(widget.filters.maxTotalYearOneMinor),
  );
  final _stateSearch = TextEditingController();
  Timer? _debounce;

  static String _naira(int? minor) => minor == null ? '' : '${minor ~/ 100}';

  @override
  void didUpdateWidget(_Sidebar old) {
    super.didUpdateWidget(old);
    // Back and Forward change the link under the fields.
    final f = widget.filters;
    if (f != old.filters) {
      _sync(_city, f.city ?? '');
      _sync(_min, _naira(f.minTotalYearOneMinor));
      _sync(_max, _naira(f.maxTotalYearOneMinor));
    }
  }

  void _sync(TextEditingController c, String v) {
    if (c.text.trim() != v) {
      c.text = v;
    }
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _city.dispose();
    _min.dispose();
    _max.dispose();
    _stateSearch.dispose();
    super.dispose();
  }

  int? _whole(String v) {
    final digits = v.replaceAll(RegExp(r'[^0-9]'), '');
    return digits.isEmpty ? null : int.tryParse(digits);
  }

  /// Applies the text fields to the link after a short pause, or at once on Enter.
  void _applyText({bool now = false}) {
    _debounce?.cancel();
    void run() {
      final f = widget.filters;
      final city = _city.text.trim();
      final min = _whole(_min.text);
      final max = _whole(_max.text);
      widget.onChanged(
        ExploreFilters(
          state: f.state,
          city: city.isEmpty ? null : city,
          bedrooms: f.bedrooms,
          minTotalYearOneMinor: min == null ? null : min * 100,
          maxTotalYearOneMinor: max == null ? null : max * 100,
          verifiedOnly: f.verifiedOnly,
          sort: f.sort,
        ),
      );
    }

    if (now) {
      run();
    } else {
      _debounce = Timer(const Duration(milliseconds: 500), run);
    }
  }

  @override
  Widget build(BuildContext context) {
    final f = widget.filters;
    final t = context.tubali;
    final counts = ref.watch(stateCountsProvider);
    final label = TextStyle(
      fontSize: 12,
      fontWeight: FontWeight.w700,
      color: t.muted,
    );
    return FocusTraversalGroup(
      child: ListView(
        key: const Key('explore-sidebar'),
        padding: const EdgeInsets.fromLTRB(
          Space.s5,
          0,
          Space.s4,
          Space.dockSafe,
        ),
        children: [
          Text('State', style: label),
          const SizedBox(height: Space.s2),
          _StateCombobox(
            selected: f.state,
            counts: counts,
            search: _stateSearch,
            onPick: (code) => widget.onChanged(
              code == null
                  ? f.copyWith(clearState: true)
                  : f.copyWith(state: code),
            ),
          ),
          const SizedBox(height: Space.s5),
          Text('City or estate', style: label),
          const SizedBox(height: Space.s2),
          TextField(
            key: const Key('explore-city'),
            controller: _city,
            decoration: const InputDecoration(hintText: 'e.g. Barnawa'),
            onChanged: (_) => _applyText(),
            onSubmitted: (_) => _applyText(now: true),
          ),
          const SizedBox(height: Space.s5),
          Text('Bedrooms', style: label),
          const SizedBox(height: Space.s2),
          Wrap(
            spacing: Space.s2,
            runSpacing: Space.s2,
            children: [
              for (final b in const [null, 1, 2, 3, 4])
                ChoiceChip(
                  key: Key('explore-beds-${b ?? 'any'}'),
                  label: Text(b == null ? 'Any' : (b == 4 ? '4+' : '$b')),
                  selected: f.bedrooms == b,
                  onSelected: (_) => widget.onChanged(
                    b == null
                        ? f.copyWith(clearBedrooms: true)
                        : f.copyWith(bedrooms: b),
                  ),
                ),
            ],
          ),
          const SizedBox(height: Space.s5),
          Text('All-in budget (₦, year one)', style: label),
          const SizedBox(height: Space.s2),
          Row(
            spacing: Space.s2,
            children: [
              Expanded(
                child: TextField(
                  key: const Key('explore-min'),
                  controller: _min,
                  keyboardType: TextInputType.number,
                  inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                  decoration: const InputDecoration(hintText: 'From'),
                  onChanged: (_) => _applyText(),
                  onSubmitted: (_) => _applyText(now: true),
                ),
              ),
              Expanded(
                child: TextField(
                  key: const Key('explore-max'),
                  controller: _max,
                  keyboardType: TextInputType.number,
                  inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                  decoration: const InputDecoration(hintText: 'To'),
                  onChanged: (_) => _applyText(),
                  onSubmitted: (_) => _applyText(now: true),
                ),
              ),
            ],
          ),
          const SizedBox(height: Space.s5),
          SwitchListTile(
            key: const Key('explore-verified'),
            contentPadding: EdgeInsets.zero,
            title: const Text('Verified flats only'),
            value: f.verifiedOnly,
            onChanged: (v) => widget.onChanged(f.copyWith(verifiedOnly: v)),
          ),
          const SizedBox(height: Space.s4),
          TextButton(
            key: const Key('explore-clear'),
            onPressed: f.toUri() == '/explore'
                ? null
                : () => widget.onChanged(const ExploreFilters()),
            child: const Text('Clear all filters'),
          ),
        ],
      ),
    );
  }
}

/// A state picker you type into: the list narrows as you type, each row shows how many flats are available.
class _StateCombobox extends StatefulWidget {
  const _StateCombobox({
    required this.selected,
    required this.counts,
    required this.search,
    required this.onPick,
  });

  final String? selected;
  final AsyncValue<List<StateCount>> counts;
  final TextEditingController search;
  final ValueChanged<String?> onPick;

  @override
  State<_StateCombobox> createState() => _StateComboboxState();
}

class _StateComboboxState extends State<_StateCombobox> {
  @override
  Widget build(BuildContext context) {
    final t = context.tubali;
    final all =
        widget.counts.value ??
        [
          for (final s in kTopStates)
            StateCount(code: s.code, name: s.name, count: 0),
        ];
    final q = widget.search.text.trim().toLowerCase();
    final rows = [
      for (final s in all)
        if (q.isEmpty ||
            s.name.toLowerCase().contains(q) ||
            s.code.toLowerCase() == q)
          s,
    ];
    final withCounts = widget.counts.hasValue;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Semantics(
          label: 'State',
          textField: true,
          child: TextField(
            key: const Key('explore-state-search'),
            controller: widget.search,
            decoration: InputDecoration(
              hintText: widget.selected == null
                  ? 'Search states'
                  : (exploreStates[widget.selected] ?? widget.selected),
              prefixIcon: const Icon(Icons.search),
            ),
            onChanged: (_) => setState(() {}),
          ),
        ),
        const SizedBox(height: Space.s2),
        Material(
          color: t.paper,
          shape: RoundedRectangleBorder(
            side: BorderSide(color: t.hair),
            borderRadius: BorderRadius.circular(TubaliTokens.rMd),
          ),
          clipBehavior: Clip.antiAlias,
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxHeight: 220),
            child: rows.isEmpty
                ? Padding(
                    padding: const EdgeInsets.all(Space.s4),
                    child: Text(
                      'No state by that name',
                      style: TextStyle(color: t.muted, fontSize: 13),
                    ),
                  )
                : ListView(
                    shrinkWrap: true,
                    children: [
                      for (final s in rows)
                        ListTile(
                          key: Key('explore-state-${s.code}'),
                          dense: true,
                          selected: widget.selected == s.code,
                          selectedTileColor: t.brandSoft,
                          title: Text(s.name),
                          trailing: withCounts
                              ? Text(
                                  '${s.count}',
                                  style: TextStyle(
                                    fontFamily: 'IBM Plex Mono',
                                    fontSize: 12,
                                    color: t.muted,
                                  ),
                                )
                              : null,
                          onTap: () => widget.onPick(
                            widget.selected == s.code ? null : s.code,
                          ),
                        ),
                    ],
                  ),
          ),
        ),
        if (widget.counts.hasError)
          Padding(
            padding: const EdgeInsets.only(top: Space.s2),
            child: Text(
              'Counts did not load. The three main states are shown.',
              style: TextStyle(color: t.muted, fontSize: 12),
            ),
          ),
      ],
    );
  }
}

class _Results extends StatelessWidget {
  const _Results({
    required this.filters,
    required this.feed,
    required this.onChanged,
    required this.onRetry,
  });

  final ExploreFilters filters;
  final AsyncValue<List<Listing>> feed;
  final ValueChanged<ExploreFilters> onChanged;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final t = context.tubali;
    final rows = feed.value;
    final showing = rows != null && !feed.isLoading;
    return CustomScrollView(
      slivers: [
        SliverPadding(
          padding: const EdgeInsets.fromLTRB(Space.s4, 0, Space.s5, Space.s4),
          sliver: SliverToBoxAdapter(
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Semantics(
                        liveRegion: true,
                        child: Text(
                          showing
                              ? '${rows.length} flat${rows.length == 1 ? '' : 's'}'
                              : 'Looking for flats…',
                          key: const Key('explore-count'),
                          style: const TextStyle(
                            fontFamily: 'Besley',
                            fontSize: 22,
                          ),
                        ),
                      ),
                      Text(
                        filters.summary,
                        style: TextStyle(fontSize: 12, color: t.muted),
                      ),
                    ],
                  ),
                ),
                SizedBox(
                  width: 240,
                  child: DropdownButton<String>(
                    key: const Key('explore-sort'),
                    isExpanded: true,
                    value: filters.sort,
                    underline: const SizedBox.shrink(),
                    items: [
                      for (final e in exploreSorts.entries)
                        DropdownMenuItem(
                          value: e.key,
                          child: Text(e.value, overflow: TextOverflow.ellipsis),
                        ),
                    ],
                    onChanged: (v) =>
                        v == null ? null : onChanged(filters.copyWith(sort: v)),
                  ),
                ),
              ],
            ),
          ),
        ),
        if (feed.hasError && !feed.isLoading)
          SliverToBoxAdapter(
            child: _Note(
              key: const Key('explore-error'),
              title: 'Could not load flats',
              detail: feed.error is ApiFailure
                  ? (feed.error as ApiFailure).message
                  : 'We could not load flats right now.',
              action: OutlinedButton(
                key: const Key('explore-retry'),
                style: compactOutlined,
                onPressed: onRetry,
                child: const Text('Try again'),
              ),
            ),
          )
        else if (!showing)
          SliverPadding(
            padding: const EdgeInsets.fromLTRB(
              Space.s4,
              0,
              Space.s5,
              Space.dockSafe,
            ),
            sliver: SliverGrid.builder(
              key: const Key('explore-loading'),
              gridDelegate: _gridDelegate,
              itemCount: 6,
              itemBuilder: (_, _) => DecoratedBox(
                decoration: BoxDecoration(
                  color: t.plasterDeep,
                  borderRadius: BorderRadius.circular(TubaliTokens.rLg),
                ),
              ),
            ),
          )
        else if (rows.isEmpty)
          SliverToBoxAdapter(
            child: _Note(
              key: const Key('explore-empty'),
              title: 'No flats match yet',
              detail:
                  'Try another state or a wider budget, or post your own flat.',
              action: OutlinedButton(
                key: const Key('explore-empty-clear'),
                style: compactOutlined,
                onPressed: () => onChanged(const ExploreFilters()),
                child: const Text('Clear filters'),
              ),
            ),
          )
        else
          SliverPadding(
            padding: const EdgeInsets.fromLTRB(
              Space.s4,
              0,
              Space.s5,
              Space.dockSafe,
            ),
            sliver: SliverGrid.builder(
              gridDelegate: _gridDelegate,
              itemCount: rows.length,
              itemBuilder: (context, i) {
                final sorted = sortListings(rows, filters.sort);
                return ListingCard(listing: sorted[i]);
              },
            ),
          ),
      ],
    );
  }
}

const _gridDelegate = SliverGridDelegateWithMaxCrossAxisExtent(
  maxCrossAxisExtent: 340,
  mainAxisExtent: 372,
  crossAxisSpacing: Space.s4,
  mainAxisSpacing: Space.s4,
);

class _Note extends StatelessWidget {
  const _Note({
    super.key,
    required this.title,
    required this.detail,
    this.action,
  });

  final String title;
  final String detail;
  final Widget? action;

  @override
  Widget build(BuildContext context) {
    final t = context.tubali;
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        Space.s4,
        Space.s4,
        Space.s5,
        Space.dockSafe,
      ),
      child: Container(
        padding: const EdgeInsets.all(Space.s5),
        decoration: BoxDecoration(
          color: t.paper,
          border: Border.all(color: t.hair),
          borderRadius: BorderRadius.circular(TubaliTokens.rLg),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              title,
              style: const TextStyle(fontFamily: 'Besley', fontSize: 18),
            ),
            const SizedBox(height: Space.s2),
            Text(detail, style: TextStyle(color: t.muted)),
            if (action != null) ...[const SizedBox(height: Space.s4), action!],
          ],
        ),
      ),
    );
  }
}

/// One flat in the grid. The picture tile is a letter and "No photo yet": real listings have no photo to show.
class ListingCard extends StatelessWidget {
  const ListingCard({super.key, required this.listing});

  final Listing listing;

  String get _lister {
    final by = listing.listedBy;
    final ll = listing.landlord;
    if (listing.isExternal) {
      final src = listing.sourceName.isEmpty
          ? (by?.name ?? 'an outside site')
          : listing.sourceName;
      return 'From $src · not checked by MaiGida';
    }
    final parts = [
      if (by != null && by.name.isNotEmpty)
        'Listed by ${by.name}${by.roleLabel.isEmpty ? '' : ' (${by.roleLabel})'}',
      if (ll != null && ll.name.isNotEmpty && ll.name != by?.name)
        'Landlord ${ll.name}',
    ];
    return parts.isEmpty ? 'Lister not shown' : parts.join(' · ');
  }

  @override
  Widget build(BuildContext context) {
    final t = context.tubali;
    final letter = listing.title.isEmpty
        ? '?'
        : listing.title.characters.first.toUpperCase();
    final allIn = listing.allInDisplay.isEmpty
        ? listing.totalYearOneDisplay
        : listing.allInDisplay;
    return Semantics(
      container: true,
      label: '${listing.title}, ${listing.tierLabel}, all-in $allIn',
      child: Material(
        color: t.paper,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(TubaliTokens.rLg),
          side: BorderSide(color: t.hair),
        ),
        clipBehavior: Clip.antiAlias,
        child: RingInkWell(
          key: Key('explore-card-${listing.id}'),
          onTap: () => context.push('/explore/${listing.id}'),
          focusColor: t.brandSoft,
          hoverColor: t.brandSoft.withValues(alpha: 0.5),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Container(
                height: 120,
                color: t.plasterDeep,
                child: Stack(
                  children: [
                    if (listing.photos.isEmpty)
                    Center(
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            letter,
                            style: TextStyle(
                              fontFamily: 'Besley',
                              fontSize: 40,
                              color: t.brandInk,
                            ),
                          ),
                          Text(
                            'No photo yet',
                            style: TextStyle(fontSize: 12, color: t.muted),
                          ),
                        ],
                      ),
                    )
                    else
                      Positioned.fill(
                        child: ListingPhotoView(
                          key: Key('explore-card-photo-${listing.id}'),
                          url: listing.photos.first.url,
                          fallback: Center(
                            child: Text(
                              letter,
                              style: TextStyle(
                                fontFamily: 'Besley',
                                fontSize: 40,
                                color: t.brandInk,
                              ),
                            ),
                          ),
                        ),
                      ),
                    Positioned(
                      left: Space.s3,
                      top: Space.s3,
                      child: _Tag(listing.pictureTag),
                    ),
                  ],
                ),
              ),
              Padding(
                padding: const EdgeInsets.all(Space.s4),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Wrap(
                      spacing: Space.s2,
                      runSpacing: Space.s1,
                      children: [
                        _Tag(
                          listing.tierLabel,
                          fill: listing.isVerified ? t.okSoft : t.brassSoft,
                          ink: listing.isVerified ? t.okInk : t.brassInk,
                        ),
                      ],
                    ),
                    const SizedBox(height: Space.s2),
                    Text(
                      listing.title,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w700,
                        height: 1.3,
                      ),
                    ),
                    Text(
                      listing.rowLocationLine,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(fontSize: 13, color: t.muted),
                    ),
                    const SizedBox(height: Space.s2),
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                allIn,
                                key: Key('explore-allin-${listing.id}'),
                                style: const TextStyle(
                                  fontFamily: 'Besley',
                                  fontSize: 20,
                                ),
                              ),
                              Text(
                                'all-in, year one',
                                style: TextStyle(fontSize: 11, color: t.muted),
                              ),
                            ],
                          ),
                        ),
                        Text(
                          'Rent ${listing.rentDisplay}',
                          style: TextStyle(fontSize: 12, color: t.muted),
                        ),
                      ],
                    ),
                    const SizedBox(height: Space.s2),
                    Text(
                      _lister,
                      key: Key('explore-lister-${listing.id}'),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(fontSize: 12, color: t.muted),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _Tag extends StatelessWidget {
  const _Tag(this.text, {this.fill, this.ink});

  final String text;
  final Color? fill;
  final Color? ink;

  @override
  Widget build(BuildContext context) {
    final t = context.tubali;
    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: Space.s3,
        vertical: Space.s1,
      ),
      decoration: BoxDecoration(
        color: fill ?? t.paper,
        borderRadius: BorderRadius.circular(TubaliTokens.rPill),
      ),
      child: Text(
        text,
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w600,
          color: ink ?? t.inkSoft,
        ),
      ),
    );
  }
}
