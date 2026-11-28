import 'package:maigida_mobile/core/widgets/ring_ink_well.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';

const _mono = 'IBM Plex Mono';

/// The mock's `.row-item`: a paper row with a hairline, 14 px radius, 11/13 padding and 11 px gaps.
/// [leading] is usually a [TubaliHouseIcon]; [trailing] a chip or a switch.
class TubaliRowItem extends StatelessWidget {
  const TubaliRowItem({
    super.key,
    required this.title,
    this.titleUnit,
    this.subtitle,
    this.monoSubtitle = false,
    this.fitSubtitle = false,
    this.leading,
    this.trailing,
    this.onTap,
  });

  final String title;

  /// A unit after the title ("Flat B"). It joins the title with " · " when that fits on one line; otherwise it drops to
  /// its own second line so a long place never cuts it off (the row then grows by one line).
  final String? titleUnit;
  final String? subtitle;

  /// The mock's `.mono` sub-line (amounts, account and meter numbers).
  final bool monoSubtitle;

  /// Shrinks a long sub-line to fit one row instead of cutting it off.
  final bool fitSubtitle;
  final Widget? leading;
  final Widget? trailing;
  final VoidCallback? onTap;

  Widget _sub(BuildContext context) {
    final text = Text(
      subtitle!,
      maxLines: fitSubtitle ? 1 : null,
      softWrap: fitSubtitle ? false : null,
      style: TextStyle(
        fontSize: 12,
        color: context.tubali.muted,
        height: 1.4,
        fontFamily: monoSubtitle ? _mono : null,
        fontFamilyFallback: const ['Noto Sans Naira'],
      ),
    );

    return fitSubtitle
        ? SizedBox(
            height:
                16.8, // 12 px x 1.4: scaling the text down must not shorten the row
            child: FittedBox(
              fit: BoxFit.scaleDown,
              alignment: Alignment.centerLeft,
              child: text,
            ),
          )
        : text;
  }

  Widget _titleBlock(BuildContext context) {
    final titleStyle = TextStyle(
      fontSize: 14,
      fontWeight: FontWeight.w700,
      color: context.tubali.ink,
      height: 1.4,
    );
    final unit = titleUnit ?? '';
    Text line(String text) => Text(
      text,
      maxLines: fitSubtitle ? 1 : null,
      overflow: fitSubtitle ? TextOverflow.ellipsis : null,
      // Hug the text: a Wrap child that fills the line would push the unit down even when both fit.
      textWidthBasis: TextWidthBasis.longestLine,
      style: titleStyle,
    );
    if (unit.isEmpty) {
      return line(title);
    }

    // A Wrap, not a LayoutBuilder: the form scaffold asks for intrinsic sizes, which a LayoutBuilder refuses. The unit
    // keeps its separator ("· Flat B") and drops to its own line only when the place plus unit would not fit.
    return Wrap(spacing: 4, children: [line(title), line('· $unit')]);
  }

  @override
  Widget build(BuildContext context) {
    return Material(
      color: context.tubali.paper,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(color: context.tubali.hair),
      ),
      child: RingInkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: onTap,
        child: Padding(
          // 13/11 plus the 1 px border: Flutter draws the border inside the box, CSS adds it outside.
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
          child: Row(
            children: [
              if (leading != null) ...[leading!, const SizedBox(width: 11)],
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    _titleBlock(context),
                    // The mock's `.person-meta` grid gap.
                    if (subtitle != null) const SizedBox(height: 1),
                    if (subtitle != null) _sub(context),
                  ],
                ),
              ),
              if (trailing != null) ...[const SizedBox(width: 11), trailing!],
            ],
          ),
        ),
      ),
    );
  }
}

/// The mock's `.house-ico`: a 36 px rounded tile holding a house glyph, tinted red-soft or [stop].
class TubaliHouseIcon extends StatelessWidget {
  const TubaliHouseIcon({super.key, this.stop = false});

  final bool stop;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 36,
      height: 36,
      decoration: BoxDecoration(
        color: stop ? context.tubali.stopSoft : context.tubali.brandSoft,
        borderRadius: BorderRadius.circular(10),
      ),
      child: Center(
        child: CustomPaint(
          size: const Size.square(18),
          painter: _ArchPainter(
            stop ? context.tubali.stopInk : context.tubali.brandInk,
          ),
        ),
      ),
    );
  }
}

/// The mock's row glyph: `<path d="M4 21V9l8-6 8 6v12"/>` in a 24 viewBox, 2 px stroke, drawn at 18 px.
class _ArchPainter extends CustomPainter {
  const _ArchPainter(this.color);

  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final k = size.width / 24;
    final path = Path()
      ..moveTo(4 * k, 21 * k)
      ..lineTo(4 * k, 9 * k)
      ..lineTo(12 * k, 3 * k)
      ..lineTo(20 * k, 9 * k)
      ..lineTo(20 * k, 21 * k);
    canvas.drawPath(
      path,
      Paint()
        ..color = color
        ..style = PaintingStyle.stroke
        ..strokeWidth = 2 * k,
    );
  }

  @override
  bool shouldRepaint(_ArchPainter old) => old.color != color;
}
