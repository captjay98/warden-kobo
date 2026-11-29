import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/features/web/presentation/explore_workspace.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/explore/data/listing_models.dart';
import 'package:maigida_mobile/features/explore/presentation/explore_filters_sheet.dart';
import 'package:maigida_mobile/features/explore/presentation/widgets/browse_parts.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:material_ui/material_ui.dart';

/// Explore Flats (E1-E3 in `docs/ui/mocks/mai-gida-browse.html`, MG-R3), wired to `GET /api/v1/listings`.
///
/// Two tiers in one feed: Verified Flats (Tier 1, from the server's ranked query) and External ·
/// Unverified listings (Tier 2). Every row shows the honest all-in Year-1 total; mandatory fees are
/// never hidden. The filters are sent to the server; the app never ranks or prices anything itself.
/// The `/explore` route: the wide workspace at 600 dp and up (filters in the page link), the phone screen below.
class ExploreRoute extends StatelessWidget {
  const ExploreRoute({super.key, required this.query});

  final Map<String, String> query;

  @override
  Widget build(BuildContext context) => LayoutClass.ofContext(context).isWide
      ? ExploreWorkspace(filters: ExploreFilters.fromQuery(query))
      : const ExploreScreen();
}

class ExploreScreen extends ConsumerStatefulWidget {
  const ExploreScreen({super.key});

  @override
  ConsumerState<ExploreScreen> createState() => _ExploreScreenState();
}

class _ExploreScreenState extends ConsumerState<ExploreScreen> {
  ExploreFilters _filters = const ExploreFilters();

  List<Listing>? _listings;
  bool _loading = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final rows = await ref.read(exploreRepositoryProvider).explore(_filters);
      if (!mounted) {
        return;
      }
      setState(() => _listings = rows);
    } on ApiFailure catch (e) {
      if (mounted) {
        setState(() => _error = e.message);
      }
    } catch (_) {
      if (mounted) {
        setState(() => _error = 'We could not load flats right now.');
      }
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  void _apply(ExploreFilters next) {
    setState(() => _filters = next);
    _load();
  }

  void _selectState(String code) => _apply(
    _filters.state == code
        ? _filters.copyWith(clearState: true)
        : _filters.copyWith(state: code),
  );

  Future<void> _openFilters() async {
    final repo = ref.read(exploreRepositoryProvider);
    final chosen = await showExploreFilters(
      context,
      initial: _filters,
      count: (draft) async => (await repo.explore(draft)).length,
    );
    if (chosen != null && mounted) {
      _apply(chosen);
    }
  }

  @override
  Widget build(BuildContext context) {
    final listings = _listings;
    final showing = !_loading && _error == null && listings != null;
    final count = listings?.length ?? 0;

    return TubaliFormScaffold(
      icon: Icons.search,
      kicker: 'Explore Flats',
      subtitle: 'Verified holds & external listings',
      pill: showing ? '$count flat${count == 1 ? '' : 's'}' : null,
      alignTop: true,
      gap: 12,
      body: [
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          child: Row(
            spacing: 6,
            children: [
              BrowseFilterButton(
                key: const Key('explore.filters'),
                label: 'Filters',
                filters: true,
                count: _filters.activeCount,
                onTap: _openFilters,
              ),
              for (final entry in exploreStates.entries)
                BrowseFilterButton(
                  key: Key('explore.state.${entry.key}'),
                  label: entry.value,
                  on: _filters.state == entry.key,
                  onTap: () => _selectState(entry.key),
                ),
            ],
          ),
        ),
        if (showing)
          _ActiveLine(
            summary: _filters.summary,
            trailing: showing && count == 0 ? 'No flats' : 'Verified first',
          ),
        if (_loading)
          Padding(
            padding: EdgeInsets.all(TubaliTokens.s4),
            child: Center(
              child: Text(
                'Loading flats…',
                key: Key('explore.loading'),
                style: TextStyle(fontSize: 13, color: context.tubali.muted),
              ),
            ),
          )
        else if (_error != null) ...[
          BrowseRuleBox(
            key: const Key('explore.error'),
            title: 'Could not load flats',
            detail: _error!,
            tone: TubaliRuleTone.stop,
          ),
          OutlinedButton(
            key: const Key('explore.retry'),
            onPressed: _load,
            child: const Text('Try again'),
          ),
        ] else if (listings == null || listings.isEmpty) ...[
          BrowseEmpty(
            key: const Key('explore.empty'),
            title: 'No flats match yet',
            detail: 'Try another state, or post your own flat in 20 seconds.',
            action: OutlinedButton(
              key: const Key('explore.clear'),
              onPressed: () => _apply(const ExploreFilters()),
              child: const Text('Clear filters'),
            ),
          ),
          const BrowseRuleBox(
            title: "Have an agent's WhatsApp quote instead?",
            detail:
                'Paste it and MaiGida checks the fees against the state rules.',
            tone: TubaliRuleTone.brass,
          ),
        ] else
          for (final listing in listings)
            BrowseListingRow(
              key: Key('explore.card.${listing.id}'),
              title: listing.title,
              location: listing.rowLocationLine,
              chip: BrowseChip(
                listing.tierLabel,
                tone: listing.isVerified
                    ? BrowseChipTone.ok
                    : (listing.isExternal
                          ? BrowseChipTone.plain
                          : BrowseChipTone.brass),
              ),
              allIn: listing.totalYearOneDisplay,
              rent: listing.rentDisplay,
              external: listing.isExternal,
              photoUrl: listing.photos.isEmpty ? null : listing.photos.first.url,
              onTap: () => context.push('/explore/${listing.id}'),
            ),
      ],
      dock: TubaliThumbDock(
        primaryKey: const Key('explore.postFlat'),
        primaryLabel: 'Post a flat in 20 seconds',
        onPrimaryPressed: () => context.push(AppRoutes.postFlat),
        // The Check tab is gone (the mock's tabs are Lettings/Inbox/Bank/Settings), so the quote
        // checker is reached from here.
        secondaryKey: const Key('explore.checkQuote'),
        secondaryLabel: 'Check a WhatsApp quote',
        onSecondaryPressed: () => context.go(AppRoutes.checkQuote),
      ),
    );
  }
}

/// The mock's `.active-line`: what is filtered on the left, how it is ordered on the right (12 px muted).
class _ActiveLine extends StatelessWidget {
  const _ActiveLine({required this.summary, required this.trailing});

  final String summary;
  final String trailing;

  @override
  Widget build(BuildContext context) {
    final style = TextStyle(
      fontSize: 12,
      height: 1.4,
      color: context.tubali.muted,
    );
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      crossAxisAlignment: CrossAxisAlignment.start,
      spacing: 8,
      children: [
        Flexible(child: Text(summary, style: style)),
        Text(trailing, style: style),
      ],
    );
  }
}
