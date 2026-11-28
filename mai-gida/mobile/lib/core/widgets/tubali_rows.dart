import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';

const _mono = 'IBM Plex Mono';

/// The mock's `.row-item`: a paper row with a hairline, 14 px radius, 11/13 padding and 11 px gaps.
/// [leading] is usually a [TubaliHouseIcon]; [trailing] a chip or a switch.
class TubaliRowItem extends StatelessWidget {
  const TubaliRowItem({
    super.key,
    required this.title,
    this.subtitle,
    this.monoSubtitle = false,
    this.fitSubtitle = false,
    this.leading,
    this.trailing,
    this.onTap,
  });

  final String title;
  final String? subtitle;

  /// The mock's `.mono` sub-line (amounts, account and meter numbers).
  final bool monoSubtitle;

  /// Shrinks a long sub-line to fit one row instead of cutting it off.
  final bool fitSubtitle;
  final Widget? leading;
  final Widget? trailing;
  final VoidCallback? onTap;

  Widget _sub() {
    final text = Text(
      subtitle!,
      maxLines: fitSubtitle ? 1 : null,
      softWrap: fitSubtitle ? false : null,
      style: TextStyle(
        fontSize: 12,
        color: TubaliTokens.muted,
        height: 1.4,
        fontFamily: monoSubtitle ? _mono : null,
        fontFamilyFallback: const ['Noto Sans Naira'],
      ),
    );

    return fitSubtitle
        ? SizedBox(
            height: 16.8, // 12 px x 1.4: scaling the text down must not shorten the row
            child: FittedBox(
              fit: BoxFit.scaleDown,
              alignment: Alignment.centerLeft,
              child: text,
            ),
          )
        : text;
  }

  @override
  Widget build(BuildContext context) {
    return Material(
      color: TubaliTokens.paper,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: const BorderSide(color: TubaliTokens.hair),
      ),
      child: InkWell(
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
                    Text(
                      title,
                      maxLines: fitSubtitle ? 1 : null,
                      overflow: fitSubtitle ? TextOverflow.ellipsis : null,
                      style: const TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w700,
                        color: TubaliTokens.ink,
                        height: 1.4,
                      ),
                    ),
                    // The mock's `.person-meta` grid gap.
                    if (subtitle != null) const SizedBox(height: 1),
                    if (subtitle != null) _sub(),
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
        color: stop ? TubaliTokens.stopSoft : TubaliTokens.brandSoft,
        borderRadius: BorderRadius.circular(10),
      ),
      child: Center(
        child: CustomPaint(
          size: const Size.square(18),
          painter: _ArchPainter(stop ? TubaliTokens.stop : TubaliTokens.brand),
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
