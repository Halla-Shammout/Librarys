import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import 'branch_model.dart';

/// Library Manager endpoints: `/api/dashboard/branches`
/// and `/api/dashboard/branch-managers`.
class BranchesApi {
  BranchesApi(this._client);

  final ApiClient _client;

  Future<List<BranchModel>> list() async {
    final response = await _client.get('/api/dashboard/branches');
    return asMapList(response.data).map(BranchModel.fromJson).toList();
  }

  Future<void> create({
    required String? phone,
    required double? latitude,
    required double? longitude,
    required List<Map<String, String>> translations,
  }) async {
    await _client.post(
      '/api/dashboard/branches',
      data: {
        if (phone != null && phone.trim().isNotEmpty) 'phone': phone.trim(),
        'latitude': ?latitude,
        'longitude': ?longitude,
        'translations': translations,
      },
    );
  }

  Future<void> setActive(int branchId, bool isActive) async {
    await _client.patch(
      '/api/dashboard/branches/$branchId',
      data: {'is_active': isActive},
    );
  }

  Future<void> assignManager(
    int branchId, {
    required String firstName,
    required String lastName,
    required String phone,
    required String password,
  }) async {
    await _client.post(
      '/api/dashboard/branch-managers',
      data: {
        'first_name': firstName.trim(),
        'last_name': lastName.trim(),
        'phone': phone.trim(),
        'password': password,
        'branch_id': branchId,
      },
    );
  }
}

final branchesApiProvider = Provider<BranchesApi>((ref) {
  return BranchesApi(ref.watch(apiClientProvider));
});
