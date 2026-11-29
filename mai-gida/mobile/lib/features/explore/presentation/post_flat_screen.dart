import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/format/naira.dart';
import 'package:maigida_mobile/core/media/media_providers.dart';
import 'package:maigida_mobile/core/format/thousands_controller.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/explore/data/explore_repository.dart';
import 'package:maigida_mobile/features/explore/data/listing_models.dart';
import 'package:maigida_mobile/features/states/states.dart';
import 'package:maigida_mobile/features/explore/data/listing_photo_picker.dart';
import 'package:maigida_mobile/features/explore/presentation/widgets/browse_parts.dart';
import 'package:maigida_mobile/features/explore/presentation/widgets/post_flat_photos.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:maigida_mobile/features/lettings/presentation/mock_parts.dart';
import 'package:maigida_mobile/features/lock/presentation/pay_parts.dart';
import 'package:material_ui/material_ui.dart';

/// Post a Flat in 20 seconds (P1-P3 in `docs/ui/mocks/mai-gida-browse.html`, MG-R3.2), wired to
/// `POST /api/v1/listings`.
///
/// Zero upfront KYC wall: a direct listing saves as `pending_verification` and appears on Explore
/// immediately; the server works out the all-in Year-1 total from integer kobo. The "All-in" figure
/// shown while typing is only a preview of the same four amounts added up.
class PostFlatScreen extends ConsumerStatefulWidget {
  const PostFlatScreen({super.key, this.onDraft, this.step, this.onStep});

  /// The wide page's step (0 place, 1 amounts, 2 review), or null for the phone's single form.
  final int? step;

  /// Asked to move to another step; the wide page puts it in the link, the values stay in this form.
  final ValueChanged<int>? onStep;

  /// The wide page's live rule check listens here: the body for `POST /listings/check`, or null while incomplete.
  final ValueChanged<Map<String, Object>?>? onDraft;

  @override
  ConsumerState<PostFlatScreen> createState() => _PostFlatScreenState();
}

class _PostFlatScreenState extends ConsumerState<PostFlatScreen> {
  static const _maxPhotos = 8;

  final _title = TextEditingController();
  final _city = TextEditingController();
  final _neighborhood = TextEditingController();
  final _street = TextEditingController();
  final _unit = TextEditingController();
  final _bedrooms = TextEditingController();
  final _rent = ThousandsController();
  final _agency = ThousandsController();
  final _legal = ThousandsController();
  final _caution = ThousandsController();

  String _state = 'KD';
  final List<PickedPhoto> _photos = [];
  bool _submitting = false;
  Listing? _published;
  final List<String> _uploadedKeys = [];
  bool _uploading = false;
  bool _photoDone = false;
  int _uploadIndex = 0;
  int _attachedCount = 0;
  double _uploadFraction = 0;
  String? _photoError;
  String? _error;

  @override
  void dispose() {
    for (final controller in [
      _title,
      _city,
      _neighborhood,
      _street,
      _unit,
      _bedrooms,
      _rent,
      _agency,
      _legal,
      _caution,
    ]) {
      controller.dispose();
    }
    super.dispose();
  }

  void _refresh([String? _]) => setState(() {});

  Object? _lastDraft;

  /// Whole naira in kobo, as the check endpoint wants. Null until the rent is a number.
  Map<String, Object>? get _draftBody {
    final rent = _rentMinor;
    if (rent == null || rent <= 0) {
      return null;
    }
    return {
      'state': _state,
      'rent_minor': rent,
      'agency_fee_minor': _agencyMinor ?? 0,
      'legal_fee_minor': _legalMinor ?? 0,
      'caution_minor': _cautionMinor ?? 0,
    };
  }

  void _emitDraft() {
    final body = _draftBody;
    if ('$body' == '$_lastDraft') {
      return;
    }
    _lastDraft = body;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        widget.onDraft?.call(body);
      }
    });
  }

  int? get _rentMinor => Naira.minorFromNairaInput(_rent.text);
  int? get _agencyMinor => Naira.minorFromNairaInput(_agency.text);
  int? get _legalMinor => Naira.minorFromNairaInput(_legal.text);
  int? get _cautionMinor => Naira.minorFromNairaInput(_caution.text);

  /// The four amounts added up, or null until each one is a whole number of Naira.
  int? get _allInMinor {
    final parts = [_rentMinor, _agencyMinor, _legalMinor, _cautionMinor];
    if (parts.any((part) => part == null)) {
      return null;
    }

    return parts.fold<int>(0, (sum, part) => sum + part!);
  }

  bool get _complete =>
      _title.text.trim().isNotEmpty &&
      _city.text.trim().isNotEmpty &&
      _street.text.trim().isNotEmpty &&
      _allInMinor != null;

  Future<void> _addPhotos({bool camera = false}) async {
    final room = _maxPhotos - _photos.length;
    if (room <= 0) {
      setState(
        () => _error =
            'A flat can have $_maxPhotos photos. Remove one to add another.',
      );
      return;
    }
    try {
      final picked = await ref
          .read(listingPhotoPickerProvider)
          .pick(limit: room, camera: camera);
      if (mounted && picked.isNotEmpty) {
        final big = picked.where((p) => p.bytes.length > listingPhotoMaxBytes);
        setState(() {
          _photos.addAll(
            picked
                .where((p) => p.bytes.length <= listingPhotoMaxBytes)
                .take(room),
          );
          _error = big.isEmpty
              ? null
              : '${big.first.name} is ${_mb(big.first.bytes.length)} MB. A photo can be at most 1.5 MB, so choose a smaller one.';
        });
      }
    } catch (_) {
      if (mounted) {
        setState(
          () => _error = 'We could not open your photos. Please try again.',
        );
      }
    }
  }

  static String _mb(int bytes) => (bytes / 1048576).toStringAsFixed(1);

  /// Uploads the photos not yet sent (`POST /media`, `listing_photo`, with progress), then attaches the
  /// uploaded keys in order (`POST /listings/{id}/photos`). A refusal is shown in the server's words and
  /// "Try the photos again" re-sends only what is left; the flat itself is already posted.
  Future<void> _uploadPhotos(int listingId) async {
    if (_photos.isEmpty) {
      return;
    }
    setState(() {
      _photoError = null;
      _uploading = true;
    });
    try {
      final media = ref.read(mediaRepositoryProvider);
      while (_uploadedKeys.length < _photos.length) {
        final i = _uploadedKeys.length;
        setState(() {
          _uploadIndex = i;
          _uploadFraction = 0;
        });
        final up = await media.upload(
          purpose: 'listing_photo',
          filename: _photos[i].name,
          bytes: _photos[i].bytes,
          onProgress: (sent, total) {
            if (mounted && total > 0) {
              setState(() => _uploadFraction = sent / total);
            }
          },
        );
        _uploadedKeys.add(up.key);
      }
      final attached = await ref
          .read(exploreRepositoryProvider)
          .attachPhotos(listingId, List.of(_uploadedKeys));
      if (mounted) {
        setState(() {
          _attachedCount = attached.length;
          _photoDone = true;
        });
      }
    } on ApiFailure catch (e) {
      if (mounted) {
        setState(() => _photoError = _fieldWords(e));
      }
    } catch (_) {
      if (mounted) {
        setState(
          () => _photoError = 'The photos did not upload. Please try again.',
        );
      }
    } finally {
      if (mounted) {
        setState(() => _uploading = false);
      }
    }
  }

  /// The server's own sentence for a refused photo: the first field message, else the failure message.
  static String _fieldWords(ApiFailure e) {
    for (final messages in e.fields.values) {
      if (messages.isNotEmpty) {
        return messages.first;
      }
    }

    return e.sentence;
  }

  Future<void> _submit() async {
    final rentMinor = _rentMinor;
    final agencyMinor = _agencyMinor;
    final legalMinor = _legalMinor;
    final cautionMinor = _cautionMinor;

    if (_title.text.trim().isEmpty ||
        _city.text.trim().isEmpty ||
        _street.text.trim().isEmpty) {
      setState(() => _error = 'Add a title, city and street address.');
      return;
    }
    if (rentMinor == null ||
        agencyMinor == null ||
        legalMinor == null ||
        cautionMinor == null) {
      setState(() => _error = 'Enter each amount as a whole number of Naira.');
      return;
    }

    setState(() {
      _submitting = true;
      _error = null;
    });
    try {
      final listing = await ref
          .read(exploreRepositoryProvider)
          .publish(
            PublishListingInput(
              title: _title.text.trim(),
              state: _state,
              city: _city.text.trim(),
              streetAddress: _street.text.trim(),
              rentMinor: rentMinor,
              agencyFeeMinor: agencyMinor,
              legalFeeMinor: legalMinor,
              cautionMinor: cautionMinor,
              neighborhood: _neighborhood.text.trim(),
              unitLabel: _unit.text.trim(),
              bedrooms: int.tryParse(_bedrooms.text.trim()),
            ),
          );
      if (mounted) {
        setState(() => _published = listing);
        await _uploadPhotos(listing.id);
      }
    } on ApiFailure catch (e) {
      if (mounted) {
        setState(() => _error = e.sentence);
      }
    } catch (_) {
      if (mounted) {
        setState(
          () => _error = 'We could not post this flat. Please try again.',
        );
      }
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    if (widget.onDraft != null) {
      _emitDraft();
    }
    final published = _published;
    if (published != null) {
      return _posted(published);
    }

    final allIn = _allInMinor;
    return TubaliFormScaffold(
      icon: Icons.add,
      kicker: 'Post a Flat',
      subtitle: '20 seconds, no KYC wall',
      pill: stateNameOf(ref, _state),
      alignTop: true,
      body: [
        if (widget.step != null) _stepper(widget.step!),
        if (_show(0)) ...[
          _Section(
            title: 'Photos',
            note: _photos.isEmpty
                ? 'up to $_maxPhotos · first is the cover'
                : '${_photos.length} of $_maxPhotos · first is the cover',
          ),
          const SizedBox(height: 10),
          PostFlatPhotoRow(
            photos: _photos,
            max: _maxPhotos,
            onAdd: _addPhotos,
            onRemove: (i) => setState(() => _photos.removeAt(i)),
            onMoveEarlier: (i) => setState(() {
              final p = _photos.removeAt(i);
              _photos.insert(i - 1, p);
            }),
          ),
          Padding(
            padding: const EdgeInsets.only(top: 8),
            child: Row(
              spacing: 12,
              children: [
                if (_photos.length < _maxPhotos)
                  TextButton.icon(
                    key: const Key('postFlat.takePhoto'),
                    onPressed: () => _addPhotos(camera: true),
                    icon: const Icon(Icons.photo_camera_outlined, size: 18),
                    label: const Text('Take a photo'),
                  ),
              ],
            ),
          ),
          if (_photos.isNotEmpty)
            Padding(
              padding: EdgeInsets.only(top: 4),
              child: Text(
                'Photos are shrunk on your phone and uploaded when you post. The first one is the cover; use the arrow to move a photo earlier.',
                key: Key('postFlat.photoNote'),
                style: TextStyle(
                  fontSize: 12,
                  height: 1.4,
                  color: context.tubali.muted,
                ),
              ),
            ),
          const SizedBox(height: 9),
          StatePicker(
            keyPrefix: 'postFlat',
            selected: _state,
            onChanged: (code) => setState(() => _state = code),
          ),
          const SizedBox(height: 9),
          TubaliTextField(
            compact: true,
            key: const Key('postFlat.title'),
            label: 'Listing title',
            controller: _title,
            hintText: '2-bed flat, Barnawa GRA',
            onChanged: _refresh,
          ),
          _Pair(
            TubaliTextField(
              compact: true,
              key: const Key('postFlat.city'),
              label: 'City',
              controller: _city,
              hintText: 'Kaduna',
              onChanged: _refresh,
            ),
            TubaliTextField(
              compact: true,
              key: const Key('postFlat.neighborhood'),
              label: 'Neighbourhood (optional)',
              controller: _neighborhood,
              hintText: 'Barnawa GRA',
            ),
          ),
          TubaliTextField(
            compact: true,
            key: const Key('postFlat.street'),
            label: 'Street address',
            controller: _street,
            hintText: '12 Kachia Road',
            onChanged: _refresh,
          ),
          _Pair(
            TubaliTextField(
              compact: true,
              key: const Key('postFlat.unit'),
              label: 'Unit (optional)',
              controller: _unit,
              hintText: 'Flat 2B',
            ),
            TubaliTextField(
              compact: true,
              key: const Key('postFlat.bedrooms'),
              label: 'Bedrooms',
              controller: _bedrooms,
              hintText: '2',
              keyboardType: TextInputType.number,
            ),
          ),
        ],
        if (_show(1)) ...[
          _Section(
            title: 'Honest amounts',
            note: 'Naira',
            trailing: allIn == null
                ? null
                : Text(
                    'All-in ${Naira.fromMinor(allIn)}',
                    key: const Key('postFlat.allIn'),
                    style: TextStyle(
                      fontFamily: 'IBM Plex Mono',
                      fontFamilyFallback: ['Noto Sans Naira', 'monospace'],
                      fontSize: 13,
                      height: 1.4,
                      color: context.tubali.okInk,
                    ),
                  ),
          ),
          const SizedBox(height: 10),
          _Pair(
            TubaliTextField(
              compact: true,
              key: const Key('postFlat.rent'),
              label: 'Annual rent',
              controller: _rent,
              hintText: '1,200,000',
              keyboardType: TextInputType.number,
              onChanged: _refresh,
            ),
            TubaliTextField(
              compact: true,
              key: const Key('postFlat.agency'),
              label: 'Agency fee',
              controller: _agency,
              hintText: '120,000',
              keyboardType: TextInputType.number,
              onChanged: _refresh,
            ),
          ),
          _Pair(
            TubaliTextField(
              compact: true,
              key: const Key('postFlat.legal'),
              label: 'Legal fee',
              controller: _legal,
              hintText: '60,000',
              keyboardType: TextInputType.number,
              onChanged: _refresh,
            ),
            TubaliTextField(
              compact: true,
              key: const Key('postFlat.caution'),
              label: 'Caution deposit',
              controller: _caution,
              hintText: '50,000',
              keyboardType: TextInputType.number,
              onChanged: _refresh,
            ),
          ),
        ],
        if (widget.step == 2) ..._review(allIn),
        if (_error != null)
          BrowseRuleBox(
            key: const Key('postFlat.error'),
            title: 'That did not work',
            detail: _error!,
            tone: TubaliRuleTone.stop,
          ),
      ],
      dock: _dock(),
    );
  }

  bool _show(int i) => widget.step == null ? i < 2 : widget.step == i;

  /// Back and Next on the wide page; the phone keeps its one Post button.
  Widget _dock() {
    final step = widget.step;
    if (step == null || step == 2) {
      return BrowseDock(
        primaryKey: const Key('postFlat.submit'),
        label: _submitting ? 'Posting…' : 'Post my flat',
        muted: !_complete,
        onPressed: _submitting ? null : _submit,
        secondaryKey: step == null ? null : const Key('postFlat.back'),
        secondaryLabel: step == null ? null : 'Back',
        onSecondary: step == null ? null : () => widget.onStep?.call(1),
        helper: 'Live on Explore right away as pending verification.',
      );
    }
    return BrowseDock(
      primaryKey: const Key('postFlat.next'),
      label: step == 0 ? 'Next: amounts' : 'Next: review',
      onPressed: _next,
      secondaryKey: step == 0 ? null : const Key('postFlat.back'),
      secondaryLabel: step == 0 ? null : 'Back',
      onSecondary: step == 0 ? null : () => widget.onStep?.call(0),
    );
  }

  void _next() {
    final step = widget.step ?? 0;
    if (step == 0 &&
        (_title.text.trim().isEmpty ||
            _city.text.trim().isEmpty ||
            _street.text.trim().isEmpty)) {
      setState(() => _error = 'Add a title, city and street address.');
      return;
    }
    if (step == 1 &&
        (_rentMinor == null ||
            _agencyMinor == null ||
            _legalMinor == null ||
            _cautionMinor == null)) {
      setState(() => _error = 'Enter each amount as a whole number of Naira.');
      return;
    }
    setState(() => _error = null);
    widget.onStep?.call(step + 1);
  }

  Widget _stepper(int step) {
    final t = context.tubali;
    const names = ['Place', 'Amounts', 'Review'];
    // Fix 9 C: the step tabs sat tight under the heading; give them room above and below.
    return Padding(
      padding: const EdgeInsets.only(top: 6, bottom: 14),
      child: Row(
        key: const Key('postFlat.stepper'),
        children: [
          for (final (i, name) in names.indexed) ...[
            if (i > 0) const SizedBox(width: 8),
            Expanded(
              child: Container(
                padding: const EdgeInsets.symmetric(
                  vertical: 8,
                  horizontal: 10,
                ),
                decoration: BoxDecoration(
                  color: i == step ? t.brand : t.paper,
                  border: Border.all(color: t.hair),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  '${i + 1} $name',
                  key: Key('postFlat.step.$i'),
                  style: TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w700,
                    color: i == step ? Colors.white : t.muted,
                  ),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  /// Step 3: every value as it will be posted. Nothing here is editable; Back goes to the step that owns it.
  List<Widget> _review(int? allIn) {
    String v(TextEditingController c) =>
        c.text.trim().isEmpty ? '-' : c.text.trim();
    String naira(int? m) => m == null ? '-' : Naira.fromMinor(m);
    final rows = <(String, String)>[
      ('Title', v(_title)),
      ('State', stateNameOf(ref, _state) ?? _state),
      (
        'Address',
        [
          _street.text.trim(),
          _unit.text.trim(),
          _city.text.trim(),
        ].where((s) => s.isNotEmpty).join(', '),
      ),
      ('Bedrooms', v(_bedrooms)),
      ('Photos', '${_photos.length}'),
      ('Annual rent', naira(_rentMinor)),
      ('Agency fee', naira(_agencyMinor)),
      ('Legal fee', naira(_legalMinor)),
      ('Caution deposit', naira(_cautionMinor)),
      ('All-in, Year 1', naira(allIn)),
    ];
    return [
      for (final (label, value) in rows)
        Row(
          key: Key('postFlat.review.$label'),
          children: [
            Expanded(child: Text(label)),
            Text(
              value,
              style: const TextStyle(
                fontFamily: 'IBM Plex Mono',
                fontFamilyFallback: ['Noto Sans Naira', 'monospace'],
                fontWeight: FontWeight.w700,
              ),
            ),
          ],
        ),
    ];
  }

  /// P3: the card with the all-in total, the photo count and what happens next.
  Widget _posted(Listing listing) {
    final count = _photoDone ? _attachedCount : listing.photoCount;
    final pending = listing.verificationStatus == 'pending_verification';
    return TubaliFormScaffold(
      icon: Icons.check,
      kicker: 'Post a Flat',
      subtitle: listing.locationLine,
      pill: 'Posted',
      body: [
        PayCard(
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Flexible(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'All-in, Year 1',
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          height: 1.4,
                          color: context.tubali.muted,
                        ),
                      ),
                      Text(
                        listing.totalYearOneDisplay,
                        style: TextStyle(
                          fontFamily: 'IBM Plex Mono',
                          fontFamilyFallback: ['Noto Sans Naira', 'monospace'],
                          fontSize: 27,
                          fontWeight: FontWeight.w600,
                          letterSpacing: -0.54,
                          height: 1,
                          color: context.tubali.ink,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                BrowseChip(
                  listing.tierLabel,
                  tone: pending ? BrowseChipTone.brass : BrowseChipTone.ok,
                ),
              ],
            ),
            MockKv(
              left: Text(listing.title, style: context.mockKvStyle),
              right: Text(
                count == 0
                    ? 'No photos'
                    : '$count photo${count == 1 ? '' : 's'}',
                style: context.mockKvStyle.copyWith(
                  fontFamily: 'IBM Plex Mono',
                  color: context.tubali.muted,
                ),
              ),
            ),
            if (_uploading)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 8),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Uploading photo ${_uploadIndex + 1} of ${_photos.length}',
                      key: const Key('postFlat.uploading'),
                      style: TextStyle(
                        fontSize: 12,
                        color: context.tubali.muted,
                      ),
                    ),
                    const SizedBox(height: 4),
                    LinearProgressIndicator(value: _uploadFraction),
                  ],
                ),
              ),
            if (_photoError != null)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 8),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Your flat is posted, but the photos did not upload. $_photoError',
                      key: const Key('postFlat.photoError'),
                      style: TextStyle(
                        fontSize: 12.5,
                        height: 1.4,
                        color: context.tubali.stopInk,
                      ),
                    ),
                    TextButton(
                      key: const Key('postFlat.retryPhotos'),
                      onPressed: _uploading
                          ? null
                          : () => _uploadPhotos(listing.id),
                      child: const Text('Try the photos again'),
                    ),
                  ],
                ),
              ),
            KeyedSubtree(
              key: const Key('postFlat.published'),
              child: PayRuleStrip(
                title:
                    'Posted · ${listing.verificationStatus.replaceAll('_', ' ')}',
                detail: pending
                    ? 'It is live on Explore now. Add a Property Proof to get the Verified Flat badge and top-of-feed priority.'
                    : 'It is live on Explore now.',
              ),
            ),
          ],
        ),
      ],
      dock: BrowseDock(
        primaryKey: const Key('postFlat.toExplore'),
        label: 'Back to Explore',
        onPressed: () => context.go(AppRoutes.explore),
      ),
    );
  }
}

/// The mock's `.sect`: a 15 px serif heading with a small muted note, optional figure at the end.
class _Section extends StatelessWidget {
  const _Section({required this.title, required this.note, this.trailing});

  final String title;
  final String note;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.baseline,
      textBaseline: TextBaseline.alphabetic,
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Row(
          crossAxisAlignment: CrossAxisAlignment.baseline,
          textBaseline: TextBaseline.alphabetic,
          spacing: 6,
          children: [
            Text(
              title,
              style: TextStyle(
                fontFamily: 'Besley',
                fontFamilyFallback: ['Noto Sans Naira', 'Georgia'],
                fontSize: 15,
                fontWeight: FontWeight.w700,
                height: 1.4,
                color: context.tubali.ink,
              ),
            ),
            Text(
              note,
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                height: 1.4,
                color: context.tubali.muted,
              ),
            ),
          ],
        ),
        ?trailing,
      ],
    );
  }
}

/// The mock's `.grid2`: two fields side by side, 10 px apart.
class _Pair extends StatelessWidget {
  const _Pair(this.left, this.right);

  final Widget left;
  final Widget right;

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      spacing: 10,
      children: [
        Expanded(child: left),
        Expanded(child: right),
      ],
    );
  }
}
