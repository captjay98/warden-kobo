import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:material_ui/material_ui.dart';

/// Screen 03 — Verify Phone (SMS OTP), wired to `POST /api/v1/auth/otp/verify`.
///
/// Six wells mirror the typed digits; the simulated-SMS note is honest about there being no real
/// carrier message.
class VerifyOtpScreen extends ConsumerStatefulWidget {
  const VerifyOtpScreen({super.key, required this.phone});

  final String phone;

  @override
  ConsumerState<VerifyOtpScreen> createState() => _VerifyOtpScreenState();
}

class _VerifyOtpScreenState extends ConsumerState<VerifyOtpScreen> {
  final _code = TextEditingController();
  bool _submitting = false;
  String? _error;

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_code.text.length != 6) {
      setState(() => _error = 'Enter the 6-digit code from your SMS.');
      return;
    }
    setState(() {
      _submitting = true;
      _error = null;
    });
    try {
      await ref.read(authSessionProvider.notifier).verifyOtp(code: _code.text);
      if (!mounted) {
        return;
      }
      context.go(AppRoutes.explore);
    } on ApiFailure catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(
        () => _error = 'We could not verify that code. Please try again.',
      );
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final entered = _code.text;
    return TubaliFormScaffold(
      kicker: 'Verify Number',
      subtitle: widget.phone.isEmpty ? 'Enter the code we sent' : widget.phone,
      pill: 'Step 2',
      body: [
        TubaliCard(
          children: [
            const Text('Enter 6-digit SMS code', style: AppTextStyles.heading),
            const SizedBox(height: TubaliTokens.s4),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                for (var i = 0; i < 6; i++)
                  Container(
                    width: 44,
                    height: 52,
                    alignment: Alignment.center,
                    decoration: BoxDecoration(
                      color: TubaliTokens.paperWarm,
                      borderRadius: BorderRadius.circular(TubaliTokens.rSm),
                      border: Border.all(color: TubaliTokens.hair),
                    ),
                    child: Text(
                      i < entered.length ? entered[i] : '·',
                      style: AppTextStyles.monoAmount,
                    ),
                  ),
              ],
            ),
            const SizedBox(height: TubaliTokens.s4),
            TubaliTextField(
              key: const Key('otp.code'),
              label: 'SMS code',
              controller: _code,
              hintText: '6 digits',
              keyboardType: TextInputType.number,
              maxLength: 6,
              onChanged: (_) => setState(() {}),
            ),
            const TubaliRuleStrip(
              title: 'Simulated SMS · no carrier charge.',
              detail: 'The code is read in your in-app inbox.',
              tone: TubaliRuleTone.brass,
            ),
            if (_error != null) ...[
              const SizedBox(height: TubaliTokens.s3),
              Text(
                _error!,
                style: AppTextStyles.body.copyWith(color: TubaliTokens.stop),
              ),
            ],
          ],
        ),
      ],
      dock: TubaliThumbDock(
        primaryKey: const Key('otp.submit'),
        primaryLabel: _submitting ? 'Verifying…' : 'Confirm number',
        onPrimaryPressed: _submitting ? null : _submit,
      ),
    );
  }
}
