import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';

import '../data/handover_repository.dart';
import '../providers/handover_providers.dart';

/// Screen 17 · Agent Sun-Readable Code Keypad (MG-R7.2/R7.3, MG-R11, design §10).
///
/// Only the carrier (agent) enters a code; the tenant reads it out. The agent keys the four digits on
/// a sun-readable pad and the app submits them once, with the idempotency key that makes a retry
/// replay instead of moving money twice. The Release Code pays the landlord and the agent (Row 8);
/// the Reject Code refunds the tenant in full and pays the agent ₦0 (Row 18).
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
      await ref.read(handoverRepositoryProvider).keysReady(widget.ref);
      HapticFeedback.mediumImpact();
      ref.invalidate(lettingProvider(widget.ref));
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
            const SizedBox(
              height: 12,
              child: CustomPaint(
                size: Size(double.infinity, 12),
                painter: ZankwayeCrownPainter(),
              ),
            ),
            TubaliScreenHead(
              icon: Icons.grid_view_outlined,
              title: 'Enter Code',
              subtitle: view == null
                  ? 'Loading…'
                  : '${view.placeLabel} · Handover',
              pill: 'Agent',
            ),
            Expanded(
              child: ListView(
                padding: const EdgeInsets.fromLTRB(
                  TubaliTokens.s4,
                  0,
                  TubaliTokens.s4,
                  TubaliTokens.s4,
                ),
                children: [
                  if (awaitingKeys) ...[
                    _Rule(
                      color: TubaliTokens.brass,
                      heading: 'At the flat with the keys?',
                      body:
                          _error ??
                          'Confirm the keys are here. The tenant then has 48 hours to check the flat and read you a code.',
                    ),
                    const SizedBox(height: TubaliTokens.s3),
                    SizedBox(
                      height: TubaliTokens.minTap + 4,
                      child: FilledButton(
                        key: const Key('keys-on-site'),
                        onPressed: _busy ? null : _confirmKeys,
                        child: Text(
                          _busy ? 'Confirming…' : 'The keys are at the flat',
                        ),
                      ),
                    ),
                    const SizedBox(height: TubaliTokens.s4),
                  ],
                  _Wells(digits: _digits),
                  const SizedBox(height: TubaliTokens.s3),
                  _KindToggle(
                    current: _kind,
                    onChanged: (kind) {
                      HapticFeedback.selectionClick();
                      setState(() => _kind = kind);
                    },
                  ),
                  const SizedBox(height: TubaliTokens.s3),
                  _Status(
                    result: _result,
                    error: _error,
                    agencyFeeDisplay: view?.agencyFeeDisplay ?? '₦0',
                    kind: _kind,
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
      bottomNavigationBar: SafeArea(
        top: false,
        child: Container(
          padding: const EdgeInsets.fromLTRB(
            TubaliTokens.s4,
            TubaliTokens.s3,
            TubaliTokens.s4,
            TubaliTokens.s3,
          ),
          decoration: const BoxDecoration(
            color: TubaliTokens.paper,
            border: Border(top: BorderSide(color: TubaliTokens.hair)),
          ),
          child: _Keypad(onKey: awaitingKeys ? (_) {} : _press),
        ),
      ),
    );
  }
}

class _Wells extends StatelessWidget {
  const _Wells({required this.digits});

  final String digits;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        for (var i = 0; i < 4; i++) ...[
          Expanded(
            child: Container(
              height: 54,
              alignment: Alignment.center,
              decoration: BoxDecoration(
                color: TubaliTokens.paper,
                borderRadius: BorderRadius.circular(TubaliTokens.rMd),
                border: Border.all(
                  color: i < digits.length
                      ? TubaliTokens.brand
                      : TubaliTokens.edge,
                  width: 2,
                ),
              ),
              child: Text(
                i < digits.length ? digits[i] : '·',
                style: const TextStyle(
                  fontFamily: 'IBM Plex Mono',
                  fontSize: 24,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ),
          if (i < 3) const SizedBox(width: TubaliTokens.s2),
        ],
      ],
    );
  }
}

class _KindToggle extends StatelessWidget {
  const _KindToggle({required this.current, required this.onChanged});

  final String current;
  final ValueChanged<String> onChanged;

  @override
  Widget build(BuildContext context) {
    Widget option(String label, String value, Key key) {
      final selected = current == value;
      return Expanded(
        child: GestureDetector(
          key: key,
          onTap: () => onChanged(value),
          child: Container(
            height: TubaliTokens.minTap - 4,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: selected ? TubaliTokens.brand : TubaliTokens.paperWarm,
              borderRadius: BorderRadius.circular(TubaliTokens.rPill),
            ),
            child: Text(
              label,
              style: TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.w600,
                color: selected ? TubaliTokens.onBrand : TubaliTokens.muted,
              ),
            ),
          ),
        ),
      );
    }

    return Container(
      padding: const EdgeInsets.all(TubaliTokens.s1),
      decoration: BoxDecoration(
        color: TubaliTokens.paperWarm,
        borderRadius: BorderRadius.circular(TubaliTokens.rPill),
      ),
      child: Row(
        children: [
          option('Release', 'release', const Key('kind-release')),
          option('Reject', 'reject', const Key('kind-reject')),
        ],
      ),
    );
  }
}

class _Status extends StatelessWidget {
  const _Status({
    required this.result,
    required this.error,
    required this.agencyFeeDisplay,
    required this.kind,
  });

  final CodeSubmitResult? result;
  final String? error;
  final String agencyFeeDisplay;
  final String kind;

  @override
  Widget build(BuildContext context) {
    if (result != null) {
      final released = result!.released;
      return _Rule(
        color: released ? TubaliTokens.ok : TubaliTokens.stop,
        heading: released ? 'Released · Both paid' : 'Rejected · Full refund',
        body: released
            ? 'The landlord and your $agencyFeeDisplay fee are on their way.'
            : 'The tenant is refunded in full and you are paid ₦0.',
      );
    }
    if (error != null) {
      return _Rule(
        color: TubaliTokens.stop,
        heading: 'Code not accepted',
        body: error!,
      );
    }
    return _Rule(
      color: TubaliTokens.brass,
      heading: kind == 'release'
          ? 'Tap the release code'
          : 'Tap the reject code',
      body: 'Release pays $agencyFeeDisplay · Reject pays ₦0.',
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
      child: Padding(
        padding: const EdgeInsets.all(TubaliTokens.s1),
        child: Material(
          color: TubaliTokens.paper,
          borderRadius: BorderRadius.circular(TubaliTokens.rMd),
          child: InkWell(
            key: Key('key-$value'),
            borderRadius: BorderRadius.circular(TubaliTokens.rMd),
            onTap: () => onKey(value),
            child: Container(
              height: 52,
              alignment: Alignment.center,
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(TubaliTokens.rMd),
                border: Border.all(color: TubaliTokens.edge),
              ),
              child: Text(
                switch (value) {
                  'clr' => 'CLR',
                  'del' => 'DEL',
                  _ => value,
                },
                style: const TextStyle(
                  fontFamily: 'IBM Plex Mono',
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
        for (final row in rows)
          Row(children: [for (final value in row) key(value)]),
      ],
    );
  }
}
