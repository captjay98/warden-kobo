import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/explore/data/listing_models.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:material_ui/material_ui.dart';

/// Screen 06 — Explore Flats (MG-R3), wired to `GET /api/v1/listings`.
///
/// Two tiers in one feed: Verified Flats (Tier 1, from the server's ranked query) and External ·
/// Unverified listings (Tier 2). Every card shows the honest all-in Year-1 total — mandatory fees are
/// never hidden. The filters are sent to the server; the app never ranks or prices anything itself.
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
      setState(() => _error = e.message);
    } catch (_) {
      setState(
        () => _error = 'We could not load flats right now. Pull to try again.',
      );
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  void _selectState(String? state) {
    setState(
      () => _filters = _filters.copyWith(
        state: state,
        clearState: state == null,
        verifiedOnly: _filters.verifiedOnly,
      ),
    );
    _load();
  }

  void _toggleVerified() {
    setState(
      () => _filters = _filters.copyWith(
        state: _filters.state,
        verifiedOnly: !_filters.verifiedOnly,
      ),
    );
    _load();
  }

  @override
  Widget build(BuildContext context) {
    final listings = _listings;
    return TubaliFormScaffold(
      kicker: 'Explore Flats',
      subtitle: 'Verified holds & external listings',
      pill: _filters.verifiedOnly ? 'Verified only' : null,
      body: [
        TubaliCard(
          children: [
            const Text('Where are you looking?', style: AppTextStyles.title),
            const SizedBox(height: TubaliTokens.s3),
            Wrap(
              spacing: TubaliTokens.s2,
              runSpacing: TubaliTokens.s2,
              children: [
                for (final entry in const {
                  'KD': 'Kaduna',
                  'FC': 'Abuja',
                  'LA': 'Lagos',
                }.entries)
                  TubaliSelectPill(
                    key: Key('explore.state.${entry.key}'),
                    label: entry.value,
                    selected: _filters.state == entry.key,
                    onTap: () => _selectState(
                      _filters.state == entry.key ? null : entry.key,
                    ),
                  ),
                TubaliSelectPill(
                  key: const Key('explore.verifiedOnly'),
                  label: 'Verified only',
                  selected: _filters.verifiedOnly,
                  onTap: _toggleVerified,
                ),
              ],
            ),
          ],
        ),
        const SizedBox(height: TubaliTokens.s3),
        if (_loading)
          const _ExploreStatus(
            key: Key('explore.loading'),
            text: 'Loading flats…',
          )
        else if (_error != null)
          TubaliRuleStrip(
            key: const Key('explore.error'),
            title: 'Could not load flats',
            detail: _error!,
            tone: TubaliRuleTone.stop,
          )
        else if (listings == null || listings.isEmpty)
          const TubaliRuleStrip(
            key: Key('explore.empty'),
            title: 'No flats match yet',
            detail: 'Try another state, or post your own flat in 20 seconds.',
          )
        else
          for (final listing in listings) ...[
            _ListingCard(listing: listing),
            const SizedBox(height: TubaliTokens.s3),
          ],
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

/// One Explore card: the tier badge, the location, and the honest all-in Year-1 total.
class _ListingCard extends StatelessWidget {
  const _ListingCard({required this.listing});

  final Listing listing;

  @override
  Widget build(BuildContext context) {
    return Card(
      key: Key('explore.card.${listing.id}'),
      child: InkWell(
        borderRadius: BorderRadius.circular(TubaliTokens.rMd),
        onTap: () => context.push('/explore/${listing.id}'),
        child: Padding(
          padding: const EdgeInsets.all(TubaliTokens.s4),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Text(listing.title, style: AppTextStyles.title),
                  ),
                  _TierBadge(listing: listing),
                ],
              ),
              const SizedBox(height: TubaliTokens.s1),
              Text(listing.locationLine, style: AppTextStyles.caption),
              const SizedBox(height: TubaliTokens.s3),
              Row(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('All-in, Year 1', style: AppTextStyles.caption),
                        Text(
                          listing.totalYearOneDisplay,
                          style: AppTextStyles.monoAmount,
                        ),
                      ],
                    ),
                  ),
                  Text(
                    'Rent ${listing.rentDisplay}',
                    style: AppTextStyles.caption,
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// The honest tier badge — never colour alone; the label always says the tier (state rule).
class _TierBadge extends StatelessWidget {
  const _TierBadge({required this.listing});

  final Listing listing;

  @override
  Widget build(BuildContext context) {
    final verified = listing.isVerified;
    final background = verified
        ? TubaliTokens.okSoft
        : (listing.isExternal
              ? TubaliTokens.paperWarm
              : TubaliTokens.brassSoft);
    final border = verified
        ? TubaliTokens.ok
        : (listing.isExternal ? TubaliTokens.edge : TubaliTokens.brass);

    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: TubaliTokens.s2,
        vertical: TubaliTokens.s1,
      ),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(TubaliTokens.rPill),
        border: Border.all(color: border),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(
            verified ? Icons.verified_outlined : Icons.info_outline,
            size: 14,
            color: verified ? TubaliTokens.ok : TubaliTokens.muted,
          ),
          const SizedBox(width: TubaliTokens.s1),
          Text(listing.tierLabel, style: AppTextStyles.caption),
        ],
      ),
    );
  }
}

class _ExploreStatus extends StatelessWidget {
  const _ExploreStatus({super.key, required this.text});

  final String text;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.all(TubaliTokens.s4),
    child: Center(child: Text(text, style: AppTextStyles.caption)),
  );
}
