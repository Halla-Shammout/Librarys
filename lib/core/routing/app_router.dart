import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../features/auth/domain/admin_role.dart';
import '../../features/auth/presentation/auth_controller.dart';
import '../../features/auth/presentation/login_screen.dart';
import '../../features/branches/presentation/branches_screen.dart';
import '../../features/libraries/presentation/libraries_screen.dart';
import '../../features/shell/presentation/dashboard_shell.dart';
import '../l10n/app_strings.dart';
import '../widgets/app_ui.dart';

/// Single-entry dashboard router with role-based guards.
/// Branch Admin / User / Guest cannot enter this dashboard.
GoRouter createAppRouter(WidgetRef ref) {
  return GoRouter(
    initialLocation: '/login',
    redirect: (context, state) {
      final auth = ref.read(authControllerProvider);
      final location = state.matchedLocation;

      if (!auth.isSignedIn) {
        return location == '/login' ? null : '/login';
      }
      if (auth.role == AdminRole.unsupported) {
        return location == '/unauthorized' ? null : '/unauthorized';
      }

      final home = auth.role == AdminRole.superAdmin
          ? '/libraries'
          : '/branches';
      if (location == '/' ||
          location == '/login' ||
          location == '/unauthorized') {
        return home;
      }
      // Prevent cross-role navigation via URL.
      if (location != home) return home;
      return null;
    },
    routes: [
      GoRoute(path: '/login', builder: (_, _) => const LoginScreen()),
      GoRoute(
        path: '/unauthorized',
        builder: (_, _) => const UnauthorizedScreen(),
      ),
      ShellRoute(
        builder: (context, state, child) => DashboardShell(child: child),
        routes: [
          GoRoute(
            path: '/libraries',
            builder: (_, _) => const LibrariesScreen(),
          ),
          GoRoute(path: '/branches', builder: (_, _) => const BranchesScreen()),
        ],
      ),
    ],
    errorBuilder: (context, state) => const UnauthorizedScreen(),
  );
}

class UnauthorizedScreen extends ConsumerWidget {
  const UnauthorizedScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final s = AppStrings.of(context);
    return Scaffold(
      body: Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.lock_outline, size: 56),
              const SizedBox(height: 16),
              Text(
                s.unauthorizedTitle,
                style: Theme.of(context).textTheme.headlineSmall,
              ),
              const SizedBox(height: 8),
              Text(s.unauthorizedDesc, textAlign: TextAlign.center),
              const SizedBox(height: 24),
              AppButton(
                label: s.logout,
                icon: Icons.logout_outlined,
                onPressed: () =>
                    ref.read(authControllerProvider.notifier).logout(),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
