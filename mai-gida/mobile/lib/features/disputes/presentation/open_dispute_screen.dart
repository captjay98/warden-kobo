import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_buttons.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';
import 'package:maigida_mobile/features/handover/presentation/handover_parts.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';

import '../data/dispute_detail.dart';
import '../data/dispute_repository.dart';
import '../providers/dispute_providers.dart';

/// Phone 15 · Open a Dispute with Photo Evidence (MG-R7.4, MG-R11, design §10).
///
/// The tenant reports a problem in `arrived`: the hold is frozen immediately (`disputed_pending_
/// resolution`, clocks stopped) and a person reviews all the evidence: no AI decides. The endpoint
/// takes the ticked reasons and evidence media keys.
///
/// shortcut: "Add evidence photo" records a placeholder media key instead of uploading a picture (the
/// spec has the app reference media by key; the upload belongs to media storage), upgrade when the app
/// has a media upload.
class OpenDisputeScreen extends ConsumerStatefulWidget {
  const OpenDisputeScreen({super.key, required this.ref});

  final String ref;

  @override
  ConsumerState<OpenDisputeScreen> createState() => _OpenDisputeScreenState();
}

class _OpenDisputeScreenState extends ConsumerState<OpenDisputeScreen> {
  static final List<String> _reasonKeys = DisputeDetail.reasonKeys;

  // The mock opens with the first reason ticked.
  final Set<int> _reason = {0};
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
          .open(
            widget.ref,
            evidence: List.of(_evidence),
            reasons: [for (final i in _reason.toList()..sort()) _reasonKeys[i]],
          );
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

  void _addEvidence() {
    HapticFeedback.selectionClick();
    setState(() {
      _evidence.add(
        DisputeEvidence(
          type: 'photo',
          key: 'disputes/${widget.ref}/evidence_${_evidence.length + 1}.jpg',
        ),
      );
    });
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
            TubaliScreenHead(
              icon: Icons.report_problem_outlined,
              title: 'Report Problem',
              subtitle: _opened
                  ? '$hold frozen for review'
                  : 'Freezes $hold immediately',
            ),
            Expanded(
              child: letting.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (e, _) => hLoadFailure(e),
                data: (data) => TubaliMain(
                  gap: 12,
                  children: [
                    if (_error != null)
                      HErrorCard(
                        title: 'Could not open the dispute',
                        detail: _error!,
                      ),
                    TubaliCard(
                      children: gap10([
                        for (final (i, key) in _reasonKeys.indexed)
                          HCheckTile(
                            label: DisputeDetail.reasonLabels[key]!,
                            ticked: _reason.contains(i),
                            onTap: () {
                              HapticFeedback.selectionClick();
                              setState(() {
                                if (!_reason.remove(i)) {
                                  _reason.add(i);
                                }
                              });
                            },
                          ),
                        _EvidenceRow(
                          evidence: _evidence,
                          locked: _opened,
                          onAdd: _addEvidence,
                        ),
                      ]),
                    ),
                  ],
                ),
              ),
            ),
            if (view != null)
              HDock(
                children: [
                  FilledButton(
                    key: const Key('open-dispute'),
                    style: TubaliButtonStyles.danger,
                    onPressed: (_opened || _busy)
                        ? null
                        : () {
                            HapticFeedback.mediumImpact();
                            _open();
                          },
                    child: Text(
                      _opened
                          ? 'Dispute opened · hold frozen'
                          : 'Freeze $hold & open dispute',
                    ),
                  ),
                  Text(
                    'A human resolver reviews all evidence; no AI decides',
                    textAlign: TextAlign.center,
                    style: AppTextStyles.caption.copyWith(
                      fontSize: 12,
                      fontWeight: FontWeight.w400,
                    ),
                  ),
                ],
              ),
          ],
        ),
      ),
    );
  }
}

/// The mock's evidence `.row-item`: the title, the file name and a chip. With no photo yet it offers
/// to add one (the mock only shows the attached state).
class _EvidenceRow extends StatelessWidget {
  const _EvidenceRow({
    required this.evidence,
    required this.locked,
    required this.onAdd,
  });

  final List<DisputeEvidence> evidence;
  final bool locked;
  final VoidCallback onAdd;

  @override
  Widget build(BuildContext context) {
    final attached = evidence.isNotEmpty;
    final file = attached ? evidence.last.key.split('/').last : null;
    final row = Container(
      key: const Key('attach-evidence'),
      padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 11),
      decoration: BoxDecoration(
        color: TubaliTokens.paper,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: TubaliTokens.hair),
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  attached ? 'Evidence photo attached' : 'No evidence attached',
                  style: AppTextStyles.title.copyWith(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    height: 1.4,
                  ),
                ),
                const SizedBox(height: 1), // the mock's .person-meta gap
                Text(
                  file ?? 'Add a photo so the resolver can see the flat',
                  style: AppTextStyles.caption.copyWith(
                    fontSize: 12,
                    fontWeight: FontWeight.w400,
                    height: 1.4,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 11),
          attached
              ? const HChip('Ready')
              : const HChip('Add photo', tone: HChipTone.brass),
        ],
      ),
    );
    return locked
        ? row
        : InkWell(
            borderRadius: BorderRadius.circular(14),
            onTap: onAdd,
            child: row,
          );
  }
}
