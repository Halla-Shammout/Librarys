/// Roles supported by this dashboard (Branch Admin / User / Guest are out of scope).
enum AdminRole {
  superAdmin,
  libraryManager,
  unsupported;

  static AdminRole fromApi(Object? raw) {
    if (raw is List) {
      for (final item in raw) {
        final parsed = fromApi(item);
        if (parsed != unsupported) return parsed;
      }
      return unsupported;
    }
    if (raw is Map) {
      return fromApi(raw['name'] ?? raw['slug'] ?? raw['role']);
    }
    final value = raw?.toString().toLowerCase().replaceAll(
      RegExp(r'[\s-]'),
      '_',
    );
    switch (value) {
      case 'super_admin':
      case 'superadmin':
      case 'super':
        return AdminRole.superAdmin;
      case 'library_manager':
      case 'librarymanager':
      case 'library_admin':
      case 'libraryadmin':
      case 'librarian':
      case 'manager':
        return AdminRole.libraryManager;
      default:
        return AdminRole.unsupported;
    }
  }

  String get storageKey => switch (this) {
    AdminRole.superAdmin => 'super_admin',
    AdminRole.libraryManager => 'library_manager',
    AdminRole.unsupported => 'unsupported',
  };
}
