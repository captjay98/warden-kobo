import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/features/auth/providers/otp_sms_provider.dart';
import 'package:maigida_mobile/features/lock/presentation/pay_parts.dart';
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
      // Let go of the field so no hidden input stays as a stray Tab stop on the next screen.
      FocusManager.instance.primaryFocus?.unfocus();
      context.go(landingPath(ref));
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

  /// "08034421908" or "+2348034421908" as the mock writes it: "0803 442 1908". Anything else stays as typed.
  static String _spaced(String phone) {
    var d = phone.replaceAll(RegExp(r'\D'), '');
    if (d.length == 13 && d.startsWith('234')) {
      d = '0${d.substring(3)}';
    }
    if (d.length == 10 && RegExp(r'^[789]').hasMatch(d)) {
      d = '0$d';
    }
    return d.length == 11
        ? '${d.substring(0, 4)} ${d.substring(4, 7)} ${d.substring(7)}'
        : phone;
  }

  @override
  Widget build(BuildContext context) {
    final entered = _code.text;
    final sms = ref.watch(otpSimulatedSmsProvider).asData?.value;
    return TubaliFormScaffold(
      icon: Icons.chat_bubble_outline,
      kicker: 'Verify Number',
      subtitle: widget.phone.isEmpty
          ? 'Enter the code we sent'
          : _spaced(widget.phone),
      pill: 'Step 2',
      body: [
        TubaliCard(
          children: [
            Text(
              'Enter 6-digit SMS code',
              // Mock: `.serif` at 18 px.
              style: context.type.heading.copyWith(fontSize: 18),
            ),
            const SizedBox(height: TubaliTokens.s3),
            // The mock's `.wells--6`: six wells are the input. A transparent field over them takes the
            // typing, so there is one control, as in the mock, not wells plus a second text box.
            Semantics(
              label: 'SMS code, 6 digits',
              textField: true,
              child: SizedBox(
                height: 50,
                child: Stack(
                  children: [
                    Row(
                      spacing: 6,
                      children: [
                        for (var i = 0; i < 6; i++)
                          Expanded(
                            child: _Well(
                              i < entered.length ? entered[i] : null,
                            ),
                          ),
                      ],
                    ),
                    Positioned.fill(
                      child: TextField(
                        key: const Key('otp.code'),
                        controller: _code,
                        keyboardType: TextInputType.number,
                        inputFormatters: [
                          FilteringTextInputFormatter.digitsOnly,
                        ],
                        maxLength: 6,
                        showCursor: false,
                        enableInteractiveSelection: false,
                        style: const TextStyle(color: Colors.transparent),
                        decoration: const InputDecoration(
                          counterText: '',
                          filled: false,
                          border: InputBorder.none,
                          enabledBorder: InputBorder.none,
                          focusedBorder: InputBorder.none,
                        ),
                        onChanged: (_) => setState(() {}),
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: TubaliTokens.s3),
            PayRuleStrip(
              title: sms == null ? 'Simulated SMS' : 'In-app SMS: $sms',
              detail: sms == null
                  ? 'No carrier charge. The code is in your in-app inbox.'
                  : 'Simulated SMS · no carrier charge.',
              brass: true,
            ),
            if (sms != null) ...[
              const SizedBox(height: TubaliTokens.s3),
              OutlinedButton(
                key: const Key('otp.autofill'),
                onPressed: () => setState(() => _code.text = sms),
                child: Text('Auto-fill $sms'),
              ),
            ],
            if (_error != null) ...[
              const SizedBox(height: TubaliTokens.s3),
              Text(
                _error!,
                style: context.type.body.copyWith(
                  color: context.tubali.stopInk,
                ),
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

/// One `.well`: 50 px, radius 12, 2 px line (Tubali red once filled), mono 22 bold, "·" when empty.
class _Well extends StatelessWidget {
  const _Well(this.digit);

  final String? digit;

  @override
  Widget build(BuildContext context) {
    return Container(
      alignment: Alignment.center,
      decoration: BoxDecoration(
        color: context.tubali.paper,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: digit == null ? context.tubali.hair : context.tubali.brandInk,
          width: 2,
        ),
      ),
      child: Text(
        digit ?? '·',
        style: TextStyle(
          fontFamily: 'IBM Plex Mono',
          fontSize: 22,
          fontWeight: FontWeight.w700,
          color: context.tubali.ink,
        ),
      ),
    );
  }
}
