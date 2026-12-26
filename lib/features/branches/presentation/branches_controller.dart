import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../data/branch_model.dart';
import '../data/branches_repository.dart';

class BranchesController extends AsyncNotifier<List<BranchModel>> {
  @override
  Future<List<BranchModel>> build() {
    return ref.read(branchesRepositoryProvider).getBranches();
  }

  Future<void> reload() async {
    state = const AsyncLoading();
    state = await AsyncValue.guard(
      () => ref.read(branchesRepositoryProvider).getBranches(),
    );
  }

  Future<void> createBranch({
    required String? phone,
    required double? latitude,
    required double? longitude,
    required List<Map<String, String>> translations,
  }) async {
    await ref
        .read(branchesRepositoryProvider)
        .createBranch(
          phone: phone,
          latitude: latitude,
          longitude: longitude,
          translations: translations,
        );
    await reload();
  }

  Future<void> setActive(int id, bool isActive) async {
    await ref.read(branchesRepositoryProvider).setActive(id, isActive);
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
        .read(branchesRepositoryProvider)
        .assignManager(
          id,
          firstName: firstName,
          lastName: lastName,
          phone: phone,
          password: password,
        );
  }
}

final branchesControllerProvider =
    AsyncNotifierProvider<BranchesController, List<BranchModel>>(
      BranchesController.new,
    );
