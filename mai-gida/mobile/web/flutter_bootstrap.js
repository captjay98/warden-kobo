{{flutter_js}}
{{flutter_build_config}}

// Everything from this origin (MG-R13, font-src 'self'): the engine is bundled by --no-web-resources-cdn, and fallback
// fonts, if a glyph is missing from the bundled faces, are looked up under the app's own path instead of fonts.gstatic.com.
_flutter.loader.load({
  config: {
    fontFallbackBaseUrl: 'assets/fonts/fallback/',
  },
});
