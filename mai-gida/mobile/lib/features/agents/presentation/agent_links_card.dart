import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';

import 'package:maigida_mobile/features/agents/data/agents_repository.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';

import '../providers/agents_providers.dart';

/// "Your letting agent" on the settings screen (R23.9). A landlord invites their agent by phone; the agent sees the
/// invite here and accepts it. Only a linked agent can carry the landlord's lettings, and the first one accepted is
/// used when a flat is posted without naming one.
class AgentLinksCard extends ConsumerStatefulWidget {
  const AgentLinksCard({super.key});

  @override
  ConsumerState<AgentLinksCard> createState() => _AgentLinksCardState();
}

class _AgentLinksCardState extends ConsumerState<AgentLinksCard> {
  final _phone = TextEditingController();
  bool _caretaker = false;
  bool _busy = false;
  String? _note;

  @override
  void dispose() {
    _phone.dispose();
    super.dispose();
  }

  Future<void> _run(Future<void> Function() action, String done) async {
    if (_busy) {
      return;
    }
    setState(() {
      _busy = true;
      _note = null;
    });
    try {
      await action();
      HapticFeedback.mediumImpact();
      ref
        ..invalidate(linkedAgentsProvider)
        ..invalidate(agentInvitesProvider)
        ..invalidate(meProvider);
      if (mounted) {
        setState(() => _note = done);
      }
    } on ApiFailure catch (e) {
      if (mounted) {
        setState(() => _note = e.message);
      }
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final agents = ref.watch(linkedAgentsProvider).value ?? const [];
    final invites = ref.watch(agentInvitesProvider).value ?? const [];
    final links = ref.watch(meProvider).value?.carrierLinks ?? const [];
    final text = Theme.of(context).textTheme;
    final agentsOnly = agents.where((a) => a.kind != 'caretaker').toList();
    final caretakersOnly = agents.where((a) => a.kind == 'caretaker').toList();
    String names(List<LinkedAgent> l) =>
        l.map((a) => a.isDefault ? '${a.name} (default)' : a.name).join(', ');

    // semanticContainer: false — a Card folds all its children into one accessibility node by default, which made
    // the field's accessible name the whole card's text.
    return Card(
      semanticContainer: false,
      child: Padding(
        padding: const EdgeInsets.all(TubaliTokens.s4),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Your letting agent', style: text.titleMedium),
            const SizedBox(height: TubaliTokens.s1),
            Text(
              agents.isEmpty
                  ? 'No agent linked yet. Invite yours by phone; they accept in their own MaiGida app.'
                  : agentsOnly.isEmpty
                  ? 'No agent linked yet.'
                  : 'Your agents: ${names(agentsOnly)}',
              key: const Key('agents-linked'),
              style: text.bodySmall,
            ),
            if (caretakersOnly.isNotEmpty)
              Text(
                'Your caretakers: ${names(caretakersOnly)}',
                key: const Key('caretakers-linked'),
                style: text.bodySmall,
              ),
            // The member's own links as someone else's agent or caretaker: a different thing from the line above.
            for (final link in links)
              Padding(
                padding: const EdgeInsets.only(top: TubaliTokens.s1),
                child: Text(
                  'You are linked as ${link.kind} to ${link.landlordName}',
                  style: text.bodySmall,
                ),
              ),
            const SizedBox(height: TubaliTokens.s3),
            // A letting with no agent needs a caretaker; both are linked through the same invite.
            SegmentedButton<bool>(
              segments: const [
                ButtonSegment(
                  value: false,
                  label: Text('Agent', key: Key('agents-role-agent')),
                ),
                ButtonSegment(
                  value: true,
                  label: Text('Caretaker', key: Key('agents-role-caretaker')),
                ),
              ],
              selected: {_caretaker},
              onSelectionChanged: (v) => setState(() => _caretaker = v.first),
            ),
            if (_caretaker) ...[
              const SizedBox(height: TubaliTokens.s2),
              Text(
                'A caretaker hands over the keys and enters the code, on a ₦0 fee. They need a verified bank account.',
                key: const Key('agents-caretaker-note'),
                style: text.bodySmall,
              ),
            ],
            const SizedBox(height: TubaliTokens.s3),
            TextField(
              key: const Key('agents-phone'),
              controller: _phone,
              keyboardType: TextInputType.phone,
              decoration: InputDecoration(
                labelText: _caretaker
                    ? "Caretaker's phone number"
                    : "Agent's phone number",
                border: OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: TubaliTokens.s2),
            SizedBox(
              width: double.infinity,
              height: TubaliTokens.minTap,
              child: OutlinedButton(
                key: const Key('agents-invite'),
                onPressed: _busy
                    ? null
                    : () => _run(
                        () => ref
                            .read(agentsRepositoryProvider)
                            .invite(
                              _phone.text.trim(),
                              kind: _caretaker ? 'caretaker' : 'agent',
                            ),
                        _caretaker
                            ? 'Invite sent. Your caretaker accepts it in their app.'
                            : 'Invite sent. Your agent accepts it in their app.',
                      ),
                child: Text(
                  _caretaker ? 'Invite my caretaker' : 'Invite my agent',
                ),
              ),
            ),
            for (final invite in invites) ...[
              const SizedBox(height: TubaliTokens.s3),
              Text(
                '${invite.landlordName ?? invite.fromName} wants you as their ${invite.kind}.',
                style: text.bodyMedium,
              ),
              const SizedBox(height: TubaliTokens.s2),
              SizedBox(
                width: double.infinity,
                height: TubaliTokens.minTap,
                child: FilledButton(
                  key: Key('agents-accept-${invite.id}'),
                  onPressed: _busy
                      ? null
                      : () => _run(
                          () => ref
                              .read(agentsRepositoryProvider)
                              .accept(invite.id),
                          'You are now ${invite.landlordName ?? invite.fromName}\'s ${invite.kind}.',
                        ),
                  child: const Text('Accept'),
                ),
              ),
            ],
            if (_note != null) ...[
              const SizedBox(height: TubaliTokens.s2),
              Text(
                _note!,
                key: const Key('agents-note'),
                style: text.bodySmall,
              ),
            ],
          ],
        ),
      ),
    );
  }
}
