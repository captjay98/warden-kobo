import 'dart:async';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';

import '../data/code_pair.dart';
import '../providers/handover_providers.dart';
import 'handover_parts.dart';
import 'window_card.dart';

/// Phone 13 · Tenant Key Handover & Single-Use Codes (MG-R7.1, MG-R11, design §10).
///
/// The tenant inspects the flat, ticks what fits, and reads out one of the two single-use codes the
/// agent enters: the Release Code (Row 8) or the Reject Code (Row 18, full refund, agent ₦0). The
/// codes are fetched when the screen opens and kept only in this screen's state: never logged.
class KeyHandoverScreen extends ConsumerStatefulWidget {
  const KeyHandoverScreen({super.key, required this.ref});

  final String ref;

  @override
  ConsumerState<KeyHandoverScreen> createState() => _KeyHandoverScreenState();
}

class _KeyHandoverScreenState extends ConsumerState<KeyHandoverScreen> {
  static const List<String> _checks = [
    'Keys open every door',
    'Flat matches listing & meter',
    'Empty & ready to move in',
  ];

  // The mock opens with the first two ticked.
  final Set<int> _ticked = {0, 1};

  @override
  Widget build(BuildContext context) {
    final letting = ref.watch(lettingProvider(widget.ref));
    final view = letting.value;
    final arrived = view?.isArrived ?? false;

    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            TubaliScreenHead(
              icon: Icons.key_outlined,
              title: 'Test the Keys',
              subtitle: view == null
                  ? 'Loading…'
                  : '${view.placeLabel} · ${view.totalHoldDisplay} held',
              pill: 'Tenant',
            ),
            Expanded(
              child: letting.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (e, _) => hLoadFailure(context, e),
                data: (data) => TubaliMain(
                  gap: 12,
                  children: !data.isArrived
                      ? [_notYet()]
                      : [
                          WindowCard(lettingRef: widget.ref, view: data),
                          for (final (i, label) in _checks.indexed)
                            HCheckTile(
                              label: label,
                              ticked: _ticked.contains(i),
                              onTap: () {
                                HapticFeedback.selectionClick();
                                setState(() {
                                  if (!_ticked.remove(i)) {
                                    _ticked.add(i);
                                  }
                                });
                              },
                            ),
                        ],
                ),
              ),
            ),
            if (arrived)
              HDock(
                children: [
                  ref
                      .watch(revealedCodesProvider(widget.ref))
                      .when(
                        loading: () => const Padding(
                          padding: EdgeInsets.all(TubaliTokens.s4),
                          child: Center(child: CircularProgressIndicator()),
                        ),
                        error: (e, _) => HErrorCard(
                          title: _offline(e)
                              ? 'Codes did not load'
                              : 'Codes not open yet',
                          detail: _offline(e)
                              ? 'Codes need a connection. Move to a place with signal and try again.'
                              : e is ApiFailure
                              ? e.message
                              : 'The codes appear once the keys are confirmed on site.',
                          onRetry: () =>
                              ref.invalidate(revealedCodesProvider(widget.ref)),
                        ),
                        data: (pair) => _CodesPair(pair: pair),
                      ),
                  HSoftButton(
                    label: 'Report a problem instead',
                    onPressed: () {
                      HapticFeedback.selectionClick();
                      context.push('/lettings/${widget.ref}/dispute');
                    },
                  ),
                ],
              ),
          ],
        ),
      ),
    );
  }

  /// No answer from the server at all (no signal), as against a refusal it sent.
  static bool _offline(Object e) =>
      e is! ApiFailure || e.code == 'NETWORK_ERROR';

  /// Before the keys are confirmed on site there are no codes to show (the mock has no such state).
  Widget _notYet() => Card(
    child: Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      child: HRuleStrip(
        dot: context.tubali.brassDot,
        title: 'No code is needed now',
        detail:
            'The codes appear once the landlord marks the flat and keys ready and the keys '
            'are confirmed on site.',
        rule: false,
      ),
    ),
  );
}

/// How long the codes stay on a wide screen (the web mock hides them after 30 seconds). The phone keeps them up.
const codesVisibleFor = Duration(seconds: 30);

class _CodesPair extends StatefulWidget {
  const _CodesPair({required this.pair});

  final CodePair pair;

  @override
  State<_CodesPair> createState() => _CodesPairState();
}

class _CodesPairState extends State<_CodesPair> {
  Timer? _hide;
  bool _hidden = false;
  bool _started = false;

  void _arm() {
    _hide?.cancel();
    _hide = Timer(codesVisibleFor, () {
      if (mounted) {
        setState(() => _hidden = true);
      }
    });
  }

  @override
  void dispose() {
    _hide?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final pair = widget.pair;
    if (LayoutClass.ofContext(context).isWide) {
      if (!_started) {
        _started = true;
        _arm();
      }
      if (_hidden) {
        return Column(
          key: const Key('codes-hidden'),
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 8,
          children: [
            Text(
              'Codes hidden. They show for 30 seconds so nobody reads them over your shoulder.',
              style: context.type.caption,
            ),
            OutlinedButton(
              key: const Key('codes-show'),
              onPressed: () {
                setState(() => _hidden = false);
                _arm();
              },
              child: const Text('Show the codes'),
            ),
          ],
        );
      }
    }
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Expanded(
          child: _CodeTile(
            keyValue: const Key('code-release'),
            tone: HChipTone.ok,
            label: 'Release',
            digits: pair.release,
            caption: 'Pays landlord & agent',
          ),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: _CodeTile(
            keyValue: const Key('code-reject'),
            tone: HChipTone.stop,
            label: 'Reject',
            digits: pair.reject,
            caption: 'Full refund · Agent ₦0',
          ),
        ),
      ],
    );
  }
}

/// The mock's `.code-tile`: a 2 px bordered tile, a chip, the digits in mono and one caption.
class _CodeTile extends StatelessWidget {
  const _CodeTile({
    required this.keyValue,
    required this.tone,
    required this.label,
    required this.digits,
    required this.caption,
  });

  final Key keyValue;
  final HChipTone tone;
  final String label;
  final String digits;
  final String caption;

  @override
  Widget build(BuildContext context) {
    final ok = tone == HChipTone.ok;
    return Container(
      key: keyValue,
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 12),
      decoration: BoxDecoration(
        color: ok ? context.tubali.okSoft : context.tubali.stopSoft,
        borderRadius: BorderRadius.circular(15),
        border: Border.all(
          color: ok ? context.tubali.okInk : context.tubali.stopInk,
          width: 2,
        ),
      ),
      child: Column(
        children: [
          HChip(label, tone: tone),
          const SizedBox(height: 3),
          Text(
            digits,
            style: TextStyle(
              fontFamily: 'IBM Plex Mono',
              fontFamilyFallback: ['Noto Sans Naira', 'monospace'],
              fontSize: 28,
              fontWeight: FontWeight.w700,
              letterSpacing: 2.8,
              height: 1.4,
              color: context.tubali.ink,
            ),
          ),
          const SizedBox(height: 3),
          Text(
            caption,
            textAlign: TextAlign.center,
            style: context.type.caption.copyWith(
              fontSize: 12,
              fontWeight: FontWeight.w400,
            ),
          ),
        ],
      ),
    );
  }
}
