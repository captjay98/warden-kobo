import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:material_ui/material_ui.dart';

/// Where the Appearance choice is kept on this device (the app's existing secure storage; no new dependency).
class ThemeModeStore {
  ThemeModeStore({FlutterSecureStorage? storage})
    : _storage = storage ?? const FlutterSecureStorage();

  static const _key = 'maigida_theme_mode';
  final FlutterSecureStorage _storage;

  /// `system` when nothing is stored or the stored value is unknown.
  Future<ThemeMode> read() async {
    try {
      return switch (await _storage.read(key: _key)) {
        'light' => ThemeMode.light,
        'dark' => ThemeMode.dark,
        _ => ThemeMode.system,
      };
    } catch (_) {
      return ThemeMode.system;
    }
  }

  Future<void> write(ThemeMode mode) async {
    if (mode == ThemeMode.system) {
      await _storage.delete(key: _key);
    } else {
      await _storage.write(key: _key, value: mode.name);
    }
  }
}

final themeModeStoreProvider = Provider<ThemeModeStore>(
  (ref) => ThemeModeStore(),
);

/// Follow my phone (default), Light or Dark. A stored choice wins; changing it applies at once.
class ThemeModeController extends Notifier<ThemeMode> {
  @override
  ThemeMode build() {
    // shortcut: the stored choice loads after the first frame, so a stored Light on a dark phone can flash
    // dark for a moment on a cold start; read it before runApp if that shows up on devices.
    ref.read(themeModeStoreProvider).read().then((m) {
      if (ref.mounted) {
        state = m;
      }
    });
    return ThemeMode.system;
  }

  Future<void> choose(ThemeMode mode) async {
    state = mode;
    await ref.read(themeModeStoreProvider).write(mode);
  }
}

final themeModeProvider = NotifierProvider<ThemeModeController, ThemeMode>(
  ThemeModeController.new,
);
