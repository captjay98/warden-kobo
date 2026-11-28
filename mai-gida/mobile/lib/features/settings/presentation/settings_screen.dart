import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/core/widgets/tubali_buttons.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/core/widgets/tubali_rows.dart';
import 'package:maigida_mobile/features/lettings/presentation/mock_parts.dart';

import 'package:maigida_mobile/features/agents/presentation/agent_links_card.dart';

import '../data/member_profile.dart';
import '../providers/settings_providers.dart';

/// Screen 23 · Settings, Renewal & Security (MG-R11, design §10).
///
/// The mock's four rows (payout bank, verified meter, Year-2 renewal alert, handover haptics) and a
/// sign-out button at the bottom, all from `GET /api/v1/me`. Profile edit (`PATCH /api/v1/settings`)
/// and the letting-agent links (R23.9) open from their own rows as sheets, not inline.
class SettingsScreen extends ConsumerStatefulWidget {
  const SettingsScreen({super.key});

  @override
  ConsumerState<SettingsScreen> createState() => _SettingsScreenState();
}

class _SettingsScreenState extends ConsumerState<SettingsScreen> {
  // What the member has flipped in this visit; null = show what the server sent. Flipped at once,
  // put back if the save fails.
  bool? _renewal;
  bool? _haptics;

  Future<void> _flip({required bool renewal, required bool value}) async {
    final before = renewal ? _renewal : _haptics;
    setState(() => renewal ? _renewal = value : _haptics = value);
    try {
      await ref
          .read(settingsRepositoryProvider)
          .updateToggles(
            renewalReminder: renewal ? value : null,
            haptics: renewal ? null : value,
          );
      // The cached /me must carry the saved switch, or coming back to this screen shows the old one.
      ref.invalidate(meProvider);
    } on ApiFailure catch (e) {
      if (!mounted) {
        return;
      }
      setState(() => renewal ? _renewal = before : _haptics = before);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Could not save that setting. ${e.message}')),
      );
    }
  }

  Future<void> _signOut() async {
    try {
      await ref.read(settingsRepositoryProvider).logout();
    } on ApiFailure {
      // The local session is cleared either way.
    }
    await ref.read(authSessionProvider.notifier).expire();
  }

  void _sheet(Widget child) {
    // A sheet lives under the Navigator, outside this screen's provider scope: pass the scope in.
    final container = ProviderScope.containerOf(context);
    showModalBottomSheet<void>(
      context: context,
      // On the root navigator the sheet sits above the tab bar, which belongs to the shell around the tab's navigator.
      useRootNavigator: true,
      isScrollControlled: true,
      backgroundColor: TubaliTokens.ground,
      builder: (sheet) => UncontrolledProviderScope(
        container: container,
        child: Padding(
          padding: EdgeInsets.fromLTRB(
            16,
            16,
            16,
            16 + MediaQuery.of(sheet).viewInsets.bottom,
          ),
          child: SingleChildScrollView(child: child),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final me = ref.watch(meProvider);
    final profile = me.value;

    return TubaliFormScaffold(
      icon: Icons.settings_outlined,
      kicker: 'Settings',
      subtitle: profile == null
          ? 'Loading…'
          : '${profile.name} · ${profile.verifiedLabel}',
      // The mock's `.p-main--top` (screen 20).
      alignTop: true,
      gap: 12,
      body: me.when(
        loading: () => const [Center(child: CircularProgressIndicator())],
        error: (e, _) => [
          Text(
            e is ApiFailure ? e.message : 'Could not load your settings.',
            textAlign: TextAlign.center,
            style: Theme.of(context).textTheme.bodyMedium,
          ),
        ],
        data: (data) => _rows(data),
      ),
      footer: OutlinedButton(
        key: const Key('settings-sign-out'),
        onPressed: _signOut,
        style: TubaliButtonStyles.dangerSoft,
        child: const Text('Sign out of MaiGida'),
      ),
    );
  }

  List<Widget> _rows(MemberProfile profile) {
    final payout = profile.payoutDisplay;
    final meter = profile.meterLabel;
    return [
      TubaliRowItem(
        title: 'Payout bank',
        subtitle: payout?.replaceFirst(' ••••', ' · ••••') ?? 'None saved yet',
        monoSubtitle: payout != null,
        trailing: payout == null
            ? const MockChip('Not set', tone: MockChipTone.brass)
            : const MockChip('Locked', tone: MockChipTone.ok),
      ),
      TubaliRowItem(
        title: 'Verified meter',
        subtitle: meter == null ? 'No meter proof yet' : groupMeter(meter),
        monoSubtitle: meter != null,
        trailing: meter == null
            ? const MockChip('Not set', tone: MockChipTone.brass)
            : const MockChip('Bound', tone: MockChipTone.ok),
      ),
      TubaliRowItem(
        title: 'Year-2 renewal alert',
        subtitle: 'Direct renewal · ₦0 agent fee',
        trailing: _MockSwitch(
          key: const Key('settings-renewal'),
          on: _renewal ?? profile.renewalReminder,
          onChanged: (v) => _flip(renewal: true, value: v),
        ),
      ),
      TubaliRowItem(
        title: 'Handover haptics',
        subtitle: 'Tactile feedback on lock & keys',
        trailing: _MockSwitch(
          key: const Key('settings-haptics'),
          on: _haptics ?? profile.haptics,
          onChanged: (v) => _flip(renewal: false, value: v),
        ),
      ),
      // Not in the mock: R23.9 agent links, opened as a sheet so the screen itself stays as drawn. Profile
      // edit has no requirement on this screen, so it hangs off the same sheet instead of a row.
      TubaliRowItem(
        key: const Key('settings-agent-row'),
        title: 'Your letting agent',
        subtitle: 'Invite or accept an agent by phone',
        trailing: const Icon(Icons.chevron_right, color: TubaliTokens.muted),
        onTap: () => _sheet(
          Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const AgentLinksCard(),
              const SizedBox(height: 12),
              OutlinedButton(
                key: const Key('settings-details-row'),
                onPressed: () {
                  Navigator.of(context, rootNavigator: true).pop();
                  _sheet(_DetailsSheet(profile: profile));
                },
                child: const Text('Your details'),
              ),
            ],
          ),
        ),
      ),
    ];
  }
}

/// The mock's `.toggle-switch`: 46x26 pill, green when on, a 20 px white knob.
class _MockSwitch extends StatelessWidget {
  const _MockSwitch({super.key, required this.on, required this.onChanged});

  final bool on;
  final ValueChanged<bool> onChanged;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      toggled: on,
      button: true,
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: () {
          HapticFeedback.selectionClick();
          onChanged(!on);
        },
        child: SizedBox(
          width: 46,
          height: 44,
          child: Center(
            child: AnimatedContainer(
              duration: const Duration(milliseconds: 200),
              width: 46,
              height: 26,
              padding: const EdgeInsets.all(3),
              alignment: on ? Alignment.centerRight : Alignment.centerLeft,
              decoration: BoxDecoration(
                color: on ? TubaliTokens.ok : TubaliTokens.hair,
                borderRadius: BorderRadius.circular(99),
              ),
              child: Container(
                width: 20,
                height: 20,
                decoration: const BoxDecoration(
                  color: Colors.white,
                  shape: BoxShape.circle,
                  boxShadow: [
                    BoxShadow(color: Color(0x33000000), blurRadius: 3),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

/// Display name and email (`PATCH /api/v1/settings`), moved out of the screen into a sheet.
class _DetailsSheet extends ConsumerStatefulWidget {
  const _DetailsSheet({required this.profile});

  final MemberProfile profile;

  @override
  ConsumerState<_DetailsSheet> createState() => _DetailsSheetState();
}

class _DetailsSheetState extends ConsumerState<_DetailsSheet> {
  String? _nameValue;
  String? _emailValue;
  bool _busy = false;
  String? _error;

  Future<void> _save() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref
          .read(settingsRepositoryProvider)
          .update(name: _nameValue ?? widget.profile.name, email: _emailValue);
      if (!mounted) {
        return;
      }
      HapticFeedback.mediumImpact();
      ref.invalidate(meProvider);
      Navigator.of(context).pop();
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

  @override
  Widget build(BuildContext context) {
    return Column(
      spacing: 12,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text('Your details', style: Theme.of(context).textTheme.titleMedium),
        Text(
          '${widget.profile.phone} · ${widget.profile.verifiedLabel}',
          style: Theme.of(context).textTheme.bodySmall,
        ),
        if (_error != null)
          Text(_error!, style: const TextStyle(color: TubaliTokens.stop)),
        TextFormField(
          key: const Key('settings-name'),
          initialValue: widget.profile.name,
          onChanged: (value) => _nameValue = value,
          decoration: const InputDecoration(labelText: 'Display name'),
        ),
        TextFormField(
          key: const Key('settings-email'),
          initialValue: '',
          onChanged: (value) => _emailValue = value,
          decoration: const InputDecoration(labelText: 'Email (optional)'),
        ),
        FilledButton(
          onPressed: _busy ? null : _save,
          child: const Text('Save changes'),
        ),
      ],
    );
  }
}

/// The mock writes the meter as `KAEDCO 4501-8829-310`: the server's "AEDC 33012255770" with the digits
/// in groups of four. Anything that is not `name digits` is shown as sent.
String groupMeter(String label) {
  final m = RegExp(r'^(.*?)\s*(\d{8,})$').firstMatch(label);
  if (m == null) {
    return label;
  }
  final digits = m[2]!;
  final groups = [
    for (var i = 0; i < digits.length; i += 4)
      digits.substring(i, i + 4 > digits.length ? digits.length : i + 4),
  ];
  return '${m[1]!.isEmpty ? '' : '${m[1]} '}${groups.join('-')}';
}
