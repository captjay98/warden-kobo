import 'dart:math' as math;

import 'package:flutter/services.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_glyphs.dart';
import 'package:maigida_mobile/core/widgets/tubali_rows.dart';
import 'package:maigida_mobile/features/lock/presentation/pay_parts.dart';
import 'package:material_ui/material_ui.dart';

// Pieces of the browse mocks (`docs/ui/mocks/mai-gida-browse.html`) that no shared widget draws yet:
// the filter bar buttons, the listing row, the boxed rule strip, the empty card, the switch and the
// photo tiles. They sit with the three browse screens (Explore, Flat detail, Post a flat).

const _mono = 'IBM Plex Mono';
const _naira = ['Noto Sans Naira', 'monospace'];
const _brassInk = Color(0xFF4A3206);
const _okLine = Color(0xFF8CC7A6);

enum BrowseChipTone { ok, brass, plain }

/// The mock's `.chip` (12/700, 3/9 padding, pill): green, brass, or the quiet plaster `--plain`.
class BrowseChip extends StatelessWidget {
  const BrowseChip(this.label, {super.key, this.tone = BrowseChipTone.ok});

  final String label;
  final BrowseChipTone tone;

  @override
  Widget build(BuildContext context) {
    final (fill, ink) = switch (tone) {
      BrowseChipTone.ok => (TubaliTokens.okSoft, TubaliTokens.ok),
      BrowseChipTone.brass => (TubaliTokens.brassSoft, _brassInk),
      BrowseChipTone.plain => (TubaliTokens.ground, TubaliTokens.muted),
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
      decoration: BoxDecoration(
        color: fill,
        borderRadius: BorderRadius.circular(TubaliTokens.rPill),
        border: tone == BrowseChipTone.plain
            ? Border.all(color: TubaliTokens.hair)
            : null,
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          height: 1.4,
          color: ink,
        ),
      ),
    );
  }
}

/// The mock's `.fbtn`: a 40 px pill with a 1.5 px line, 13/700 text. Dark ink when [on]; the red-soft
/// `.fbtn--filters` (with the sliders glyph and an optional count) when [filters] is set.
class BrowseFilterButton extends StatelessWidget {
  const BrowseFilterButton({
    super.key,
    required this.label,
    required this.onTap,
    this.on = false,
    this.filters = false,
    this.count = 0,
  });

  final String label;
  final VoidCallback onTap;
  final bool on;
  final bool filters;
  final int count;

  @override
  Widget build(BuildContext context) {
    final fill = filters
        ? TubaliTokens.brandSoft
        : (on ? TubaliTokens.ink : TubaliTokens.paper);
    final ink = filters
        ? TubaliTokens.brand
        : (on ? Colors.white : TubaliTokens.ink);
    final line = filters
        ? TubaliTokens.brand
        : (on ? TubaliTokens.ink : TubaliTokens.hair);
    return Semantics(
      button: true,
      selected: on,
      child: Material(
        color: fill,
        shape: StadiumBorder(side: BorderSide(color: line, width: 1.5)),
        child: InkWell(
          customBorder: const StadiumBorder(),
          onTap: onTap,
          child: Container(
            constraints: const BoxConstraints(minHeight: 40),
            padding: const EdgeInsets.symmetric(horizontal: 12),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              spacing: 6,
              children: [
                if (filters)
                  TubaliGlyph(
                    paths: const ['M4 6h16M7 12h10M10 18h4'],
                    color: ink,
                    size: 15,
                  ),
                Text(
                  label,
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    height: 1.4,
                    color: ink,
                  ),
                ),
                if (count > 0)
                  Container(
                    key: const Key('explore.filterCount'),
                    constraints: const BoxConstraints(minWidth: 18),
                    height: 18,
                    padding: const EdgeInsets.symmetric(horizontal: 5),
                    alignment: Alignment.center,
                    decoration: const BoxDecoration(
                      color: TubaliTokens.brand,
                      borderRadius: BorderRadius.all(
                        Radius.circular(TubaliTokens.rPill),
                      ),
                    ),
                    child: Text(
                      '$count',
                      style: const TextStyle(
                        fontSize: 11,
                        height: 1.2,
                        fontWeight: FontWeight.w700,
                        color: Colors.white,
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// The mock's `.listing`: a paper row with a house tile, title, place and a tier chip, then a hairline
/// and the honest all-in Year-1 total with the rent beside it. [external] greys the tile.
class BrowseListingRow extends StatelessWidget {
  const BrowseListingRow({
    super.key,
    required this.title,
    required this.location,
    required this.chip,
    required this.allIn,
    required this.rent,
    required this.onTap,
    this.external = false,
  });

  final String title;
  final String location;
  final Widget chip;
  final String allIn;
  final String rent;
  final VoidCallback onTap;
  final bool external;

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(16),
        boxShadow: const [
          BoxShadow(
            color: Color(0x0D24160E),
            blurRadius: 14,
            offset: Offset(0, 4),
          ),
        ],
      ),
      child: Material(
        color: TubaliTokens.paper,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: const BorderSide(color: TubaliTokens.hair),
        ),
        child: InkWell(
          borderRadius: BorderRadius.circular(16),
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 8,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  spacing: 11,
                  children: [
                    external
                        ? const _ExternalHouseTile()
                        : const TubaliHouseIcon(),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            title,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 14.5,
                              fontWeight: FontWeight.w700,
                              height: 1.25,
                              color: TubaliTokens.ink,
                            ),
                          ),
                          Text(
                            location,
                            style: const TextStyle(
                              fontSize: 12.5,
                              height: 1.4,
                              color: TubaliTokens.muted,
                            ),
                          ),
                        ],
                      ),
                    ),
                    chip,
                  ],
                ),
                Container(
                  padding: const EdgeInsets.only(top: 8),
                  decoration: const BoxDecoration(
                    border: Border(top: BorderSide(color: TubaliTokens.hair)),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'All-in, Year 1',
                            style: TextStyle(
                              fontSize: 11.5,
                              fontWeight: FontWeight.w600,
                              height: 1.4,
                              color: TubaliTokens.muted,
                            ),
                          ),
                          Text(
                            allIn,
                            style: const TextStyle(
                              fontFamily: _mono,
                              fontFamilyFallback: _naira,
                              fontSize: 19,
                              fontWeight: FontWeight.w600,
                              letterSpacing: -0.19,
                              height: 1.4,
                              color: TubaliTokens.ink,
                            ),
                          ),
                        ],
                      ),
                      Text(
                        'Rent $rent',
                        style: const TextStyle(
                          fontFamily: _mono,
                          fontFamilyFallback: _naira,
                          fontSize: 12,
                          height: 1.4,
                          color: TubaliTokens.muted,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// `.listing--external .house-ico`: the same 36 px tile in plaster with a hairline and a muted glyph.
class _ExternalHouseTile extends StatelessWidget {
  const _ExternalHouseTile();

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 36,
      height: 36,
      decoration: BoxDecoration(
        color: TubaliTokens.ground,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: TubaliTokens.hair),
      ),
      child: const Center(
        child: TubaliGlyph(
          paths: TubaliGlyphs.house,
          color: TubaliTokens.muted,
        ),
      ),
    );
  }
}

/// The mock's `.rule-strip--solo`: a boxed strip (hairline, 14 px radius, 12/14 padding) with a tone
/// dot, a bold line and a quiet one. [tone] ok on [filled] is the green "Locked" box.
class BrowseRuleBox extends StatelessWidget {
  const BrowseRuleBox({
    super.key,
    required this.title,
    required this.detail,
    this.tone = TubaliRuleTone.ok,
    this.filled = false,
  });

  final String title;
  final String detail;
  final TubaliRuleTone tone;

  /// `border-color:var(--ok-line);background:var(--ok-soft)` (screen D2, Locked).
  final bool filled;

  @override
  Widget build(BuildContext context) {
    final dot = switch (tone) {
      TubaliRuleTone.ok => TubaliTokens.ok,
      TubaliRuleTone.stop => TubaliTokens.stop,
      TubaliRuleTone.brass => const Color(0xFFB47B09),
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: filled ? TubaliTokens.okSoft : TubaliTokens.paper,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: filled ? _okLine : TubaliTokens.hair),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        spacing: 10,
        children: [
          Container(
            margin: const EdgeInsets.only(top: 5),
            width: 9,
            height: 9,
            decoration: BoxDecoration(color: dot, shape: BoxShape.circle),
          ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    height: 1.25,
                    color: TubaliTokens.ink,
                  ),
                ),
                Text(
                  detail,
                  style: const TextStyle(
                    fontSize: 12.5,
                    height: 1.4,
                    color: TubaliTokens.muted,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// The mock's `.empty`: a dashed Tubali-line card, a red-soft art tile, a serif title, one muted line.
class BrowseEmpty extends StatelessWidget {
  const BrowseEmpty({
    super.key,
    required this.title,
    required this.detail,
    this.action,
  });

  final String title;
  final String detail;
  final Widget? action;

  @override
  Widget build(BuildContext context) {
    return CustomPaint(
      painter: const _DashedBorderPainter(),
      child: Container(
        padding: const EdgeInsets.fromLTRB(20, 26, 20, 20),
        decoration: BoxDecoration(
          color: TubaliTokens.paper,
          borderRadius: BorderRadius.circular(18),
        ),
        child: Column(
          spacing: 8,
          children: [
            Container(
              width: 84,
              height: 84,
              decoration: BoxDecoration(
                color: TubaliTokens.brandSoft,
                borderRadius: BorderRadius.circular(24),
              ),
              child: const Center(
                child: TubaliGlyph(
                  paths: TubaliGlyphs.houseDoor,
                  color: TubaliTokens.brand,
                  size: 42,
                ),
              ),
            ),
            Text(
              title,
              textAlign: TextAlign.center,
              style: const TextStyle(
                fontFamily: 'Besley',
                fontFamilyFallback: _naira,
                fontSize: 18,
                fontWeight: FontWeight.w700,
                height: 1.4,
                color: TubaliTokens.ink,
              ),
            ),
            ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 270),
              child: Text(
                detail,
                textAlign: TextAlign.center,
                style: const TextStyle(
                  fontSize: 13,
                  height: 1.4,
                  color: TubaliTokens.muted,
                ),
              ),
            ),
            if (action != null)
              Padding(
                padding: const EdgeInsets.only(top: 6),
                child: SizedBox(width: double.infinity, child: action),
              ),
          ],
        ),
      ),
    );
  }
}

/// A 1.5 px dashed rounded border in `--tubali-line` (Flutter has no dashed border).
class _DashedBorderPainter extends CustomPainter {
  const _DashedBorderPainter();

  @override
  void paint(Canvas canvas, Size size) {
    final path = Path()
      ..addRRect(
        RRect.fromRectAndRadius(
          Offset.zero & size,
          const Radius.circular(18),
        ).deflate(0.75),
      );
    final paint = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.5
      ..color = const Color(0xFFE0B29E);
    for (final metric in path.computeMetrics()) {
      for (var d = 0.0; d < metric.length; d += 8) {
        canvas.drawPath(
          metric.extractPath(d, math.min(d + 4.5, metric.length)),
          paint,
        );
      }
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

/// The mock's `.toggle-switch`: 46x26 pill, green when on, a 20 px white knob.
class BrowseSwitch extends StatelessWidget {
  const BrowseSwitch({super.key, required this.on, required this.onChanged});

  final bool on;
  final ValueChanged<bool> onChanged;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      toggled: on,
      button: true,
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: () {
          HapticFeedback.selectionClick();
          onChanged(!on);
        },
        child: SizedBox(
          width: 46,
          height: 44,
          child: Center(
            child: AnimatedContainer(
              duration: const Duration(milliseconds: 200),
              width: 46,
              height: 26,
              padding: const EdgeInsets.all(3),
              alignment: on ? Alignment.centerRight : Alignment.centerLeft,
              decoration: BoxDecoration(
                color: on ? TubaliTokens.ok : TubaliTokens.hair,
                borderRadius: BorderRadius.circular(99),
              ),
              child: Container(
                width: 20,
                height: 20,
                decoration: const BoxDecoration(
                  color: Colors.white,
                  shape: BoxShape.circle,
                  boxShadow: [
                    BoxShadow(color: Color(0x33000000), blurRadius: 3),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

/// The mock's `.dagi-stamp` on the picture: a tilted green "LOCKED" tag with an outline diamond.
class BrowseLockedStamp extends StatelessWidget {
  const BrowseLockedStamp({super.key});

  @override
  Widget build(BuildContext context) {
    return Transform.rotate(
      angle: -4 * math.pi / 180,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
        decoration: BoxDecoration(
          color: const Color(0xF015623A),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: _okLine, width: 2),
        ),
        child: const Row(
          mainAxisSize: MainAxisSize.min,
          spacing: 4,
          children: [
            TubaliGlyph(
              paths: ['M12 2 20 12 12 22 4 12Z'],
              color: Colors.white,
              size: 13,
            ),
            Text(
              'LOCKED',
              style: TextStyle(
                fontFamily: _mono,
                fontSize: 11,
                fontWeight: FontWeight.w700,
                height: 1.4,
                color: Colors.white,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// The mock's `.p-dock` for the pushed browse screens: a paper bar with the red `.cta` (green once
/// [done], quieter while [muted]), an optional `.btn-soft` and a centred 12 px helper line BELOW them
/// (`TubaliThumbDock` puts its helper above the button, which these mocks do not).
class BrowseDock extends StatelessWidget {
  const BrowseDock({
    super.key,
    required this.label,
    required this.onPressed,
    this.primaryKey,
    this.done = false,
    this.muted = false,
    this.secondaryLabel,
    this.onSecondary,
    this.secondaryKey,
    this.helper,
    this.glass = false,
  });

  /// The glass mock's `.gdock`: a frosted bar for a screen whose body scrolls under it.
  final bool glass;
  final String label;
  final VoidCallback? onPressed;
  final Key? primaryKey;

  /// `.cta.is-done`: the green "Locked" button (shown disabled).
  final bool done;

  /// `opacity:.55;box-shadow:none` on the Post button until the form is complete (still tappable).
  final bool muted;
  final String? secondaryLabel;
  final VoidCallback? onSecondary;
  final Key? secondaryKey;
  final String? helper;

  @override
  Widget build(BuildContext context) {
    Widget primary = FilledButton(
      key: primaryKey,
      style: done ? payDoneButtonStyle : null,
      onPressed: onPressed == null
          ? null
          : () {
              HapticFeedback.mediumImpact();
              onPressed!();
            },
      child: done ? PayDoneLabel(label) : Text(label),
    );
    if (muted) {
      primary = Opacity(opacity: 0.55, child: primary);
    }
    return tubaliDockSurface(
      glass: glass,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 8,
        children: [
          primary,
          if (secondaryLabel != null && onSecondary != null)
            OutlinedButton(
              key: secondaryKey,
              onPressed: () {
                HapticFeedback.selectionClick();
                onSecondary!();
              },
              child: Text(secondaryLabel!),
            ),
          if (helper != null)
            Text(
              helper!,
              textAlign: TextAlign.center,
              style: const TextStyle(
                fontSize: 12,
                height: 1.4,
                color: TubaliTokens.muted,
              ),
            ),
        ],
      ),
    );
  }
}
