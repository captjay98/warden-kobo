import 'package:flutter/foundation.dart';

/// Environment configuration for MaiGida Flutter clients.
/// On Flutter Web (same CloudFront origin), defaults to relative `/api/v1` (zero CORS).
/// On Android/iOS, override with `--dart-define=MAIGIDA_API_BASE=https://...`.
abstract final class AppConfig {
  static const String _definedBase = String.fromEnvironment('MAIGIDA_API_BASE');

  static String get apiBaseUrl {
    if (_definedBase.isNotEmpty) {
      return _definedBase;
    }
    if (kIsWeb) {
      return '/api/v1';
    }
    return 'http://127.0.0.1:8000/api/v1';
  }
}
