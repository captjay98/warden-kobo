import 'package:maigida_mobile/core/widgets/ring_ink_well.dart';
import 'package:flutter/services.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_glass.dart';
import 'package:maigida_mobile/core/widgets/tubali_glyphs.dart';
import 'package:material_ui/material_ui.dart';

/// Direction B of `docs/ui/mocks/mai-gida-glass.html`: the bottom bar repeats the header's zanko
/// roof-horns on its top edge, one peak over each tab (the active tab's taller and filled
/// tubali), with a dashed babbar-riga stitch line and small cross-stitches beneath. The glass is
/// cut to the peak outline. Tabs are Lettings, Inbox, Bank, Settings, each 44 px wide at least and
/// 52 px tall, with a thin-outline glyph, and the Inbox tab carries the unread dot.
class TubaliBottomNav extends StatelessWidget {
  const TubaliBottomNav({
    super.key,
    required this.selectedIndex,
    required this.unread,
    required this.onTap,
    this.items,
    this.dockWidth,
  });

  final int selectedIndex;

  /// Other tabs than the phone's four (the wide screens' dock has five). Null keeps the phone bar exactly.
  final List<TubaliNavItem>? items;

  /// Set on wide screens, where the bar is a floating pill of this width and not the phone's full-width bar.
  final double? dockWidth;

  /// Show the dot on the Inbox tab.
  final bool unread;
  final ValueChanged<int> onTap;

  static const labels = ['Lettings', 'Inbox', 'Bank', 'Settings'];
  static const _phoneItems = [
    TubaliNavItem('Lettings', TubaliGlyphs.navLettings),
    TubaliNavItem('Inbox', TubaliGlyphs.navInbox),
    TubaliNavItem('Bank', TubaliGlyphs.navBank),
    TubaliNavItem('Settings', TubaliGlyphs.navSettings),
  ];

  /// `.nav--b`: 92 px of bar, of which the top 14 px are the peaks.
  static const double barHeight = 92;

  /// What a scrolling body pads its end by: the bar, the home-indicator inset and 8 px of air
  /// (the mock's `.phone--nav .p-main{padding-bottom:112px}` less the 12 px it already has).
  static double inset(BuildContext context) =>
      barHeight + MediaQuery.paddingOf(context).bottom + 8;

  @override
  Widget build(BuildContext context) {
    final safe = MediaQuery.paddingOf(context).bottom;
    final tabs = items ?? _phoneItems;
    return SizedBox(
      key: const Key('nav-bar'),
      width: dockWidth,
      height: barHeight + safe,
      child: Builder(
        builder: (context) {
          return ListenableBuilder(
            listenable: tubaliSolidSurfaces,
            builder: (context, _) {
              final flat = tubaliGlassSolid(context);
              return Stack(
                children: [
                  Positioned.fill(
                    child: TubaliGlass(
                      clipper: _PeakClipper(selectedIndex, tabs.length),
                      fill: context.tubali.glassFill,
                      solid: context.tubali.glassSolid,
                      child: const SizedBox.expand(),
                    ),
                  ),
                  Positioned.fill(
                    child: IgnorePointer(
                      child: CustomPaint(
                        painter: _NavArtPainter(
                          selectedIndex,
                          tabs.length,
                          flat,
                          context.tubali,
                        ),
                      ),
                    ),
                  ),
                  Padding(
                    padding: EdgeInsets.fromLTRB(8, 20, 8, 14 + safe),
                    child: Row(
                      children: [
                        for (var i = 0; i < tabs.length; i++)
                          Expanded(
                            child: Padding(
                              padding: const EdgeInsets.only(top: 6),
                              child: _NavTab(
                                key: Key('nav-tab-$i'),
                                label: tabs[i].label,
                                glyph: tabs[i].glyph,
                                selected: i == selectedIndex,
                                dot: tabs[i].label == 'Inbox' && unread,
                                count: tabs[i].count,
                                onTap: () {
                                  HapticFeedback.selectionClick();
                                  onTap(i);
                                },
                              ),
                            ),
                          ),
                      ],
                    ),
                  ),
                ],
              );
            },
          );
        },
      ),
    );
  }
}

/// One tab of [TubaliBottomNav].
class TubaliNavItem {
  const TubaliNavItem(this.label, this.glyph, {this.count});

  final String label;
  final List<String> glyph;
  final int? count;
}

class _NavTab extends StatelessWidget {
  const _NavTab({
    super.key,
    required this.label,
    required this.glyph,
    required this.selected,
    required this.dot,
    required this.onTap,
    this.count,
  });

  /// A small number on the tab (the wide dock's Lettings count).
  final int? count;
  final String label;
  final List<String> glyph;
  final bool selected;
  final bool dot;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    // #4a382b is the inactive label colour the mock's contrast table was computed with (7.8:1).
    final color = selected ? context.tubali.brandInk : context.tubali.navInk;
    return Semantics(
      button: true,
      focusable: true,
      selected: selected,
      label: label,
      excludeSemantics: true,
      child: RingInkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: onTap,
        child: ConstrainedBox(
          constraints: const BoxConstraints(minWidth: 44, minHeight: 52),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            spacing: 2,
            children: [
              Stack(
                clipBehavior: Clip.none,
                children: [
                  TubaliGlyph(
                    paths: glyph,
                    color: color,
                    size: 24,
                    strokeWidth: 1.6,
                    round: true,
                  ),
                  if (count != null && count! > 0)
                    Positioned(
                      key: const Key('nav-tab-count'),
                      top: -4,
                      right: -10,
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 4),
                        decoration: BoxDecoration(
                          color: context.tubali.brand,
                          borderRadius: BorderRadius.circular(99),
                        ),
                        child: Text(
                          '$count',
                          style: TextStyle(
                            fontFamily: 'IBM Plex Mono',
                            fontSize: 10,
                            color: context.tubali.onBrand,
                          ),
                        ),
                      ),
                    ),
                  if (dot)
                    Positioned(
                      key: const Key('inbox-tab-dot'),
                      top: -2,
                      right: -4,
                      child: Container(
                        width: 9,
                        height: 9,
                        decoration: BoxDecoration(
                          color: context.tubali.brandInk,
                          shape: BoxShape.circle,
                          border: Border.all(
                            color: context.tubali.paper,
                            width: 2,
                            strokeAlign: BorderSide.strokeAlignOutside,
                          ),
                        ),
                      ),
                    ),
                ],
              ),
              Container(
                padding: EdgeInsets.only(bottom: selected ? 1 : 0),
                decoration: BoxDecoration(
                  border: selected
                      ? Border(
                          bottom: BorderSide(
                            color: context.tubali.brandInk,
                            width: 2,
                          ),
                        )
                      : null,
                ),
                child: Text(
                  label,
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    height: 1.1,
                    color: color,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Peak geometry for [w] px of bar, from the mock's SVG (390 wide: base line y 14, peak over each
/// tab centre, active apex y 0 and half-width 12, others apex y 6 and half-width 10).
class _Peaks {
  _Peaks(this.w, this.active, this.n) : tab = (w - 16) / n;

  final int n;
  final double w;
  final int active;
  final double tab;

  double cx(int i) => 8 + tab * (i + 0.5);

  /// The top edge as a polyline, [lift] px lower (the stitch line sits 6 px under the edge).
  List<Offset> edge({double drop = 0, bool stitch = false}) {
    final pts = <Offset>[Offset(0, 14 + drop)];
    for (var i = 0; i < n; i++) {
      final on = i == active;
      final half = stitch ? (on ? 9.0 : 7.0) : (on ? 12.0 : 10.0);
      final apex = (on ? 0.0 : 6.0) + drop;
      pts
        ..add(Offset(cx(i) - half, 14 + drop))
        ..add(Offset(cx(i), apex))
        ..add(Offset(cx(i) + half, 14 + drop));
    }
    pts.add(Offset(w, 14 + drop));
    return pts;
  }
}

Path _poly(List<Offset> pts) {
  final p = Path()..moveTo(pts.first.dx, pts.first.dy);
  for (final o in pts.skip(1)) {
    p.lineTo(o.dx, o.dy);
  }
  return p;
}

class _PeakClipper extends CustomClipper<Path> {
  _PeakClipper(this.active, this.n);

  final int active;
  final int n;

  @override
  Path getClip(Size size) {
    final pts = _Peaks(size.width, active, n).edge();
    return _poly(pts)
      ..lineTo(size.width, size.height)
      ..lineTo(0, size.height)
      ..close();
  }

  @override
  bool shouldReclip(_PeakClipper old) => old.active != active || old.n != n;
}

/// The hairline along the peaks, the dashed stitch line, the cross-stitches and the filled active
/// peak.
class _NavArtPainter extends CustomPainter {
  _NavArtPainter(this.active, this.n, this.flat, this.c);

  final int n;
  final TubaliColors c;
  final int active;
  final bool flat;

  @override
  void paint(Canvas canvas, Size size) {
    final g = _Peaks(size.width, active, n);
    canvas.drawPath(
      _poly(g.edge()),
      Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = 1.2
        ..color = flat ? c.hair : c.navEdge,
    );

    final stitch = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.4
      ..strokeCap = StrokeCap.round
      ..color = c.navStitch;
    _dashed(canvas, _poly(g.edge(drop: 6, stitch: true)), stitch, 5, 3.5);

    final cross = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.3
      ..strokeCap = StrokeCap.round
      ..color = c.brandInk;
    for (var k = 1; k < n; k++) {
      final x = 8 + g.tab * k - 2.5;
      canvas
        ..drawLine(Offset(x, 17.5), Offset(x + 5, 22.5), cross)
        ..drawLine(Offset(x + 5, 17.5), Offset(x, 22.5), cross);
    }

    final cx = g.cx(active);
    final peak = Path()
      ..moveTo(cx - 12, 14)
      ..lineTo(cx, 0)
      ..lineTo(cx + 12, 14);
    canvas
      ..drawPath(peak, Paint()..color = c.brandInk)
      ..drawPath(
        peak,
        Paint()
          ..style = PaintingStyle.stroke
          ..strokeWidth = 1.5
          ..strokeJoin = StrokeJoin.round
          ..color = c.brandInk,
      );
  }

  static void _dashed(
    Canvas canvas,
    Path path,
    Paint paint,
    double dash,
    double gap,
  ) {
    for (final m in path.computeMetrics()) {
      for (var d = 0.0; d < m.length; d += dash + gap) {
        canvas.drawPath(m.extractPath(d, (d + dash).clamp(0, m.length)), paint);
      }
    }
  }

  @override
  bool shouldRepaint(_NavArtPainter old) =>
      old.active != active || old.n != n || old.flat != flat || old.c != c;
}
