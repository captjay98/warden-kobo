import 'package:maigida_mobile/core/widgets/ring_ink_well.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/media/media_providers.dart';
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
/// "Add evidence photo" picks a photo and uploads it (`POST /api/v1/media`, purpose
/// `dispute_evidence`); the dispute then carries the key the server returned.
///
/// shortcut: photos only, picked from the gallery. Upgrade to a live camera shot or video with
/// `image_picker`'s camera source when the Android build ships.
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
  final List<String> _names = [];
  bool _busy = false;
  bool _uploading = false;
  bool _opened = false;
  String? _error;
  String _errorTitle = 'Could not open the dispute';

  Future<void> _open() async {
    setState(() {
      _busy = true;
      _errorTitle = 'Could not open the dispute';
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

  Future<void> _addEvidence() async {
    if (_uploading || _evidence.length >= 10) {
      return;
    }
    HapticFeedback.selectionClick();
    setState(() {
      _uploading = true;
      _errorTitle = 'Could not add the photo';
      _error = null;
    });
    try {
      final picked = await ref.read(mediaPickerProvider).pickPhoto();
      if (picked == null) {
        return;
      }
      final uploaded = await ref
          .read(mediaRepositoryProvider)
          .upload(
            purpose: 'dispute_evidence',
            filename: picked.name,
            bytes: picked.bytes,
          );
      if (mounted) {
        setState(() {
          _evidence.add(
            DisputeEvidence(type: uploaded.kind, key: uploaded.key),
          );
          _names.add(picked.name);
        });
      }
    } on ApiFailure catch (e) {
      if (mounted) {
        setState(() => _error = e.message);
      }
    } finally {
      if (mounted) {
        setState(() => _uploading = false);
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
                error: (e, _) => hLoadFailure(context, e),
                data: (data) => TubaliMain(
                  gap: 12,
                  children: [
                    if (_error != null)
                      HErrorCard(title: _errorTitle, detail: _error!),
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
                          names: _names,
                          uploading: _uploading,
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
                    style: TubaliButtonStyles.danger(context),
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
                  if (_opened)
                    OutlinedButton.icon(
                      key: const Key('dispute.openThread'),
                      onPressed: () => context.push('/lettings/${widget.ref}/dispute/messages'),
                      icon: const Icon(Icons.forum_outlined),
                      label: const Text('Messages with the resolver'),
                    ),
                  Text(
                    'A human resolver reviews all evidence; no AI decides',
                    textAlign: TextAlign.center,
                    style: context.type.caption.copyWith(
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
    required this.names,
    required this.uploading,
    required this.locked,
    required this.onAdd,
  });

  final List<DisputeEvidence> evidence;
  final List<String> names;
  final bool uploading;
  final bool locked;
  final VoidCallback onAdd;

  @override
  Widget build(BuildContext context) {
    final attached = evidence.isNotEmpty;
    final file = attached ? names.join(', ') : null;
    final row = Container(
      key: const Key('attach-evidence'),
      padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 11),
      decoration: BoxDecoration(
        color: context.tubali.paper,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: context.tubali.hair),
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  attached
                      ? (evidence.length == 1
                            ? 'Evidence photo attached'
                            : '${evidence.length} evidence photos attached')
                      : 'No evidence attached',
                  style: context.type.title.copyWith(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    height: 1.4,
                  ),
                ),
                const SizedBox(height: 1), // the mock's .person-meta gap
                Text(
                  file ?? 'Add a photo so the resolver can see the flat',
                  style: context.type.caption.copyWith(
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
              : HChip(
                  uploading ? 'Uploading…' : 'Add photo',
                  tone: HChipTone.brass,
                ),
        ],
      ),
    );
    return locked
        ? row
        : RingInkWell(
            borderRadius: BorderRadius.circular(14),
            onTap: onAdd,
            child: row,
          );
  }
}
