import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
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
                _HoldRow(letting: letting, meId: me?.id),
              OutlinedButton.icon(
                onPressed: () => context.go('/explore'),
                icon: const Icon(Icons.add_home_outlined, size: 18),
                label: const Text('New letting or check quote'),
              ),
            ],
    );

    return TubaliFormScaffold(
      icon: Icons.verified_user_outlined,
      kicker: 'My Lettings',
      subtitle: active == null
          ? 'Loading your holds…'
          : (me?.name ?? 'Your protected rent holds'),
      pill: active == null ? null : '$active Active',
      // The mock's `.p-main--top` (screen 18).
      alignTop: true,
      gap: 12,
      body: body,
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

    return Container(
      key: const Key('holds-total'),
      width: double.infinity,
      padding: const EdgeInsets.all(TubaliTokens.s4),
      decoration: BoxDecoration(
        color: TubaliTokens.brandDeep,
        borderRadius: BorderRadius.circular(TubaliTokens.rMd),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Protected rent in hold',
            style: TextStyle(fontSize: 12, color: TubaliTokens.paperWarm),
          ),
          const SizedBox(height: TubaliTokens.s1),
          Text(
            _money(minor),
            style: const TextStyle(
              fontFamily: 'IBM Plex Mono',
              fontSize: 28,
              fontWeight: FontWeight.w700,
              color: TubaliTokens.onBrand,
            ),
          ),
          const SizedBox(height: TubaliTokens.s1),
          const Text(
            'Bank accounts and meters locked to each deed',
            style: TextStyle(fontSize: 12, color: TubaliTokens.brass),
          ),
        ],
      ),
    );
  }

  static String _money(int minor) {
    final abs = minor.abs();
    final naira = (abs ~/ 100).toString();
    final kobo = (abs % 100).toString().padLeft(2, '0');
    final grouped = StringBuffer();
    for (var i = 0; i < naira.length; i++) {
      if (i > 0 && (naira.length - i) % 3 == 0) {
        grouped.write(',');
      }
      grouped.write(naira[i]);
    }
    return '₦$grouped.$kobo';
  }
}

class _HoldRow extends StatelessWidget {
  const _HoldRow({required this.letting, required this.meId});

  final LettingView letting;
  final int? meId;

  @override
  Widget build(BuildContext context) {
    final role = meId == null ? '' : letting.roleFor(meId!);
    final chip = _chip(context);

    return Card(
      child: ListTile(
        onTap: () => context.push('/lettings/${letting.ref}/codes'),
        leading: Icon(_icon, color: TubaliTokens.brand),
        title: Text(letting.placeLabel),
        subtitle: Text(
          [letting.totalHoldDisplay, if (role.isNotEmpty) role].join(' · '),
          style: const TextStyle(fontFamily: 'IBM Plex Mono', fontSize: 13),
        ),
        trailing: chip,
      ),
    );
  }

  IconData get _icon => switch (letting.dealState) {
    'completed_rejected_refunded' => Icons.home_outlined,
    _ => Icons.home_work_outlined,
  };

  Widget _chip(BuildContext context) {
    final (label, color, soft) = switch (letting.dealState) {
      'completed_rejected_refunded' => (
        'Rejected',
        TubaliTokens.stop,
        TubaliTokens.stopSoft,
      ),
      'completed_released' => (
        'Released',
        TubaliTokens.ok,
        TubaliTokens.okSoft,
      ),
      'disputed_pending_resolution' => (
        'In review',
        TubaliTokens.stop,
        TubaliTokens.stopSoft,
      ),
      'arrived' => ('Keys ready', TubaliTokens.ok, TubaliTokens.okSoft),
      'dispatched' => ('Keys ready', TubaliTokens.ok, TubaliTokens.okSoft),
      _ => ('Lock bank', TubaliTokens.brand, TubaliTokens.brandSoft),
    };
    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: TubaliTokens.s3,
        vertical: TubaliTokens.s1,
      ),
      decoration: BoxDecoration(
        color: soft,
        borderRadius: BorderRadius.circular(TubaliTokens.rPill),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          color: color,
        ),
      ),
    );
  }
}
