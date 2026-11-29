import 'package:flutter/foundation.dart';

/// Environment configuration for MaiGida Flutter clients.
///
/// Dart-defines (pass with `--dart-define=NAME=value`):
/// - `MAIGIDA_API_BASE`: the API base, for example `https://sandbox.example.invalid/api/v1`.
///   On Flutter Web the default is the relative `/api/v1` (same origin, no CORS, works over https).
/// - `MAIGIDA_ALLOW_CLEARTEXT_LOCAL=true`: lets a RELEASE build use `http://` on a loopback host
///   (127.0.0.1, localhost, 10.0.2.2) for a local rehearsal. Any other `http://` host is always refused in release.
abstract final class AppConfig {
  static const String _definedBase = String.fromEnvironment('MAIGIDA_API_BASE');
  static const bool _allowCleartextLocal = bool.fromEnvironment(
    'MAIGIDA_ALLOW_CLEARTEXT_LOCAL',
  );

  static String get apiBaseUrl => resolveApiBase(
    defined: _definedBase,
    web: kIsWeb,
    release: kReleaseMode,
    allowCleartextLocal: _allowCleartextLocal,
  );

  /// The base to use, or a [StateError] with a plain message when a release build would send traffic over http.
  @visibleForTesting
  static String resolveApiBase({
    required String defined,
    required bool web,
    required bool release,
    required bool allowCleartextLocal,
  }) {
    final base = defined.isNotEmpty
        ? defined
        : (web ? '/api/v1' : 'http://127.0.0.1:8000/api/v1');
    if (release && base.toLowerCase().startsWith('http://')) {
      final host = Uri.tryParse(base)?.host ?? '';
      final loopback = const {'127.0.0.1', 'localhost', '10.0.2.2'}.contains(host);
      if (!(loopback && allowCleartextLocal)) {
        throw StateError(
          'This release build would talk to $base over plain http. '
          'Build it with --dart-define=MAIGIDA_API_BASE=https://your-host/api/v1. '
          '(For a local rehearsal only: add --dart-define=MAIGIDA_ALLOW_CLEARTEXT_LOCAL=true with a localhost address.)',
        );
      }
    }

    return base;
  }
}
