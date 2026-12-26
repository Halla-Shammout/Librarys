import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/l10n/app_strings.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/widgets/app_ui.dart';
import '../../../core/widgets/manager_form_dialog.dart';
import '../data/branch_model.dart';
import 'branch_form_dialog.dart';
import 'branches_controller.dart';

class BranchesScreen extends ConsumerStatefulWidget {
  const BranchesScreen({super.key});

  @override
  ConsumerState<BranchesScreen> createState() => _BranchesScreenState();
}

class _BranchesScreenState extends ConsumerState<BranchesScreen> {
  final _search = TextEditingController();
  String _query = '';
  int? _busyId;
  bool _creating = false;

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  String _localizedMessage(ApiException error) {
    if (error.statusCode == 401 || error.statusCode == 403)
      return error.message;
    return error.firstValidationError ?? error.message;
  }

  Future<void> _onCreate() async {
    final s = AppStrings.of(context);
    final data = await BranchFormDialog.show(context);
    if (data == null || !mounted) return;

    setState(() => _creating = true);
    try {
      await ref
          .read(branchesControllerProvider.notifier)
          .createBranch(
            phone: data.phone,
            latitude: data.latitude,
            longitude: data.longitude,
            translations: data.translations,
          );
      if (mounted) showAppSnackBar(context, s.branchCreated);
    } on ApiException catch (e) {
      if (mounted)
        showAppSnackBar(context, _localizedMessage(e), isError: true);
    } catch (_) {
      if (mounted) showAppSnackBar(context, s.errorTitle, isError: true);
    } finally {
      if (mounted) setState(() => _creating = false);
    }
  }

  Future<void> _onToggle(BranchModel branch) async {
    final s = AppStrings.of(context);
    final confirmed = await showConfirmDialog(
      context: context,
      title: branch.isActive ? s.deactivate : s.activate,
      message:
          '${branch.displayName(ref.read(localeControllerProvider).languageCode)} — '
          '${branch.isActive ? s.confirmDeactivate : s.confirmActivate}',
    );
    if (!confirmed || !mounted) return;

    setState(() => _busyId = branch.id);
    try {
      await ref
          .read(branchesControllerProvider.notifier)
          .setActive(branch.id, !branch.isActive);
      if (mounted) showAppSnackBar(context, s.branchStatusUpdated);
    } on ApiException catch (e) {
      if (mounted)
        showAppSnackBar(context, _localizedMessage(e), isError: true);
    } catch (_) {
      if (mounted) showAppSnackBar(context, s.errorTitle, isError: true);
    } finally {
      if (mounted) setState(() => _busyId = null);
    }
  }

  Future<void> _onAssignManager(BranchModel branch) async {
    final s = AppStrings.of(context);
    final data = await ManagerFormDialog.show(
      context: context,
      title: s.assignBranchManager,
    );
    if (data == null || !mounted) return;

    setState(() => _busyId = branch.id);
    try {
      await ref
          .read(branchesControllerProvider.notifier)
          .assignManager(
            branch.id,
            firstName: data.firstName,
            lastName: data.lastName,
            phone: data.phone,
            password: data.password,
          );
      if (mounted) showAppSnackBar(context, s.branchManagerAssigned);
    } on ApiException catch (e) {
      if (mounted)
        showAppSnackBar(context, _localizedMessage(e), isError: true);
    } catch (_) {
      if (mounted) showAppSnackBar(context, s.errorTitle, isError: true);
    } finally {
      if (mounted) setState(() => _busyId = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = AppStrings.of(context);
    final locale = ref.watch(localeControllerProvider).languageCode;
    final scheme = Theme.of(context).colorScheme;
    final text = Theme.of(context).textTheme;
    final asyncBranches = ref.watch(branchesControllerProvider);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Wrap(
          alignment: WrapAlignment.spaceBetween,
          crossAxisAlignment: WrapCrossAlignment.center,
          spacing: 12,
          runSpacing: 12,
          children: [
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(s.branches, style: text.headlineSmall),
                const SizedBox(height: 4),
                Text(
                  s.libraryManager,
                  style: text.bodySmall?.copyWith(
                    color: scheme.onSurfaceVariant,
                  ),
                ),
              ],
            ),
            Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                IconButton(
                  tooltip: s.refresh,
                  onPressed: () =>
                      ref.read(branchesControllerProvider.notifier).reload(),
                  icon: const Icon(Icons.refresh),
                ),
                const SizedBox(width: 8),
                AppButton(
                  label: s.addBranch,
                  icon: Icons.add_business_outlined,
                  loading: _creating,
                  onPressed: _onCreate,
                ),
              ],
            ),
          ],
        ),
        const SizedBox(height: 20),
        TextField(
          controller: _search,
          onChanged: (value) =>
              setState(() => _query = value.trim().toLowerCase()),
          decoration: InputDecoration(
            hintText: s.search,
            prefixIcon: const Icon(Icons.search),
            isDense: true,
          ),
        ),
        const SizedBox(height: 16),
        Expanded(
          child: switch (asyncBranches) {
            AsyncLoading() => const Center(child: CircularProgressIndicator()),
            AsyncError(:final error, :final stackTrace) => AppErrorView(
              message: error is ApiException ? error.message : error.toString(),
              onRetry: () {
                debugPrintStack(stackTrace: stackTrace);
                ref.read(branchesControllerProvider.notifier).reload();
              },
            ),
            AsyncData(:final value) => _buildList(
              value,
              s,
              locale,
              text,
              scheme,
            ),
          },
        ),
      ],
    );
  }

  Widget _buildList(
    List<BranchModel> branches,
    AppStrings s,
    String locale,
    TextTheme text,
    ColorScheme scheme,
  ) {
    final filtered = _query.isEmpty
        ? branches
        : branches.where((branch) {
            final haystack = [
              branch.name('ar'),
              branch.name('en'),
              branch.address('ar'),
              branch.address('en'),
              branch.phone,
              branch.coordinatesLabel,
            ].join(' ').toLowerCase();
            return haystack.contains(_query);
          }).toList();

    if (filtered.isEmpty) {
      return StatePlaceholder(
        icon: _query.isEmpty ? Icons.account_tree_outlined : Icons.search_off,
        title: _query.isEmpty ? s.noBranches : s.noSearchResults,
        subtitle: _query.isEmpty ? s.noBranchesSubtitle : null,
        actionLabel: _query.isEmpty ? s.addBranch : null,
        onAction: _query.isEmpty ? _onCreate : null,
      );
    }

    return ListView.separated(
      padding: const EdgeInsets.only(bottom: 24),
      itemCount: filtered.length,
      separatorBuilder: (_, _) => const SizedBox(height: 12),
      itemBuilder: (_, index) {
        final branch = filtered[index];
        final busy = _busyId == branch.id;
        final address = branch.address(locale);
        return Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                CircleAvatar(
                  backgroundColor: scheme.primaryContainer,
                  child: Icon(
                    Icons.account_tree_outlined,
                    color: scheme.onPrimaryContainer,
                  ),
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Flexible(
                            child: Text(
                              branch.displayName(locale),
                              style: text.titleMedium,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          const SizedBox(width: 10),
                          StatusChip(isActive: branch.isActive),
                        ],
                      ),
                      const SizedBox(height: 6),
                      Wrap(
                        spacing: 14,
                        runSpacing: 4,
                        children: [
                          if (branch.phone.isNotEmpty)
                            InfoLine(
                              icon: Icons.phone_outlined,
                              text: branch.phone,
                            ),
                          if (address.isNotEmpty)
                            InfoLine(icon: Icons.place_outlined, text: address),
                          if (branch.coordinatesLabel.isNotEmpty)
                            InfoLine(
                              icon: Icons.gps_fixed_outlined,
                              text: branch.coordinatesLabel,
                            ),
                        ],
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 12),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    OutlinedButton.icon(
                      onPressed: busy ? null : () => _onToggle(branch),
                      icon: busy
                          ? const SizedBox(
                              width: 14,
                              height: 14,
                              child: CircularProgressIndicator(strokeWidth: 2),
                            )
                          : Icon(
                              branch.isActive
                                  ? Icons.block
                                  : Icons.check_circle_outline,
                            ),
                      label: Text(branch.isActive ? s.deactivate : s.activate),
                    ),
                    FilledButton.tonalIcon(
                      onPressed: busy ? null : () => _onAssignManager(branch),
                      icon: const Icon(Icons.person_add_alt_1_outlined),
                      label: Text(s.assignManager),
                    ),
                  ],
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}
