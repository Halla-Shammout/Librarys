import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_strings.dart';
import '../../../core/widgets/app_ui.dart';

class LibraryFormData {
  const LibraryFormData({
    required this.phone,
    required this.email,
    required this.translations,
  });

  final String? phone;
  final String? email;
  final List<Map<String, String>> translations;
}

class LibraryFormDialog extends StatefulWidget {
  const LibraryFormDialog({super.key});

  static Future<LibraryFormData?> show(BuildContext context) {
    return showDialog<LibraryFormData>(
      context: context,
      barrierDismissible: false,
      builder: (_) => const LibraryFormDialog(),
    );
  }

  @override
  State<LibraryFormDialog> createState() => _LibraryFormDialogState();
}

class _LibraryFormDialogState extends State<LibraryFormDialog> {
  final _formKey = GlobalKey<FormState>();
  final _phone = TextEditingController();
  final _email = TextEditingController();
  final _arName = TextEditingController();
  final _arDesc = TextEditingController();
  final _enName = TextEditingController();
  final _enDesc = TextEditingController();
  bool _submitting = false;

  @override
  void dispose() {
    for (final c in [_phone, _email, _arName, _arDesc, _enName, _enDesc]) {
      c.dispose();
    }
    super.dispose();
  }

  void _submit() {
    if (!_formKey.currentState!.validate() || _submitting) return;
    setState(() => _submitting = true);

    final translations = <Map<String, String>>[];
    if (_arName.text.trim().isNotEmpty || _arDesc.text.trim().isNotEmpty) {
      translations.add({
        'locale': 'ar',
        'name': _arName.text.trim(),
        'description': _arDesc.text.trim(),
      });
    }
    if (_enName.text.trim().isNotEmpty || _enDesc.text.trim().isNotEmpty) {
      translations.add({
        'locale': 'en',
        'name': _enName.text.trim(),
        'description': _enDesc.text.trim(),
      });
    }

    Navigator.pop(
      context,
      LibraryFormData(
        phone: _phone.text.trim().isEmpty ? null : _phone.text.trim(),
        email: _email.text.trim().isEmpty ? null : _email.text.trim(),
        translations: translations,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final s = AppStrings.of(context);
    return AppDialog(
      title: s.addLibrary,
      child: Form(
        key: _formKey,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Row(
              children: [
                Expanded(
                  child: AppTextField(
                    label: s.phoneOptional,
                    controller: _phone,
                    keyboardType: TextInputType.phone,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: AppTextField(
                    label: s.email,
                    controller: _email,
                    keyboardType: TextInputType.emailAddress,
                    validator: (v) {
                      if (v == null || v.trim().isEmpty) return null;
                      if (!v.contains('@')) return s.email;
                      return null;
                    },
                  ),
                ),
              ],
            ),
            const SizedBox(height: 18),
            Text(
              s.arabicContent,
              style: Theme.of(context).textTheme.titleSmall,
            ),
            const SizedBox(height: 10),
            AppTextField(
              label: s.arabicName,
              controller: _arName,
              textInputAction: TextInputAction.next,
              validator: (v) {
                if ((v?.trim().isEmpty ?? true) &&
                    _enName.text.trim().isEmpty) {
                  return s.requiredField;
                }
                return null;
              },
            ),
            const SizedBox(height: 12),
            AppTextField(
              label: s.arabicDescription,
              controller: _arDesc,
              maxLines: 2,
            ),
            const SizedBox(height: 18),
            Text(
              s.englishContent,
              style: Theme.of(context).textTheme.titleSmall,
            ),
            const SizedBox(height: 10),
            AppTextField(
              label: s.englishName,
              controller: _enName,
              textInputAction: TextInputAction.next,
            ),
            const SizedBox(height: 12),
            AppTextField(
              label: s.englishDescription,
              controller: _enDesc,
              maxLines: 2,
            ),
            const SizedBox(height: 20),
            Row(
              mainAxisAlignment: MainAxisAlignment.end,
              children: [
                TextButton(
                  onPressed: () => Navigator.pop(context),
                  child: Text(s.cancel),
                ),
                const SizedBox(width: 8),
                AppButton(
                  label: s.create,
                  icon: Icons.add,
                  loading: _submitting,
                  onPressed: _submit,
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
