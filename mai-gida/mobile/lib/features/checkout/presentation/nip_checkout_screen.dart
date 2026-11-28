import 'package:maigida_mobile/features/lettings/providers/refresh_letting.dart';
import 'dart:async';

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

  Timer? _tick;
  String? _number; // the account the countdown is for
  String?
  _refreshedAt; // the account number we already re-issued for, so a stuck clock cannot loop
  bool _notice = false;
  DateTime? _deadline;

  @override
  void initState() {
    super.initState();
    _tick = Timer.periodic(const Duration(seconds: 1), (_) => _onTick());
  }

  @override
  void dispose() {
    _tick?.cancel();
    super.dispose();
  }

  Duration? get _left {
    final deadline = _deadline;
    if (deadline == null) {
      return null;
    }
    final left = deadline.difference(ref.read(nowProvider)());

    return left.isNegative ? Duration.zero : left;
  }

  /// Starts the countdown for an account that has just arrived. The phone clock only measures the seconds
  /// since arrival; how long is left comes from the server (`VirtualAccount.remaining`).
  void _track(VirtualAccount view) {
    if (view.accountNumber != _number) {
      _notice = _refreshedAt != null && _refreshedAt == _number;
      _refreshedAt = null;
    }
    _number = view.accountNumber;
    final remaining = view.remaining;
    _deadline = remaining == null
        ? null
        : ref.read(nowProvider)().add(remaining);
  }

  void _onTick() {
    final view = ref.read(virtualAccountProvider(widget.ref)).value;
    if (!mounted || view == null || view.isFunded || _deadline == null) {
      return;
    }
    if (_left == Duration.zero && _refreshedAt != view.accountNumber) {
      // Calling checkout after the expiry is the server's "get a new account" action.
      _refreshedAt = view.accountNumber;
      ref.invalidate(virtualAccountProvider(widget.ref));
    }
    setState(() {});
  }

  static String _clock(Duration d) {
    // Accounts now last up to 24 hours: past an hour, mm:ss would read "1101:25".
    if (d.inHours >= 1) {
      return '${d.inHours}h ${(d.inMinutes % 60).toString().padLeft(2, '0')}m';
    }
    final m = d.inMinutes.toString().padLeft(2, '0');
    final s = (d.inSeconds % 60).toString().padLeft(2, '0');

    return '$m:$s';
  }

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
    refreshLetting(ref, widget.ref);
  }

  @override
  Widget build(BuildContext context) {
    final account = ref.watch(virtualAccountProvider(widget.ref));
    // The webhook funds the letting: when the account reads funded, every list and card reads it too.
    ref.listen(virtualAccountProvider(widget.ref), (prev, next) {
      if (next.value?.isFunded == true && prev?.value?.isFunded != true) {
        refreshLetting(ref, widget.ref);
      }
    });
    final current = account.value;
    final funded = current?.isFunded ?? false;
    if (current != null && current.accountNumber != _number) {
      _track(current);
    }
    // A closed account or a refund has nothing to count down to.
    final closed =
        current != null &&
        (current.transfer.isRefundDue || !current.hasAccount);
    final left = funded || closed ? null : _left;

    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            TubaliScreenHead(
              icon: Icons.account_balance_outlined,
              title: 'Transfer Rent',
              subtitle: 'Pay from any Nigerian bank app',
              pill: funded
                  ? 'Received'
                  : left == null
                  ? (current?.transfer.isRefundDue ?? false)
                        ? 'Refund'
                        : 'Pending'
                  : _clock(left),
            ),
            Expanded(
              child: account.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (e, _) => _Refusal(
                  failure: e,
                  onRetry: () =>
                      ref.invalidate(virtualAccountProvider(widget.ref)),
                ),
                data: (view) => TubaliMain(
                  gap: 12,
                  children: [
                    if (view.hasAccount && !view.transfer.isRefundDue)
                      _BankCard(
                        account: view,
                        copied: _copied,
                        onCopy: () => _copy(view),
                      )
                    else
                      _MoneyCard(account: view),
                    PayCard(
                      lattice: false,
                      children: [
                        if (_notice && !funded)
                          const PayRuleStrip(
                            key: Key('nip-expired-notice'),
                            first: true,
                            title: 'The last account expired',
                            detail:
                                'If you sent money after this, it will be returned. Send the rest to this new account.',
                          ),
                        if (view.transfer.isPartial)
                          PayRuleStrip(
                            key: const Key('nip-partial'),
                            first: !(_notice && !funded),
                            title:
                                '${view.transfer.pendingDisplay} received, send ${view.transfer.remainingDisplay} more',
                            detail:
                                'Send the rest to the same account. Your rent is held only when the full amount is in.',
                          ),
                        if (view.transfer.isRefundDue)
                          PayRuleStrip(
                            key: const Key('nip-refund-due'),
                            first: !(_notice && !funded),
                            title: 'Your money is coming back',
                            // The server's one sentence; the per-refund lines below only repeat it.
                            detail:
                                view.transfer.refundMessage ??
                                (view.transfer.refunds.isEmpty
                                    ? 'All of it will be returned to you.'
                                    : _refundLine(view.transfer.refunds.first)),
                          ),
                        if (!view.transfer.isRefundDue)
                          for (final refund in view.transfer.refunds)
                            PayRuleStrip(
                              key: Key('nip-refund-${refund.reason}'),
                              brass: true,
                              title: _refundLine(refund),
                              detail: 'We told you in your inbox as well.',
                            ),
                        if (funded ||
                            (view.hasAccount && !view.transfer.isRefundDue))
                          PayRuleStrip(
                            first: !(_notice && !funded),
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
              ? '${view.expectedDisplay} confirmed in hold'
              : view.transfer.isRefundDue || view.transfer.isUnderpaid
              ? 'Refund on its way'
              : _sent
              ? 'Check my transfer'
              : 'I have sent ${view.transfer.isPartial ? view.transfer.remainingDisplay : view.expectedDisplay}',
          onPressed:
              funded || view.transfer.isRefundDue || view.transfer.isUnderpaid
              ? null
              : _iHaveSent,
        ),
        orElse: () => null,
      ),
    );
  }
}

String _refundLine(TransferRefund r) => switch (r.reason) {
  'overpaid' => '${r.amountDisplay} extra will be returned to you.',
  'cannot_fund' =>
    '${r.amountDisplay} could not be used because another tenancy now holds the flat. All of it will be returned to you.',
  'paid_late' =>
    '${r.amountDisplay} arrived after the deed ended and will be returned to you.',
  _ => '${r.amountDisplay} was not enough and will be returned to you.',
};

/// A refused checkout in the server's own words, with the next step. `no_caretaker` and `deed_expired` come as named
/// violations (R-09, R-06); anything else shows the failure message.
class _Refusal extends StatelessWidget {
  const _Refusal({required this.failure, required this.onRetry});

  final Object failure;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final f = failure is ApiFailure ? failure as ApiFailure : null;
    final caretaker = f?.violationMessage('no_caretaker');
    final expired = f?.violationMessage('deed_expired');
    final text =
        caretaker ?? expired ?? f?.message ?? 'Could not issue the account.';
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(TubaliTokens.s6),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          spacing: TubaliTokens.s3,
          children: [
            Text(
              text,
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.bodyMedium,
            ),
            if (caretaker != null)
              Text(
                'Ask the landlord to name a caretaker, then try again.',
                key: const Key('nip-no-caretaker-next'),
                textAlign: TextAlign.center,
                style: Theme.of(context).textTheme.bodySmall,
              ),
            if (expired == null)
              OutlinedButton(
                key: const Key('nip-retry'),
                onPressed: onRetry,
                child: const Text('Try again'),
              ),
          ],
        ),
      ),
    );
  }
}

/// The mock writes the exact transfer amount to the kobo, "₦1,320,000.00"; the server's display string drops a zero
/// kobo part. Only adds the missing ".00" to a whole-naira string, so a figure that already has kobo is left alone.
String withKobo(String display) =>
    display.contains('.') ? display : '$display.00';

/// The tenant's money when there is no account to pay into (checkout refused, or the flat was taken): what is still
/// to send, or what is coming back, from `GET /lettings/{ref}` `transfer`.
class _MoneyCard extends StatelessWidget {
  const _MoneyCard({required this.account});

  final VirtualAccount account;

  @override
  Widget build(BuildContext context) {
    final t = account.transfer;
    final back = t.isRefundDue || t.isUnderpaid;
    final single = t.refunds.length == 1 ? t.refunds.first.amountDisplay : null;
    final amount = back
        ? (single ?? t.pendingDisplay ?? account.expectedDisplay)
        : (t.remainingDisplay ?? account.expectedDisplay);

    return PayBankCard(
      left: back ? 'MONEY COMING BACK' : 'YOUR TRANSFER',
      right: back ? 'REFUND' : 'STILL TO SEND',
      number: withKobo(amount),
      numberKey: const Key('nip-money-amount'),
      footer: Text(
        back
            ? 'Nothing more to send.'
            : 'Total ${withKobo(account.expectedDisplay)}',
        key: const Key('nip-money-note'),
      ),
    );
  }
}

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
    final partial =
        account.transfer.isPartial && account.transfer.remainingDisplay != null;
    return PayBankCard(
      left: '${account.bankName.toUpperCase()} · ESCROW HOLD',
      right: partial ? 'STILL TO SEND' : 'EXACT AMOUNT',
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
                  withKobo(
                    partial
                        ? account.transfer.remainingDisplay!
                        : account.expectedDisplay,
                  ),
                  key: const Key('nip-amount'),
                  style: TextStyle(
                    fontFamily: 'IBM Plex Mono',
                    fontFamilyFallback: ['Noto Sans Naira'],
                    fontSize: 15,
                    color: context.tubali.brass,
                  ),
                ),
                if (partial)
                  Text(
                    'Total ${withKobo(account.expectedDisplay)}',
                    key: const Key('nip-total'),
                    style: const TextStyle(
                      fontSize: 12,
                      color: Color(0xFFE5D2C0),
                      height: 1.4,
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
