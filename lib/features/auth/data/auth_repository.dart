import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/storage/app_preferences.dart';
import '../domain/admin_role.dart';
import 'auth_api.dart';

class AuthSession {
  const AuthSession({
    this.token,
    this.role = AdminRole.unsupported,
    this.displayName,
    this.phone,
  });

  final String? token;
  final AdminRole role;
  final String? displayName;
  final String? phone;

  bool get isSignedIn => token != null && token!.isNotEmpty;
}

/// Coordinates API calls with persisted session storage.
class AuthRepository {
  AuthRepository(this._api, this._prefs);

  final AuthApi _api;
  final AppPreferences _prefs;

  AuthSession restore() {
    final token = _prefs.token;
    if (token == null || token.isEmpty) return const AuthSession();
    return AuthSession(
      token: token,
      role: AdminRole.fromApi(_prefs.role),
      displayName: _prefs.displayName,
      phone: _prefs.phone,
    );
  }

  Future<AuthSession> login({
    required String phone,
    required String password,
  }) async {
    final result = await _api.login(phone: phone, password: password);
    await _prefs.saveSession(
      token: result.token,
      role: result.role.storageKey,
      displayName: result.displayName,
      phone: result.phone ?? phone,
    );
    return AuthSession(
      token: result.token,
      role: result.role,
      displayName: result.displayName,
      phone: result.phone ?? phone,
    );
  }

  Future<void> logout() async {
    try {
      await _api.logout();
    } finally {
      // Always clear local session even if the server call fails.
      await _prefs.clearSession();
    }
  }
}

final authRepositoryProvider = Provider<AuthRepository>((ref) {
  return AuthRepository(
    ref.watch(authApiProvider),
    ref.watch(appPreferencesProvider),
  );
});
