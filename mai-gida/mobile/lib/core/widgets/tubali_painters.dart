import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';

/// Northern Nigerian Zankwaye roof pinnacle silhouette accent.
class ZankwayeCrownPainter extends CustomPainter {
  const ZankwayeCrownPainter({this.color = TubaliTokens.brand});

  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = color
      ..style = PaintingStyle.fill;
    final path = Path()
      ..moveTo(0, size.height)
      ..lineTo(0, size.height * 0.55)
      ..lineTo(size.width * 0.14, size.height * 0.18)
      ..lineTo(size.width * 0.28, size.height * 0.55)
      ..lineTo(size.width * 0.50, size.height * 0.05)
      ..lineTo(size.width * 0.72, size.height * 0.55)
      ..lineTo(size.width * 0.86, size.height * 0.18)
      ..lineTo(size.width, size.height * 0.55)
      ..lineTo(size.width, size.height)
      ..close();
    canvas.drawPath(path, paint);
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
