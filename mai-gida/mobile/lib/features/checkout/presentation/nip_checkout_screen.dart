import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';

import '../../lock/presentation/pay_parts.dart';
import '../data/virtual_account.dart';
import '../providers/checkout_providers.dart';

/// Screen 11 · Virtual Account Transfer, NIP (MG-R6, MG-R11, design §10).
///
/// The tenant transfers the exact amount from any Nigerian bank app to the letting's own dedicated
/// account (`POST /lettings/{ref}/checkout`). The trustee-partner rule and the sandbox line (MG-R6.3,
/// product honesty rules: no real money moves here, live custody needs a CBN-licensed partner) sit in
/// the mock's rule-strip card.
class NipCheckoutScreen extends ConsumerStatefulWidget {
  const NipCheckoutScreen({super.key, required this.ref});

  final String ref;

  @override
  ConsumerState<NipCheckoutScreen> createState() => _NipCheckoutScreenState();
}

class _NipCheckoutScreenState extends ConsumerState<NipCheckoutScreen> {
  bool _sent = false;
  bool _copied = false;

  Future<void> _copy(VirtualAccount account) async {
    await Clipboard.setData(ClipboardData(text: account.accountNumber));
    if (!mounted) {
      return;
    }
    HapticFeedback.selectionClick();
    setState(() => _copied = true);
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
    final funded = account.value?.isFunded ?? false;

    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            TubaliScreenHead(
              icon: Icons.account_balance_outlined,
              title: 'Transfer Rent',
              subtitle: 'Pay from any Nigerian bank app',
              // shortcut: the mock's 29:45 countdown has no backing data (the API sends no expiry),
              // so the pill shows the real status; add an expires_at to the checkout reply for a timer.
              pill: funded ? 'Received' : 'Pending',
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
                data: (view) => TubaliMain(
                  gap: 12,
                  children: [
                    _BankCard(
                      account: view,
                      copied: _copied,
                      onCopy: () => _copy(view),
                    ),
                    PayCard(
                      lattice: false,
                      children: [
                        PayRuleStrip(
                          first: true,
                          title: funded
                              ? 'Transfer received'
                              : 'Held in licensed trustee partner account',
                          detail: funded
                              ? 'Your rent is now held safely. The landlord is only paid when you test the keys.'
                              : 'Zero card limit issues · confirms in ~15 seconds.',
                        ),
                        const PayRuleStrip(
                          brass: true,
                          title: 'Sandbox: no real money moves',
                          detail:
                              'Live custody runs through a CBN-licensed bank or trustee partner account, never MaiGida itself.',
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
      bottomNavigationBar: account.maybeWhen(
        data: (view) => PayDock(
          primaryKey: const Key('nip-done'),
          done: funded,
          label: funded
              ? '${view.expectedDisplay} confirmed in hold ✓'
              : _sent
              ? 'Check my transfer'
              : 'I have sent ${view.expectedDisplay}',
          onPressed: funded ? null : _iHaveSent,
        ),
        orElse: () => null,
      ),
    );
  }
}

/// The mock writes the exact transfer amount to the kobo, "₦1,320,000.00"; the server's display string drops a zero
/// kobo part. Only adds the missing ".00" to a whole-naira string, so a figure that already has kobo is left alone.
String withKobo(String display) =>
    display.contains('.') ? display : '$display.00';

class _BankCard extends StatelessWidget {
  const _BankCard({
    required this.account,
    required this.copied,
    required this.onCopy,
  });

  final VirtualAccount account;
  final bool copied;
  final VoidCallback onCopy;

  @override
  Widget build(BuildContext context) {
    return PayBankCard(
      left: '${account.bankName.toUpperCase()} · ESCROW HOLD',
      right: 'EXACT AMOUNT',
      number: account.accountNumberSpaced,
      numberKey: const Key('nip-account-number'),
      footer: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  account.accountName,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
                Text(
                  withKobo(account.expectedDisplay),
                  key: const Key('nip-amount'),
                  style: const TextStyle(
                    fontFamily: 'IBM Plex Mono',
                    fontFamilyFallback: ['Noto Sans Naira'],
                    fontSize: 15,
                    color: TubaliTokens.brass,
                  ),
                ),
              ],
            ),
          ),
          GestureDetector(
            key: const Key('nip-copy'),
            onTap: onCopy,
            child: Container(
              height: 36,
              padding: const EdgeInsets.symmetric(horizontal: 12),
              alignment: Alignment.center,
              decoration: BoxDecoration(
                color: const Color(0xFF382419),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: const Color(0xFF4C3629)),
              ),
              child: Text(
                copied ? 'Copied' : 'Copy',
                style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: Color(0xFFF4ECE0),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
