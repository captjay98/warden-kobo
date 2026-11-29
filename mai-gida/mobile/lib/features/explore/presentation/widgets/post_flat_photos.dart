import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_glyphs.dart';
import 'package:maigida_mobile/features/explore/data/listing_photo_picker.dart';
import 'package:material_ui/material_ui.dart';

/// The mock's Post a flat photo row (`.photo-row`): thumbnails with a Cover tag on the first and a
/// remove cross on each, then an Add tile. With no photos it is the wide "Add photos" button.
class PostFlatPhotoRow extends StatelessWidget {
  const PostFlatPhotoRow({
    super.key,
    required this.photos,
    required this.max,
    required this.onAdd,
    required this.onRemove,
    this.onMoveEarlier,
  });

  final List<PickedPhoto> photos;
  final int max;
  final VoidCallback onAdd;
  final ValueChanged<int> onRemove;

  /// Moves the photo at the index one place earlier (the first is the cover); null hides the arrow.
  final ValueChanged<int>? onMoveEarlier;

  @override
  Widget build(BuildContext context) {
    if (photos.isEmpty) {
      return Row(
        children: [
          Expanded(
            child: _AddTile(
              key: const Key('postFlat.addPhotos'),
              wide: true,
              onTap: onAdd,
            ),
          ),
        ],
      );
    }
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        spacing: 8,
        children: [
          for (var i = 0; i < photos.length; i++)
            _PhotoTile(
              photo: photos[i],
              cover: i == 0,
              removeKey: Key('postFlat.photo.remove.$i'),
              onRemove: () => onRemove(i),
              onMoveEarlier: i > 0 && onMoveEarlier != null
                  ? () => onMoveEarlier!(i)
                  : null,
              moveKey: Key('postFlat.photo.earlier.$i'),
            ),
          if (photos.length < max)
            _AddTile(key: const Key('postFlat.addMore'), onTap: onAdd),
        ],
      ),
    );
  }
}

class _PhotoTile extends StatelessWidget {
  const _PhotoTile({
    required this.photo,
    required this.cover,
    required this.removeKey,
    required this.onRemove,
    this.onMoveEarlier,
    this.moveKey,
  });

  final PickedPhoto photo;
  final bool cover;
  final Key removeKey;
  final VoidCallback onRemove;
  final VoidCallback? onMoveEarlier;
  final Key? moveKey;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 64,
      height: 64,
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: context.tubali.hair),
        color: context.tubali.paperWarm,
      ),
      child: Stack(
        fit: StackFit.expand,
        children: [
          Image.memory(
            photo.bytes,
            fit: BoxFit.cover,
            errorBuilder: (_, _, _) => const SizedBox.shrink(),
          ),
          if (cover)
            Positioned(
              left: 4,
              bottom: 4,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                decoration: BoxDecoration(
                  color: const Color(0xDB24160E),
                  borderRadius: BorderRadius.circular(99),
                ),
                child: const Text(
                  'Cover',
                  style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                    height: 1.3,
                    color: Colors.white,
                  ),
                ),
              ),
            ),
          if (onMoveEarlier != null)
            Positioned(
              right: 4,
              bottom: 4,
              child: Semantics(
                button: true,
                label: 'Move photo earlier',
                child: GestureDetector(
                  key: moveKey,
                  onTap: onMoveEarlier,
                  behavior: HitTestBehavior.opaque,
                  child: Container(
                    width: 20,
                    height: 20,
                    decoration: const BoxDecoration(
                      color: Color(0xC724160E),
                      shape: BoxShape.circle,
                    ),
                    child: const Center(
                      child: TubaliGlyph(
                        paths: ['M15 6l-6 6 6 6'],
                        color: Colors.white,
                        size: 10,
                      ),
                    ),
                  ),
                ),
              ),
            ),
          Positioned(
            top: 4,
            right: 4,
            child: Semantics(
              button: true,
              label: 'Remove photo',
              child: GestureDetector(
                key: removeKey,
                onTap: onRemove,
                behavior: HitTestBehavior.opaque,
                child: Container(
                  width: 20,
                  height: 20,
                  decoration: const BoxDecoration(
                    color: Color(0xC724160E),
                    shape: BoxShape.circle,
                  ),
                  child: const Center(
                    child: TubaliGlyph(
                      paths: ['M6 6l12 12M18 6 6 18'],
                      color: Colors.white,
                      size: 10,
                    ),
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// `.photo-add` (64 px square, "+ Add") and `.photo-add--wide` (the empty row's "Add photos" button).
class _AddTile extends StatelessWidget {
  const _AddTile({super.key, required this.onTap, this.wide = false});

  final VoidCallback onTap;
  final bool wide;

  @override
  Widget build(BuildContext context) {
    final glyph = TubaliGlyph(
      paths: wide
          ? const [
              'M6 5h12a3 3 0 0 1 3 3v9a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V8a3 3 0 0 1 3-3z',
              'M8.6 12.5a3.4 3.4 0 1 0 6.8 0a3.4 3.4 0 1 0-6.8 0',
              'M8 5l1.5-2h5L16 5',
            ]
          : TubaliGlyphs.plus,
      color: context.tubali.brandInk,
      size: wide ? 22 : 20,
    );
    final label = Text(
      wide ? 'Add photos' : 'Add',
      style: TextStyle(
        fontSize: wide ? 13 : 11,
        fontWeight: FontWeight.w700,
        height: 1.4,
        color: context.tubali.brand,
      ),
    );
    return Semantics(
      button: true,
      label: wide ? 'Add photos' : 'Add a photo',
      excludeSemantics: true,
      child: GestureDetector(
        onTap: onTap,
        behavior: HitTestBehavior.opaque,
        child: CustomPaint(
          painter: _DashedTilePainter(context.tubali.brandLine),
          child: Container(
            width: wide ? null : 64,
            height: 64,
            decoration: BoxDecoration(
              color: context.tubali.brandSoft,
              borderRadius: BorderRadius.circular(14),
            ),
            child: Center(
              child: wide
                  ? Row(
                      mainAxisSize: MainAxisSize.min,
                      spacing: 8,
                      children: [glyph, label],
                    )
                  : Column(
                      mainAxisSize: MainAxisSize.min,
                      spacing: 2,
                      children: [glyph, label],
                    ),
            ),
          ),
        ),
      ),
    );
  }
}

class _DashedTilePainter extends CustomPainter {
  const _DashedTilePainter(this.color);

  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final path = Path()
      ..addRRect(
        RRect.fromRectAndRadius(
          Offset.zero & size,
          const Radius.circular(14),
        ).deflate(0.75),
      );
    final paint = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.5
      ..color = color;
    for (final metric in path.computeMetrics()) {
      for (var d = 0.0; d < metric.length; d += 7) {
        canvas.drawPath(
          metric.extractPath(d, (d + 4).clamp(0, metric.length)),
          paint,
        );
      }
    }
  }

  @override
  bool shouldRepaint(covariant _DashedTilePainter old) => old.color != color;
}
