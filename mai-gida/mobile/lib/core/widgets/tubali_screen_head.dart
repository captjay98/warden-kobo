import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/core/layout/pane_scope.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_glyphs.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';

/// The mock's `.zankwaye` + `.app-head`: red roof peaks on plaster, then a solid Tubali red band with a
/// white icon tile, a serif title, a pale sub-line and one dark status pill. No strip under the band.
class TubaliScreenHead extends StatelessWidget {
  const TubaliScreenHead({
    super.key,
    required this.icon,
    required this.title,
    required this.subtitle,
    this.pill,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final String? pill;

  @override
  Widget build(BuildContext context) {
    if (PaneScope.of(context)) {
      // The pane has its own heading: keep the place line and the role, small and quiet.
      final role = pill ?? '';
      return subtitle.isEmpty && role.isEmpty
          ? const SizedBox.shrink()
          : Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
              child: Row(
                spacing: 8,
                children: [
                  Expanded(
                    child: Text(
                      subtitle,
                      key: const Key('pane-place'),
                      style: TextStyle(
                        fontSize: 13,
                        color: context.tubali.muted,
                      ),
                    ),
                  ),
                  if (role.isNotEmpty)
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 3,
                      ),
                      decoration: BoxDecoration(
                        color: context.tubali.brandSoft,
                        borderRadius: BorderRadius.circular(TubaliTokens.rPill),
                      ),
                      child: Text(
                        role,
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: context.tubali.brandInk,
                        ),
                      ),
                    ),
                ],
              ),
            );
    }
    final glyph = TubaliGlyphs.forHead(icon, title);
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        SizedBox(
          height: 12,
          width: double.infinity,
          child: CustomPaint(painter: ZankwayeCrownPainter(context.tubali)),
        ),
        Container(
          color: context.tubali.band,
          padding: const EdgeInsets.fromLTRB(18, 10, 18, 13),
          child: Row(
            children: [
              Container(
                width: 32,
                height: 32,
                decoration: BoxDecoration(
                  color: context.tubali.paper,
                  borderRadius: BorderRadius.circular(9),
                ),
                child: Center(
                  child: glyph == null
                      ? Icon(icon, size: 18, color: context.tubali.brandInk)
                      : TubaliGlyph(
                          paths: glyph,
                          color: context.tubali.brandInk,
                        ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // Same line box, ink 2 px lower: the mock's title ink starts at y 26, ours at 24.
                    Transform.translate(
                      offset: const Offset(0, 2),
                      child: Text(
                        title,
                        style: context.type.heading.copyWith(
                          fontSize: 18,
                          height: 1.1,
                          letterSpacing: -0.15,
                          color: context.tubali.onBand,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    Text(
                      subtitle,
                      style: TextStyle(
                        fontSize: 12,
                        color: context.tubali.onBandSoft,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
              if (pill != null && pill!.isNotEmpty)
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: const Color(0x4724160E),
                    borderRadius: BorderRadius.circular(TubaliTokens.rPill),
                  ),
                  child: Text(
                    pill!,
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: context.tubali.onBand,
                    ),
                  ),
                ),
            ],
          ),
        ),
      ],
    );
  }
}
