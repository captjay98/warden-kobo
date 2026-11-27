import 'dart:ui' show PointMode;

import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';

/// The mock's `.zankwaye`: a 12 px plaster strip with five small red roof peaks, drawn from the
/// mock's SVG path (viewBox 390x12, stretched to the width: `preserveAspectRatio="none"`).
class ZankwayeCrownPainter extends CustomPainter {
  const ZankwayeCrownPainter({this.color = TubaliTokens.brand});

  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    canvas.drawRect(Offset.zero & size, Paint()..color = TubaliTokens.ground);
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
    canvas.drawPath(path, Paint()..color = color);
  }

  @override
  bool shouldRepaint(covariant ZankwayeCrownPainter oldDelegate) =>
      oldDelegate.color != color;
}

/// Carved Hausa clay diamond lattice frieze divider.
class HausaLatticePainter extends CustomPainter {
  const HausaLatticePainter({this.color = TubaliTokens.hair});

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
  const TubaliBandLatticePainter();

  @override
  void paint(Canvas canvas, Size size) {
    canvas.drawRect(Offset.zero & size, Paint()..color = TubaliTokens.brand);
    final sy = size.height / 10;
    final white = Paint()..color = TubaliTokens.paper;
    final red = Paint()..color = TubaliTokens.brand;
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
  bool shouldRepaint(covariant TubaliBandLatticePainter oldDelegate) => false;
}

/// The mock's `.phone` ground: plaster with a dotted texture, `radial-gradient(rgba(141,51,20,.085) 1px,
/// transparent 1px)` on a 14 px grid (dot centred in each cell, 1 px radius).
class PlasterDotsPainter extends CustomPainter {
  const PlasterDotsPainter();

  static const double cell = 14;

  @override
  void paint(Canvas canvas, Size size) {
    final dot = Paint()
      ..color = const Color(0x168D3314)
      ..strokeWidth = 2
      ..strokeCap = StrokeCap.round;
    final points = <Offset>[
      for (var y = cell / 2; y < size.height; y += cell)
        for (var x = cell / 2; x < size.width; x += cell) Offset(x, y),
    ];
    canvas.drawPoints(PointMode.points, points, dot);
  }

  @override
  bool shouldRepaint(covariant PlasterDotsPainter oldDelegate) => false;
}
