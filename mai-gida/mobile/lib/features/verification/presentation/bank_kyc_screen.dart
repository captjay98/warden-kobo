import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/verification/data/verification_models.dart';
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
  static const _banks = <String, String>{
    'access': 'Access Bank',
    'gtbank': 'GTBank',
    'zenith': 'Zenith',
    'kuda': 'Kuda',
    'uba': 'UBA',
    'firstbank': 'FirstBank',
  };

  final _accountNumber = TextEditingController();
  final _nin = TextEditingController();
  final _accountName = TextEditingController();
  String _bank = 'access';
  BankIdentity? _identity;
  bool _submitting = false;
  String? _error;

  @override
  void dispose() {
    _accountNumber.dispose();
    _nin.dispose();
    _accountName.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_accountNumber.text.length != 10 ||
        _nin.text.length != 11 ||
        _accountName.text.trim().isEmpty) {
      setState(
        () => _error =
            'Enter a 10-digit NUBAN, your 11-digit NIN and the account name.',
      );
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
            accountName: _accountName.text.trim(),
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
      kicker: 'Payout Bank',
      subtitle: 'Rent & refund destination',
      body: [
        TubaliCard(
          children: [
            Wrap(
              spacing: TubaliTokens.s2,
              runSpacing: TubaliTokens.s2,
              children: [
                for (final entry in _banks.entries)
                  TubaliSelectPill(
                    key: Key('bank.pill.${entry.key}'),
                    label: entry.value,
                    selected: _bank == entry.key,
                    onTap: () => setState(() => _bank = entry.key),
                  ),
              ],
            ),
            const SizedBox(height: TubaliTokens.s4),
            TubaliTextField(
              key: const Key('bank.accountNumber'),
              label: '10-digit NUBAN',
              controller: _accountNumber,
              hintText: '0041928821',
              keyboardType: TextInputType.number,
              maxLength: 10,
            ),
            TubaliTextField(
              key: const Key('bank.nin'),
              label: '11-digit NIN',
              controller: _nin,
              hintText: 'NIN / BVN holder',
              keyboardType: TextInputType.number,
              maxLength: 11,
            ),
            TubaliTextField(
              key: const Key('bank.accountName'),
              label: 'Account name',
              controller: _accountName,
              hintText: 'Exactly as the bank has it',
            ),
            if (identity != null)
              Padding(
                key: const Key('bank.matched'),
                padding: const EdgeInsets.only(bottom: TubaliTokens.s3),
                child: TubaliRuleStrip(
                  title:
                      '${identity.accountName} · ${identity.accountNumberMasked}',
                  detail: 'NIN + bank name match confirmed.',
                ),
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
