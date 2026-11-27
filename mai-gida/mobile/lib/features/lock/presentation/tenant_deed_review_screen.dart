import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';

import '../data/deed_highlights.dart';
import '../data/letting_view.dart';
import '../providers/lock_providers.dart';

/// Screen 13 · Tenant Deed Review (MG-R9.3c, MG-R11, design §10).
///
/// The tenant reads the plain-language deed highlights in English, Hausa or Pidgin (the invisible
/// `DeedExplainerInterface` copy, never a model call) above the animated split bar that shows who the
/// hold pays: the landlord the rent, the agent the capped fee, or — if the flat is rejected —
/// everything back to the tenant and nothing to the agent. Amounts are the server's own figures.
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
    final locale = ref.watch(deedLocaleProvider);

    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            const SizedBox(
              height: 12,
              child: CustomPaint(
                size: Size(double.infinity, 12),
                painter: ZankwayeCrownPainter(),
              ),
            ),
            TubaliScreenHead(
              icon: Icons.description_outlined,
              title: 'Read the deed',
              subtitle: letting.value?.propertyLabel ?? 'Loading the deed…',
              pill: 'Tenant',
            ),
            Expanded(
              child: letting.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (e, _) => Center(
                  child: Padding(
                    padding: const EdgeInsets.all(TubaliTokens.s6),
                    child: Text(
                      e is ApiFailure ? e.message : 'Could not load this deed.',
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                  ),
                ),
                data: (view) => _Body(
                  view: view,
                  locale: locale,
                  rejected: _rejected,
                  onToggleRejected: (value) {
                    HapticFeedback.selectionClick();
                    setState(() => _rejected = value);
                  },
                  onLocale: (value) {
                    HapticFeedback.selectionClick();
                    ref.read(deedLocaleProvider.notifier).set(value);
                  },
                ),
              ),
            ),
          ],
        ),
      ),
      bottomNavigationBar: letting.maybeWhen(
        data: (view) => TubaliThumbDock(
          primaryLabel: view.isFunded || view.isDispatched || view.isArrived
              ? 'Rent already paid'
              : 'Continue to bank transfer',
          onPrimaryPressed: view.isFunded || view.isDispatched || view.isArrived
              ? null
              : () => context.push('/lettings/${widget.ref}/checkout'),
          helperText:
              'Nothing is charged until you send the transfer yourself.',
        ),
        orElse: () => null,
      ),
    );
  }
}

class _Body extends StatelessWidget {
  const _Body({
    required this.view,
    required this.locale,
    required this.rejected,
    required this.onToggleRejected,
    required this.onLocale,
  });

  final LettingView view;
  final DeedLocale locale;
  final bool rejected;
  final ValueChanged<bool> onToggleRejected;
  final ValueChanged<DeedLocale> onLocale;

  @override
  Widget build(BuildContext context) {
    final highlights = DeedHighlights.forLocale(view, locale);

    return ListView(
      padding: const EdgeInsets.fromLTRB(
        TubaliTokens.s4,
        0,
        TubaliTokens.s4,
        TubaliTokens.s4,
      ),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(TubaliTokens.s4),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const SizedBox(
                  height: 14,
                  child: CustomPaint(
                    size: Size(double.infinity, 14),
                    painter: HausaLatticePainter(),
                  ),
                ),
                const SizedBox(height: TubaliTokens.s3),
                Text(
                  'Held safely until keys fit',
                  style: Theme.of(context).textTheme.bodySmall,
                ),
                const SizedBox(height: TubaliTokens.s1),
                Text(
                  view.totalHoldDisplay,
                  key: const Key('deed-total'),
                  style: Theme.of(context).textTheme.displaySmall?.copyWith(
                    fontFamily: 'IBM Plex Mono',
                    fontSize: 30,
                  ),
                ),
                const SizedBox(height: TubaliTokens.s4),
                _SplitToggle(rejected: rejected, onChanged: onToggleRejected),
                const SizedBox(height: TubaliTokens.s3),
                _SplitBar(
                  landlordShare: view.landlordShare,
                  rejected: rejected,
                ),
                const SizedBox(height: TubaliTokens.s3),
                _SplitLegend(view: view, rejected: rejected),
              ],
            ),
          ),
        ),
        const SizedBox(height: TubaliTokens.s3),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(TubaliTokens.s4),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'What you are paying',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: TubaliTokens.s3),
                _KvRow(label: 'Rent', value: view.rentDisplay),
                _KvRow(label: 'Agent fee', value: view.agencyFeeDisplay),
                _KvRow(label: 'Legal fee', value: view.legalFeeDisplay),
                _KvRow(label: 'Caution', value: view.cautionDisplay),
                const Divider(height: TubaliTokens.s5),
                _KvRow(
                  label: 'Total in hold',
                  value: view.totalHoldDisplay,
                  strong: true,
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: TubaliTokens.s3),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(TubaliTokens.s4),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'In plain words',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: TubaliTokens.s3),
                _LanguageToggle(current: locale, onChanged: onLocale),
                const SizedBox(height: TubaliTokens.s3),
                for (final line in highlights)
                  Padding(
                    padding: const EdgeInsets.only(bottom: TubaliTokens.s2),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Container(
                          margin: const EdgeInsets.only(top: 6),
                          width: 8,
                          height: 8,
                          decoration: const BoxDecoration(
                            color: TubaliTokens.brand,
                            shape: BoxShape.circle,
                          ),
                        ),
                        const SizedBox(width: TubaliTokens.s3),
                        Expanded(
                          child: Text(
                            line,
                            key: Key('deed-highlight-${locale.code}'),
                            style: Theme.of(context).textTheme.bodyMedium,
                          ),
                        ),
                      ],
                    ),
                  ),
              ],
            ),
          ),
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
      final selected = rejected == value;
      return Expanded(
        child: GestureDetector(
          onTap: () => onChanged(value),
          child: Container(
            height: TubaliTokens.minTap - 4,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: selected ? TubaliTokens.brand : TubaliTokens.paperWarm,
              borderRadius: BorderRadius.circular(TubaliTokens.rPill),
            ),
            child: Text(
              label,
              style: TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.w600,
                color: selected ? TubaliTokens.onBrand : TubaliTokens.muted,
              ),
            ),
          ),
        ),
      );
    }

    return Container(
      padding: const EdgeInsets.all(TubaliTokens.s1),
      decoration: BoxDecoration(
        color: TubaliTokens.paperWarm,
        borderRadius: BorderRadius.circular(TubaliTokens.rPill),
      ),
      child: Row(
        children: [
          option('If keys work', false),
          option('If you reject', true),
        ],
      ),
    );
  }
}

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
      duration: reduced ? Duration.zero : const Duration(milliseconds: 220),
      curve: Curves.easeOutCubic,
      builder: (context, value, _) {
        if (rejected) {
          return ClipRRect(
            borderRadius: BorderRadius.circular(TubaliTokens.rPill),
            child: SizedBox(
              height: 14,
              child: Align(
                alignment: Alignment.centerLeft,
                child: FractionallySizedBox(
                  widthFactor: value,
                  child: Container(color: TubaliTokens.ok),
                ),
              ),
            ),
          );
        }
        return ClipRRect(
          borderRadius: BorderRadius.circular(TubaliTokens.rPill),
          child: SizedBox(
            height: 14,
            child: Row(
              children: [
                Expanded(
                  flex: (value * 1000).round().clamp(1, 999),
                  child: Container(color: TubaliTokens.ok),
                ),
                const SizedBox(width: 2),
                Expanded(
                  flex: ((1 - value) * 1000).round().clamp(1, 999),
                  child: Container(color: TubaliTokens.brand),
                ),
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
    final style = Theme.of(context).textTheme.bodySmall;
    if (rejected) {
      return Row(
        children: [
          const Icon(
            Icons.verified_user_outlined,
            size: 16,
            color: TubaliTokens.ok,
          ),
          const SizedBox(width: TubaliTokens.s2),
          Expanded(
            child: Text(
              'You get ${view.totalHoldDisplay} back',
              key: const Key('deed-legend-all'),
              style: style?.copyWith(
                color: TubaliTokens.ok,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      );
    }
    return Row(
      children: [
        const Icon(Icons.home_outlined, size: 16, color: TubaliTokens.ok),
        const SizedBox(width: TubaliTokens.s2),
        Expanded(
          child: Text(
            'Landlord ${view.rentDisplay}',
            style: style?.copyWith(
              color: TubaliTokens.ok,
              fontWeight: FontWeight.w600,
            ),
          ),
        ),
        const Icon(
          Icons.handshake_outlined,
          size: 16,
          color: TubaliTokens.brand,
        ),
        const SizedBox(width: TubaliTokens.s2),
        Expanded(
          child: Text(
            'Agent ${view.agencyFeeDisplay}',
            style: style?.copyWith(
              color: TubaliTokens.brand,
              fontWeight: FontWeight.w600,
            ),
          ),
        ),
      ],
    );
  }
}

class _LanguageToggle extends StatelessWidget {
  const _LanguageToggle({required this.current, required this.onChanged});

  final DeedLocale current;
  final ValueChanged<DeedLocale> onChanged;

  @override
  Widget build(BuildContext context) {
    return Wrap(
      spacing: TubaliTokens.s2,
      children: [
        for (final locale in DeedLocale.values)
          GestureDetector(
            onTap: () => onChanged(locale),
            child: Container(
              padding: const EdgeInsets.symmetric(
                horizontal: TubaliTokens.s4,
                vertical: TubaliTokens.s2,
              ),
              decoration: BoxDecoration(
                color: current == locale
                    ? TubaliTokens.brandSoft
                    : TubaliTokens.paper,
                borderRadius: BorderRadius.circular(TubaliTokens.rPill),
                border: Border.all(
                  color: current == locale
                      ? TubaliTokens.brand
                      : TubaliTokens.edge,
                ),
              ),
              child: Text(
                locale.label,
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: current == locale
                      ? TubaliTokens.brandDeep
                      : TubaliTokens.ink,
                ),
              ),
            ),
          ),
      ],
    );
  }
}

class _KvRow extends StatelessWidget {
  const _KvRow({required this.label, required this.value, this.strong = false});

  final String label;
  final String value;
  final bool strong;

  @override
  Widget build(BuildContext context) {
    final style = Theme.of(context).textTheme.bodyMedium;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: TubaliTokens.s1),
      child: Row(
        children: [
          Expanded(child: Text(label, style: style)),
          Text(
            value,
            style: style?.copyWith(
              fontFamily: 'IBM Plex Mono',
              fontWeight: strong ? FontWeight.w700 : FontWeight.w500,
            ),
          ),
        ],
      ),
    );
  }
}
