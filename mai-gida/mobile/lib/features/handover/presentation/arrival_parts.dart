import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/files/file_saver_provider.dart';
import 'package:maigida_mobile/core/media/media_providers.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/disputes/data/dispute_detail.dart';
import 'package:maigida_mobile/features/disputes/data/thread_file_picker.dart';
import 'package:maigida_mobile/features/handover/presentation/handover_parts.dart';
import 'package:maigida_mobile/features/handover/presentation/window_card.dart';
import 'package:maigida_mobile/features/handover/providers/handover_providers.dart';
import 'package:maigida_mobile/features/lettings/providers/refresh_letting.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';

/// The question the tenant is asked once the keys are marked here. Gone once the tenant has answered.
const arrivalQuestion =
    'Did the keys get handed over? If not, report a problem now.';

/// Fix 10: "Did the keys get handed over?" with Keys received and Report a problem, shown to the tenant only,
/// while the keys are marked here and the tenant has not yet confirmed. Keys received does not move any money.
class ArrivalCard extends ConsumerStatefulWidget {
  const ArrivalCard({super.key, required this.lettingRef, required this.view});

  final String lettingRef;
  final LettingView view;

  @override
  ConsumerState<ArrivalCard> createState() => _ArrivalCardState();
}

class _ArrivalCardState extends ConsumerState<ArrivalCard> {
  bool _busy = false;
  String? _error;

  Future<void> _received() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref
          .read(handoverRepositoryProvider)
          .keysReceived(widget.lettingRef);
      HapticFeedback.mediumImpact();
      if (mounted) {
        refreshLetting(ref, widget.lettingRef);
      }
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
    final v = widget.view;
    final me = ref.watch(meProvider).value;
    final isTenant =
        v.myRole == 'tenant' ||
        (v.myRole == null && me != null && me.id == v.tenantUserId);
    if (!isTenant || !v.isArrived || v.arrivalConfirmedByTenant != null) {
      return const SizedBox.shrink();
    }

    return TubaliCard(
      key: const Key('arrival-card'),
      children: gap10([
        Text(arrivalQuestion, style: Theme.of(context).textTheme.titleSmall),
        if (_error != null)
          Text(
            _error!,
            style: Theme.of(
              context,
            ).textTheme.bodySmall?.copyWith(color: context.tubali.stopInk),
          ),
        FilledButton(
          key: const Key('arrival-keys-received'),
          onPressed: _busy ? null : _received,
          child: Text(_busy ? 'Saving…' : 'Keys received'),
        ),
        HSoftButton(
          label: 'Report a problem',
          onPressed: () {
            HapticFeedback.selectionClick();
            context.push('/lettings/${widget.lettingRef}/dispute');
          },
        ),
      ]),
    );
  }
}

/// The photo or video the person who handed over the keys attached. Shown to the tenant and the resolver.
/// A photo is drawn; a video is not played here (the app has no video player): it is named, with a button that saves it to open.
/// No location is ever part of it.
class ArrivalEvidenceCard extends StatelessWidget {
  const ArrivalEvidenceCard({super.key, required this.view});

  final LettingView view;

  @override
  Widget build(BuildContext context) {
    final e = view.arrivalEvidence;
    if (e == null) {
      return const SizedBox.shrink();
    }
    final t = context.tubali;
    final when = e.at == null ? '' : ' · ${lagosTime(e.at!)}';

    return TubaliCard(
      key: const Key('arrival-evidence'),
      children: gap10([
        Text(
          e.isPhoto
              ? 'Photo from the person who handed over the keys'
              : 'Video from the person who handed over the keys. It shows no location.',
          style: Theme.of(context).textTheme.titleSmall,
        ),
        if (e.isPhoto)
          ClipRRect(
            borderRadius: BorderRadius.circular(12),
            child: Image.network(
              e.url,
              height: 180,
              width: double.infinity,
              fit: BoxFit.cover,
              errorBuilder: (_, _, _) => Container(
                height: 80,
                alignment: Alignment.center,
                color: t.plasterDeep,
                child: Text(
                  'The photo could not load',
                  style: TextStyle(color: t.muted),
                ),
              ),
            ),
          )
        else
          _OpenVideoButton(url: e.url),
        Text(
          e.isPhoto
              ? 'Added when the keys were marked here$when. It shows no location.'
              : 'Added when the keys were marked here$when.',
          style: TextStyle(fontSize: 12, color: t.muted),
        ),
      ]),
    );
  }
}

/// Saves the video so the member can open it (the same route a dispute video takes); says so when it cannot.
class _OpenVideoButton extends ConsumerStatefulWidget {
  const _OpenVideoButton({required this.url});

  final String url;

  @override
  ConsumerState<_OpenVideoButton> createState() => _OpenVideoButtonState();
}

class _OpenVideoButtonState extends ConsumerState<_OpenVideoButton> {
  bool _busy = false;
  String? _problem;

  Future<void> _open() async {
    if (_busy) {
      return;
    }
    setState(() {
      _busy = true;
      _problem = null;
    });
    try {
      final bytes = await ref.read(attachmentFetcherProvider).fetch(widget.url);
      final saved = await ref
          .read(fileSaverProvider)
          .save(filename: 'keys-video.mp4', bytes: bytes, mime: 'video/mp4');
      if (!saved && mounted) {
        setState(
          () => _problem =
              'This device cannot save files from here. Open the letting on the web to see the video.',
        );
      }
    } catch (_) {
      if (mounted) {
        setState(
          () => _problem =
              'The video did not open. The link may have expired; reload the letting.',
        );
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
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 6,
      children: [
        HSoftButton(
          key: const Key('arrival-video-open'),
          label: _busy ? 'Opening…' : 'Open the video',
          onPressed: _open,
        ),
        if (_problem != null)
          Text(
            _problem!,
            style: TextStyle(fontSize: 12, color: context.tubali.muted),
          ),
      ],
    );
  }
}

/// Carrier side of "The keys are at the flat": one optional piece of evidence, a photo (`arrival_photo`) or a video
/// (`arrival_video`), never both. Neither carries a location; the live-video upload (`live_video`) asks for one, so it is not used.
class ArrivalPhotoPicker extends ConsumerStatefulWidget {
  const ArrivalPhotoPicker({super.key, required this.controller});

  final ArrivalPhotoController controller;

  @override
  ConsumerState<ArrivalPhotoPicker> createState() => _ArrivalPhotoPickerState();
}

/// What the carrier picked; the screen reads it when it sends Keys are here.
class ArrivalPhotoController extends ChangeNotifier {
  String? name;
  Uint8List? bytes;
  bool isVideo = false;

  bool get has => bytes != null;

  /// The `POST /media` purpose for what was picked.
  String get purpose => isVideo ? 'arrival_video' : 'arrival_photo';

  void set(String n, Uint8List b, {bool video = false}) {
    name = n;
    bytes = b;
    isVideo = video;
    notifyListeners();
  }

  void clear() {
    name = null;
    bytes = null;
    isVideo = false;
    notifyListeners();
  }
}

class _ArrivalPhotoPickerState extends ConsumerState<ArrivalPhotoPicker> {
  Future<void> _pick() async {
    final picked = await ref.read(mediaPickerProvider).pickPhoto();
    if (picked != null) {
      widget.controller.set(picked.name, picked.bytes);
    }
  }

  Future<void> _pickVideo() async {
    final picked = await ref.read(mediaPickerProvider).pickVideo();
    if (picked != null) {
      widget.controller.set(picked.name, picked.bytes, video: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: widget.controller,
      builder: (context, _) {
        final c = widget.controller;
        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 8,
          children: [
            Text(
              'Optional: add a photo or a video of the keys at the flat. It helps if the tenant says no keys came. Your location is not sent.',
              style: TextStyle(fontSize: 12.5, color: context.tubali.muted),
            ),
            if (c.has)
              InputChip(
                key: const Key('arrival-photo-chip'),
                label: Text(
                  '${c.isVideo ? 'Video' : 'Photo'} · ${c.name}',
                  overflow: TextOverflow.ellipsis,
                ),
                onDeleted: c.clear,
              )
            else
              Row(
                spacing: 8,
                children: [
                  Expanded(
                    child: HSoftButton(
                      key: const Key('arrival-add-photo'),
                      label: 'Add a photo',
                      onPressed: _pick,
                    ),
                  ),
                  Expanded(
                    child: HSoftButton(
                      key: const Key('arrival-add-video'),
                      label: 'Add a video',
                      onPressed: _pickVideo,
                    ),
                  ),
                ],
              ),
          ],
        );
      },
    );
  }
}

/// "The rent will be held for about N months": an estimate from `hold_months_estimate`, never a gate.
class HoldLengthLine extends StatelessWidget {
  const HoldLengthLine({super.key, required this.months});

  final int? months;

  @override
  Widget build(BuildContext context) {
    final n = months;
    if (n == null || n < 1) {
      return const SizedBox.shrink();
    }
    return Text(
      'The rent will be held for about $n month${n == 1 ? '' : 's'}',
      key: const Key('hold-length'),
      style: TextStyle(fontSize: 13, color: context.tubali.muted, height: 1.4),
    );
  }
}

/// Resolver flag from `dispute.arrival_unconfirmed`, with what the carrier attached.
class ArrivalUnconfirmedFlag extends StatelessWidget {
  const ArrivalUnconfirmedFlag({super.key, required this.dispute});

  final DisputeDetail dispute;

  @override
  Widget build(BuildContext context) {
    if (!dispute.arrivalUnconfirmed) {
      return const SizedBox.shrink();
    }
    return HRuleStrip(
      key: const Key('arrival-unconfirmed'),
      dot: context.tubali.brassDot,
      title: 'Tenant had not confirmed the keys',
      detail:
          'The dispute was opened before the tenant said the keys were handed over.',
      rule: false,
    );
  }
}
