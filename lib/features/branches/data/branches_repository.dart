import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'branch_model.dart';
import 'branches_api.dart';

class BranchesRepository {
  BranchesRepository(this._api);

  final BranchesApi _api;

  Future<List<BranchModel>> getBranches() => _api.list();

  Future<void> createBranch({
    required String? phone,
    required double? latitude,
    required double? longitude,
    required List<Map<String, String>> translations,
  }) =>
      _api.create(
        phone: phone,
        latitude: latitude,
        longitude: longitude,
        translations: translations,
      );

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

final branchesRepositoryProvider = Provider<BranchesRepository>((ref) {
  return BranchesRepository(ref.watch(branchesApiProvider));
});
