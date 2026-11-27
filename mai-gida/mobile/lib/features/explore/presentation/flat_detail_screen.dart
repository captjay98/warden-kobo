import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/features/explore/data/listing_models.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:maigida_mobile/features/lettings/data/letting_models.dart';
import 'package:maigida_mobile/features/lettings/providers/lettings_providers.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:material_ui/material_ui.dart';

/// Screen 07 — Flat Detail with One-Tap Lock / Invite (MG-R3), wired to
/// `GET /api/v1/listings/{id}`, `POST /api/v1/lettings` and `POST /api/v1/listings/import`.
///
/// A Direct/Verified listing offers One-Tap Lock: the app drafts the letting through the real API and
/// the server is the sole authority on who may draft and whether the fees pass the State Rule Pack.
/// An External · Unverified listing offers the one-tap "Invite to MaiGida Hold": the pasted listing
/// runs through the importer and returns a `/l/{token}` WhatsApp invite.
class FlatDetailScreen extends ConsumerStatefulWidget {
  const FlatDetailScreen({super.key, required this.listingId});

  final int listingId;

  @override
  ConsumerState<FlatDetailScreen> createState() => _FlatDetailScreenState();
}

class _FlatDetailScreenState extends ConsumerState<FlatDetailScreen> {
  Listing? _listing;
  Letting? _locked;
  bool _busy = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final listing = await ref
          .read(exploreRepositoryProvider)
          .find(widget.listingId);
      if (!mounted) {
        return;
      }
      setState(() => _listing = listing);
    } on ApiFailure catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(() => _error = 'We could not open this flat. Please try again.');
    }
  }

  Future<void> _lock() async {
    final listing = _listing;
    final viewer = ref.read(authSessionProvider);
    if (listing == null) {
      return;
    }
    if (viewer == null) {
      setState(() => _error = 'Sign in to lock this flat.');
      return;
    }

    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final today = DateTime.now();
      final letting = await ref
          .read(lettingsRepositoryProvider)
          .draft(
            // No tenant named: the signed-in member locks the flat for themselves (the server makes them the tenant).
            listingId: listing.id,
            tenancyStartDate: _dateOnly(today),
            tenancyEndDate: _dateOnly(
              DateTime(today.year + 1, today.month, today.day),
            ),
          );
      setState(() => _locked = letting);
    } on ApiFailure catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(() => _error = 'We could not lock this flat. Please try again.');
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  Future<void> _invite() async {
    final listing = _listing;
    if (listing == null) {
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final text =
          '${listing.title}. ${listing.locationLine}. Rent ${listing.rentDisplay}, '
          'agency ${listing.agencyFeeDisplay}, legal ${listing.legalFeeDisplay}, caution ${listing.cautionDisplay}.';
      final result = await ref
          .read(quotesRepositoryProvider)
          .importListing(
            text,
            state: listing.state,
            sourceUrl: listing.sourceUrl.isEmpty ? null : listing.sourceUrl,
            listingId: listing.id,
          );
      if (!mounted) {
        return;
      }
      context.push(
        AppRoutes.guestInvite.replaceFirst(':token', result.invite.token),
        extra: InviteShare(
          url: result.invite.url,
          token: result.invite.token,
          message: result.invite.message,
          title: listing.title,
          flat: result.invite.flat,
          location: result.invite.location ?? listing.locationLine,
          verified: result.invite.verified,
          amountDisplay: listing.totalYearOneDisplay,
          factLine: 'MaiGida hold protects you until you test the keys.',
        ),
      );
    } on ApiFailure catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(
        () => _error = 'We could not create an invite. Please try again.',
      );
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  static String _dateOnly(DateTime date) =>
      '${date.year.toString().padLeft(4, '0')}-${date.month.toString().padLeft(2, '0')}-${date.day.toString().padLeft(2, '0')}';

  @override
  Widget build(BuildContext context) {
    final listing = _listing;
    if (listing == null) {
      return TubaliFormScaffold(
        kicker: 'Flat Detail',
        subtitle: 'Loading the flat…',
        body: [
          if (_error != null)
            TubaliRuleStrip(
              key: const Key('flatDetail.error'),
              title: 'Could not open this flat',
              detail: _error!,
              tone: TubaliRuleTone.stop,
            )
          else
            const Center(
              child: Padding(
                padding: EdgeInsets.all(TubaliTokens.s6),
                child: Text('Loading…'),
              ),
            ),
        ],
        dock: TubaliThumbDock(
          primaryLabel: 'Close',
          onPrimaryPressed: () => context.pop(),
        ),
      );
    }

    final locked = _locked;
    return TubaliFormScaffold(
      kicker: 'Flat Detail',
      subtitle: listing.locationLine,
      pill: listing.tierLabel,
      body: [
        TubaliCard(
          children: [
            Text(listing.title, style: AppTextStyles.heading),
            const SizedBox(height: TubaliTokens.s1),
            Text(listing.streetAddress, style: AppTextStyles.caption),
            const SizedBox(height: TubaliTokens.s3),
            _MoneyLine(label: 'Annual rent', value: listing.rentDisplay),
            _MoneyLine(label: 'Agency fee', value: listing.agencyFeeDisplay),
            _MoneyLine(label: 'Legal fee', value: listing.legalFeeDisplay),
            _MoneyLine(label: 'Caution deposit', value: listing.cautionDisplay),
            const Divider(height: TubaliTokens.s5),
            _MoneyLine(
              label: 'All-in, Year 1',
              value: listing.totalYearOneDisplay,
              strong: true,
            ),
            if (listing.isExternal && listing.sourceName.isNotEmpty) ...[
              const SizedBox(height: TubaliTokens.s2),
              Text(
                'Source: ${listing.sourceName}',
                style: AppTextStyles.caption,
              ),
            ],
          ],
        ),
        const SizedBox(height: TubaliTokens.s3),
        if (listing.isExternal)
          const TubaliRuleStrip(
            key: Key('flatDetail.externalNote'),
            title: 'External listing — not verified by MaiGida',
            detail:
                'Invite the agent to a MaiGida hold so your rent is protected.',
            tone: TubaliRuleTone.brass,
          )
        else
          const TubaliRuleStrip(
            key: Key('flatDetail.directNote'),
            title: 'One-tap lock, held by MaiGida',
            detail: 'Your rent stays held until you test the keys at handover.',
          ),
        if (locked != null) ...[
          const SizedBox(height: TubaliTokens.s3),
          TubaliRuleStrip(
            key: const Key('flatDetail.locked'),
            title: 'Locked — deed ${locked.ref} drafted',
            detail:
                'Total held ${locked.totalHoldDisplay}. The landlord signs next.',
          ),
        ],
        if (_error != null) ...[
          const SizedBox(height: TubaliTokens.s3),
          TubaliRuleStrip(
            key: const Key('flatDetail.error'),
            title: 'That did not work',
            detail: _error!,
            tone: TubaliRuleTone.stop,
          ),
        ],
      ],
      dock: TubaliThumbDock(
        primaryKey: Key(
          listing.isExternal ? 'flatDetail.invite' : 'flatDetail.lock',
        ),
        primaryLabel: listing.isExternal
            ? (_busy ? 'Preparing invite…' : 'Invite agent to MaiGida Hold')
            : (_busy ? 'Locking…' : 'One-tap lock this flat'),
        onPrimaryPressed: (_busy || locked != null)
            ? null
            : (listing.isExternal ? _invite : _lock),
        secondaryKey: const Key('flatDetail.back'),
        secondaryLabel: 'Back to Explore',
        onSecondaryPressed: () => context.pop(),
      ),
    );
  }
}

class _MoneyLine extends StatelessWidget {
  const _MoneyLine({
    required this.label,
    required this.value,
    this.strong = false,
  });

  final String label;
  final String value;
  final bool strong;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: TubaliTokens.s1),
    child: Row(
      children: [
        Expanded(
          child: Text(
            label,
            style: strong ? AppTextStyles.title : AppTextStyles.caption,
          ),
        ),
        Text(
          value,
          style: strong
              ? AppTextStyles.monoAmount
              : AppTextStyles.monoCode.copyWith(fontSize: 16, letterSpacing: 1),
        ),
      ],
    ),
  );
}
