import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';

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
      colorScheme: scheme,
      scaffoldBackgroundColor: TubaliTokens.ground,
      fontFamily: 'Hanken Grotesk',
      textTheme: const TextTheme(
        displaySmall: AppTextStyles.display,
        headlineSmall: AppTextStyles.heading,
        titleMedium: AppTextStyles.title,
        bodyMedium: AppTextStyles.body,
        bodySmall: AppTextStyles.caption,
      ),
      appBarTheme: const AppBarTheme(
        backgroundColor: TubaliTokens.ground,
        foregroundColor: TubaliTokens.ink,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
      ),
      cardTheme: CardThemeData(
        color: TubaliTokens.paper,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(TubaliTokens.rMd),
          side: const BorderSide(color: TubaliTokens.hair),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: TubaliTokens.brand,
          foregroundColor: TubaliTokens.onBrand,
          minimumSize: const Size.fromHeight(TubaliTokens.primaryCtaHeight),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(TubaliTokens.rMd),
          ),
          textStyle: const TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: TubaliTokens.ink,
          side: const BorderSide(color: TubaliTokens.edge),
          minimumSize: const Size.fromHeight(TubaliTokens.minTap),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(TubaliTokens.rMd),
          ),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: TubaliTokens.paper,
        contentPadding: const EdgeInsets.symmetric(
          horizontal: TubaliTokens.s4,
          vertical: TubaliTokens.s3,
        ),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(TubaliTokens.rMd),
          borderSide: const BorderSide(color: TubaliTokens.hair),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(TubaliTokens.rMd),
          borderSide: const BorderSide(color: TubaliTokens.hair),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(TubaliTokens.rMd),
          borderSide: const BorderSide(color: TubaliTokens.brand, width: 1.5),
        ),
      ),
    );
  }
}
