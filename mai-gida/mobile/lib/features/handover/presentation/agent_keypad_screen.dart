import 'package:maigida_mobile/core/widgets/ring_ink_well.dart';
import 'package:maigida_mobile/features/lettings/providers/refresh_letting.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/media/media_providers.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';

import '../data/handover_repository.dart';
import '../providers/handover_providers.dart';
import 'arrival_parts.dart';
import 'handover_parts.dart';

/// Phone 14 · Agent Handover Keypad (MG-R7.2/R7.3, MG-R11, design §10).
///
/// Only the carrier (agent) enters a code; the tenant reads it out. The agent keys the four digits on
/// a sun-readable pad and the app submits them once, with the idempotency key that makes a retry
/// replay instead of moving money twice. The Release Code pays the landlord and the agent (Row 8);
/// the Reject Code refunds the tenant in full and pays the agent ₦0 (Row 18).
///
/// Unlike the mock, which recognises the two demo codes by their digits, the app cannot know which
/// code the tenant read out: the server checks a code per kind and counts wrong tries, so guessing a
/// kind would burn attempts. The agent says which one the tenant read (the two pills).
class AgentKeypadScreen extends ConsumerStatefulWidget {
  const AgentKeypadScreen({super.key, required this.ref});

  final String ref;

  @override
  ConsumerState<AgentKeypadScreen> createState() => _AgentKeypadScreenState();
}

class _AgentKeypadScreenState extends ConsumerState<AgentKeypadScreen> {
  String _digits = '';
  String _kind = 'release';
  bool _busy = false;
  String? _error;
  CodeSubmitResult? _result;
  final ArrivalPhotoController _photo = ArrivalPhotoController();

  @override
  void dispose() {
    _photo.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_digits.length != 4 || _busy) {
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final result = await ref
          .read(handoverRepositoryProvider)
          .submitCode(
            widget.ref,
            kind: _kind,
            code: _digits,
            key:
                'keypad:${widget.ref}:$_kind:${DateTime.now().microsecondsSinceEpoch}',
          );
      if (!mounted) {
        return;
      }
      HapticFeedback.mediumImpact();
      refreshLetting(ref, widget.ref);
      setState(() => _result = result);
    } on ApiFailure catch (e) {
      if (mounted) {
        setState(() {
          _error = e.message;
          _digits = '';
        });
      }
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  /// The keys are at the flat: move the letting to `arrived` so the tenant's codes can be entered.
  Future<void> _confirmKeys() async {
    if (_busy) {
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      String? mediaKey;
      final photo = _photo;
      if (photo.has) {
        final up = await ref
            .read(mediaRepositoryProvider)
            .upload(
              purpose: photo.purpose,
              filename: photo.name ?? (photo.isVideo ? 'keys.mp4' : 'keys.jpg'),
              bytes: photo.bytes!,
            );
        mediaKey = up.key;
      }
      await ref
          .read(handoverRepositoryProvider)
          .keysReady(
            widget.ref,
            mediaKey: mediaKey,
            mediaPurpose: mediaKey == null ? null : photo.purpose,
          );
      HapticFeedback.mediumImpact();
      refreshLetting(ref, widget.ref);
      await ref.read(lettingProvider(widget.ref).future);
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

  void _press(String key) {
    HapticFeedback.selectionClick();
    if (_result != null) {
      return;
    }
    setState(() {
      if (key == 'clr') {
        _digits = '';
      } else if (key == 'del') {
        _digits = _digits.isEmpty
            ? ''
            : _digits.substring(0, _digits.length - 1);
      } else if (_digits.length < 4) {
        _digits += key;
      }
    });
    if (_digits.length == 4) {
      _submit();
    }
  }

  @override
  Widget build(BuildContext context) {
    final letting = ref.watch(lettingProvider(widget.ref));
    final view = letting.value;
    // Before the keys are confirmed on site no code can act: the agent confirms them first.
    final awaitingKeys = view?.dealState == 'dispatched';

    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            TubaliScreenHead(
              icon: Icons.crop_square,
              title: 'Enter Code',
              subtitle: view == null
                  ? 'Loading…'
                  : '${view.placeLabel} · Handover',
              pill: view?.myRole == 'caretaker' ? 'Caretaker' : 'Agent',
            ),
            Expanded(
              child: TubaliMain(
                gap: 12,
                // Top first: the default bottom alignment left a blank band above the wells once the arrival block went.
                alignTop: true,
                children: [
                  if (view?.dealState == 'arrived')
                    Card(
                      key: const Key('keys-confirmed'),
                      child: Padding(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 16,
                          vertical: 14,
                        ),
                        child: HRuleStrip(
                          dot: context.tubali.ok,
                          title: 'Keys confirmed at the flat',
                          detail:
                              'Ask the tenant to read you the code once they have checked the flat.',
                          rule: false,
                        ),
                      ),
                    ),
                  if (awaitingKeys) ...[
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 16,
                          vertical: 14,
                        ),
                        child: HRuleStrip(
                          dot: context.tubali.brassDot,
                          title: 'At the flat with the keys?',
                          detail:
                              _error ??
                              'Confirm the keys are here. The tenant then checks the flat and reads you a code before the pickup window ends.',
                          rule: false,
                        ),
                      ),
                    ),
                    ArrivalPhotoPicker(controller: _photo),
                    FilledButton(
                      key: const Key('keys-on-site'),
                      onPressed: _busy ? null : _confirmKeys,
                      child: Text(
                        _busy ? 'Confirming…' : 'The keys are at the flat',
                      ),
                    ),
                  ],
                  _Wells(digits: _digits),
                  TubaliPillRow(
                    perRow: 2,
                    children: [
                      TubaliPillButton(
                        key: const Key('kind-release'),
                        label: 'Release code',
                        selected: _kind == 'release',
                        onTap: () => setState(() => _kind = 'release'),
                      ),
                      TubaliPillButton(
                        key: const Key('kind-reject'),
                        label: 'Reject code',
                        selected: _kind == 'reject',
                        onTap: () => setState(() => _kind = 'reject'),
                      ),
                    ],
                  ),
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 14,
                      ),
                      child: _status(view),
                    ),
                  ),
                ],
              ),
            ),
            HDock(children: [_Keypad(onKey: awaitingKeys ? (_) {} : _press)]),
          ],
        ),
      ),
    );
  }

  Widget _status(LettingView? view) {
    final fee = view?.agencyFeeDisplay ?? '₦0';
    final result = _result;
    if (result != null) {
      final released = result.released;
      final rent = view?.rentDisplay ?? '';
      final hold = view?.totalHoldDisplay ?? '';
      return HRuleStrip(
        dot: released ? context.tubali.ok : context.tubali.stop,
        title: released ? 'Released · Both paid' : 'Rejected · Full refund',
        detail: released
            ? '$rent to Landlord · $fee to You'
            : '$hold to Tenant · ₦0 to You',
        rule: false,
      );
    }
    if (_error != null && view?.dealState != 'dispatched') {
      return HRuleStrip(
        dot: context.tubali.stop,
        title: 'Code not accepted',
        detail: _error!,
        rule: false,
      );
    }
    return HRuleStrip(
      dot: context.tubali.brassDot,
      title: 'Ask the tenant for a code',
      detail: 'Release pays $fee · Reject pays ₦0',
      rule: false,
    );
  }
}

/// The mock's `.wells`: four 50 px wells 10 px apart; a filled one has the Tubali border.
class _Wells extends StatelessWidget {
  const _Wells({required this.digits});

  final String digits;

  @override
  Widget build(BuildContext context) {
    return Row(
      key: const Key('code-wells'),
      children: [
        for (var i = 0; i < 4; i++) ...[
          if (i > 0) const SizedBox(width: 10),
          Expanded(
            child: Container(
              height: 50,
              alignment: Alignment.center,
              decoration: BoxDecoration(
                color: context.tubali.paper,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(
                  color: i < digits.length
                      ? context.tubali.brandInk
                      : context.tubali.hair,
                  width: 2,
                ),
              ),
              child: Text(
                i < digits.length ? digits[i] : '·',
                style: TextStyle(
                  fontFamily: 'IBM Plex Mono',
                  fontFamilyFallback: ['Noto Sans Naira', 'monospace'],
                  fontSize: 22,
                  fontWeight: FontWeight.w700,
                  color: context.tubali.ink,
                ),
              ),
            ),
          ),
        ],
      ],
    );
  }
}

/// The mock's `.kpad`: three columns, 8 px apart, 50 px keys with a 2 px hairline shadow below.
class _Keypad extends StatelessWidget {
  const _Keypad({required this.onKey});

  final ValueChanged<String> onKey;

  @override
  Widget build(BuildContext context) {
    const rows = [
      ['1', '2', '3'],
      ['4', '5', '6'],
      ['7', '8', '9'],
      ['clr', '0', 'del'],
    ];

    Widget key(String value) => Expanded(
      child: Container(
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(12),
          boxShadow: [
            BoxShadow(color: context.tubali.hair, offset: Offset(0, 2)),
          ],
        ),
        child: Material(
          color: context.tubali.paper,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
            side: BorderSide(color: context.tubali.hair),
          ),
          child: RingInkWell(
            key: Key('key-$value'),
            customBorder: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
            ),
            onTap: () => onKey(value),
            child: Container(
              height: 50,
              alignment: Alignment.center,
              child: Text(
                switch (value) {
                  'clr' => 'CLR',
                  'del' => 'DEL',
                  _ => value,
                },
                style: context.type.monoAmount.copyWith(
                  fontSize: 19,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ),
        ),
      ),
    );

    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        for (final (r, row) in rows.indexed) ...[
          if (r > 0) const SizedBox(height: 8),
          Row(
            children: [
              for (final (c, value) in row.indexed) ...[
                if (c > 0) const SizedBox(width: 8),
                key(value),
              ],
            ],
          ),
        ],
      ],
    );
  }
}
