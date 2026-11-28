import 'dart:ui' show PointMode;

import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';

/// The mock's `.zankwaye`: a 12 px plaster strip with five small red roof peaks, drawn from the
/// mock's SVG path (viewBox 390x12, stretched to the width: `preserveAspectRatio="none"`).
class ZankwayeCrownPainter extends CustomPainter {
  const ZankwayeCrownPainter(this.c);

  final TubaliColors c;

  @override
  void paint(Canvas canvas, Size size) {
    canvas.drawRect(Offset.zero & size, Paint()..color = c.ground);
    final sx = size.width / 390;
    final sy = size.height / 12;
    final path = Path()..moveTo(0, 12 * sy);
    var x = 22.0;
    path.lineTo(x * sx, 12 * sy);
    for (var i = 0; i < 5; i++) {
      path
        ..lineTo((x + 8) * sx, 3 * sy)
        ..lineTo((x + 16) * sx, 12 * sy);
      x += 16;
      x += i < 4 ? 58 : 26;
      path.lineTo(x * sx, 12 * sy);
    }
    path.close();
    canvas.drawPath(path, Paint()..color = c.band);
  }

  @override
  bool shouldRepaint(covariant ZankwayeCrownPainter oldDelegate) =>
      oldDelegate.c != c;
}

/// Carved Hausa clay diamond lattice frieze divider.
class HausaLatticePainter extends CustomPainter {
  const HausaLatticePainter({required this.color});

  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.2;

    const double step = 16;
    final double midY = size.height / 2;
    for (double x = 0; x < size.width; x += step) {
      final path = Path()
        ..moveTo(x + step / 2, 1)
        ..lineTo(x + step - 1, midY)
        ..lineTo(x + step / 2, size.height - 1)
        ..lineTo(x + 1, midY)
        ..close();
      canvas.drawPath(path, paint);
    }
  }

  @override
  bool shouldRepaint(covariant HausaLatticePainter oldDelegate) =>
      oldDelegate.color != color;
}

/// The mock's `.lattice` band: solid Tubali red with a row of white diamonds (20x10 tile, a red
/// inner diamond inside each white one), drawn edge to edge.
class TubaliBandLatticePainter extends CustomPainter {
  const TubaliBandLatticePainter(this.c);

  final TubaliColors c;

  @override
  void paint(Canvas canvas, Size size) {
    canvas.drawRect(Offset.zero & size, Paint()..color = c.band);
    final sy = size.height / 10;
    final white = Paint()..color = c.latticeDiamond;
    final red = Paint()..color = c.latticeCentre;
    for (double x = 0; x < size.width; x += 20) {
      Path diamond(double l, double t, double r, double b) => Path()
        ..moveTo(x + (l + r) / 2, t * sy)
        ..lineTo(x + r, (t + b) / 2 * sy)
        ..lineTo(x + (l + r) / 2, b * sy)
        ..lineTo(x + l, (t + b) / 2 * sy)
        ..close();
      canvas.drawPath(diamond(2, 1, 18, 9), white);
      canvas.drawPath(diamond(6.2, 3.2, 13.8, 6.8), red);
    }
  }

  @override
  bool shouldRepaint(covariant TubaliBandLatticePainter oldDelegate) =>
      oldDelegate.c != c;
}

/// The mock's `.phone` ground: plaster with a dotted texture, `radial-gradient(rgba(141,51,20,.085) 1px,
/// transparent 1px)` on a 14 px grid (dot centred in each cell, 1 px radius).
class PlasterDotsPainter extends CustomPainter {
  const PlasterDotsPainter(this.color);

  final Color color;

  static const double cell = 14;

  @override
  void paint(Canvas canvas, Size size) {
    final dot = Paint()
      ..color = color
      ..strokeWidth = 2
      ..strokeCap = StrokeCap.round;
    final points = <Offset>[
      for (var y = cell / 2; y < size.height; y += cell)
        for (var x = cell / 2; x < size.width; x += cell) Offset(x, y),
    ];
    canvas.drawPoints(PointMode.points, points, dot);
  }

  @override
  bool shouldRepaint(covariant PlasterDotsPainter oldDelegate) =>
      oldDelegate.color != color;
}

/// The mock's `--art-filter` (`brightness(.62) saturate(.85)`): in dark, the drawn house on a placeholder
/// picture is dimmed so it does not glare. Applied to the placeholder drawing only; a real photo is never
/// wrapped in it (the app shows none yet; a future photo gets at most a light edge overlay, not this filter).
Widget tubaliArtDim(BuildContext context, Widget child) {
  if (!context.tubali.isDark) {
    return child;
  }
  return ColorFiltered(colorFilter: _artDim, child: child);
}

// brightness(.62) after saturate(.85): luminance weights 0.2126 / 0.7152 / 0.0722.
const _artDim = ColorFilter.matrix(<double>[
  0.5468, 0.0665, 0.0067, 0, 0, //
  0.0198, 0.5935, 0.0067, 0, 0, //
  0.0198, 0.0665, 0.5337, 0, 0, //
  0, 0, 0, 1, 0,
]);
