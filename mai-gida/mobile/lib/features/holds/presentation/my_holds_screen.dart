import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/format/day_first.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/core/widgets/tubali_rows.dart';
import 'package:maigida_mobile/features/lettings/presentation/mock_parts.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';

import '../providers/holds_providers.dart';

/// Screen 21 · My Holds Dashboard (MG-R11, design §10).
///
/// The member's own lettings from `GET /api/v1/lettings`, newest first, with the protected rent
/// still in hold across the active ones. Each row opens its letting; the total counts only what is
/// still held.
class MyHoldsScreen extends ConsumerWidget {
  const MyHoldsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final holds = ref.watch(myHoldsProvider);
    final me = ref.watch(meProvider).value;

    final active = holds.maybeWhen(
      data: (l) => l.where((x) => !x.isTerminal).length,
      orElse: () => null,
    );
    final List<Widget> body = holds.when(
      loading: () => const [Center(child: CircularProgressIndicator())],
      error: (e, _) => [
        Text(
          e is ApiFailure ? e.message : 'Could not load your holds.',
          textAlign: TextAlign.center,
          style: Theme.of(context).textTheme.bodyMedium,
        ),
        OutlinedButton(
          key: const Key('holds-retry'),
          onPressed: () => ref.invalidate(myHoldsProvider),
          child: const Text('Try again'),
        ),
      ],
      data: (lettings) => lettings.isEmpty
          ? [
              Text(
                'No holds yet. Lock a flat and your protected rent shows here.',
                textAlign: TextAlign.center,
                style: Theme.of(context).textTheme.bodyMedium,
              ),
            ]
          : [
              _ProtectedTotal(lettings: lettings),
              for (final letting in lettings)
                _HoldRow(letting: letting),
            ],
    );

    return TubaliFormScaffold(
      icon: Icons.home_outlined,
      kicker: 'My Lettings',
      subtitle: holds.hasError
          ? 'Could not load your holds'
          : active == null
          ? 'Loading your holds…'
          : (me?.name ?? 'Your protected rent holds'),
      pill: active == null ? null : '$active Active',
      // The mock's `.p-main--top` (screen 18).
      alignTop: true,
      gap: 12,
      body: body,
      // The mock's full-width primary button under the spacer.
      footer: FilledButton(
        key: const Key('holds-new-letting'),
        onPressed: () => context.go('/explore'),
        child: const Text('+ New letting or check quote'),
      ),
    );
  }
}

class _ProtectedTotal extends StatelessWidget {
  const _ProtectedTotal({required this.lettings});

  final List<LettingView> lettings;

  @override
  Widget build(BuildContext context) {
    final minor = lettings
        .where((l) => !l.isTerminal)
        .fold<int>(0, (sum, l) => sum + l.totalHoldMinor);

    // The mock's `.bank-card`: a dark brown gradient, 18 px radius, 15 px padding, 12 px grid gap.
    return Container(
      key: const Key('holds-total'),
      width: double.infinity,
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [Color(0xFF24160E), Color(0xFF3C2518), Color(0xFF5A2B17)],
          stops: [0, .65, 1],
        ),
        borderRadius: BorderRadius.circular(18),
        boxShadow: const [
          BoxShadow(
            color: Color(0x3324160E),
            blurRadius: 24,
            offset: Offset(0, 12),
          ),
        ],
      ),
      child: Column(
        spacing: 12,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Protected rent in hold',
            style: TextStyle(fontSize: 12, color: Color(0xFFE5D2C0)),
          ),
          Text(
            _money(minor),
            style: const TextStyle(
              fontFamily: 'IBM Plex Mono',
              fontFamilyFallback: ['Noto Sans Naira'],
              fontSize: 28,
              fontWeight: FontWeight.w700,
              height: 1.4,
              color: TubaliTokens.onBrand,
            ),
          ),
          const Text(
            'Meters & landlord accounts locked',
            style: TextStyle(fontSize: 12, color: Color(0xFF8CC7A6)),
          ),
        ],
      ),
    );
  }

  /// Whole naira like the mock (`₦4,070,000`); kobo only when there are some.
  static String _money(int minor) {
    final abs = minor.abs();
    final naira = (abs ~/ 100).toString();
    final kobo = abs % 100;
    final grouped = StringBuffer();
    for (var i = 0; i < naira.length; i++) {
      if (i > 0 && (naira.length - i) % 3 == 0) {
        grouped.write(',');
      }
      grouped.write(naira[i]);
    }
    return '₦$grouped${kobo == 0 ? '' : '.${kobo.toString().padLeft(2, '0')}'}';
  }
}

class _HoldRow extends StatelessWidget {
  const _HoldRow({required this.letting});

  final LettingView letting;
  @override
  Widget build(BuildContext context) {
    final (fallback, tone) = switch (letting.dealState) {
      'completed_rejected_refunded' => ('Rejected', MockChipTone.stop),
      'completed_released' => ('Released', MockChipTone.ok),
      'disputed_pending_resolution' => ('In review', MockChipTone.stop),
      'arrived' || 'dispatched' => ('Keys ready', MockChipTone.ok),
      _ => ('Lock bank', MockChipTone.brass),
    };
    // The server says what THIS member does next; the old state word is only for a server that does not.
    final label = (letting.nextAction ?? '').isNotEmpty
        ? letting.nextAction!
        : fallback;
    final stop = letting.dealState == 'completed_rejected_refunded';
    final place = [
      if ((letting.listingNeighborhood ?? '').isNotEmpty)
        letting.listingNeighborhood!,
      if ((letting.listingCity ?? '').isNotEmpty) letting.listingCity!,
    ].join(', ');

    return TubaliRowItem(
      onTap: () => context.push('/lettings/${letting.ref}/codes'),
      leading: TubaliHouseIcon(stop: stop),
      title: [
        place.isEmpty ? letting.placeLabel : place,
        if ((letting.unitLabel ?? '').isNotEmpty) letting.unitLabel!,
      ].join(' · '),
      subtitle: [
        letting.totalHoldDisplay.replaceFirst(RegExp(r'\.00$'), ''),
        if (dayFirstIso(letting.tenancyStartDate) != null)
          'from ${dayFirstIso(letting.tenancyStartDate)}',
      ].join(' · '),
      fitSubtitle: true,
      trailing: MockChip(label, tone: tone, maxWidth: 108),
    );
  }
}
