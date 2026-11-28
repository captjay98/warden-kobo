import 'package:material_ui/material_ui.dart';

/// Every colour the app draws, in two palettes (light = the approved mock, dark = `mai-gida-dark.html`).
/// Read through `context.tubali`, never as a constant, so a theme change repaints everything.
/// `*Ink` is the colour as text/icon, the plain name is the fill (they differ in dark).
@immutable
class TubaliColors extends ThemeExtension<TubaliColors> {
  const TubaliColors({
    required this.brightness,
    required this.ground,
    required this.plasterDeep,
    required this.paper,
    required this.paperWarm,
    required this.raised,
    required this.ink,
    required this.inkSoft,
    required this.muted,
    required this.hair,
    required this.edge,
    required this.brand,
    required this.brandDeep,
    required this.brandSoft,
    required this.brandLine,
    required this.brandInk,
    required this.onBrand,
    required this.band,
    required this.onBand,
    required this.onBandSoft,
    required this.brass,
    required this.brassSoft,
    required this.brassInk,
    required this.brassDot,
    required this.ok,
    required this.okInk,
    required this.okSoft,
    required this.okLine,
    required this.onOk,
    required this.stop,
    required this.stopInk,
    required this.stopSoft,
    required this.stopLine,
    required this.onStop,
    required this.onInk,
    required this.navInk,
    required this.placeholder,
    required this.segOk,
    required this.segBrand,
    required this.segBrass,
    required this.segIndigo,
    required this.capBrand,
    required this.capStop,
    required this.capOk,
    required this.disabledBg,
    required this.disabledInk,
    required this.markStop,
    required this.sbxLine,
    required this.art1,
    required this.art2,
    required this.art3,
    required this.dots,
    required this.glassFill,
    required this.glassFillStrong,
    required this.glassSolid,
    required this.glassEdge,
    required this.scrim,
    required this.ring,
    required this.bankA,
    required this.bankB,
    required this.bankC,
    required this.latticeDiamond,
    required this.latticeCentre,
    required this.navEdge,
    required this.navStitch,
  });

  final Brightness brightness;
  final Color ground;
  final Color plasterDeep;
  final Color paper;
  final Color paperWarm;
  final Color raised;
  final Color ink;
  final Color inkSoft;
  final Color muted;
  final Color hair;
  final Color edge;
  final Color brand;
  final Color brandDeep;
  final Color brandSoft;
  final Color brandLine;
  final Color brandInk;
  final Color onBrand;
  final Color band;
  final Color onBand;
  final Color onBandSoft;
  final Color brass;
  final Color brassSoft;
  final Color brassInk;
  final Color brassDot;
  final Color ok;
  final Color okInk;
  final Color okSoft;
  final Color okLine;
  final Color onOk;
  final Color stop;
  final Color stopInk;
  final Color stopSoft;
  final Color stopLine;
  final Color onStop;
  final Color onInk;
  final Color navInk;
  final Color placeholder;
  final Color segOk;
  final Color segBrand;
  final Color segBrass;
  final Color segIndigo;
  final Color capBrand;
  final Color capStop;
  final Color capOk;
  final Color disabledBg;
  final Color disabledInk;
  final Color markStop;
  final Color sbxLine;
  final Color art1;
  final Color art2;
  final Color art3;
  final Color dots;
  final Color glassFill;
  final Color glassFillStrong;
  final Color glassSolid;
  final Color glassEdge;
  final Color scrim;
  final Color ring;
  final Color bankA;
  final Color bankB;
  final Color bankC;
  final Color latticeDiamond;
  final Color latticeCentre;
  final Color navEdge;
  final Color navStitch;

  bool get isDark => brightness == Brightness.dark;

  static const light = TubaliColors(
    brightness: Brightness.light,
    ground: Color(0xFFF4ECE0),
    plasterDeep: Color(0xFFE8DCC8),
    paper: Color(0xFFFBF8F2),
    paperWarm: Color(0xFFEFE3D2),
    raised: Color(0xFFFFFFFF),
    ink: Color(0xFF24160E),
    inkSoft: Color(0xFF382419),
    muted: Color(0xFF655346),
    hair: Color(0xFFDFD3C2),
    edge: Color(0xFFCCB89E),
    brand: Color(0xFF8D3314),
    brandDeep: Color(0xFF6E260D),
    brandSoft: Color(0xFFF8E8E0),
    brandLine: Color(0xFFE0B29E),
    brandInk: Color(0xFF8D3314),
    onBrand: Color(0xFFFBF8F2),
    band: Color(0xFF8D3314),
    onBand: Color(0xFFFBF8F2),
    onBandSoft: Color(0xFFF4D8CB),
    brass: Color(0xFFE5C158),
    brassSoft: Color(0xFFFBF3D9),
    brassInk: Color(0xFF4A3206),
    brassDot: Color(0xFFB47B09),
    ok: Color(0xFF15623A),
    okInk: Color(0xFF15623A),
    okSoft: Color(0xFFE4F3EA),
    okLine: Color(0xFF8CC7A6),
    onOk: Color(0xFFFBF8F2),
    stop: Color(0xFFB42318),
    stopInk: Color(0xFFB42318),
    stopSoft: Color(0xFFFDECEC),
    stopLine: Color(0xFFF2A8A3),
    onStop: Color(0xFFFBF8F2),
    onInk: Color(0xFFFFFFFF),
    navInk: Color(0xFF4A382B),
    placeholder: Color(0xFF6F5F52),
    segOk: Color(0xFF15623A),
    segBrand: Color(0xFF8D3314),
    segBrass: Color(0xFF9A6A06),
    segIndigo: Color(0xFF1E3A52),
    capBrand: Color(0xFF5B2A14),
    capStop: Color(0xFF7A1A12),
    capOk: Color(0xFF0F4A2B),
    disabledBg: Color(0xFFECE3D5),
    disabledInk: Color(0xFF6F5E50),
    markStop: Color(0xFFF6D4D0),
    sbxLine: Color(0xFFE1CF8F),
    art1: Color(0xFFE9D6BE),
    art2: Color(0xFFF6EDE1),
    art3: Color(0xFFDFBFA1),
    dots: Color(0x168D3314),
    glassFill: Color(0xDBFBF8F2),
    glassFillStrong: Color(0xE6FBF8F2),
    glassSolid: Color(0xFFFBF8F2),
    glassEdge: Color(0x99FFFFFF),
    scrim: Color(0x8524160E),
    ring: Color(0xFFFBF8F2),
    bankA: Color(0xFF24160E),
    bankB: Color(0xFF3C2518),
    bankC: Color(0xFF5A2B17),
    latticeDiamond: Color(0xFFFBF8F2),
    latticeCentre: Color(0xFF8D3314),
    navEdge: Color(0x738D3314),
    navStitch: Color(0xD98D3314),
  );

  static const dark = TubaliColors(
    brightness: Brightness.dark,
    ground: Color(0xFF1C1511),
    plasterDeep: Color(0xFF120D0A),
    paper: Color(0xFF271E18),
    paperWarm: Color(0xFF2B221B),
    raised: Color(0xFF31251D),
    ink: Color(0xFFF4EAD9),
    inkSoft: Color(0xFFE2D4C0),
    muted: Color(0xFFBFAE9A),
    hair: Color(0xFF4B3C31),
    edge: Color(0xFF5E4C3E),
    brand: Color(0xFF9C3A1B),
    brandDeep: Color(0xFFB04622),
    brandSoft: Color(0xFF3B2119),
    brandLine: Color(0xFF6E3D2B),
    brandInk: Color(0xFFF2A583),
    onBrand: Color(0xFFFFFFFF),
    band: Color(0xFF7A2C13),
    onBand: Color(0xFFFBF8F2),
    onBandSoft: Color(0xFFF0CDBD),
    brass: Color(0xFFE5C158),
    brassSoft: Color(0xFF3B3013),
    brassInk: Color(0xFFF1DC8F),
    brassDot: Color(0xFFD9A22A),
    ok: Color(0xFF237A50),
    okInk: Color(0xFF82D6A6),
    okSoft: Color(0xFF15301F),
    okLine: Color(0xFF2F6E4C),
    onOk: Color(0xFFFFFFFF),
    stop: Color(0xFFC43D2E),
    stopInk: Color(0xFFFF9F94),
    stopSoft: Color(0xFF3D1A17),
    stopLine: Color(0xFF7D3A33),
    onStop: Color(0xFFFFFFFF),
    onInk: Color(0xFF1C1511),
    navInk: Color(0xFFD8C9B6),
    placeholder: Color(0xFFB3A28E),
    segOk: Color(0xFF3FAE7A),
    segBrand: Color(0xFFE0734A),
    segBrass: Color(0xFFE5C158),
    segIndigo: Color(0xFF6F9FC8),
    capBrand: Color(0xFFF6CDBD),
    capStop: Color(0xFFFFC9C2),
    capOk: Color(0xFFBDEED3),
    disabledBg: Color(0xFF2E251F),
    disabledInk: Color(0xFFB0A08C),
    markStop: Color(0xFF5A2420),
    sbxLine: Color(0xFF6B5A22),
    art1: Color(0xFF3A2C22),
    art2: Color(0xFF2C221B),
    art3: Color(0xFF4A3224),
    dots: Color(0x0DF4EAD9),
    glassFill: Color(0xE0271E18),
    glassFillStrong: Color(0xF0271E18),
    glassSolid: Color(0xFF271E18),
    glassEdge: Color(0x29F4EAD9),
    scrim: Color(0x99000000),
    ring: Color(0xFF271E18),
    bankA: Color(0xFF33211A),
    bankB: Color(0xFF4A2A1C),
    bankC: Color(0xFF6A321B),
    latticeDiamond: Color(0xFFE5C158),
    latticeCentre: Color(0xFF7A2C13),
    navEdge: Color(0x99F2A583),
    navStitch: Color(0xD9F2A583),
  );

  // shortcut: two fixed palettes, so a theme change switches whole, no tween; add lerp if a fade is wanted.
  @override
  TubaliColors lerp(ThemeExtension<TubaliColors>? other, double t) =>
      other is TubaliColors && t >= 0.5 ? other : this;

  @override
  TubaliColors copyWith() => this;
}

extension TubaliContext on BuildContext {
  /// The palette of the current theme (light when a bare test theme carries none).
  TubaliColors get tubali =>
      Theme.of(this).extension<TubaliColors>() ?? TubaliColors.light;
}

/// Northern Nigerian Tubali design tokens (MG-R11): radii, spacing, tap sizes. Colours live in [TubaliColors].
abstract final class TubaliTokens {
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
