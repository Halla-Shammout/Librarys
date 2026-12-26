import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../domain/admin_role.dart';

class AuthResult {
  const AuthResult({
    required this.token,
    required this.role,
    this.displayName,
    this.phone,
  });

  final String token;
  final AdminRole role;
  final String? displayName;
  final String? phone;
}

/// Talks only to `/api/dashboard/auth`-equivalent endpoints:
/// `POST /api/dashboard/login` and `POST /api/dashboard/logout`.
class AuthApi {
  AuthApi(this._client);

  final ApiClient _client;

  Future<AuthResult> login({
    required String phone,
    required String password,
  }) async {
    final response = await _client.post(
      '/api/dashboard/login',
      data: {'phone': phone, 'password': password},
    );

    final root = mapOf(response.data);
    final data = mapOf(root['data']);
    final token =
        (root['token'] ??
                root['access_token'] ??
                data['token'] ??
                data['access_token'])
            ?.toString();

    if (token == null || token.isEmpty) {
      throw const ApiException(
        message: 'Login response did not include a token.',
      );
    }

    final user = mapOf(root['user']);
    final nestedUser = user.isNotEmpty ? user : mapOf(data['user']);
    final roleRaw =
        nestedUser['role'] ??
        nestedUser['roles'] ??
        nestedUser['type'] ??
        root['role'] ??
        data['role'] ??
        root['type'];

    final first = nestedUser['first_name']?.toString();
    final last = nestedUser['last_name']?.toString();
    final displayName =
        [first, last].where((e) => e != null && e.isNotEmpty).join(' ').isEmpty
        ? nestedUser['name']?.toString()
        : [first, last].where((e) => e != null && e.isNotEmpty).join(' ');

    return AuthResult(
      token: token,
      role: AdminRole.fromApi(roleRaw),
      displayName: (displayName == null || displayName.isEmpty)
          ? null
          : displayName,
      phone: (nestedUser['phone'] ?? root['phone'] ?? phone)?.toString(),
    );
  }

  Future<void> logout() async {
    await _client.post('/api/dashboard/logout');
  }
}

final authApiProvider = Provider<AuthApi>((ref) {
  return AuthApi(ref.watch(apiClientProvider));
});
