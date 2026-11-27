import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_buttons.dart';

/// Mock `.cta` label: 15/700, no tracking. Set through `copyWith` so it wins over Material's 14/500/0.1.
const _ctaLabel = TextStyle(
  fontFamily: 'Hanken Grotesk',
  fontFamilyFallback: ['Noto Sans Naira'],
  fontSize: 15,
  fontWeight: FontWeight.w700,
  letterSpacing: 0,
);

abstract final class AppTheme {
  static ThemeData light() {
    const scheme = ColorScheme.light(
      primary: TubaliTokens.brand,
      onPrimary: TubaliTokens.onBrand,
      primaryContainer: TubaliTokens.brandSoft,
      onPrimaryContainer: TubaliTokens.brandDeep,
      secondary: TubaliTokens.ok,
      onSecondary: TubaliTokens.onOk,
      secondaryContainer: TubaliTokens.okSoft,
      onSecondaryContainer: TubaliTokens.ok,
      error: TubaliTokens.stop,
      onError: TubaliTokens.onStop,
      errorContainer: TubaliTokens.stopSoft,
      onErrorContainer: TubaliTokens.stop,
      surface: TubaliTokens.paper,
      onSurface: TubaliTokens.ink,
      onSurfaceVariant: TubaliTokens.muted,
      outline: TubaliTokens.hair,
      outlineVariant: TubaliTokens.edge,
    );

    return ThemeData(
      useMaterial3: true,
      // Web and desktop default to compact density, which shaves 8 px off every button (the built CTA
      // was 42 px, the mock's 50). The mock has one density, so pin it.
      visualDensity: VisualDensity.standard,
      colorScheme: scheme,
      // Transparent: the app builder paints the plaster ground with its dotted texture.
      scaffoldBackgroundColor: Colors.transparent,
      fontFamily: 'Hanken Grotesk',
      textTheme: const TextTheme(
        displaySmall: AppTextStyles.display,
        headlineSmall: AppTextStyles.heading,
        titleMedium: AppTextStyles.title,
        bodyMedium: AppTextStyles.body,
        bodySmall: AppTextStyles.caption,
      ).apply(fontFamilyFallback: const ['Noto Sans Naira']),
      appBarTheme: const AppBarTheme(
        backgroundColor: TubaliTokens.ground,
        foregroundColor: TubaliTokens.ink,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
      ),
      cardTheme: CardThemeData(
        color: TubaliTokens.paper,
        elevation: 3,
        shadowColor: const Color(0x1224160E),
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(TubaliTokens.rLg),
          side: const BorderSide(color: TubaliTokens.hair),
        ),
      ),
      // Mock `.cta`: 50px, 14px radius, 15/700, red with a soft red drop shadow.
      filledButtonTheme: FilledButtonThemeData(
        style:
            TubaliButtonStyles.cta(
                  fill: TubaliTokens.brand,
                  shadow: const Color(0x3D8D3314),
                )
                .merge(
                  FilledButton.styleFrom(
                    foregroundColor: TubaliTokens.onBrand,
                    minimumSize: const Size.fromHeight(50),
                    tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14),
                    ),
                  ),
                )
                .copyWith(textStyle: const WidgetStatePropertyAll(_ctaLabel)),
      ),
      // Mock `.btn-soft` (secondary): 44px, 12px radius, plaster fill, hairline, 14/700.
      outlinedButtonTheme: OutlinedButtonThemeData(
        style:
            OutlinedButton.styleFrom(
              foregroundColor: TubaliTokens.ink,
              backgroundColor: TubaliTokens.ground,
              side: const BorderSide(color: TubaliTokens.hair),
              minimumSize: const Size.fromHeight(44),
              tapTargetSize: MaterialTapTargetSize.shrinkWrap,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
            ).copyWith(
              textStyle: const WidgetStatePropertyAll(
                TextStyle(
                  fontFamily: 'Hanken Grotesk',
                  fontFamilyFallback: ['Noto Sans Naira'],
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  letterSpacing: 0,
                ),
              ),
            ),
      ),
      // Toggles and ticks are green (`--ok`) like the mock's switch and tick ring.
      switchTheme: SwitchThemeData(
        thumbColor: const WidgetStatePropertyAll(Colors.white),
        trackColor: WidgetStateProperty.resolveWith(
          (s) => s.contains(WidgetState.selected)
              ? TubaliTokens.ok
              : TubaliTokens.hair,
        ),
        trackOutlineColor: const WidgetStatePropertyAll(Colors.transparent),
      ),
      checkboxTheme: CheckboxThemeData(
        fillColor: WidgetStateProperty.resolveWith(
          (s) => s.contains(WidgetState.selected) ? TubaliTokens.ok : null,
        ),
      ),
      radioTheme: RadioThemeData(
        fillColor: WidgetStateProperty.resolveWith(
          (s) => s.contains(WidgetState.selected) ? TubaliTokens.ok : null,
        ),
      ),
      // Mock `.field input`: white fill, 1.5px hairline, 12px radius, Tubali red when focused.
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: Colors.white,
        constraints: const BoxConstraints(minHeight: 46),
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 13,
          vertical: 10,
        ),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: TubaliTokens.hair, width: 1.5),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: TubaliTokens.hair, width: 1.5),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: TubaliTokens.brand, width: 1.5),
        ),
      ),
    );
  }
}
