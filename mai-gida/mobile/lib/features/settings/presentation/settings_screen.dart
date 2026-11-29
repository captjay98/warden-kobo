import 'package:maigida_mobile/core/widgets/ring_ink_well.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/app/theme/theme_mode.dart';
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
  int _activeSection = 0;
  DateTime _pickedAt = DateTime.fromMillisecondsSinceEpoch(0);
  // What the member has flipped in this visit; null = show what the server sent. Flipped at once,
  // put back if the save fails.
  bool? _renewal;
  bool? _haptics;
  final _secAccount = GlobalKey();
  final _secPayout = GlobalKey();
  final _secAppearance = GlobalKey();
  final _secHaptics = GlobalKey();
  final _secAgents = GlobalKey();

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
      backgroundColor: context.tubali.ground,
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

  /// 600 dp and up: a section list on the left (960+), the cards on the right. Same switches, same saves.
  Widget _wide(BuildContext context, AsyncValue<MemberProfile> me) {
    final t = context.tubali;
    final workspace = LayoutClass.ofContext(context) == LayoutClass.workspace;
    final profile = me.value;
    if (profile == null) {
      return Padding(
        padding: const EdgeInsets.all(Space.s5),
        child: Align(
          alignment: Alignment.topLeft,
          child: me.hasError
              ? Text(
                  me.error is ApiFailure
                      ? (me.error! as ApiFailure).message
                      : 'Could not load your settings.',
                  key: const Key('settings-error'),
                  style: TextStyle(color: t.stopInk),
                )
              : const CircularProgressIndicator(),
        ),
      );
    }
    final payout = profile.payoutDisplay;
    final meter = profile.meterLabel;
    final sections = <(String, GlobalKey)>[
      ('Account', _secAccount),
      ('Payout, meter and reminders', _secPayout),
      ('Appearance', _secAppearance),
      ('Sound and haptics', _secHaptics),
      ('Agents and caretakers', _secAgents),
    ];
    Widget card(Key key, String title, List<Widget> children) => Container(
      key: key,
      width: double.infinity,
      margin: const EdgeInsets.only(bottom: Space.s4),
      padding: const EdgeInsets.all(Space.s5),
      decoration: BoxDecoration(
        color: t.paper,
        border: Border.all(color: t.hair),
        borderRadius: BorderRadius.circular(TubaliTokens.rLg),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: const TextStyle(fontFamily: 'Besley', fontSize: 20),
          ),
          const SizedBox(height: Space.s3),
          ...children,
        ],
      ),
    );
    Widget row(
      String title,
      String subtitle,
      Widget trailing, {
      bool mono = false,
    }) => Container(
      padding: const EdgeInsets.symmetric(vertical: Space.s3),
      decoration: BoxDecoration(
        border: Border(top: BorderSide(color: t.hair)),
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
                Text(
                  subtitle,
                  style: TextStyle(
                    fontSize: 12.5,
                    color: t.muted,
                    fontFamily: mono ? 'IBM Plex Mono' : null,
                  ),
                ),
              ],
            ),
          ),
          trailing,
        ],
      ),
    );
    Widget small(Key key, String label, VoidCallback onTap) => SizedBox(
      width: 150,
      child: OutlinedButton(key: key, onPressed: onTap, child: Text(label)),
    );
    final cards = Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        KeyedSubtree(
          key: _secAccount,
          child: card(const Key('settings-card-account'), 'Your details', [
            row(
              profile.name,
              '${profile.phone} · ${profile.verifiedLabel}. Simulated SMS proves nothing about who owns a number.',
              small(
                const Key('settings-details-row'),
                'Edit details',
                () => _sheet(_DetailsSheet(profile: profile)),
              ),
              mono: false,
            ),
          ]),
        ),
        KeyedSubtree(
          key: _secPayout,
          child: card(
            const Key('settings-card-payout'),
            'Payout, meter and reminders',
            [
              row(
                'Payout bank',
                payout?.replaceFirst(' ••••', ' · ••••') ?? 'None saved yet',
                small(
                  const Key('settings-payout-change'),
                  payout == null ? 'Add bank' : 'Change',
                  () => context.go(AppRoutes.bankKyc),
                ),
                mono: payout != null,
              ),
              row(
                'Meter proof',
                meter == null ? 'No meter proof yet' : groupMeter(meter),
                small(
                  const Key('settings-meter-change'),
                  meter == null ? 'Add proof' : 'Check again',
                  () => context.push(AppRoutes.propertyProof),
                ),
                mono: meter != null,
              ),
              row(
                'Year-2 renewal reminder',
                'Direct renewal · ₦0 agent fee',
                _MockSwitch(
                  key: const Key('settings-renewal'),
                  on: _renewal ?? profile.renewalReminder,
                  onChanged: (v) => _flip(renewal: true, value: v),
                ),
              ),
            ],
          ),
        ),
        KeyedSubtree(key: _secAppearance, child: const _AppearanceCard()),
        const SizedBox(height: Space.s4),
        KeyedSubtree(
          key: _secHaptics,
          child: card(const Key('settings-card-haptics'), 'Sound and haptics', [
            row(
              'Handover haptics',
              'Tactile feedback on lock and keys. A sound setting is not on the server yet.',
              _MockSwitch(
                key: const Key('settings-haptics'),
                on: _haptics ?? profile.haptics,
                onChanged: (v) => _flip(renewal: false, value: v),
              ),
            ),
          ]),
        ),
        KeyedSubtree(
          key: _secAgents,
          child:
              card(const Key('settings-card-agents'), 'Agents and caretakers', [
                if (profile.carrierLinks.isNotEmpty)
                  for (final l in profile.carrierLinks)
                    row(
                      l.landlordName,
                      l.isCaretaker
                          ? 'You are their caretaker'
                          : 'You are their agent',
                      MockChip(
                        l.isCaretaker ? 'Caretaker' : 'Agent',
                        tone: MockChipTone.ok,
                      ),
                    ),
                const AgentLinksCard(),
              ]),
        ),
        OutlinedButton(
          key: const Key('settings-sign-out'),
          onPressed: _signOut,
          style: TubaliButtonStyles.dangerSoft(context),
          child: const Text('Sign out of MaiGida'),
        ),
      ],
    );
    final nav = Container(
      key: const Key('settings-sections'),
      padding: const EdgeInsets.all(Space.s3),
      decoration: BoxDecoration(
        color: t.paper,
        border: Border.all(color: t.hair),
        borderRadius: BorderRadius.circular(TubaliTokens.rLg),
      ),
      child: Column(
        children: [
          for (final (i, (label, key)) in sections.indexed)
            Semantics(
              selected: i == _activeSection,
              child: RingInkWell(
                borderRadius: BorderRadius.circular(10),
                onTap: () {
                  _pickedAt = DateTime.now();
                  setState(() => _activeSection = i);
                  Scrollable.ensureVisible(
                    key.currentContext!,
                    duration: const Duration(milliseconds: 200),
                  );
                },
                child: Container(
                  key: i == _activeSection
                      ? const Key('settings-section-active')
                      : null,
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(
                    horizontal: Space.s3,
                    vertical: Space.s3,
                  ),
                  decoration: BoxDecoration(
                    color: i == _activeSection ? t.brandSoft : null,
                    borderRadius: BorderRadius.circular(10),
                    border: Border(
                      left: BorderSide(
                        width: 4,
                        color: i == _activeSection
                            ? t.brandInk
                            : const Color(0x00000000),
                      ),
                    ),
                  ),
                  child: Text(
                    label,
                    style: TextStyle(
                      fontWeight: i == _activeSection
                          ? FontWeight.w800
                          : FontWeight.w500,
                      color: i == _activeSection ? t.brandInk : t.ink,
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
    );
    return NotificationListener<ScrollNotification>(
      onNotification: (n) {
        // The page's own scroll after a pick must not undo the pick.
        if (n.metrics.axis != Axis.vertical ||
            DateTime.now().difference(_pickedAt) < const Duration(seconds: 1)) {
          return false;
        }
        // The active section is the last one whose top has passed the top of the page.
        var active = 0;
        for (final (i, (_, key)) in sections.indexed) {
          final box = key.currentContext?.findRenderObject() as RenderBox?;
          if (box != null &&
              box.attached &&
              box.localToGlobal(Offset.zero).dy <= 200) {
            active = i;
          }
        }
        if (active != _activeSection) {
          setState(() => _activeSection = active);
        }
        return false;
      },
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(
          Space.s5,
          Space.s4,
          Space.s5,
          Space.dockSafe,
        ),
        child: workspace
            ? Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  SizedBox(width: 240, child: nav),
                  const SizedBox(width: Space.s5),
                  Expanded(
                    child: ConstrainedBox(
                      constraints: const BoxConstraints(maxWidth: 860),
                      child: cards,
                    ),
                  ),
                ],
              )
            : cards,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final me = ref.watch(meProvider);
    if (LayoutClass.ofContext(context).isWide) {
      return _wide(context, me);
    }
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
        style: TubaliButtonStyles.dangerSoft(context),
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
      const _AppearanceCard(),
      // Not in the mock: R23.9 agent links, opened as a sheet so the screen itself stays as drawn. Profile
      // edit has no requirement on this screen, so it hangs off the same sheet instead of a row.
      TubaliRowItem(
        key: const Key('settings-agent-row'),
        title: 'Your letting agent',
        subtitle: 'Invite or accept an agent by phone',
        trailing: Icon(Icons.chevron_right, color: context.tubali.muted),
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

/// Appearance (dark mock phones 20b/20c): Follow my phone / Light / Dark, stored on this device.
class _AppearanceCard extends ConsumerWidget {
  const _AppearanceCard();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.tubali;
    final mode = ref.watch(themeModeProvider);
    final help = switch (mode) {
      ThemeMode.system =>
        "Follow my phone uses your phone's day or night setting.",
      ThemeMode.light =>
        'Light is stored on this phone. Pick Follow my phone to go back.',
      ThemeMode.dark =>
        'Dark is stored on this phone. Pick Follow my phone to go back.',
    };
    Widget seg(String label, ThemeMode m, Key key) {
      final on = mode == m;
      return Expanded(
        child: Semantics(
          button: true,
          selected: on,
          child: GestureDetector(
            key: key,
            behavior: HitTestBehavior.opaque,
            onTap: () => ref.read(themeModeProvider.notifier).choose(m),
            child: Container(
              constraints: const BoxConstraints(minHeight: 44),
              alignment: Alignment.center,
              decoration: BoxDecoration(
                color: on ? c.raised : Colors.transparent,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(
                label,
                style: context.type.title.copyWith(
                  fontSize: 12.5,
                  fontWeight: FontWeight.w700,
                  color: on ? c.ink : c.muted,
                ),
              ),
            ),
          ),
        ),
      );
    }

    return Container(
      key: const Key('settings-appearance'),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: c.paper,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: c.hair),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        spacing: 4,
        children: [
          Text('Appearance', style: context.type.title.copyWith(fontSize: 14)),
          Text(
            help,
            key: const Key('settings-appearance-help'),
            style: context.type.caption.copyWith(fontSize: 12),
          ),
          const SizedBox(height: 6),
          Container(
            padding: const EdgeInsets.all(4),
            decoration: BoxDecoration(
              color: c.plasterDeep,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: c.hair),
            ),
            child: Row(
              children: [
                seg(
                  'Follow my phone',
                  ThemeMode.system,
                  const Key('appearance-system'),
                ),
                seg('Light', ThemeMode.light, const Key('appearance-light')),
                seg('Dark', ThemeMode.dark, const Key('appearance-dark')),
              ],
            ),
          ),
        ],
      ),
    );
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
                color: on ? context.tubali.ok : context.tubali.hair,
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
          Text(_error!, style: TextStyle(color: context.tubali.stopInk)),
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
