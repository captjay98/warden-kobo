import 'package:maigida_mobile/features/lettings/providers/refresh_letting.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';

import '../data/letting_view.dart';
import '../providers/lock_providers.dart';
import 'pay_parts.dart';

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
  bool _locked = false;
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
      setState(() => _locked = true);
      refreshLetting(ref, widget.ref);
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
    final me = ref.watch(meProvider).value;

    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            TubaliScreenHead(
              icon: Icons.lock_outline,
              title: 'Verify House',
              subtitle: _subtitle(letting.value, me?.meterLabel),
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
                data: (view) => _Body(
                  view: view,
                  error: _error,
                  locked: _isLocked(view),
                  bankLine: me?.payoutDisplay,
                  holder: me?.name,
                ),
              ),
            ),
          ],
        ),
      ),
      bottomNavigationBar: letting.maybeWhen(
        data: (view) => PayDock(
          primaryKey: const Key('lock-cta'),
          label: _isLocked(view)
              ? 'Account locked · Ready for tenant'
              : 'Lock account & approve',
          done: _isLocked(view),
          onPressed: _isLocked(view) || _busy ? null : _lock,
          secondaryLabel: _isLocked(view) ? null : 'Decline this draft',
          onSecondary: () => _decline(view),
        ),
        orElse: () => null,
      ),
    );
  }

  bool _isLocked(LettingView v) =>
      _locked || v.isFunded || v.isDispatched || v.isArrived;

  /// The mock's "Barnawa GRA · Meter 4501…310": the place, then the landlord's own verified meter
  /// (first four and last three digits) when one is on file.
  String _subtitle(LettingView? v, String? meterLabel) {
    if (v == null) {
      return 'Loading the deed…';
    }
    final digits = (meterLabel ?? '').replaceAll(RegExp(r'\D'), '');
    if (digits.length < 8) {
      return v.placeLabel;
    }
    return '${v.placeLabel} · Meter ${digits.substring(0, 4)}…'
        '${digits.substring(digits.length - 3)}';
  }
}

class _Body extends StatelessWidget {
  const _Body({
    required this.view,
    required this.error,
    required this.locked,
    required this.bankLine,
    required this.holder,
  });

  final LettingView view;
  final String? error;
  final bool locked;

  /// "Access Bank ••••8821" from `GET /me`, or null when no payout account is saved.
  final String? bankLine;
  final String? holder;

  @override
  Widget build(BuildContext context) {
    final i = bankLine?.indexOf(' ••••') ?? -1;
    final bank = bankLine == null
        ? 'NO ACCOUNT SAVED'
        : (i < 0 ? bankLine! : bankLine!.substring(0, i)).toUpperCase();
    final last4 = i < 0 || bankLine == null
        ? null
        : bankLine!.substring(i + 5).trim();

    return TubaliMain(
      gap: 12,
      children: [
        if (error != null)
          TubaliRuleStrip(
            tone: TubaliRuleTone.stop,
            title: 'Could not lock the deed',
            detail: error!,
          ),
        PayCard(
          children: [
            PayMoneyHero(
              label: 'Your annual rent',
              amount: view.rentDisplay,
              amountKey: const Key('lock-rent'),
              chip: PayChip(
                view.agencyFeePercentLabel.isEmpty
                    ? 'Agent fee'
                    : view.agencyFeePercentLabel,
                tone: PayChipTone.brass,
              ),
            ),
          ],
        ),
        PayBankCard(
          stamp: locked,
          left: 'YOUR PAYOUT ACCOUNT',
          right: bank,
          number: last4 == null
              ? '•••• •••• •••• ••••'
              : '•••• •••• •••• $last4',
          footer: Text(
            holder == null || holder!.isEmpty
                ? 'Add a payout account first'
                : holder!,
            style: const TextStyle(fontWeight: FontWeight.w700),
          ),
        ),
      ],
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
