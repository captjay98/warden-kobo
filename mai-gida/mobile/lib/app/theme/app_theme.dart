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
  static ThemeData light() => _build(TubaliColors.light);

  static ThemeData dark() => _build(TubaliColors.dark);

  static ThemeData _build(TubaliColors c) {
    final type = AppTextStyles(c);
    final scheme =
        (c.isDark ? const ColorScheme.dark() : const ColorScheme.light())
            .copyWith(
              primary: c.brand,
              onPrimary: c.onBrand,
              primaryContainer: c.brandSoft,
              onPrimaryContainer: c.isDark ? c.brandInk : c.brandDeep,
              secondary: c.ok,
              onSecondary: c.onOk,
              secondaryContainer: c.okSoft,
              onSecondaryContainer: c.okInk,
              error: c.stop,
              onError: c.onStop,
              errorContainer: c.stopSoft,
              onErrorContainer: c.stopInk,
              surface: c.paper,
              onSurface: c.ink,
              onSurfaceVariant: c.muted,
              outline: c.hair,
              outlineVariant: c.edge,
            );

    return ThemeData(
      useMaterial3: true,
      // Web and desktop default to compact density, which shaves 8 px off every button (the built CTA
      // was 42 px, the mock's 50). The mock has one density, so pin it.
      visualDensity: VisualDensity.standard,
      colorScheme: scheme,
      extensions: [c],
      brightness: scheme.brightness,
      // Transparent: the app builder paints the plaster ground with its dotted texture.
      scaffoldBackgroundColor: Colors.transparent,
      fontFamily: 'Hanken Grotesk',
      textTheme: TextTheme(
        displaySmall: type.display,
        headlineSmall: type.heading,
        titleMedium: type.title,
        bodyMedium: type.body,
        bodySmall: type.caption,
      ).apply(fontFamilyFallback: const ['Noto Sans Naira']),
      appBarTheme: AppBarTheme(
        backgroundColor: c.ground,
        foregroundColor: c.ink,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
      ),
      cardTheme: CardThemeData(
        color: c.paper,
        elevation: 3,
        shadowColor: const Color(0x1224160E),
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(TubaliTokens.rLg),
          side: BorderSide(color: c.hair),
        ),
      ),
      // Mock `.cta`: 50px, 14px radius, 15/700, red with a soft red drop shadow.
      filledButtonTheme: FilledButtonThemeData(
        style:
            TubaliButtonStyles.cta(
                  fill: c.brand,
                  shadow: c.brand.withValues(alpha: 0.24),
                )
                .merge(
                  FilledButton.styleFrom(
                    foregroundColor: c.onBrand,
                    minimumSize: const Size.fromHeight(50),
                    tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14),
                    ),
                  ),
                )
                .copyWith(
                  textStyle: const WidgetStatePropertyAll(_ctaLabel),
                  side: _ring(c, null),
                ),
      ),
      // Mock `.btn-soft` (secondary): 44px, 12px radius, plaster fill, hairline, 14/700.
      outlinedButtonTheme: OutlinedButtonThemeData(
        style:
            OutlinedButton.styleFrom(
              foregroundColor: c.ink,
              backgroundColor: c.ground,
              side: BorderSide(color: c.hair),
              minimumSize: const Size.fromHeight(44),
              tapTargetSize: MaterialTapTargetSize.shrinkWrap,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
            ).copyWith(
              side: _ring(c, BorderSide(color: c.hair)),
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
      // Text links and spinners are terracotta ink: the fill colour is too dark to read on a dark ground.
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: c.brandInk,
        ).copyWith(side: _ring(c, null)),
      ),
      progressIndicatorTheme: ProgressIndicatorThemeData(color: c.brandInk),
      // Toggles and ticks are green (`--ok`) like the mock's switch and tick ring.
      switchTheme: SwitchThemeData(
        thumbColor: const WidgetStatePropertyAll(Colors.white),
        trackColor: WidgetStateProperty.resolveWith(
          (s) => s.contains(WidgetState.selected) ? c.ok : c.hair,
        ),
        trackOutlineColor: const WidgetStatePropertyAll(Colors.transparent),
      ),
      checkboxTheme: CheckboxThemeData(
        fillColor: WidgetStateProperty.resolveWith(
          (s) => s.contains(WidgetState.selected) ? c.ok : null,
        ),
      ),
      radioTheme: RadioThemeData(
        fillColor: WidgetStateProperty.resolveWith(
          (s) => s.contains(WidgetState.selected) ? c.ok : null,
        ),
      ),
      // Mock `.field input`: white fill, 1.5px hairline, 12px radius, Tubali red when focused.
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: c.raised,
        constraints: const BoxConstraints(minHeight: 46),
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 13,
          vertical: 10,
        ),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: c.hair, width: 1.5),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: c.hair, width: 1.5),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: c.brand, width: 1.5),
        ),
      ),
    );
  }
}

/// A 3 px ink ring while a button has keyboard focus (clear in light and dark); [rest] otherwise.
WidgetStateProperty<BorderSide?> _ring(TubaliColors c, BorderSide? rest) =>
    WidgetStateProperty.resolveWith(
      (states) => states.contains(WidgetState.focused)
          ? BorderSide(color: c.ink, width: 3)
          : rest,
    );
