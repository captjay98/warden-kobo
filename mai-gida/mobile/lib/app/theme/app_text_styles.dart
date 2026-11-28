import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';

/// The type scale, coloured from a palette. Read as `context.type.body` so the colour follows the theme.
@immutable
class AppTextStyles {
  const AppTextStyles(this.c);

  final TubaliColors c;

  TextStyle get display => TextStyle(
    fontFamily: 'Besley',
    fontFamilyFallback: ['Noto Sans Naira', 'Georgia', 'serif'],
    fontSize: 28,
    fontWeight: FontWeight.w700,
    height: 1.18,
    letterSpacing: -0.4,
    color: c.ink,
  );

  TextStyle get heading => TextStyle(
    fontFamily: 'Besley',
    fontFamilyFallback: ['Noto Sans Naira', 'Georgia', 'serif'],
    fontSize: 20,
    fontWeight: FontWeight.w700,
    height: 1.25,
    color: c.ink,
  );

  TextStyle get title => TextStyle(
    fontFamily: 'Hanken Grotesk',
    fontFamilyFallback: ['Noto Sans Naira'],
    fontSize: 16,
    fontWeight: FontWeight.w600,
    height: 1.35,
    color: c.ink,
  );

  TextStyle get body => TextStyle(
    fontFamily: 'Hanken Grotesk',
    fontFamilyFallback: ['Noto Sans Naira'],
    fontSize: 15,
    fontWeight: FontWeight.w400,
    height: 1.45,
    color: c.ink,
  );

  TextStyle get caption => TextStyle(
    fontFamily: 'Hanken Grotesk',
    fontFamilyFallback: ['Noto Sans Naira'],
    fontSize: 13,
    fontWeight: FontWeight.w500,
    height: 1.35,
    color: c.muted,
  );

  TextStyle get monoAmount => TextStyle(
    fontFamily: 'IBM Plex Mono',
    fontFamilyFallback: ['Noto Sans Naira', 'monospace'],
    fontSize: 22,
    fontWeight: FontWeight.w600,
    fontFeatures: [FontFeature.tabularFigures()],
    color: c.ink,
  );

  TextStyle get monoCode => TextStyle(
    fontFamily: 'IBM Plex Mono',
    fontFamilyFallback: ['Noto Sans Naira', 'monospace'],
    fontSize: 40,
    fontWeight: FontWeight.w600,
    letterSpacing: 6,
    fontFeatures: [FontFeature.tabularFigures()],
    color: c.ink,
  );
}

extension AppTextContext on BuildContext {
  AppTextStyles get type => AppTextStyles(tubali);
}
