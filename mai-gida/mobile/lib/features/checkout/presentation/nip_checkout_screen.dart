import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';

import '../data/virtual_account.dart';
import '../providers/checkout_providers.dart';

/// Screen 14 · Dedicated Virtual Account NIP Transfer (MG-R6, MG-R11, design §10).
///
/// The tenant transfers the exact amount from any Nigerian bank app to the letting's own dedicated
/// account (`POST /lettings/{ref}/checkout`). The CBN honesty note is always shown: live Naira custody
/// runs through a licensed partner account, and sandbox mode moves no real money (MG-R6.3).
class NipCheckoutScreen extends ConsumerStatefulWidget {
  const NipCheckoutScreen({super.key, required this.ref});

  final String ref;

  @override
  ConsumerState<NipCheckoutScreen> createState() => _NipCheckoutScreenState();
}

class _NipCheckoutScreenState extends ConsumerState<NipCheckoutScreen> {
  bool _sent = false;

  Future<void> _copy(VirtualAccount account) async {
    await Clipboard.setData(ClipboardData(text: account.accountNumber));
    if (!mounted) {
      return;
    }
    HapticFeedback.selectionClick();
    ScaffoldMessenger.of(
      context,
    ).showSnackBar(const SnackBar(content: Text('Account number copied.')));
  }

  void _iHaveSent() {
    HapticFeedback.mediumImpact();
    setState(() => _sent = true);
    // Re-read the account: the webhook settles it and flips `status` to funded.
    ref.invalidate(virtualAccountProvider(widget.ref));
  }

  @override
  Widget build(BuildContext context) {
    final account = ref.watch(virtualAccountProvider(widget.ref));
    final funded = _sent || (account.value?.isFunded ?? false);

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
            const TubaliScreenHead(
              icon: Icons.account_balance_outlined,
              title: 'Transfer Rent',
              subtitle: 'Pay from any Nigerian bank app',
              pill: 'NIP',
            ),
            Expanded(
              child: account.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (e, _) => Center(
                  child: Padding(
                    padding: const EdgeInsets.all(TubaliTokens.s6),
                    child: Text(
                      e is ApiFailure
                          ? e.message
                          : 'Could not issue the account.',
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                  ),
                ),
                data: (view) => ListView(
                  padding: const EdgeInsets.fromLTRB(
                    TubaliTokens.s4,
                    0,
                    TubaliTokens.s4,
                    TubaliTokens.s4,
                  ),
                  children: [
                    _BankCard(account: view, onCopy: () => _copy(view)),
                    const SizedBox(height: TubaliTokens.s3),
                    _Rule(
                      color: funded ? TubaliTokens.ok : TubaliTokens.brass,
                      heading: funded
                          ? 'Transfer received'
                          : 'Held in a licensed trustee partner account',
                      body: funded
                          ? 'Your rent is now held safely. The landlord is only paid when you test the keys.'
                          : 'Zero card-limit issues · confirms in about 15 seconds.',
                    ),
                    const SizedBox(height: TubaliTokens.s3),
                    const _CbnNote(),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
      bottomNavigationBar: account.maybeWhen(
        data: (view) => TubaliThumbDock(
          primaryLabel: funded
              ? 'Rent is held'
              : 'I have sent ${view.expectedDisplay}',
          onPrimaryPressed: funded ? null : _iHaveSent,
          helperText:
              'Send the exact amount so the hold confirms automatically.',
        ),
        orElse: () => null,
      ),
    );
  }
}

class _BankCard extends StatelessWidget {
  const _BankCard({required this.account, required this.onCopy});

  final VirtualAccount account;
  final VoidCallback onCopy;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(TubaliTokens.s4),
      decoration: BoxDecoration(
        color: TubaliTokens.brandDeep,
        borderRadius: BorderRadius.circular(TubaliTokens.rLg),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  '${account.bankName.toUpperCase()} · ESCROW HOLD',
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(
                    color: TubaliTokens.paperWarm,
                    letterSpacing: 1.1,
                    fontSize: 11,
                  ),
                ),
              ),
              Text(
                'EXACT AMOUNT',
                style: Theme.of(context).textTheme.bodySmall?.copyWith(
                  color: TubaliTokens.brass,
                  letterSpacing: 1.1,
                  fontSize: 11,
                ),
              ),
            ],
          ),
          const SizedBox(height: TubaliTokens.s3),
          Text(
            account.accountNumberSpaced,
            key: const Key('nip-account-number'),
            style: Theme.of(context).textTheme.headlineSmall?.copyWith(
              color: TubaliTokens.onBrand,
              fontFamily: 'IBM Plex Mono',
              letterSpacing: 2,
            ),
          ),
          const SizedBox(height: TubaliTokens.s3),
          Row(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      account.accountName,
                      style: Theme.of(context).textTheme.bodySmall?.copyWith(
                        color: TubaliTokens.onBrand,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(height: TubaliTokens.s1),
                    Text(
                      account.expectedDisplay,
                      key: const Key('nip-amount'),
                      style: Theme.of(context).textTheme.titleMedium?.copyWith(
                        color: TubaliTokens.brass,
                        fontFamily: 'IBM Plex Mono',
                        fontSize: 20,
                      ),
                    ),
                  ],
                ),
              ),
              OutlinedButton(
                onPressed: onCopy,
                style: OutlinedButton.styleFrom(
                  foregroundColor: TubaliTokens.onBrand,
                  side: const BorderSide(color: TubaliTokens.brass),
                  minimumSize: const Size(72, TubaliTokens.minTap),
                ),
                child: const Text('Copy'),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _Rule extends StatelessWidget {
  const _Rule({required this.color, required this.heading, required this.body});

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

/// The CBN / FBO honesty note every checkout screen must state (MG-R6.3).
class _CbnNote extends StatelessWidget {
  const _CbnNote();

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(TubaliTokens.s3),
      decoration: BoxDecoration(
        color: TubaliTokens.paperWarm,
        borderRadius: BorderRadius.circular(TubaliTokens.rMd),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.gavel_outlined, size: 16, color: TubaliTokens.muted),
          const SizedBox(width: TubaliTokens.s3),
          Expanded(
            child: Text(
              'Live Naira custody runs through a CBN-licensed bank or trustee partner account. '
              'MaiGida never holds your money itself. In the sandbox, no real money moves.',
              style: Theme.of(context).textTheme.bodySmall,
            ),
          ),
        ],
      ),
    );
  }
}
