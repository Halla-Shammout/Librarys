import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import 'library_model.dart';

/// Super Admin endpoints under `/api/dashboard/admin/libraries`.
class LibrariesApi {
  LibrariesApi(this._client);

  final ApiClient _client;

  Future<List<LibraryModel>> list() async {
    final response = await _client.get('/api/dashboard/admin/libraries');
    return asMapList(response.data).map(LibraryModel.fromJson).toList();
  }

  Future<LibraryModel> create({
    required String? phone,
    required String? email,
    required List<Map<String, String>> translations,
  }) async {
    final body = <String, dynamic>{
      'translations': translations,
      if (phone != null && phone.trim().isNotEmpty) 'phone': phone.trim(),
      if (email != null && email.trim().isNotEmpty) 'email': email.trim(),
    };
    final response = await _client.post(
      '/api/dashboard/admin/libraries',
      data: body,
    );
    final map = asMap(response.data);
    return map.isEmpty
        ? LibraryModel.fromJson(body)
        : LibraryModel.fromJson(map);
  }

  Future<void> setActive(int libraryId, bool isActive) async {
    await _client.patch(
      '/api/dashboard/admin/libraries/$libraryId',
      data: {'is_active': isActive},
    );
  }

  Future<void> assignManager(
    int libraryId, {
    required String firstName,
    required String lastName,
    required String phone,
    required String password,
  }) async {
    await _client.post(
      '/api/dashboard/admin/libraries/$libraryId/manager',
      data: {
        'first_name': firstName.trim(),
        'last_name': lastName.trim(),
        'phone': phone.trim(),
        'password': password,
      },
    );
  }
}

final librariesApiProvider = Provider<LibrariesApi>((ref) {
  return LibrariesApi(ref.watch(apiClientProvider));
});
