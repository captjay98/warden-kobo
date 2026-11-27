import 'package:material_ui/material_ui.dart';

/// The mock's own header glyphs: 24x24 viewBox, 2.2 stroke, no fill, butt caps, miter joins
/// (an inline `<svg stroke="currentColor">` with no other attributes). The path data is copied
/// from `docs/ui/mocks/mai-gida.html`, so the app draws what the mock draws without a CDN, an
/// icon font or an SVG package.
abstract final class TubaliGlyphs {
  static const houseDoor = [
    'M4 21V9l8-6 8 6v12',
    'M9.5 21v-6.5a2.5 2.5 0 0 1 5 0V21',
  ];
  static const house = ['M4 21V9l8-6 8 6v12'];
  // circle cx11 cy11 r7, then the handle.
  static const search = ['M4 11a7 7 0 1 0 14 0a7 7 0 1 0-14 0', 'm20 20-4-4'];
  static const plus = ['M12 5v14M5 12h14'];
  static const chat = ['M4 4h16v12H7l-3 3V4z'];
  static const bubble = [
    'M21 11.5a8.4 8.4 0 0 1-9 8.5 8.5 8.5 0 0 1-4-.9L3 21l1.9-5a8.4 8.4 0 0 1-.9-4 8.5 8.5 0 0 1 8.5-8.5h.5a8.5 8.5 0 0 1 8 8z',
  ];
  static const bank = ['M3 10h18M5 10v8M19 10v8M12 3l10 5H2l10-5z'];
  static const bolt = ['M13 2 3 14h7l-1 8 10-12h-7l1-8z'];
  static const link = [
    'M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71',
    'M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71',
  ];
  // rect x5 y11 w14 h10 rx2, then the shackle.
  static const lock = [
    'M7 11h10a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-6a2 2 0 0 1 2-2z',
    'M8 11V7a4 4 0 0 1 8 0v4',
  ];
  // circle cx8 cy15 r4.
  static const _keyRing = 'M4 15a4 4 0 1 0 8 0a4 4 0 1 0-8 0';
  static const keyReady = [_keyRing, 'm11 12 9-9M17 6l3 3'];
  static const key = [_keyRing, 'm11 12 9-9'];
  // rect x4 y4 w16 h16 rx2.
  static const square = [
    'M6 4h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z',
  ];
  static const warning = [
    'M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z',
    'M12 9v4M12 17h.01',
  ];
  static const scales = ['M12 3v18M5 8h14M7 8l-3 7h6L7 8zM17 8l-3 7h6l-3-7z'];
  static const check = ['m5 12 5 5L20 7'];
  // circle cx12 cy12 r3, then the four ticks.
  static const settings = [
    'M9 12a3 3 0 1 0 6 0a3 3 0 1 0-6 0',
    'M12 1v4M12 19v4M1 12h4M19 12h4',
  ];

  // The nav glyphs of docs/ui/mocks/mai-gida-glass.html (symbols g-lettings, g-inbox, g-bank,
  // g-settings), drawn 1.6 round. The sun-ray wheel's circle (cx12 cy12 r4) is written as an arc.
  static const navLettings = [
    'M4 20V10l1.5-3L7 10h10l1.5-3L20 10v10M10 20v-3.5a2 2 0 0 1 4 0V20M3 20h18',
  ];
  static const navInbox = ['M4 7h16v11H4zM4.6 7.6 12 13.4l7.4-5.8'];
  static const navBank = [
    'M3.5 9.5 12 4l8.5 5.5M6 11v6M12 11v6M18 11v6M4 20h16M4.5 17.5h15',
  ];
  static const navSettings = [
    'M8 12a4 4 0 1 0 8 0a4 4 0 1 0-8 0',
    'M12 3.5v2.4M12 18.1v2.4M3.5 12h2.4M18.1 12h2.4M6 6l1.7 1.7M16.3 16.3 18 18M18 6l-1.7 1.7M7.7 16.3 6 18',
  ];

  /// The glyph the mock draws for a header, from the Material icon a screen passes and its title.
  /// shortcut: the screens (outside this folder) still name Material icons, so the head maps them
  /// here; when a screen is edited it can pass the glyph's paths straight to [TubaliScreenHead].
  static List<String>? forHead(IconData icon, String title) {
    if (title == 'Welcome Back' || title == 'New Letting') return house;
    if (title == 'Check Quote') return bubble;
    if (title == 'Test the Keys') return key;
    if (icon == Icons.home_outlined) return houseDoor;
    if (icon == Icons.chat_bubble_outline) return chat;
    if (icon == Icons.account_balance_outlined) return bank;
    if (icon == Icons.bolt_outlined) return bolt;
    if (icon == Icons.link) return link;
    if (icon == Icons.lock_outline) return lock;
    if (icon == Icons.key_outlined) return keyReady;
    if (icon == Icons.crop_square) return square;
    if (icon == Icons.report_problem_outlined) return warning;
    if (icon == Icons.balance_outlined) return scales;
    if (icon == Icons.check) return check;
    if (icon == Icons.search) return search;
    if (icon == Icons.add) return plus;
    if (icon == Icons.settings_outlined) return settings;
    return null;
  }
}

/// Draws [paths] (SVG path data in a 24x24 box) as a [size] square stroke icon.
class TubaliGlyph extends StatelessWidget {
  const TubaliGlyph({
    super.key,
    required this.paths,
    required this.color,
    this.size = 18,
    this.strokeWidth = 2.2,
    this.round = false,
  });

  final List<String> paths;
  final Color color;
  final double size;

  /// The mock's header glyphs are 2.2 butt/miter; the nav glyphs are 1.6 with round caps and joins.
  final double strokeWidth;
  final bool round;

  @override
  Widget build(BuildContext context) => ExcludeSemantics(
    child: CustomPaint(
      size: Size.square(size),
      painter: _GlyphPainter(paths, color, strokeWidth, round),
    ),
  );
}

class _GlyphPainter extends CustomPainter {
  _GlyphPainter(this.paths, this.color, this.strokeWidth, this.round);

  final List<String> paths;
  final Color color;
  final double strokeWidth;
  final bool round;

  @override
  void paint(Canvas canvas, Size size) {
    final k = size.width / 24;
    canvas.scale(k);
    final paint = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = strokeWidth
      ..strokeCap = round ? StrokeCap.round : StrokeCap.butt
      ..strokeJoin = round ? StrokeJoin.round : StrokeJoin.miter
      ..isAntiAlias = true
      ..color = color;
    for (final d in paths) {
      canvas.drawPath(parseSvgPath(d), paint);
    }
  }

  @override
  bool shouldRepaint(_GlyphPainter old) =>
      old.paths != paths ||
      old.color != color ||
      old.strokeWidth != strokeWidth ||
      old.round != round;
}

final _num = RegExp(r'-?(?:\d+\.?\d*|\.\d+)(?:e-?\d+)?');
final _tok = RegExp(r'[MmLlHhVvAaCcZz]|-?(?:\d+\.?\d*|\.\d+)(?:e-?\d+)?');

/// A small SVG path parser: M L H V A C Z, absolute and relative, with implicit repeats.
/// shortcut: no S, Q, T (the mock uses none); add them if a new glyph needs them.
Path parseSvgPath(String d) {
  final path = Path();
  final t = _tok.allMatches(d).map((m) => m.group(0)!).toList();
  var i = 0;
  var x = 0.0, y = 0.0, sx = 0.0, sy = 0.0;
  var cmd = '';
  double n() => double.parse(_num.firstMatch(t[i++])!.group(0)!);
  while (i < t.length) {
    if (RegExp(r'[A-Za-z]').hasMatch(t[i])) cmd = t[i++];
    final rel = cmd == cmd.toLowerCase();
    switch (cmd.toUpperCase()) {
      case 'Z':
        path.close();
        x = sx;
        y = sy;
      case 'M':
        final nx = n() + (rel ? x : 0), ny = n() + (rel ? y : 0);
        path.moveTo(nx, ny);
        x = sx = nx;
        y = sy = ny;
        cmd = rel ? 'l' : 'L'; // extra pairs after a moveto are linetos
      case 'L':
        x = n() + (rel ? x : 0);
        y = n() + (rel ? y : 0);
        path.lineTo(x, y);
      case 'H':
        x = n() + (rel ? x : 0);
        path.lineTo(x, y);
      case 'V':
        y = n() + (rel ? y : 0);
        path.lineTo(x, y);
      case 'C':
        final o = rel ? Offset(x, y) : Offset.zero;
        final x1 = n() + o.dx,
            y1 = n() + o.dy,
            x2 = n() + o.dx,
            y2 = n() + o.dy;
        x = n() + o.dx;
        y = n() + o.dy;
        path.cubicTo(x1, y1, x2, y2, x, y);
      case 'A':
        final rx = n(), ry = n(), rot = n(), large = n() != 0, sweep = n() != 0;
        x = n() + (rel ? x : 0);
        y = n() + (rel ? y : 0);
        path.arcToPoint(
          Offset(x, y),
          radius: Radius.elliptical(rx, ry),
          rotation: rot,
          largeArc: large,
          clockwise: sweep,
        );
      default:
        throw FormatException('Unsupported SVG path command "$cmd" in "$d"');
    }
  }
  return path;
}
