import 'package:material_ui/material_ui.dart';

import '../l10n/app_strings.dart';
import 'app_ui.dart';

class ManagerFormData {
  const ManagerFormData({
    required this.firstName,
    required this.lastName,
    required this.phone,
    required this.password,
  });

  final String firstName;
  final String lastName;
  final String phone;
  final String password;
}

/// Shared dialog for "Assign Library Manager" and "Assign Branch Manager".
class ManagerFormDialog extends StatefulWidget {
  const ManagerFormDialog({super.key, required this.title});

  final String title;

  static Future<ManagerFormData?> show({
    required BuildContext context,
    required String title,
  }) {
    return showDialog<ManagerFormData>(
      context: context,
      barrierDismissible: false,
      builder: (_) => ManagerFormDialog(title: title),
    );
  }

  @override
  State<ManagerFormDialog> createState() => _ManagerFormDialogState();
}

class _ManagerFormDialogState extends State<ManagerFormDialog> {
  final _formKey = GlobalKey<FormState>();
  final _first = TextEditingController();
  final _last = TextEditingController();
  final _phone = TextEditingController();
  final _password = TextEditingController();
  final _confirm = TextEditingController();
  bool _obscure = true;
  bool _submitting = false;

  @override
  void dispose() {
    _first.dispose();
    _last.dispose();
    _phone.dispose();
    _password.dispose();
    _confirm.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate() || _submitting) return;
    setState(() => _submitting = true);
    // Returning closes the dialog; the parent performs the API call and shows errors.
    if (mounted) {
      Navigator.pop(
        context,
        ManagerFormData(
          firstName: _first.text,
          lastName: _last.text,
          phone: _phone.text,
          password: _password.text,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = AppStrings.of(context);
    return AppDialog(
      title: widget.title,
      subtitle: s.managerCredentials,
      child: Form(
        key: _formKey,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Row(
              children: [
                Expanded(
                  child: AppTextField(
                    label: s.firstName,
                    controller: _first,
                    validator: (v) => (v == null || v.trim().isEmpty)
                        ? s.requiredField
                        : null,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: AppTextField(
                    label: s.lastName,
                    controller: _last,
                    validator: (v) => (v == null || v.trim().isEmpty)
                        ? s.requiredField
                        : null,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),
            AppTextField(
              label: s.phone,
              hint: s.phoneHint,
              controller: _phone,
              keyboardType: TextInputType.phone,
              validator: (v) =>
                  (v == null || v.trim().isEmpty) ? s.requiredField : null,
            ),
            const SizedBox(height: 14),
            AppTextField(
              label: s.managerPassword,
              controller: _password,
              obscureText: _obscure,
              suffixIcon: IconButton(
                onPressed: () => setState(() => _obscure = !_obscure),
                icon: Icon(
                  _obscure
                      ? Icons.visibility_outlined
                      : Icons.visibility_off_outlined,
                ),
              ),
              validator: (v) =>
                  (v == null || v.isEmpty) ? s.requiredField : null,
            ),
            const SizedBox(height: 14),
            AppTextField(
              label: s.password,
              controller: _confirm,
              obscureText: _obscure,
              validator: (v) => v != _password.text ? s.passwordMismatch : null,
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
                  label: s.assignManager,
                  icon: Icons.person_add_alt_1_outlined,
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
