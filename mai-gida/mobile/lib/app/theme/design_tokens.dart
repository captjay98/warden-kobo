import 'package:material_ui/material_ui.dart';

/// Northern Nigerian Tubali architectural design tokens (MG-R11).
/// Never use raw literal colors in feature widgets — reference TubaliTokens.
abstract final class TubaliTokens {
  // Grounds & Mineral Plaster
  static const Color ground = Color(0xFFF4ECE0);
  static const Color paper = Color(0xFFFBF8F2);
  static const Color plasterDeep = Color(0xFFE8DCC8);
  static const Color stopLine = Color(0xFFF2A8A3);
  static const Color paperWarm = Color(0xFFEFE3D2);

  // Ink & Hairlines
  static const Color ink = Color(0xFF24160E);
  static const Color muted = Color(0xFF655346);
  static const Color hair = Color(0xFFDFD3C2);
  static const Color edge = Color(0xFFCCB89E);

  // Brand (Tubali Terracotta) & Accent (Northern Brass)
  static const Color brand = Color(0xFF8D3314);
  static const Color brandDeep = Color(0xFF6E260D);
  static const Color brandSoft = Color(0xFFF8E8E0);
  static const Color onBrand = Color(0xFFFBF8F2);

  static const Color brass = Color(0xFFE5C158);
  static const Color brassSoft = Color(0xFFFBF3D9);

  // Semantic States (always paired with label + icon, never color alone)
  static const Color ok = Color(0xFF15623A);
  static const Color okSoft = Color(0xFFE4F3EA);
  static const Color onOk = Color(0xFFFBF8F2);

  static const Color stop = Color(0xFFB42318);
  static const Color stopSoft = Color(0xFFFDECEC);
  static const Color onStop = Color(0xFFFBF8F2);

  // Radii & Spacing
  static const double rSm = 8;
  static const double rMd = 12;
  static const double rLg = 18;
  static const double rPill = 999;

  static const double s1 = 4;
  static const double s2 = 8;
  static const double s3 = 12;
  static const double s4 = 16;
  static const double s5 = 20;
  static const double s6 = 24;

  // Minimum ergonomic touch target (44px spec; 52px primary CTA)
  static const double minTap = 44;
  static const double primaryCtaHeight = 52;
}
