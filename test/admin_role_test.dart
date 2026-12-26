import 'package:flutter_test/flutter_test.dart';
import 'package:library_management_admin/features/auth/domain/admin_role.dart';

void main() {
  test('parses supported admin roles from API strings', () {
    expect(AdminRole.fromApi('super_admin'), AdminRole.superAdmin);
    expect(AdminRole.fromApi('library_manager'), AdminRole.libraryManager);
    expect(AdminRole.fromApi('library_admin'), AdminRole.libraryManager);
    expect(AdminRole.fromApi('SUPER-ADMIN'), AdminRole.superAdmin);
  });

  test('rejects branch managers, borrowers and guests', () {
    expect(AdminRole.fromApi('branch_manager'), AdminRole.unsupported);
    expect(AdminRole.fromApi('user'), AdminRole.unsupported);
    expect(AdminRole.fromApi(null), AdminRole.unsupported);
    expect(
      AdminRole.fromApi(['branch_manager', 'library_manager']),
      AdminRole.libraryManager,
    );
  });

  test('storage keys match backend role naming', () {
    expect(AdminRole.superAdmin.storageKey, 'super_admin');
    expect(AdminRole.libraryManager.storageKey, 'library_manager');
  });
}
