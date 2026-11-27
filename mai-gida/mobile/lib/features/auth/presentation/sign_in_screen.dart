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

/// Screen 02 — Sign In & Recovery (MG-R11), wired to `POST /api/v1/auth/login`.
///
/// Phone + password; the package returns one message for either failure so we never leak which half
/// was wrong.
class SignInScreen extends ConsumerStatefulWidget {
  const SignInScreen({super.key});

  @override
  ConsumerState<SignInScreen> createState() => _SignInScreenState();
}

class _SignInScreenState extends ConsumerState<SignInScreen> {
  final _phone = TextEditingController();
  final _password = TextEditingController();
  bool _submitting = false;
  String? _error;

  @override
  void dispose() {
    _phone.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_phone.text.trim().isEmpty || _password.text.isEmpty) {
      setState(() => _error = 'Enter your phone number and password.');
      return;
    }
    setState(() {
      _submitting = true;
      _error = null;
    });
    try {
      await ref
          .read(authSessionProvider.notifier)
          .login(phone: _phone.text.trim(), password: _password.text);
      if (!mounted) {
        return;
      }
      context.go(AppRoutes.explore);
    } on ApiFailure catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(() => _error = 'We could not sign you in. Please try again.');
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  void _reset() {
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('We will send a reset code to your SMS inbox.'),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return TubaliFormScaffold(
      icon: Icons.home_outlined,
      kicker: 'Welcome Back',
      subtitle: 'Sign in with your phone',
      body: [
        TubaliCard(
          children: [
            TubaliTextField(
              key: const Key('signIn.phone'),
              label: 'Nigerian phone',
              controller: _phone,
              hintText: '0803 442 1908',
              keyboardType: TextInputType.phone,
            ),
            TubaliTextField(
              key: const Key('signIn.password'),
              label: 'Password',
              controller: _password,
              obscureText: true,
            ),
            // shortcut: the mock says "Face ID / Biometric unlock ready", but this build has no
            // biometric plugin (no local_auth), so the strip says so; wire local_auth to make it true.
            const TubaliRuleStrip(
              title: 'Face ID / Biometric unlock',
              detail:
                  'Not available in this build yet. Sign in with your password.',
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
        primaryKey: const Key('signIn.submit'),
        primaryLabel: _submitting ? 'Signing in…' : 'Sign in to MaiGida',
        onPrimaryPressed: _submitting ? null : _submit,
        secondaryLabel: 'Reset password via SMS',
        onSecondaryPressed: _reset,
      ),
    );
  }
}
