import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';

import '../data/letting_view.dart';
import '../providers/lock_providers.dart';

/// Screen 12 · Landlord Ownership & Dagi Lock (MG-R5, MG-R11, design §10).
///
/// The landlord reads the deed terms and signs the canonical hash with `POST /lettings/{ref}/
/// landlord-lock`. The payout account is the Dagi child-lock: it is bound to the deed at approval and
/// cannot change at handover.
class LandlordLockScreen extends ConsumerStatefulWidget {
  const LandlordLockScreen({super.key, required this.ref});

  final String ref;

  @override
  ConsumerState<LandlordLockScreen> createState() => _LandlordLockScreenState();
}

class _LandlordLockScreenState extends ConsumerState<LandlordLockScreen> {
  bool _busy = false;
  String? _error;

  Future<void> _lock() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(lockRepositoryProvider).approveDeed(widget.ref);
      if (!mounted) {
        return;
      }
      ref.invalidate(lettingProvider(widget.ref));
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Deed signed. Your payout account is locked.'),
        ),
      );
    } on ApiFailure catch (e) {
      if (mounted) {
        setState(() => _error = e.message);
      }
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  Future<void> _decline(LettingView letting) async {
    await showModalBottomSheet<void>(
      context: context,
      showDragHandle: true,
      builder: (context) => Padding(
        padding: const EdgeInsets.fromLTRB(
          TubaliTokens.s5,
          0,
          TubaliTokens.s5,
          TubaliTokens.s6,
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Not ready to lock?',
              style: Theme.of(context).textTheme.headlineSmall,
            ),
            const SizedBox(height: TubaliTokens.s2),
            Text(
              'Nothing has moved. The hold only opens after you sign. Tell your agent to '
              'withdraw this draft if the terms are wrong.',
              style: Theme.of(context).textTheme.bodyMedium,
            ),
            const SizedBox(height: TubaliTokens.s4),
            OutlinedButton(
              onPressed: () => Navigator.of(context).pop(),
              child: const Text('Close'),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final letting = ref.watch(lettingProvider(widget.ref));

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
              icon: Icons.lock_outline,
              title: 'Verify House',
              subtitle: letting.value?.placeLabel ?? 'Loading the deed…',
              pill: 'Landlord',
            ),
            Expanded(
              child: letting.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (e, _) => _ErrorBody(
                  message: e is ApiFailure
                      ? e.message
                      : 'Could not load this letting.',
                  onRetry: () => ref.invalidate(lettingProvider(widget.ref)),
                ),
                data: (view) => _Body(view: view, error: _error),
              ),
            ),
          ],
        ),
      ),
      bottomNavigationBar: letting.maybeWhen(
        data: (view) => TubaliThumbDock(
          primaryLabel: view.isFunded || view.isDispatched || view.isArrived
              ? 'Deed signed'
              : 'Lock account & approve',
          onPrimaryPressed:
              (view.isFunded || view.isDispatched || view.isArrived || _busy)
              ? null
              : _lock,
          helperText: 'Approving locks your payout account to this deed.',
          secondaryLabel: 'Decline this draft',
          onSecondaryPressed: () => _decline(view),
        ),
        orElse: () => null,
      ),
    );
  }
}

class _Body extends StatelessWidget {
  const _Body({required this.view, required this.error});

  final LettingView view;
  final String? error;

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.fromLTRB(
        TubaliTokens.s4,
        0,
        TubaliTokens.s4,
        TubaliTokens.s4,
      ),
      children: [
        if (error != null) ...[
          _InlineRule(
            color: TubaliTokens.stop,
            heading: 'Could not lock the deed',
            body: error!,
          ),
          const SizedBox(height: TubaliTokens.s3),
        ],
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
                  'Your annual rent',
                  style: Theme.of(context).textTheme.bodySmall,
                ),
                const SizedBox(height: TubaliTokens.s1),
                Row(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Expanded(
                      child: Text(
                        view.rentDisplay,
                        key: const Key('lock-rent'),
                        style: Theme.of(context).textTheme.displaySmall
                            ?.copyWith(
                              fontFamily: 'IBM Plex Mono',
                              fontSize: 30,
                            ),
                      ),
                    ),
                    _Chip(
                      label: view.agencyFeePercentLabel.isEmpty
                          ? 'Agent fee'
                          : view.agencyFeePercentLabel,
                      color: TubaliTokens.brass,
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: TubaliTokens.s3),
        Card(
          color: TubaliTokens.brandDeep,
          child: Padding(
            padding: const EdgeInsets.all(TubaliTokens.s4),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Icon(
                      Icons.gpp_good_outlined,
                      color: TubaliTokens.brass,
                      size: 16,
                    ),
                    const SizedBox(width: TubaliTokens.s2),
                    Text(
                      'LOCKED',
                      style: Theme.of(context).textTheme.bodySmall?.copyWith(
                        color: TubaliTokens.brass,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 1.5,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: TubaliTokens.s3),
                Text(
                  'YOUR PAYOUT ACCOUNT',
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(
                    color: TubaliTokens.paperWarm,
                    letterSpacing: 1.2,
                    fontSize: 11,
                  ),
                ),
                const SizedBox(height: TubaliTokens.s2),
                Text(
                  'Locked to this deed at approval',
                  style: Theme.of(context).textTheme.titleMedium?.copyWith(
                    color: TubaliTokens.onBrand,
                  ),
                ),
                const SizedBox(height: TubaliTokens.s2),
                Text(
                  'The rent can only be paid to the account you verified. It cannot change '
                  'at handover — that is the Dagi lock.',
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(
                    color: TubaliTokens.paperWarm,
                  ),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: TubaliTokens.s3),
        _InlineRule(
          color: TubaliTokens.brand,
          heading: 'You are approving exactly these terms',
          body:
              '${view.totalHoldDisplay} in total — rent plus the fees shown. Nothing else is added at handover.',
        ),
      ],
    );
  }
}

class _InlineRule extends StatelessWidget {
  const _InlineRule({
    required this.color,
    required this.heading,
    required this.body,
  });

  final Color color;
  final String heading;
  final String body;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(TubaliTokens.s3),
      decoration: BoxDecoration(
        color: TubaliTokens.paper,
        borderRadius: BorderRadius.circular(TubaliTokens.rMd),
        border: Border.all(color: TubaliTokens.hair),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            margin: const EdgeInsets.only(top: 4),
            width: 10,
            height: 10,
            decoration: BoxDecoration(color: color, shape: BoxShape.circle),
          ),
          const SizedBox(width: TubaliTokens.s3),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(heading, style: Theme.of(context).textTheme.titleMedium),
                const SizedBox(height: TubaliTokens.s1),
                Text(body, style: Theme.of(context).textTheme.bodySmall),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _Chip extends StatelessWidget {
  const _Chip({required this.label, required this.color});

  final String label;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: TubaliTokens.s3,
        vertical: TubaliTokens.s1 + 2,
      ),
      decoration: BoxDecoration(
        color: color,
        borderRadius: BorderRadius.circular(TubaliTokens.rPill),
      ),
      child: Text(
        label,
        style: const TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          color: TubaliTokens.ink,
        ),
      ),
    );
  }
}

class _ErrorBody extends StatelessWidget {
  const _ErrorBody({required this.message, required this.onRetry});

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(TubaliTokens.s6),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              message,
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.bodyMedium,
            ),
            const SizedBox(height: TubaliTokens.s4),
            OutlinedButton(onPressed: onRetry, child: const Text('Try again')),
          ],
        ),
      ),
    );
  }
}
