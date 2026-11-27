import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/verification/data/verification_models.dart';
import 'package:maigida_mobile/features/verification/presentation/widgets/proof_parts.dart';
import 'package:maigida_mobile/features/verification/providers/verification_providers.dart';
import 'package:material_ui/material_ui.dart';

/// Screen 04 — Payout Bank Setup (NUBAN + NIN name match), wired to `POST /api/v1/verifications/bank`.
///
/// The sandbox fixtures resolve one deterministic owner name per bank; the account name must match
/// the NIN/BVN holder. Only the masked account number is ever shown back (R7.4).
class BankKycScreen extends ConsumerStatefulWidget {
  const BankKycScreen({super.key});

  @override
  ConsumerState<BankKycScreen> createState() => _BankKycScreenState();
}

class _BankKycScreenState extends ConsumerState<BankKycScreen> {
  /// The mock's pill labels ("Access"); the matched strip spells the bank out from [_bankNames].
  static const _banks = <String, String>{
    'access': 'Access',
    'gtbank': 'GTBank',
    'zenith': 'Zenith',
    'kuda': 'Kuda',
    'uba': 'UBA',
    'firstbank': 'FirstBank',
  };

  static const _bankNames = <String, String>{'access': 'Access Bank'};

  final _accountNumber = TextEditingController();
  final _nin = TextEditingController();
  String _bank = 'access';
  ResolvedAccount? _resolved;
  BankIdentity? _identity;
  bool _resolving = false;
  bool _submitting = false;
  String? _error;
  int _runs = 0;

  @override
  void dispose() {
    _accountNumber.dispose();
    _nin.dispose();
    super.dispose();
  }

  /// The name behind the NUBAN appears as soon as the ten digits are typed (the mock shows it before Save).
  Future<void> _resolve() async {
    final run = ++_runs;
    setState(() {
      _resolved = null;
      _identity = null;
      _error = null;
    });
    if (_accountNumber.text.length != 10) {
      return;
    }
    setState(() => _resolving = true);
    try {
      final resolved = await ref
          .read(verificationRepositoryProvider)
          .resolveBank(bank: _bank, accountNumber: _accountNumber.text);
      if (mounted && run == _runs) {
        setState(() => _resolved = resolved);
      }
    } on ApiFailure catch (e) {
      if (mounted && run == _runs) {
        setState(() => _error = e.message);
      }
    } catch (_) {
      if (mounted && run == _runs) {
        setState(() => _error = 'We could not look up that account.');
      }
    } finally {
      if (mounted && run == _runs) {
        setState(() => _resolving = false);
      }
    }
  }

  Future<void> _submit() async {
    final resolved = _resolved;
    // R4.1 asks for a NIN/BVN holder-name match, so the NIN is still typed once the name has resolved.
    if (resolved == null || _nin.text.length != 11) {
      setState(() => _error = 'Enter your 11-digit NIN to save this account.');
      return;
    }
    setState(() {
      _submitting = true;
      _error = null;
    });
    try {
      final identity = await ref
          .read(verificationRepositoryProvider)
          .verifyBank(
            bank: _bank,
            accountNumber: _accountNumber.text,
            nin: _nin.text,
            accountName: resolved.accountName,
          );
      setState(() => _identity = identity);
    } on ApiFailure catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(
        () => _error = 'We could not verify that account. Please try again.',
      );
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final identity = _identity;
    return TubaliFormScaffold(
      icon: Icons.account_balance_outlined,
      kicker: 'Payout Bank',
      subtitle: 'Rent & refund destination',
      body: [
        TubaliCard(
          children: [
            TubaliPillRow(
              children: [
                for (final entry in _banks.entries)
                  TubaliPillButton(
                    tubali: true,
                    key: Key('bank.pill.${entry.key}'),
                    label: entry.value,
                    selected: _bank == entry.key,
                    onTap: () {
                      _bank = entry.key;
                      _resolve();
                    },
                  ),
              ],
            ),
            const SizedBox(height: TubaliTokens.s3),
            TubaliTextField(
              key: const Key('bank.accountNumber'),
              label: '10-digit NUBAN',
              controller: _accountNumber,
              hintText: '0041928821',
              keyboardType: TextInputType.number,
              maxLength: 10,
              onChanged: (_) => _resolve(),
            ),
            if (_resolving)
              Text(
                'Looking up the account…',
                key: const Key('bank.resolving'),
                style: AppTextStyles.caption,
              ),
            if (_resolved != null)
              Padding(
                key: const Key('bank.matched'),
                padding: const EdgeInsets.only(bottom: TubaliTokens.s3),
                child: TubaliPersonStrip(
                  name: _resolved!.accountName,
                  detail:
                      '${_bankNames[_resolved!.bank] ?? _banks[_resolved!.bank] ?? _resolved!.bank} · ${_resolved!.accountNumberMasked}',
                  chip: _resolved!.nameMatchesProfile
                      ? 'Matched'
                      : 'Not your name',
                ),
              ),
            if (_resolved != null && _identity == null)
              TubaliTextField(
                key: const Key('bank.nin'),
                label: '11-digit NIN',
                controller: _nin,
                hintText: 'NIN / BVN holder',
                keyboardType: TextInputType.number,
                maxLength: 11,
              ),
            if (_error != null)
              Text(
                _error!,
                style: AppTextStyles.body.copyWith(color: TubaliTokens.stop),
              ),
          ],
        ),
      ],
      dock: identity != null
          ? TubaliThumbDock(
              primaryKey: const Key('bank.continue'),
              primaryLabel: 'Continue to property proof',
              onPrimaryPressed: () => context.push(AppRoutes.propertyProof),
            )
          : TubaliThumbDock(
              primaryKey: const Key('bank.submit'),
              primaryLabel: _submitting
                  ? 'Checking…'
                  : 'Save verified bank account',
              onPrimaryPressed: _submitting ? null : _submit,
            ),
    );
  }
}
