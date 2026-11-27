import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/storage/token_storage.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';

import 'package:maigida_mobile/features/agents/presentation/agent_links_card.dart';

import '../data/member_profile.dart';
import '../providers/settings_providers.dart';

/// Screen 23 · Settings, Renewal & Security (MG-R11, design §10).
///
/// The member's own account facts (`GET /api/v1/me`), their editable display name and email
/// (`PATCH /api/v1/settings`), the Year-2 direct-renewal alert and haptics, and sign-out.
class SettingsScreen extends ConsumerStatefulWidget {
  const SettingsScreen({super.key});

  @override
  ConsumerState<SettingsScreen> createState() => _SettingsScreenState();
}

class _SettingsScreenState extends ConsumerState<SettingsScreen> {
  String? _nameValue;
  String? _emailValue;
  bool _renewal = true;
  bool _haptics = true;
  bool _busy = false;
  String? _error;

  Future<void> _save(MemberProfile profile) async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref
          .read(settingsRepositoryProvider)
          .update(name: _nameValue ?? profile.name, email: _emailValue);
      if (!mounted) {
        return;
      }
      HapticFeedback.mediumImpact();
      ref.invalidate(meProvider);
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('Changes saved')));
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

  Future<void> _signOut() async {
    try {
      await ref.read(settingsRepositoryProvider).logout();
    } on ApiFailure {
      // The local session is cleared either way.
    }
    await ref.read(tokenStorageProvider).clearToken();
    if (mounted) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('Signed out of MaiGida')));
    }
  }

  @override
  Widget build(BuildContext context) {
    final me = ref.watch(meProvider);
    final profile = me.value;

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
            TubaliScreenHead(
              icon: Icons.settings_outlined,
              title: 'Settings',
              subtitle: profile == null
                  ? 'Loading…'
                  : '${profile.name} · ${profile.verifiedLabel}',
            ),
            Expanded(
              child: me.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (e, _) => Center(
                  child: Padding(
                    padding: const EdgeInsets.all(TubaliTokens.s6),
                    child: Text(
                      e is ApiFailure
                          ? e.message
                          : 'Could not load your settings.',
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                  ),
                ),
                data: (data) => _body(context, data),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _body(BuildContext context, MemberProfile profile) {
    return ListView(
      padding: const EdgeInsets.fromLTRB(
        TubaliTokens.s4,
        0,
        TubaliTokens.s4,
        TubaliTokens.s4,
      ),
      children: [
        if (_error != null) ...[
          _Rule(
            color: TubaliTokens.stop,
            heading: 'Could not save',
            body: _error!,
          ),
          const SizedBox(height: TubaliTokens.s3),
        ],
        Card(
          child: Padding(
            padding: const EdgeInsets.all(TubaliTokens.s4),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Your details',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: TubaliTokens.s3),
                TextFormField(
                  key: const Key('settings-name'),
                  initialValue: profile.name,
                  onChanged: (value) => _nameValue = value,
                  decoration: const InputDecoration(
                    labelText: 'Display name',
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: TubaliTokens.s3),
                TextFormField(
                  key: const Key('settings-email'),
                  initialValue: '',
                  onChanged: (value) => _emailValue = value,
                  decoration: const InputDecoration(
                    labelText: 'Email (optional)',
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: TubaliTokens.s4),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton(
                    onPressed: _busy ? null : () => _save(profile),
                    child: const Text('Save changes'),
                  ),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: TubaliTokens.s3),
        Card(
          child: Column(
            children: [
              _Row(
                title: 'Phone number',
                subtitle: profile.phone,
                chip: profile.verifiedLabel,
              ),
              const Divider(height: 1),
              _Row(
                title: 'Year-2 renewal alert',
                subtitle: 'Direct renewal · ₦0 agent fee',
                toggle: _renewal,
                onToggle: (value) {
                  HapticFeedback.selectionClick();
                  setState(() => _renewal = value);
                },
              ),
              const Divider(height: 1),
              _Row(
                title: 'Handover haptics',
                subtitle: 'Tactile feedback on lock & keys',
                toggle: _haptics,
                onToggle: (value) {
                  HapticFeedback.selectionClick();
                  setState(() => _haptics = value);
                },
              ),
            ],
          ),
        ),
        const SizedBox(height: TubaliTokens.s3),
        const AgentLinksCard(),
        const SizedBox(height: TubaliTokens.s3),
        OutlinedButton(
          onPressed: _signOut,
          style: OutlinedButton.styleFrom(foregroundColor: TubaliTokens.stop),
          child: const Text('Sign out of MaiGida'),
        ),
      ],
    );
  }
}

class _Row extends StatelessWidget {
  const _Row({
    required this.title,
    required this.subtitle,
    this.chip,
    this.toggle,
    this.onToggle,
  });

  final String title;
  final String subtitle;
  final String? chip;
  final bool? toggle;
  final ValueChanged<bool>? onToggle;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(
        horizontal: TubaliTokens.s4,
        vertical: TubaliTokens.s3,
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: Theme.of(
                    context,
                  ).textTheme.bodyMedium?.copyWith(fontWeight: FontWeight.w600),
                ),
                const SizedBox(height: TubaliTokens.s1),
                Text(subtitle, style: Theme.of(context).textTheme.bodySmall),
              ],
            ),
          ),
          if (chip != null)
            Container(
              padding: const EdgeInsets.symmetric(
                horizontal: TubaliTokens.s3,
                vertical: TubaliTokens.s1,
              ),
              decoration: BoxDecoration(
                color: TubaliTokens.okSoft,
                borderRadius: BorderRadius.circular(TubaliTokens.rPill),
              ),
              child: Text(
                chip!,
                style: const TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                  color: TubaliTokens.ok,
                ),
              ),
            ),
          if (toggle != null) Switch(value: toggle!, onChanged: onToggle),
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
