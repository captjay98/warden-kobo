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

/// Screen 01 — Sign Up (MG-R11). Name + Nigerian phone + password, wired to `POST /api/v1/auth/register`.
///
/// The role pill row is orientation copy (the package `Accounts` owns how a member is created); it
/// never changes the register payload.
class SignUpScreen extends ConsumerStatefulWidget {
  const SignUpScreen({super.key});

  @override
  ConsumerState<SignUpScreen> createState() => _SignUpScreenState();
}

class _SignUpScreenState extends ConsumerState<SignUpScreen> {
  static const _roles = ['Tenant', 'Landlord', 'Agent'];

  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _password = TextEditingController();
  int _role = 0;
  bool _submitting = false;
  String? _error;

  @override
  void dispose() {
    _name.dispose();
    _phone.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_name.text.trim().isEmpty ||
        _phone.text.trim().isEmpty ||
        _password.text.length < 8) {
      setState(
        () => _error =
            'Enter your name, phone and a password of at least 8 characters.',
      );
      return;
    }
    setState(() {
      _submitting = true;
      _error = null;
    });
    try {
      final user = await ref
          .read(authSessionProvider.notifier)
          .register(
            name: _name.text.trim(),
            phone: _phone.text.trim(),
            password: _password.text,
          );
      if (!mounted) {
        return;
      }
      // The server cleans the number (+234, spaces, a leading 0); show the one it stored.
      context.push(
        AppRoutes.otp,
        extra: user.phone.isEmpty ? _phone.text.trim() : user.phone,
      );
    } on ApiFailure catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(
        () => _error = 'We could not create your account. Please try again.',
      );
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return TubaliFormScaffold(
      icon: Icons.home_outlined,
      kicker: 'MaiGida',
      subtitle: 'Your rent reaches the real landlord',
      body: [
        TubaliCard(
          children: [
            Text(
              'Create your account',
              // Mock: `.serif` at 19 px.
              style: context.type.heading.copyWith(fontSize: 19),
            ),
            const SizedBox(height: TubaliTokens.s3),
            TubaliPillRow(
              perRow: _roles.length,
              children: [
                for (var i = 0; i < _roles.length; i++)
                  TubaliPillButton(
                    label: _roles[i],
                    selected: _role == i,
                    onTap: () => setState(() => _role = i),
                  ),
              ],
            ),
            const SizedBox(height: TubaliTokens.s4),
            TubaliTextField(
              key: const Key('signUp.name'),
              label: 'Full name',
              controller: _name,
              hintText: 'Hajiya Amina Sani',
            ),
            TubaliTextField(
              key: const Key('signUp.phone'),
              label: 'Nigerian phone',
              controller: _phone,
              hintText: '0803 442 1908',
              keyboardType: TextInputType.phone,
            ),
            TubaliTextField(
              key: const Key('signUp.password'),
              label: 'Password',
              controller: _password,
              hintText: 'At least 8 characters',
              obscureText: true,
            ),
            if (_error != null) ...[
              const SizedBox(height: TubaliTokens.s2),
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
        primaryKey: const Key('signUp.submit'),
        primaryLabel: _submitting
            ? 'Sending SMS code…'
            : 'Continue with SMS code',
        onPrimaryPressed: _submitting ? null : _submit,
        secondaryKey: const Key('signUp.signInLink'),
        secondaryLabel: 'I already have an account',
        onSecondaryPressed: () => context.go(AppRoutes.signIn),
      ),
    );
  }
}
