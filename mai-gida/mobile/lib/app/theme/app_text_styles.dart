import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';

abstract final class AppTextStyles {
  static const TextStyle display = TextStyle(
    fontFamily: 'Besley',
    fontFamilyFallback: ['Noto Sans Naira', 'Georgia', 'serif'],
    fontSize: 28,
    fontWeight: FontWeight.w700,
    height: 1.18,
    letterSpacing: -0.4,
    color: TubaliTokens.ink,
  );

  static const TextStyle heading = TextStyle(
    fontFamily: 'Besley',
    fontFamilyFallback: ['Noto Sans Naira', 'Georgia', 'serif'],
    fontSize: 20,
    fontWeight: FontWeight.w700,
    height: 1.25,
    color: TubaliTokens.ink,
  );

  static const TextStyle title = TextStyle(
    fontFamily: 'Hanken Grotesk',
    fontFamilyFallback: ['Noto Sans Naira'],
    fontSize: 16,
    fontWeight: FontWeight.w600,
    height: 1.35,
    color: TubaliTokens.ink,
  );

  static const TextStyle body = TextStyle(
    fontFamily: 'Hanken Grotesk',
    fontFamilyFallback: ['Noto Sans Naira'],
    fontSize: 15,
    fontWeight: FontWeight.w400,
    height: 1.45,
    color: TubaliTokens.ink,
  );

  static const TextStyle caption = TextStyle(
    fontFamily: 'Hanken Grotesk',
    fontFamilyFallback: ['Noto Sans Naira'],
    fontSize: 13,
    fontWeight: FontWeight.w500,
    height: 1.35,
    color: TubaliTokens.muted,
  );

  static const TextStyle monoAmount = TextStyle(
    fontFamily: 'IBM Plex Mono',
    fontFamilyFallback: ['Noto Sans Naira', 'monospace'],
    fontSize: 22,
    fontWeight: FontWeight.w600,
    fontFeatures: [FontFeature.tabularFigures()],
    color: TubaliTokens.ink,
  );

  static const TextStyle monoCode = TextStyle(
    fontFamily: 'IBM Plex Mono',
    fontFamilyFallback: ['Noto Sans Naira', 'monospace'],
    fontSize: 40,
    fontWeight: FontWeight.w600,
    letterSpacing: 6,
    fontFeatures: [FontFeature.tabularFigures()],
    color: TubaliTokens.ink,
  );
}
