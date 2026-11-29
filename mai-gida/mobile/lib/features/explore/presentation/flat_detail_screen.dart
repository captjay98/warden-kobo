import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/features/explore/data/listing_models.dart';
import 'package:maigida_mobile/features/explore/presentation/widgets/browse_parts.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:maigida_mobile/features/lettings/data/letting_models.dart';
import 'package:maigida_mobile/features/lettings/presentation/mock_parts.dart';
import 'package:maigida_mobile/features/lettings/providers/lettings_providers.dart';
import 'package:maigida_mobile/features/lock/presentation/pay_parts.dart';
import 'package:maigida_mobile/features/explore/presentation/widgets/listing_photo_view.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:material_ui/material_ui.dart';

/// Flat Detail with One-Tap Lock / Invite (D1-D3 in `docs/ui/mocks/mai-gida-browse.html`, MG-R3.2, R3.6),
/// wired to `GET /api/v1/listings/{id}`, `POST /api/v1/quotes/check`, `POST /api/v1/lettings` and
/// `POST /api/v1/listings/import`.
///
/// A Direct/Verified listing offers One-Tap Lock: the app drafts the letting through the real API and
/// the server is the sole authority on who may draft and whether the fees pass the State Rule Pack.
/// An External · Unverified listing offers the one-tap "Invite to MaiGida Hold": the pasted listing
/// runs through the importer and returns a `/l/{token}` WhatsApp invite. The fee check runs once when
/// the page opens; the app only shows the server's words.
class FlatDetailScreen extends ConsumerStatefulWidget {
  const FlatDetailScreen({super.key, required this.listingId});

  final int listingId;

  @override
  ConsumerState<FlatDetailScreen> createState() => _FlatDetailScreenState();
}

class _FlatDetailScreenState extends ConsumerState<FlatDetailScreen> {
  Listing? _listing;
  QuoteAudit? _audit;
  Letting? _locked;
  bool _busy = false;
  String? _loadError;
  String? _error;
  int _photoRefreshes = 0;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _refreshPhotos() async {
    // Signed urls last 10 minutes: a photo that no longer loads means read the flat again, at most 3 times.
    if (_photoRefreshes >= 3) {
      return;
    }
    _photoRefreshes++;
    try {
      final fresh = await ref
          .read(exploreRepositoryProvider)
          .find(widget.listingId);
      if (mounted) {
        setState(() => _listing = fresh);
      }
    } catch (_) {
      // The page keeps its tile; a later open reads it again.
    }
  }

  Future<void> _load() async {
    setState(() => _loadError = null);
    try {
      final listing = await ref
          .read(exploreRepositoryProvider)
          .find(widget.listingId);
      if (!mounted) {
        return;
      }
      setState(() => _listing = listing);
      _checkFees(listing);
    } on ApiFailure catch (e) {
      if (mounted) {
        setState(() => _loadError = e.message);
      }
    } catch (_) {
      if (mounted) {
        setState(
          () => _loadError = 'We could not open this flat. Please try again.',
        );
      }
    }
  }

  /// The fee check on the listing's own amounts, run once on open. A failed check only hides the strip.
  Future<void> _checkFees(Listing listing) async {
    try {
      final audit = await ref
          .read(quotesRepositoryProvider)
          .check(
            'Rent ${listing.rentDisplay} per year, agency fee ${listing.agencyFeeDisplay}, '
            'legal fee ${listing.legalFeeDisplay}, caution ${listing.cautionDisplay}.',
            state: listing.state,
          );
      if (mounted) {
        setState(() => _audit = audit);
      }
    } catch (_) {
      // shortcut: no retry, the page is useful without the strip; the server re-checks at lock.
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
      if (mounted) {
        setState(() => _locked = letting);
      }
    } on ApiFailure catch (e) {
      if (mounted) {
        setState(() => _error = e.message);
      }
    } catch (_) {
      if (mounted) {
        setState(
          () => _error = 'We could not lock this flat. Please try again.',
        );
      }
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
      if (mounted) {
        setState(() => _error = e.message);
      }
    } catch (_) {
      if (mounted) {
        setState(
          () => _error = 'We could not create an invite. Please try again.',
        );
      }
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
    if (LayoutClass.ofContext(context).isWide) {
      return _wide(context, listing);
    }
    if (listing == null) {
      return TubaliFormScaffold(
        icon: Icons.home_outlined,
        kicker: 'Flat Detail',
        subtitle: _loadError == null ? 'Opening the flat…' : 'Could not open',
        alignTop: true,
        gap: 12,
        body: [
          if (_loadError != null) ...[
            BrowseRuleBox(
              key: const Key('flatDetail.error'),
              title: 'Could not open this flat',
              detail: _loadError!,
              tone: TubaliRuleTone.stop,
            ),
            OutlinedButton(
              key: const Key('flatDetail.retry'),
              onPressed: _load,
              child: const Text('Try again'),
            ),
          ] else
            Padding(
              padding: EdgeInsets.all(TubaliTokens.s6),
              child: Center(
                child: Text(
                  'Loading…',
                  key: Key('flatDetail.loading'),
                  style: TextStyle(fontSize: 13, color: context.tubali.muted),
                ),
              ),
            ),
        ],
        dock: BrowseDock(
          label: 'Back to Explore',
          primaryKey: const Key('flatDetail.back'),
          onPressed: () => context.pop(),
        ),
      );
    }

    final locked = _locked;
    final external = listing.isExternal;
    final audit = _audit;
    final violations = audit?.violations ?? const <QuoteViolation>[];

    return TubaliFormScaffold(
      icon: locked != null ? Icons.lock_outline : Icons.home_outlined,
      kicker: 'Flat Detail',
      subtitle: listing.locationLine,
      pill: locked != null
          ? 'Locked'
          : (external ? 'External' : listing.tierLabel),
      alignTop: true,
      gap: 12,
      body: [
        PayCard(
          lattice: !external,
          top: external
              ? null
              : Stack(
                  children: [
                    PayPropArt(
                      tag: listing.pictureTag,
                      photoUrls: [for (final p in listing.photos) p.url],
                      onExpired: _refreshPhotos,
                      count: null,
                      facts: [
                        if (listing.bedrooms != null)
                          '${listing.bedrooms} bed${listing.bedrooms == 1 ? '' : 's'}',
                        listing.stateName,
                        listing.statusWord,
                      ],
                    ),
                    if (locked != null)
                      const Positioned(
                        top: 10,
                        right: 12,
                        child: BrowseLockedStamp(),
                      ),
                  ],
                ),
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              spacing: 8,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        listing.title,
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w700,
                          height: 1.4,
                          color: context.tubali.ink,
                        ),
                      ),
                      Text(
                        _addressLine(listing),
                        style: TextStyle(
                          fontSize: 12.5,
                          height: 1.4,
                          color: context.tubali.muted,
                        ),
                      ),
                    ],
                  ),
                ),
                if (external)
                  const BrowseChip(
                    'External · Unverified',
                    tone: BrowseChipTone.plain,
                  ),
              ],
            ),
            _Kv('Annual rent', listing.rentDisplay),
            _Kv('Agency fee', listing.agencyFeeDisplay),
            _Kv('Legal fee', listing.legalFeeDisplay),
            _Kv('Caution deposit', listing.cautionDisplay),
            Container(
              padding: const EdgeInsets.only(top: 10),
              decoration: BoxDecoration(
                border: Border(top: BorderSide(color: context.tubali.hair)),
              ),
              child: _Kv(
                'All-in, Year 1',
                listing.totalYearOneDisplay,
                total: true,
              ),
            ),
            if (external && listing.sourceName.isNotEmpty)
              Text(
                'Source: ${listing.sourceName}',
                style: TextStyle(
                  fontSize: 12,
                  height: 1.4,
                  color: context.tubali.muted,
                ),
              ),
          ],
        ),
        if (!external && listing.verified != null)
          KeyedSubtree(
            key: const Key('flatDetail.person'),
            child: PayPersonStrip(
              avatar: Text(
                _initials(listing.verified!.landlordName),
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                  color: context.tubali.okInk,
                ),
              ),
              title: _personTitle(listing),
              // Never call a member "Landlord" unless the server says so.
              meta:
                  '${_personMeta(listing)} · meter ${listing.verified!.meterMasked}',
              monoMeta: true,
              chip: const BrowseChip('Meter verified'),
            ),
          ),
        for (final (i, violation) in violations.indexed)
          BrowseRuleBox(
            // Several flags can show at once (Lagos bans two fees): each key is unique.
            key: Key(i == 0 ? 'flatDetail.feeFlag' : 'flatDetail.feeFlag.$i'),
            title: violation.message,
            detail: violation.stripDetail(listing.stateName),
            tone: TubaliRuleTone.stop,
          ),
        if (external)
          const BrowseRuleBox(
            key: Key('flatDetail.externalNote'),
            title: 'External listing — not verified by MaiGida',
            detail:
                'Invite the agent to a MaiGida hold so your rent is protected.',
            tone: TubaliRuleTone.brass,
          )
        else if (locked != null)
          BrowseRuleBox(
            key: const Key('flatDetail.locked'),
            title: 'Locked · deed ${locked.ref} drafted',
            detail:
                'Total held ${locked.totalHoldDisplay}. The landlord signs next.',
            filled: true,
          )
        else
          BrowseRuleBox(
            key: const Key('flatDetail.directNote'),
            title: audit != null && audit.isClean
                ? '${listing.stateName} · fees pass the ${audit.ruleLegalStatus == 'law' ? 'state law' : 'platform rule'}'
                : 'One-tap lock, held by MaiGida',
            detail: audit != null && audit.isClean
                ? 'One-tap lock, held by MaiGida. Your rent stays held until you test the keys at handover.'
                : 'Your rent stays held until you test the keys at handover.',
          ),
        if (_error != null)
          BrowseRuleBox(
            key: const Key('flatDetail.error'),
            title: 'That did not work',
            detail: _error!,
            tone: TubaliRuleTone.stop,
          ),
      ],
      floatDock: true,
      dock: BrowseDock(
        glass: true,
        primaryKey: Key(external ? 'flatDetail.invite' : 'flatDetail.lock'),
        label: locked != null
            ? 'Locked · landlord signs next'
            : (external
                  ? (_busy
                        ? 'Preparing invite…'
                        : 'Invite agent to MaiGida Hold')
                  : (_busy ? 'Locking…' : 'One-tap lock this flat')),
        done: locked != null,
        onPressed: (_busy || locked != null)
            ? null
            : (external ? _invite : _lock),
        secondaryKey: const Key('flatDetail.back'),
        secondaryLabel: 'Back to Explore',
        onSecondary: () => context.pop(),
        helper: external
            ? 'Sends a WhatsApp invite with a link. Nothing is charged.'
            : null,
      ),
    );
  }

  /// 600 dp and up (inside the shell): the picture and the facts on the left, the price, the rule strip and the
  /// actions on the right. The same state, the same server words and the same keys as the phone screen.
  Widget _wide(BuildContext context, Listing? listing) {
    final t = context.tubali;
    final workspace = LayoutClass.ofContext(context) == LayoutClass.workspace;
    if (listing == null) {
      return Padding(
        padding: const EdgeInsets.all(Space.s5),
        child: Align(
          alignment: Alignment.topLeft,
          child: _loadError == null
              ? Text(
                  'Opening the flat…',
                  key: const Key('flatDetail.loading'),
                  style: TextStyle(color: t.muted),
                )
              : Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    BrowseRuleBox(
                      key: const Key('flatDetail.error'),
                      title: 'Could not open this flat',
                      detail: _loadError!,
                      tone: TubaliRuleTone.stop,
                    ),
                    const SizedBox(height: Space.s3),
                    OutlinedButton(
                      key: const Key('flatDetail.retry'),
                      onPressed: _load,
                      child: const Text('Try again'),
                    ),
                  ],
                ),
        ),
      );
    }
    final locked = _locked;
    final external = listing.isExternal;
    final violations = _audit?.violations ?? const <QuoteViolation>[];
    final left = <Widget>[
      Align(
        alignment: Alignment.centerLeft,
        child: TextButton.icon(
          key: const Key('flatDetail.back'),
          onPressed: () => context.go(AppRoutes.explore),
          icon: const Icon(Icons.arrow_back, size: 16),
          label: const Text('Back to Explore'),
        ),
      ),
      Container(
        key: const Key('flatDetail.tile'),
        height: workspace ? 300 : 220,
        clipBehavior: Clip.antiAlias,
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(TubaliTokens.rLg),
          border: Border.all(color: t.hair),
          gradient: LinearGradient(
            begin: const Alignment(-0.34, -0.94),
            end: const Alignment(0.34, 0.94),
            colors: [t.art1, t.art2, t.art3],
            stops: const [0, 0.65, 1],
          ),
        ),
        child: Stack(
          children: [
            if (listing.photos.isNotEmpty)
              Positioned.fill(
                child: ListingGallery(
                  urls: [for (final p in listing.photos) p.url],
                  fallback: const SizedBox.shrink(),
                  onExpired: _refreshPhotos,
                ),
              ),
            Positioned(
              top: Space.s3,
              left: Space.s3,
              child: BrowseChip(
                [
                  listing.pictureTag,
                  if (listing.bedrooms != null) '${listing.bedrooms} bed',
                ].join(' · '),
                tone: BrowseChipTone.plain,
              ),
            ),
            if (locked != null)
              const Positioned(
                top: Space.s3,
                right: Space.s3,
                child: BrowseLockedStamp(),
              ),
            if (listing.photos.isEmpty)
            Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    listing.title.isEmpty
                        ? 'F'
                        : listing.title.characters.first.toUpperCase(),
                    style: TextStyle(
                      fontFamily: 'Besley',
                      fontSize: 40,
                      color: t.ink,
                    ),
                  ),
                  Text(
                    'No photo yet',
                    style: TextStyle(fontSize: 12, color: t.muted),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
      const SizedBox(height: Space.s4),
      Container(
        width: double.infinity,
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
              listing.title,
              key: const Key('flatDetail.title'),
              style: const TextStyle(fontFamily: 'Besley', fontSize: 22),
            ),
            const SizedBox(height: Space.s1),
            Text(
              [
                _addressLine(listing),
                listing.locationLine,
              ].where((s) => s.isNotEmpty).join(' · '),
              style: TextStyle(color: t.muted),
            ),
            const SizedBox(height: Space.s3),
            Wrap(
              spacing: Space.s2,
              runSpacing: Space.s2,
              children: [
                if (listing.bedrooms != null)
                  BrowseChip(
                    '${listing.bedrooms} bed${listing.bedrooms == 1 ? '' : 's'}',
                    tone: BrowseChipTone.plain,
                  ),
                BrowseChip(listing.stateName, tone: BrowseChipTone.plain),
                BrowseChip(
                  listing.statusWord,
                  tone: listing.isVerified
                      ? BrowseChipTone.ok
                      : BrowseChipTone.plain,
                ),
                if (external && listing.sourceName.isNotEmpty)
                  BrowseChip(
                    'Source: ${listing.sourceName}',
                    tone: BrowseChipTone.plain,
                  ),
              ],
            ),
          ],
        ),
      ),
    ];
    final right = <Widget>[
      Container(
        width: double.infinity,
        padding: const EdgeInsets.all(Space.s5),
        decoration: BoxDecoration(
          color: t.paper,
          border: Border.all(color: t.hair),
          borderRadius: BorderRadius.circular(TubaliTokens.rLg),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            BrowseChip(
              locked != null
                  ? 'Locked'
                  : (external ? 'External · Unverified' : listing.tierLabel),
              tone: locked != null
                  ? BrowseChipTone.ok
                  : (listing.isVerified
                        ? BrowseChipTone.ok
                        : BrowseChipTone.plain),
            ),
            const SizedBox(height: Space.s3),
            Text.rich(
              TextSpan(
                children: [
                  TextSpan(
                    text: listing.rentDisplay,
                    style: const TextStyle(
                      fontFamily: 'IBM Plex Mono',
                      fontFamilyFallback: ['Noto Sans Naira', 'monospace'],
                      fontSize: 30,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  TextSpan(
                    text: '  / year',
                    style: TextStyle(fontSize: 12, color: t.muted),
                  ),
                ],
              ),
              key: const Key('flatDetail.rent'),
            ),
            const SizedBox(height: Space.s3),
            _Kv('Agency fee', listing.agencyFeeDisplay),
            _Kv('Legal fee', listing.legalFeeDisplay),
            _Kv('Caution deposit', listing.cautionDisplay),
            Container(
              padding: const EdgeInsets.only(top: 10),
              decoration: BoxDecoration(
                border: Border(top: BorderSide(color: t.hair)),
              ),
              child: _Kv(
                'All-in, Year 1',
                listing.totalYearOneDisplay,
                total: true,
              ),
            ),
            if (!external && listing.verified != null) ...[
              const SizedBox(height: Space.s3),
              KeyedSubtree(
                key: const Key('flatDetail.person'),
                child: PayPersonStrip(
                  avatar: Text(
                    _initials(listing.verified!.landlordName),
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w700,
                      color: t.okInk,
                    ),
                  ),
                  title: _personTitle(listing),
                  meta:
                      '${_personMeta(listing)} · meter ${listing.verified!.meterMasked}',
                  monoMeta: true,
                  chip: const BrowseChip('Verified'),
                ),
              ),
            ],
            const SizedBox(height: Space.s4),
            FilledButton(
              key: Key(external ? 'flatDetail.invite' : 'flatDetail.lock'),
              onPressed: (_busy || locked != null)
                  ? null
                  : (external ? _invite : _lock),
              child: Text(
                locked != null
                    ? 'Locked · landlord signs next'
                    : (external
                          ? (_busy
                                ? 'Preparing invite…'
                                : 'Invite agent to MaiGida Hold')
                          : (_busy ? 'Locking…' : 'One-tap lock this flat')),
              ),
            ),
            const SizedBox(height: Space.s2),
            OutlinedButton(
              key: const Key('flatDetail.checkQuote'),
              onPressed: () => context.go(AppRoutes.checkQuote),
              child: const Text('Check the quote you were given'),
            ),
            const SizedBox(height: Space.s2),
            Text(
              external
                  ? 'Sends a WhatsApp invite with a link. Nothing is charged.'
                  : 'You pay by transfer. The money is held, not paid, until the keys work. Sandbox: simulated.',
              style: TextStyle(fontSize: 12, color: t.muted),
            ),
          ],
        ),
      ),
      for (final (i, v) in violations.indexed) ...[
        const SizedBox(height: Space.s3),
        BrowseRuleBox(
          key: Key(i == 0 ? 'flatDetail.feeFlag' : 'flatDetail.feeFlag.$i'),
          title: v.message,
          detail: v.stripDetail(listing.stateName),
          tone: TubaliRuleTone.stop,
        ),
      ],
      const SizedBox(height: Space.s3),
      if (external)
        const BrowseRuleBox(
          key: Key('flatDetail.externalNote'),
          title: 'External listing — not verified by MaiGida',
          detail:
              'Invite the agent to a MaiGida hold so your rent is protected.',
          tone: TubaliRuleTone.brass,
        )
      else if (locked != null)
        BrowseRuleBox(
          key: const Key('flatDetail.locked'),
          title: 'Locked · deed ${locked.ref} drafted',
          detail:
              'Total held ${locked.totalHoldDisplay}. The landlord signs next.',
          filled: true,
        )
      else
        BrowseRuleBox(
          key: const Key('flatDetail.directNote'),
          title: _audit != null && _audit!.isClean
              ? '${listing.stateName} · fees pass the ${_audit!.ruleLegalStatus == 'law' ? 'state law' : 'platform rule'}'
              : 'One-tap lock, held by MaiGida',
          detail: 'Your rent stays held until you test the keys at handover.',
        ),
      if (_error != null) ...[
        const SizedBox(height: Space.s3),
        BrowseRuleBox(
          key: const Key('flatDetail.error'),
          title: 'That did not work',
          detail: _error!,
          tone: TubaliRuleTone.stop,
        ),
      ],
    ];
    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(
        Space.s5,
        Space.s4,
        Space.s5,
        Space.dockSafe,
      ),
      child: workspace
          ? Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(child: Column(children: left)),
                const SizedBox(width: Space.s5),
                SizedBox(width: 420, child: Column(children: right)),
              ],
            )
          : Column(
              children: [
                ...left,
                const SizedBox(height: Space.s4),
                ...right,
              ],
            ),
    );
  }

  /// "12 Kachia Road, Flat 2B" (the street, then the unit when there is one).
  static String _addressLine(Listing listing) => [
    listing.streetAddress,
    listing.unitLabel,
  ].where((part) => part.trim().isNotEmpty).join(', ');

  /// Two letters for the avatar, skipping a title ("Alhaji Musa Bello" is MB, as in the mock).
  static String _initials(String name) {
    const titles = {
      'alhaji',
      'alhaja',
      'hajiya',
      'chief',
      'mr',
      'mrs',
      'ms',
      'dr',
      'engr',
    };
    final words = name
        .split(RegExp(r'\s+'))
        .where(
          (w) =>
              w.isNotEmpty &&
              !titles.contains(w.toLowerCase().replaceAll('.', '')),
        )
        .toList();
    final pool = words.isEmpty ? name.split(RegExp(r'\s+')) : words;

    return pool.take(2).map((w) => w.isEmpty ? '' : w[0].toUpperCase()).join();
  }
}

/// The mock's `.kv`: a 13.5 px label and a mono bold value; the total row is 700 with an 18 px value.
class _Kv extends StatelessWidget {
  const _Kv(this.label, this.value, {this.total = false});

  final String label;
  final String value;
  final bool total;

  @override
  Widget build(BuildContext context) {
    return MockKv(
      left: Text(
        label,
        style: context.mockKvStyle.copyWith(
          fontWeight: total ? FontWeight.w700 : FontWeight.w400,
          color: context.tubali.ink,
          height: 1.4,
        ),
      ),
      right: Text(
        value,
        style: TextStyle(
          fontFamily: 'IBM Plex Mono',
          fontFamilyFallback: const ['Noto Sans Naira', 'monospace'],
          fontSize: total ? 18 : 13.5,
          fontWeight: FontWeight.w700,
          height: 1.4,
          color: context.tubali.ink,
        ),
      ),
    );
  }
}

/// "Listed by Musa Ibrahim · Caretaker" from the server's `listed_by`; the older wording when it sends none.
String _personTitle(Listing listing) {
  final by = listing.listedBy;
  final v = listing.verified!;
  if (by != null && by.roleLabel.isNotEmpty) {
    return 'Listed by ${by.name} · ${by.roleLabel}';
  }

  return v.isAgentSide ? 'Listed by ${v.landlordName}' : v.landlordName;
}

/// The line under it: "Landlord Alhaji Musa" (the server's `landlord`), or the older role wording.
String _personMeta(Listing listing) {
  final by = listing.listedBy;
  final landlord = listing.landlord;
  final v = listing.verified!;
  if (by != null && landlord != null && by.roleLabel.isNotEmpty) {
    if (by.role == 'landlord') {
      return 'Landlord';
    }

    return landlord.linked
        ? 'Landlord ${landlord.name}'
        : 'Landlord not yet linked';
  }

  return v.isLandlord
      ? 'Landlord'
      : v.isAgentSide
      ? 'Landlord not yet linked'
      : 'Listed by this member';
}
