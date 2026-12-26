import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'libraries_api.dart';
import 'library_model.dart';

/// Thin repository isolating the UI/state layer from endpoint details.
class LibrariesRepository {
  LibrariesRepository(this._api);

  final LibrariesApi _api;

  Future<List<LibraryModel>> getLibraries() => _api.list();

  Future<void> createLibrary({
    required String? phone,
    required String? email,
    required List<Map<String, String>> translations,
  }) =>
      _api.create(phone: phone, email: email, translations: translations);

  Future<void> setActive(int id, bool isActive) => _api.setActive(id, isActive);

  Future<void> assignManager(
    int id, {
    required String firstName,
    required String lastName,
    required String phone,
    required String password,
  }) =>
      _api.assignManager(
        id,
        firstName: firstName,
        lastName: lastName,
        phone: phone,
        password: password,
      );
}

final librariesRepositoryProvider = Provider<LibrariesRepository>((ref) {
  return LibrariesRepository(ref.watch(librariesApiProvider));
});
