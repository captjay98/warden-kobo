import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Persists Sanctum Bearer tokens safely (Keychain/Keystore on mobile; the browser's localStorage on web, so a reload keeps the session).
class TokenStorage {
  TokenStorage({FlutterSecureStorage? storage})
    : _storage = storage ?? const FlutterSecureStorage();

  static const String _tokenKey = 'maigida_sanctum_token';
  final FlutterSecureStorage _storage;

  Future<String?> readToken() async {
    return _storage.read(key: _tokenKey);
  }

  Future<void> writeToken(String token) async {
    await _storage.write(key: _tokenKey, value: token);
  }

  Future<void> clearToken() async {
    await _storage.delete(key: _tokenKey);
  }
}

final tokenStorageProvider = Provider<TokenStorage>((ref) => TokenStorage());
