import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_strings.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/app_ui.dart';
import '../../auth/domain/admin_role.dart';
import '../../auth/presentation/auth_controller.dart';

/// Responsive dashboard frame shared by Super Admin and Library Manager.
/// Wide screens get a NavigationRail; compact screens get a Drawer.
class DashboardShell extends ConsumerWidget {
  const DashboardShell({super.key, required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final s = AppStrings.of(context);
    final auth = ref.watch(authControllerProvider);
    final themeMode = ref.watch(themeModeControllerProvider);
    final scheme = Theme.of(context).colorScheme;
    final isSuperAdmin = auth.role == AdminRole.superAdmin;
    final title = isSuperAdmin ? s.libraries : s.branches;
    final roleLabel = isSuperAdmin ? s.superAdmin : s.libraryManager;
    final icon = isSuperAdmin
        ? Icons.local_library_outlined
        : Icons.account_tree_outlined;
    final width = MediaQuery.sizeOf(context).width;
    final showRail = width >= 900;

    final railDestinations = <NavigationRailDestination>[
      NavigationRailDestination(icon: Icon(icon), label: Text(title)),
    ];
    final drawerDestinations = <NavigationDrawerDestination>[
      NavigationDrawerDestination(icon: Icon(icon), label: Text(title)),
    ];

    Future<void> onLogout() async {
      final confirmed = await showConfirmDialog(
        context: context,
        title: s.logout,
        message: s.logoutConfirm,
      );
      if (confirmed && context.mounted) {
        await ref.read(authControllerProvider.notifier).logout();
      }
    }

    return Scaffold(
      appBar: AppBar(
        title: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.local_library),
            const SizedBox(width: 10),
            Text(s.appName),
          ],
        ),
        actions: [
          if (auth.displayName != null || auth.phone != null)
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 8),
              child: Center(
                child: Text(
                  auth.displayName ?? auth.phone!,
                  style: Theme.of(context).textTheme.bodySmall,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ),
          Container(
            margin: const EdgeInsets.symmetric(vertical: 10, horizontal: 4),
            padding: const EdgeInsets.symmetric(horizontal: 10),
            decoration: BoxDecoration(
              color: scheme.primaryContainer,
              borderRadius: BorderRadius.circular(999),
            ),
            child: Center(
              child: Text(
                roleLabel,
                style: TextStyle(
                  color: scheme.onPrimaryContainer,
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
          ),
          IconButton(
            tooltip: s.language,
            onPressed: () =>
                ref.read(localeControllerProvider.notifier).toggle(),
            icon: const Icon(Icons.translate),
          ),
          IconButton(
            tooltip: s.theme,
            onPressed: () =>
                ref.read(themeModeControllerProvider.notifier).toggle(),
            icon: Icon(
              themeMode == ThemeMode.dark
                  ? Icons.light_mode_outlined
                  : Icons.dark_mode_outlined,
            ),
          ),
          IconButton(
            tooltip: s.logout,
            onPressed: onLogout,
            icon: const Icon(Icons.logout_outlined),
          ),
          const SizedBox(width: 8),
        ],
      ),
      drawer: showRail
          ? null
          : Drawer(
              child: SafeArea(
                child: Column(
                  children: [
                    ListTile(
                      leading: const Icon(Icons.local_library),
                      title: Text(
                        s.appName,
                        style: Theme.of(context).textTheme.titleMedium,
                      ),
                      subtitle: Text(roleLabel),
                    ),
                    const Divider(),
                    NavigationDrawer(
                      selectedIndex: 0,
                      onDestinationSelected: (_) => Navigator.pop(context),
                      children: drawerDestinations,
                    ),
                  ],
                ),
              ),
            ),
      body: Row(
        children: [
          if (showRail)
            NavigationRail(
              extended: width >= 1200,
              selectedIndex: 0,
              onDestinationSelected: (_) {},
              leading: Padding(
                padding: const EdgeInsets.only(top: 16, bottom: 24),
                child: Icon(Icons.local_library, color: scheme.primary),
              ),
              destinations: railDestinations,
            ),
          if (showRail) const VerticalDivider(width: 1),
          Expanded(
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 1280),
                child: Padding(padding: const EdgeInsets.all(24), child: child),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
