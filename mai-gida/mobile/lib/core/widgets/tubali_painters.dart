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
