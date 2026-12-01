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
import 'package:maigida_mobile/features/lettings/providers/refresh_letting.dart';
import '../providers/handover_providers.dart';
import 'handover_parts.dart';
import 'arrival_parts.dart';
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
    final data0 = view;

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
                          ArrivalCard(lettingRef: widget.ref, view: data),
                          ArrivalEvidenceCard(view: data),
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
                  _CodesPanel(
                    lettingRef: widget.ref,
                    revealedAt: data0?.codesRevealedAt,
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

/// What the server says when the codes were already opened; used when it sends no sentence of its own.
const codesReplaceSentence =
    'You already opened your codes. Opening them again makes a new pair and the old pair stops working.';

String _clock(DateTime t) =>
    '${t.hour.toString().padLeft(2, '0')}:${t.minute.toString().padLeft(2, '0')}';

/// The tenant's codes. Never fetched on open: the first reveal is a button tap, a second one asks first
/// (a new pair replaces the old one) and sends `confirm_replace: true` only after the tenant says yes.
class _CodesPanel extends ConsumerStatefulWidget {
  const _CodesPanel({required this.lettingRef, required this.revealedAt});

  final String lettingRef;
  final DateTime? revealedAt;

  @override
  ConsumerState<_CodesPanel> createState() => _CodesPanelState();
}

class _CodesPanelState extends ConsumerState<_CodesPanel> {
  CodePair? _pair;
  bool _busy = false;
  Object? _error;

  static bool _offline(Object e) =>
      e is! ApiFailure || e.code == 'NETWORK_ERROR';

  Future<bool> _confirm(String sentence) async {
    final yes = await showModalBottomSheet<bool>(
      context: context,
      showDragHandle: true,
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 4, 20, 20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 12,
            children: [
              Text(
                'Open the codes again?',
                style: ctx.type.title.copyWith(fontWeight: FontWeight.w800),
              ),
              Text(sentence, key: const Key('codes-confirm-sentence')),
              FilledButton(
                key: const Key('codes-confirm'),
                onPressed: () => Navigator.of(ctx).pop(true),
                child: const Text('Make a new pair'),
              ),
              HSoftButton(
                label: 'Keep the old pair',
                onPressed: () => Navigator.of(ctx).pop(false),
              ),
            ],
          ),
        ),
      ),
    );
    return yes ?? false;
  }

  Future<void> _reveal({bool replace = false}) async {
    if (_busy) {
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final pair = await ref
          .read(handoverRepositoryProvider)
          .revealCodes(widget.lettingRef, confirmReplace: replace);
      if (!mounted) {
        return;
      }
      setState(() => _pair = pair);
      refreshLetting(ref, widget.lettingRef);
    } on ApiFailure catch (e) {
      final said = e.violationMessage('codes_already_revealed');
      if (said != null && !replace) {
        // Another screen opened them first: the same question, in the server's words.
        if (mounted) {
          setState(() => _busy = false);
        }
        if (mounted && await _confirm(said)) {
          await _reveal(replace: true);
        }
        return;
      }
      if (mounted) {
        setState(() => _error = e);
      }
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  Future<void> _showAgain() async {
    if (await _confirm(codesReplaceSentence)) {
      await _reveal(replace: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final pair = _pair;
    if (pair != null) {
      return _CodesPair(pair: pair);
    }
    final error = _error;
    if (error != null) {
      return HErrorCard(
        title: _offline(error) ? 'Codes did not load' : 'Codes not open yet',
        detail: _offline(error)
            ? 'Codes need a connection. Move to a place with signal and try again.'
            : error is ApiFailure
            ? error.message
            : 'The codes appear once the keys are confirmed on site.',
        onRetry: () => _reveal(replace: widget.revealedAt != null),
      );
    }
    final at = widget.revealedAt;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 8,
      children: [
        if (at != null)
          Text(
            'You opened your codes at ${_clock(at)}. Show them again?',
            key: const Key('codes-opened-at'),
            style: context.type.caption,
          ),
        FilledButton(
          key: Key(at == null ? 'codes-open' : 'codes-open-again'),
          onPressed: _busy ? null : (at == null ? _reveal : _showAgain),
          child: Text(
            _busy
                ? 'Opening…'
                : at == null
                ? 'Show my codes'
                : 'Show them again',
          ),
        ),
      ],
    );
  }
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
