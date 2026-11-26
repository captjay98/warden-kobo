import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Persists Sanctum Bearer tokens safely (Keychain/Keystore on mobile; memory/web storage on web).
class TokenStorage {
  TokenStorage({FlutterSecureStorage? storage})
      : _storage = storage ?? const FlutterSecureStorage();

  static const String _tokenKey = 'maigida_sanctum_token';
  final FlutterSecureStorage _storage;
  String? _webFallbackToken;

  Future<String?> readToken() async {
    if (kIsWeb) {
      return _webFallbackToken;
    }
    return _storage.read(key: _tokenKey);
  }

  Future<void> writeToken(String token) async {
    if (kIsWeb) {
      _webFallbackToken = token;
      return;
    }
    await _storage.write(key: _tokenKey, value: token);
  }

  Future<void> clearToken() async {
    _webFallbackToken = null;
    if (!kIsWeb) {
      await _storage.delete(key: _tokenKey);
    }
  }
}

final tokenStorageProvider = Provider<TokenStorage>((ref) => TokenStorage());
