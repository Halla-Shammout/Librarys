import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Provided by `main()` after `SharedPreferences.getInstance()` completes.
final sharedPreferencesProvider = Provider<SharedPreferences>((ref) {
  throw UnimplementedError(
    'sharedPreferencesProvider must be overridden in main() before runApp.',
  );
});

/// Small, synchronous wrapper around persisted key/value settings.
/// Keeps session + UI preferences in one place for Web and Windows.
class AppPreferences {
  AppPreferences(this._prefs);

  final SharedPreferences _prefs;

  static const _tokenKey = 'auth_token';
  static const _roleKey = 'auth_role';
  static const _nameKey = 'auth_display_name';
  static const _phoneKey = 'auth_phone';
  static const _localeKey = 'app_locale';
  static const _themeKey = 'app_theme'; // 'light' | 'dark' | 'system'

  String? get token => _prefs.getString(_tokenKey);
  String? get role => _prefs.getString(_roleKey);
  String? get displayName => _prefs.getString(_nameKey);
  String? get phone => _prefs.getString(_phoneKey);

  Future<void> saveSession({
    required String token,
    required String role,
    String? displayName,
    String? phone,
  }) async {
    await Future.wait([
      _prefs.setString(_tokenKey, token),
      _prefs.setString(_roleKey, role),
      if (displayName != null) _prefs.setString(_nameKey, displayName),
      if (phone != null) _prefs.setString(_phoneKey, phone),
    ]);
  }

  Future<void> clearSession() async {
    await Future.wait([
      _prefs.remove(_tokenKey),
      _prefs.remove(_roleKey),
      _prefs.remove(_nameKey),
      _prefs.remove(_phoneKey),
    ]);
  }

  String get locale => _prefs.getString(_localeKey) ?? 'ar';
  Future<void> setLocale(String value) => _prefs.setString(_localeKey, value);

  String get themeMode => _prefs.getString(_themeKey) ?? 'system';
  Future<void> setThemeMode(String value) => _prefs.setString(_themeKey, value);
}

final appPreferencesProvider = Provider<AppPreferences>((ref) {
  return AppPreferences(ref.watch(sharedPreferencesProvider));
});
