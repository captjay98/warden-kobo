import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_glass.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/core/widgets/tubali_rows.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';

import '../data/letting_view.dart';
import '../providers/lock_providers.dart';
import 'deed_plain_words_sheet.dart';
import 'pay_parts.dart';

/// Screen 10 · Tenant Pay & Hold (MG-R9.3c, MG-R11, design §10).
///
/// The picture, the held amount, the keys-work / reject toggle with its split bar and the landlord
/// strip follow the mock. The three plain-language deed highlights (English, Hausa, Pidgin) and the
/// fee lines sit behind one row under the strip, so the screen keeps the mock's layout.
/// Amounts are the server's own figures.
class TenantDeedReviewScreen extends ConsumerStatefulWidget {
  const TenantDeedReviewScreen({super.key, required this.ref});

  final String ref;

  @override
  ConsumerState<TenantDeedReviewScreen> createState() =>
      _TenantDeedReviewScreenState();
}

class _TenantDeedReviewScreenState
    extends ConsumerState<TenantDeedReviewScreen> {
  bool _rejected = false;

  @override
  Widget build(BuildContext context) {
    final letting = ref.watch(lettingProvider(widget.ref));

    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            TubaliScreenHead(
              icon: Icons.home_outlined,
              title: 'MaiGida',
              subtitle: 'Your rent reaches the real landlord',
              pill: _city(letting.value) ?? 'Tenant',
            ),
            Expanded(
              child: TubaliDockOverlay(
                dock: letting.maybeWhen(
                  data: (view) {
                    final paid =
                        view.isFunded || view.isDispatched || view.isArrived;
                    return TubaliThumbDock(
                      glass: true,
                      primaryLabel: paid
                          ? 'Rent already paid'
                          : 'Continue to bank transfer',
                      onPrimaryPressed: paid
                          ? null
                          : () => context.push(
                              '/lettings/${widget.ref}/checkout',
                            ),
                    );
                  },
                  orElse: () => null,
                ),
                body: letting.when(
                  loading: () =>
                      const Center(child: CircularProgressIndicator()),
                  error: (e, _) => Center(
                    child: Padding(
                      padding: const EdgeInsets.all(TubaliTokens.s6),
                      child: Text(
                        e is ApiFailure
                            ? e.message
                            : 'Could not load this deed.',
                        textAlign: TextAlign.center,
                        style: Theme.of(context).textTheme.bodyMedium,
                      ),
                    ),
                  ),
                  data: (view) => _Body(
                    view: view,
                    rejected: _rejected,
                    onToggleRejected: (value) {
                      HapticFeedback.selectionClick();
                      setState(() => _rejected = value);
                    },
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  String? _city(LettingView? v) {
    final city = v?.listingCity;
    return city == null || city.isEmpty ? null : city;
  }
}

class _Body extends StatelessWidget {
  const _Body({
    required this.view,
    required this.rejected,
    required this.onToggleRejected,
  });

  final LettingView view;
  final bool rejected;
  final ValueChanged<bool> onToggleRejected;

  /// "12 months" from the tenancy dates, or null when the letting has none.
  String? get _term {
    final a = DateTime.tryParse(view.tenancyStartDate ?? '');
    final b = DateTime.tryParse(view.tenancyEndDate ?? '');
    if (a == null || b == null || !b.isAfter(a)) {
      return null;
    }
    final months = (b.difference(a).inDays / 30.44).round();
    return months == 1 ? '1 month' : '$months months';
  }

  static String _initials(String? name) {
    final parts = (name ?? '')
        .trim()
        .split(RegExp(r'\s+'))
        .where((p) => p.isNotEmpty);
    if (parts.isEmpty) {
      return 'LL';
    }
    final list = parts.toList();
    return (list.first[0] + (list.length > 1 ? list.last[0] : ''))
        .toUpperCase();
  }

  @override
  Widget build(BuildContext context) {
    final term = _term;
    return TubaliMain(
      gap: 12,
      children: [
        PayCard(
          top: PayPropArt(tag: view.propertyLabel),
          children: [
            PayMoneyHero(
              label: 'Held safely until keys fit',
              amount: view.totalHoldDisplay,
              amountKey: const Key('deed-total'),
              chip: term == null ? null : PayChip(term),
            ),
            _SplitToggle(rejected: rejected, onChanged: onToggleRejected),
            _SplitBar(landlordShare: view.landlordShare, rejected: rejected),
            _SplitLegend(view: view, rejected: rejected),
          ],
        ),
        PayPersonStrip(
          avatar: Text(
            _initials(view.landlordName),
            style: TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w700,
              color: context.tubali.okInk,
            ),
          ),
          title: view.landlordName ?? 'Landlord’s locked account',
          // The bank and last four digits come from the server once the landlord has signed; before that the
          // strip states the rule instead of showing an account that is not locked yet.
          meta:
              view.landlordPayoutLine ??
              'Rent goes only to their locked account',
          monoMeta: view.landlordPayoutLine != null,
          chip: view.landlordVerified ? const PayChip('Verified') : null,
        ),
        TubaliRowItem(
          key: const Key('deed-plain-words'),
          title: 'In plain words',
          subtitle: 'English, Hausa or Pidgin · what you pay',
          leading: const TubaliHouseIcon(),
          trailing: Icon(Icons.chevron_right, color: context.tubali.muted),
          onTap: () => showDeedPlainWords(context, view),
        ),
      ],
    );
  }
}

class _SplitToggle extends StatelessWidget {
  const _SplitToggle({required this.rejected, required this.onChanged});

  final bool rejected;
  final ValueChanged<bool> onChanged;

  @override
  Widget build(BuildContext context) {
    Widget option(String label, bool value) {
      final on = rejected == value;
      return Expanded(
        child: GestureDetector(
          behavior: HitTestBehavior.opaque,
          onTap: () => onChanged(value),
          child: Container(
            height: 38,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: on ? context.tubali.raised : Colors.transparent,
              borderRadius: BorderRadius.circular(8),
              boxShadow: on
                  ? const [
                      BoxShadow(
                        color: Color(0x1424160E),
                        blurRadius: 6,
                        offset: Offset(0, 2),
                      ),
                    ]
                  : null,
            ),
            child: Text(
              label,
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: on ? context.tubali.ink : context.tubali.muted,
              ),
            ),
          ),
        ),
      );
    }

    return Container(
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: context.tubali.ground,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: context.tubali.hair),
      ),
      child: Row(
        spacing: 4,
        children: [
          option('If keys work', false),
          option('If you reject', true),
        ],
      ),
    );
  }
}

/// `.split-bar`: 11 px, a green part and a red part 3 px apart; on reject the green fills it.
class _SplitBar extends StatelessWidget {
  const _SplitBar({required this.landlordShare, required this.rejected});

  final double landlordShare;
  final bool rejected;

  @override
  Widget build(BuildContext context) {
    final reduced = MediaQuery.of(context).disableAnimations;
    final target = rejected ? 1.0 : landlordShare.clamp(0.0, 1.0);

    return TweenAnimationBuilder<double>(
      tween: Tween<double>(begin: 0, end: target),
      duration: reduced ? Duration.zero : const Duration(milliseconds: 380),
      curve: Curves.easeOutCubic,
      builder: (context, value, _) {
        final a = (value * 1000).round().clamp(1, 1000);
        final b = 1000 - a;
        return ClipRRect(
          borderRadius: BorderRadius.circular(TubaliTokens.rPill),
          child: Container(
            height: 11,
            color: context.tubali.plasterDeep,
            child: Row(
              // Stretch: the fills have no child, so a centred Row gave them 0 px of height and left only the track.
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Expanded(
                  flex: a,
                  child: DecoratedBox(
                    key: Key('deed-split-landlord'),
                    decoration: BoxDecoration(
                      color: context.tubali.segOk,
                      borderRadius: BorderRadius.all(
                        Radius.circular(TubaliTokens.rPill),
                      ),
                    ),
                  ),
                ),
                if (b > 0) ...[
                  const SizedBox(width: 3),
                  Expanded(
                    flex: b,
                    child: DecoratedBox(
                      key: Key('deed-split-agent'),
                      decoration: BoxDecoration(
                        color: context.tubali.segBrand,
                        borderRadius: BorderRadius.all(
                          Radius.circular(TubaliTokens.rPill),
                        ),
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
        );
      },
    );
  }
}

class _SplitLegend extends StatelessWidget {
  const _SplitLegend({required this.view, required this.rejected});

  final LettingView view;
  final bool rejected;

  @override
  Widget build(BuildContext context) {
    const base = TextStyle(
      fontSize: 12,
      fontWeight: FontWeight.w600,
      fontFamilyFallback: ['Noto Sans Naira'],
      height: 1.4,
    );
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: rejected
          ? [
              Text(
                'Back to you ${view.totalHoldDisplay}',
                key: const Key('deed-legend-all'),
                style: base.copyWith(color: context.tubali.okInk),
              ),
              Text(
                'Agent ₦0',
                style: base.copyWith(color: context.tubali.stopInk),
              ),
            ]
          : [
              Text(
                'Landlord ${view.rentDisplay}',
                style: base.copyWith(color: context.tubali.okInk),
              ),
              Text(
                'Agent ${view.agencyFeeDisplay}',
                style: base.copyWith(color: context.tubali.brandInk),
              ),
            ],
    );
  }
}
