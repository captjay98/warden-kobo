import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';

import '../data/dispute_repository.dart';
import '../providers/dispute_providers.dart';

/// Screen 18 · Open a Dispute with Photo Evidence (MG-R7.4, MG-R11, design §10).
///
/// The tenant reports a problem in `arrived`: the hold is frozen immediately (`disputed_pending_
/// resolution`, clocks stopped) and a person reviews all the evidence — no AI decides. The evidence
/// is uploaded by the app's media storage and the endpoint takes only its media keys.
class OpenDisputeScreen extends ConsumerStatefulWidget {
  const OpenDisputeScreen({super.key, required this.ref});

  final String ref;

  @override
  ConsumerState<OpenDisputeScreen> createState() => _OpenDisputeScreenState();
}

class _OpenDisputeScreenState extends ConsumerState<OpenDisputeScreen> {
  static const List<String> _reasons = [
    'Another tenant is inside',
    'Keys do not open the flat',
    'Flat does not match photos',
  ];

  int _reason = 0;
  final List<DisputeEvidence> _evidence = [];
  bool _busy = false;
  bool _opened = false;
  String? _error;

  Future<void> _open() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref
          .read(disputeRepositoryProvider)
          .open(widget.ref, evidence: List.of(_evidence));
      if (!mounted) {
        return;
      }
      HapticFeedback.mediumImpact();
      setState(() => _opened = true);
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
    final letting = ref.watch(lettingProvider(widget.ref));
    final view = letting.value;
    final hold = view?.totalHoldDisplay ?? '₦0';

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
              icon: Icons.report_problem_outlined,
              title: 'Report Problem',
              subtitle: 'Freezes $hold immediately',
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
                data: (data) => ListView(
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
                        heading: 'Could not open the dispute',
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
                            const SizedBox(
                              height: 14,
                              child: CustomPaint(
                                size: Size(double.infinity, 14),
                                painter: HausaLatticePainter(),
                              ),
                            ),
                            const SizedBox(height: TubaliTokens.s3),
                            Text(
                              'What is wrong?',
                              style: Theme.of(context).textTheme.titleMedium,
                            ),
                            const SizedBox(height: TubaliTokens.s3),
                            for (final (i, reason) in _reasons.indexed)
                              Padding(
                                padding: const EdgeInsets.only(
                                  bottom: TubaliTokens.s2,
                                ),
                                child: _CheckTile(
                                  label: reason,
                                  ticked: _reason == i,
                                  onTap: () {
                                    HapticFeedback.selectionClick();
                                    setState(() => _reason = i);
                                  },
                                ),
                              ),
                            const Divider(height: TubaliTokens.s5),
                            Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  _evidence.isEmpty
                                      ? 'No evidence attached'
                                      : 'Evidence photo attached',
                                  style: Theme.of(context).textTheme.bodyMedium
                                      ?.copyWith(fontWeight: FontWeight.w600),
                                ),
                                Text(
                                  _evidence.isEmpty
                                      ? 'A photo helps the resolver see the flat.'
                                      : _evidence.last.key,
                                  style: Theme.of(context).textTheme.bodySmall,
                                ),
                                const SizedBox(height: TubaliTokens.s3),
                                SizedBox(
                                  width: double.infinity,
                                  child: OutlinedButton(
                                    key: const Key('attach-evidence'),
                                    onPressed: _opened
                                        ? null
                                        : () {
                                            HapticFeedback.selectionClick();
                                            setState(() {
                                              _evidence.add(
                                                DisputeEvidence(
                                                  type: 'photo',
                                                  key:
                                                      'disputes/${widget.ref}/evidence_${_evidence.length + 1}.jpg',
                                                ),
                                              );
                                            });
                                          },
                                    child: const Text('Attach photo'),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: TubaliTokens.s3),
                    _Rule(
                      color: _opened ? TubaliTokens.stop : TubaliTokens.brass,
                      heading: _opened
                          ? 'Dispute opened · hold frozen'
                          : 'What happens when you open a dispute',
                      body: _opened
                          ? 'The $hold hold is frozen for review. A person reviews all the evidence; no AI decides.'
                          : 'The $hold hold is frozen immediately and the clocks stop. A person reviews all the '
                                'evidence and decides how the money is shared.',
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
      bottomNavigationBar: view == null
          ? null
          : TubaliThumbDock(
              primaryLabel: _opened
                  ? 'Dispute already open'
                  : 'Freeze $hold & open dispute',
              onPrimaryPressed: (_opened || _busy) ? null : _open,
              helperText:
                  'A human resolver reviews all evidence; no AI decides.',
            ),
    );
  }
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
          color: ticked ? TubaliTokens.brandSoft : TubaliTokens.paper,
          borderRadius: BorderRadius.circular(TubaliTokens.rMd),
          border: Border.all(
            color: ticked ? TubaliTokens.brand : TubaliTokens.edge,
          ),
        ),
        child: Row(
          children: [
            Container(
              width: 24,
              height: 24,
              decoration: BoxDecoration(
                color: ticked ? TubaliTokens.brand : Colors.transparent,
                shape: BoxShape.circle,
                border: Border.all(
                  color: ticked ? TubaliTokens.brand : TubaliTokens.edge,
                  width: 2,
                ),
              ),
              child: ticked
                  ? const Icon(
                      Icons.check,
                      size: 15,
                      color: TubaliTokens.onBrand,
                    )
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
