import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../data/libraries_repository.dart';
import '../data/library_model.dart';

class LibrariesController extends AsyncNotifier<List<LibraryModel>> {
  @override
  Future<List<LibraryModel>> build() {
    return ref.read(librariesRepositoryProvider).getLibraries();
  }

  Future<void> reload() async {
    state = const AsyncLoading();
    state = await AsyncValue.guard(
      () => ref.read(librariesRepositoryProvider).getLibraries(),
    );
  }

  Future<void> createLibrary({
    required String? phone,
    required String? email,
    required List<Map<String, String>> translations,
  }) async {
    await ref
        .read(librariesRepositoryProvider)
        .createLibrary(phone: phone, email: email, translations: translations);
    await reload();
  }

  Future<void> setActive(int id, bool isActive) async {
    await ref.read(librariesRepositoryProvider).setActive(id, isActive);
    await reload();
  }

  Future<void> assignManager(
    int id, {
    required String firstName,
    required String lastName,
    required String phone,
    required String password,
  }) async {
    await ref
        .read(librariesRepositoryProvider)
        .assignManager(
          id,
          firstName: firstName,
          lastName: lastName,
          phone: phone,
          password: password,
        );
  }
}

final librariesControllerProvider =
    AsyncNotifierProvider<LibrariesController, List<LibraryModel>>(
      LibrariesController.new,
    );
