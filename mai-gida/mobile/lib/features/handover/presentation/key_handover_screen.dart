import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';

import '../data/code_pair.dart';
import '../providers/handover_providers.dart';

/// Screen 16 · Tenant Key Handover & Single-Use Codes (MG-R7.1, MG-R11, design §10).
///
/// The tenant inspects the flat, ticks what fits, and reads out one of the two single-use codes the
/// agent enters: the Release Code (Row 8) or the Reject Code (Row 18, full refund, agent ₦0). The
/// codes are fetched when the screen opens and kept only in this screen's state — never logged.
class KeyHandoverScreen extends ConsumerStatefulWidget {
  const KeyHandoverScreen({super.key, required this.ref});

  final String ref;

  @override
  ConsumerState<KeyHandoverScreen> createState() => _KeyHandoverScreenState();
}

class _KeyHandoverScreenState extends ConsumerState<KeyHandoverScreen> {
  final Set<int> _ticked = {0, 1};

  @override
  Widget build(BuildContext context) {
    final letting = ref.watch(lettingProvider(widget.ref));
    final view = letting.value;
    final codes = ref.watch(revealedCodesProvider(widget.ref));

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
                error: (e, _) => Center(
                  child: Padding(
                    padding: const EdgeInsets.all(TubaliTokens.s6),
                    child: Text(
                      e is ApiFailure
                          ? e.message
                          : 'Could not load this letting.',
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                  ),
                ),
                data: (data) => !data.isArrived
                    ? _notYet(context)
                    : ListView(
                        padding: const EdgeInsets.fromLTRB(
                          TubaliTokens.s4,
                          0,
                          TubaliTokens.s4,
                          TubaliTokens.s4,
                        ),
                        children: [
                          for (final (i, label) in _checks.indexed)
                            Padding(
                              padding: const EdgeInsets.only(
                                bottom: TubaliTokens.s2,
                              ),
                              child: _CheckTile(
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
                            ),
                          const SizedBox(height: TubaliTokens.s3),
                          codes.when(
                            loading: () => const Padding(
                              padding: EdgeInsets.all(TubaliTokens.s4),
                              child: Center(child: CircularProgressIndicator()),
                            ),
                            error: (e, _) => _Rule(
                              color: TubaliTokens.brass,
                              heading: 'Codes not open yet',
                              body: e is ApiFailure
                                  ? e.message
                                  : 'The codes appear once the keys are confirmed on site.',
                            ),
                            data: (pair) => _CodesPair(pair: pair),
                          ),
                          const SizedBox(height: TubaliTokens.s3),
                          OutlinedButton.icon(
                            onPressed: () {
                              HapticFeedback.selectionClick();
                              context.push('/lettings/${widget.ref}/dispute');
                            },
                            icon: const Icon(
                              Icons.report_problem_outlined,
                              size: 18,
                            ),
                            label: const Text('Report a problem instead'),
                          ),
                        ],
                      ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  static const List<String> _checks = [
    'Keys open every door',
    'Flat matches listing & meter',
    'Empty & ready to move in',
  ];

  Widget _notYet(BuildContext context) => Padding(
    padding: const EdgeInsets.all(TubaliTokens.s6),
    child: _Rule(
      color: TubaliTokens.brass,
      heading: 'No code is needed now',
      body:
          'The codes appear once the landlord marks the flat and keys ready and the keys '
          'are confirmed on site.',
    ),
  );
}

class _CheckTile extends StatelessWidget {
  const _CheckTile({
    required this.label,
    required this.ticked,
    required this.onTap,
  });

  final String label;
  final bool ticked;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        constraints: const BoxConstraints(minHeight: TubaliTokens.minTap),
        padding: const EdgeInsets.symmetric(
          horizontal: TubaliTokens.s3,
          vertical: TubaliTokens.s3,
        ),
        decoration: BoxDecoration(
          color: ticked ? TubaliTokens.okSoft : TubaliTokens.paper,
          borderRadius: BorderRadius.circular(TubaliTokens.rMd),
          border: Border.all(
            color: ticked ? TubaliTokens.ok : TubaliTokens.edge,
          ),
        ),
        child: Row(
          children: [
            Container(
              width: 24,
              height: 24,
              decoration: BoxDecoration(
                color: ticked ? TubaliTokens.ok : Colors.transparent,
                shape: BoxShape.circle,
                border: Border.all(
                  color: ticked ? TubaliTokens.ok : TubaliTokens.edge,
                  width: 2,
                ),
              ),
              child: ticked
                  ? const Icon(Icons.check, size: 15, color: TubaliTokens.onOk)
                  : null,
            ),
            const SizedBox(width: TubaliTokens.s3),
            Expanded(
              child: Text(
                label,
                style: Theme.of(
                  context,
                ).textTheme.bodyMedium?.copyWith(fontWeight: FontWeight.w600),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _CodesPair extends StatelessWidget {
  const _CodesPair({required this.pair});

  final CodePair pair;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        _CodeTile(
          keyValue: const Key('code-release'),
          label: 'Release',
          digits: pair.release,
          caption: 'Pays landlord & agent',
          color: TubaliTokens.ok,
          soft: TubaliTokens.okSoft,
        ),
        const SizedBox(height: TubaliTokens.s2),
        _CodeTile(
          keyValue: const Key('code-reject'),
          label: 'Reject',
          digits: pair.reject,
          caption: 'Full refund · Agent ₦0',
          color: TubaliTokens.stop,
          soft: TubaliTokens.stopSoft,
        ),
      ],
    );
  }
}

class _CodeTile extends StatelessWidget {
  const _CodeTile({
    required this.keyValue,
    required this.label,
    required this.digits,
    required this.caption,
    required this.color,
    required this.soft,
  });

  final Key keyValue;
  final String label;
  final String digits;
  final String caption;
  final Color color;
  final Color soft;

  @override
  Widget build(BuildContext context) {
    return Container(
      key: keyValue,
      width: double.infinity,
      padding: const EdgeInsets.all(TubaliTokens.s4),
      decoration: BoxDecoration(
        color: soft,
        borderRadius: BorderRadius.circular(TubaliTokens.rMd),
        border: Border.all(color: color, width: 2),
      ),
      child: Column(
        children: [
          Container(
            padding: const EdgeInsets.symmetric(
              horizontal: TubaliTokens.s3,
              vertical: TubaliTokens.s1,
            ),
            decoration: BoxDecoration(
              color: color,
              borderRadius: BorderRadius.circular(TubaliTokens.rPill),
            ),
            child: Text(
              label,
              style: const TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: TubaliTokens.onBrand,
              ),
            ),
          ),
          const SizedBox(height: TubaliTokens.s2),
          Text(
            digits,
            style: TextStyle(
              fontFamily: 'IBM Plex Mono',
              fontSize: 40,
              fontWeight: FontWeight.w700,
              letterSpacing: 6,
              color: color,
            ),
          ),
          const SizedBox(height: TubaliTokens.s1),
          Text(caption, style: Theme.of(context).textTheme.bodySmall),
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
