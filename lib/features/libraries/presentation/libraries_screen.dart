import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/l10n/app_strings.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/widgets/app_ui.dart';
import '../../../core/widgets/manager_form_dialog.dart';
import '../data/library_model.dart';
import 'libraries_controller.dart';
import 'library_form_dialog.dart';

class LibrariesScreen extends ConsumerStatefulWidget {
  const LibrariesScreen({super.key});

  @override
  ConsumerState<LibrariesScreen> createState() => _LibrariesScreenState();
}

class _LibrariesScreenState extends ConsumerState<LibrariesScreen> {
  final _search = TextEditingController();
  String _query = '';
  int? _busyId;
  bool _creating = false;

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  String _localizedMessage(ApiException error, AppStrings s) {
    if (error.statusCode == 401 || error.statusCode == 403) return error.message;
    return error.firstValidationError ?? error.message;
  }

  Future<void> _onCreate() async {
    final s = AppStrings.of(context);
    final data = await LibraryFormDialog.show(context);
    if (data == null || !mounted) return;

    setState(() => _creating = true);
    try {
      await ref.read(librariesControllerProvider.notifier).createLibrary(
            phone: data.phone,
            email: data.email,
            translations: data.translations,
          );
      if (mounted) showAppSnackBar(context, s.libraryCreated);
    } on ApiException catch (e) {
      if (mounted) showAppSnackBar(context, _localizedMessage(e, s), isError: true);
    } catch (_) {
      if (mounted) showAppSnackBar(context, s.errorTitle, isError: true);
    } finally {
      if (mounted) setState(() => _creating = false);
    }
  }

  Future<void> _onToggle(LibraryModel library) async {
    final s = AppStrings.of(context);
    final confirmed = await showConfirmDialog(
      context: context,
      title: library.isActive ? s.deactivate : s.activate,
      message: '${library.displayName(ref.read(localeControllerProvider).languageCode)} — '
          '${library.isActive ? s.confirmDeactivate : s.confirmActivate}',
    );
    if (!confirmed || !mounted) return;

    setState(() => _busyId = library.id);
    try {
      await ref.read(librariesControllerProvider.notifier).setActive(
            library.id,
            !library.isActive,
          );
      if (mounted) showAppSnackBar(context, s.libraryStatusUpdated);
    } on ApiException catch (e) {
      if (mounted) showAppSnackBar(context, _localizedMessage(e, s), isError: true);
    } catch (_) {
      if (mounted) showAppSnackBar(context, s.errorTitle, isError: true);
    } finally {
      if (mounted) setState(() => _busyId = null);
    }
  }

  Future<void> _onAssignManager(LibraryModel library) async {
    final s = AppStrings.of(context);
    final data = await ManagerFormDialog.show(
      context: context,
      title: s.assignLibraryManager,
    );
    if (data == null || !mounted) return;

    setState(() => _busyId = library.id);
    try {
      await ref.read(librariesControllerProvider.notifier).assignManager(
            library.id,
            firstName: data.firstName,
            lastName: data.lastName,
            phone: data.phone,
            password: data.password,
          );
      if (mounted) showAppSnackBar(context, s.libraryManagerAssigned);
    } on ApiException catch (e) {
      if (mounted) showAppSnackBar(context, _localizedMessage(e, s), isError: true);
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
    final asyncLibraries = ref.watch(librariesControllerProvider);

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
                Text(s.libraries, style: text.headlineSmall),
                const SizedBox(height: 4),
                Text(s.superAdmin, style: text.bodySmall?.copyWith(color: scheme.onSurfaceVariant)),
              ],
            ),
            Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                IconButton(
                  tooltip: s.refresh,
                  onPressed: () => ref.read(librariesControllerProvider.notifier).reload(),
                  icon: const Icon(Icons.refresh),
                ),
                const SizedBox(width: 8),
                AppButton(
                  label: s.addLibrary,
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
          onChanged: (value) => setState(() => _query = value.trim().toLowerCase()),
          decoration: InputDecoration(
            hintText: s.search,
            prefixIcon: const Icon(Icons.search),
            isDense: true,
          ),
        ),
        const SizedBox(height: 16),
        Expanded(
          child: switch (asyncLibraries) {
            AsyncLoading() => const Center(child: CircularProgressIndicator()),
            AsyncError(:final error, :final stackTrace) => AppErrorView(
                message: error is ApiException ? error.message : error.toString(),
                onRetry: () {
                  debugPrintStack(stackTrace: stackTrace);
                  ref.read(librariesControllerProvider.notifier).reload();
                },
              ),
            AsyncData(:final value) => _buildList(value, s, locale, text, scheme),
            _ => const SizedBox.shrink(),
          },
        ),
      ],
    );
  }

  Widget _buildList(
    List<LibraryModel> libraries,
    AppStrings s,
    String locale,
    TextTheme text,
    ColorScheme scheme,
  ) {
    final filtered = _query.isEmpty
        ? libraries
        : libraries.where((lib) {
            final haystack = [
              lib.name('ar'),
              lib.name('en'),
              lib.description('ar'),
              lib.description('en'),
              lib.phone,
              lib.email,
            ].join(' ').toLowerCase();
            return haystack.contains(_query);
          }).toList();

    if (filtered.isEmpty) {
      return StatePlaceholder(
        icon: _query.isEmpty ? Icons.local_library_outlined : Icons.search_off,
        title: _query.isEmpty ? s.noLibraries : s.noSearchResults,
        subtitle: _query.isEmpty ? s.noLibrariesSubtitle : null,
        actionLabel: _query.isEmpty ? s.addLibrary : null,
        onAction: _query.isEmpty ? _onCreate : null,
      );
    }

    return ListView.separated(
      padding: const EdgeInsets.only(bottom: 24),
      itemCount: filtered.length,
      separatorBuilder: (_, __) => const SizedBox(height: 12),
      itemBuilder: (_, index) {
        final lib = filtered[index];
        final busy = _busyId == lib.id;
        final description = lib.description(locale);
        return Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                CircleAvatar(
                  backgroundColor: scheme.primaryContainer,
                  child: Icon(Icons.local_library_outlined,
                      color: scheme.onPrimaryContainer),
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Flexible(
                            child: Text(lib.displayName(locale),
                                style: text.titleMedium, overflow: TextOverflow.ellipsis),
                          ),
                          const SizedBox(width: 10),
                          StatusChip(isActive: lib.isActive),
                        ],
                      ),
                      const SizedBox(height: 6),
                      Wrap(
                        spacing: 14,
                        runSpacing: 4,
                        children: [
                          if (lib.phone.isNotEmpty)
                            _InfoLine(icon: Icons.phone_outlined, text: lib.phone),
                          if (lib.email.isNotEmpty)
                            _InfoLine(icon: Icons.mail_outline, text: lib.email),
                          if (description.isNotEmpty)
                            _InfoLine(icon: Icons.notes_outlined, text: description),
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
                      onPressed: busy ? null : () => _onToggle(lib),
                      icon: busy
                          ? const SizedBox(
                              width: 14,
                              height: 14,
                              child: CircularProgressIndicator(strokeWidth: 2),
                            )
                          : Icon(lib.isActive ? Icons.block : Icons.check_circle_outline),
                      label: Text(lib.isActive ? s.deactivate : s.activate),
                    ),
                    FilledButton.tonalIcon(
                      onPressed: busy ? null : () => _onAssignManager(lib),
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

class _InfoLine extends StatelessWidget {
  const _InfoLine({required this.icon, required this.text});

  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 14, color: scheme.onSurfaceVariant),
        const SizedBox(width: 4),
        ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 320),
          child: Text(
            text,
            style: Theme.of(context).textTheme.bodySmall?.copyWith(color: scheme.onSurfaceVariant),
            overflow: TextOverflow.ellipsis,
          ),
        ),
      ],
    );
  }
}
