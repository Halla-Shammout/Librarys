import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_strings.dart';
import '../../../core/widgets/app_ui.dart';

class BranchFormData {
  const BranchFormData({
    required this.phone,
    required this.latitude,
    required this.longitude,
    required this.translations,
  });

  final String? phone;
  final double? latitude;
  final double? longitude;
  final List<Map<String, String>> translations;
}

class BranchFormDialog extends StatefulWidget {
  const BranchFormDialog({super.key});

  static Future<BranchFormData?> show(BuildContext context) {
    return showDialog<BranchFormData>(
      context: context,
      barrierDismissible: false,
      builder: (_) => const BranchFormDialog(),
    );
  }

  @override
  State<BranchFormDialog> createState() => _BranchFormDialogState();
}

class _BranchFormDialogState extends State<BranchFormDialog> {
  final _formKey = GlobalKey<FormState>();
  final _phone = TextEditingController();
  final _lat = TextEditingController();
  final _lng = TextEditingController();
  final _arName = TextEditingController();
  final _arAddress = TextEditingController();
  final _enName = TextEditingController();
  final _enAddress = TextEditingController();
  bool _submitting = false;

  @override
  void dispose() {
    for (final c in [
      _phone,
      _lat,
      _lng,
      _arName,
      _arAddress,
      _enName,
      _enAddress,
    ]) {
      c.dispose();
    }
    super.dispose();
  }

  double? _parseDouble(String value) {
    final normalized = value.trim().replaceAll(',', '.');
    return normalized.isEmpty ? null : double.tryParse(normalized);
  }

  void _submit() {
    if (!_formKey.currentState!.validate() || _submitting) return;
    setState(() => _submitting = true);

    final translations = <Map<String, String>>[];
    if (_arName.text.trim().isNotEmpty || _arAddress.text.trim().isNotEmpty) {
      translations.add({
        'locale': 'ar',
        'name': _arName.text.trim(),
        'address': _arAddress.text.trim(),
      });
    }
    if (_enName.text.trim().isNotEmpty || _enAddress.text.trim().isNotEmpty) {
      translations.add({
        'locale': 'en',
        'name': _enName.text.trim(),
        'address': _enAddress.text.trim(),
      });
    }

    Navigator.pop(
      context,
      BranchFormData(
        phone: _phone.text.trim().isEmpty ? null : _phone.text.trim(),
        latitude: _parseDouble(_lat.text),
        longitude: _parseDouble(_lng.text),
        translations: translations,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final s = AppStrings.of(context);
    return AppDialog(
      title: s.addBranch,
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
                    label: s.latitude,
                    controller: _lat,
                    keyboardType: const TextInputType.numberWithOptions(
                      decimal: true,
                      signed: true,
                    ),
                    validator: (v) =>
                        (v != null &&
                            v.trim().isNotEmpty &&
                            _parseDouble(v) == null)
                        ? s.latitude
                        : null,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: AppTextField(
                    label: s.longitude,
                    controller: _lng,
                    keyboardType: const TextInputType.numberWithOptions(
                      decimal: true,
                      signed: true,
                    ),
                    validator: (v) =>
                        (v != null &&
                            v.trim().isNotEmpty &&
                            _parseDouble(v) == null)
                        ? s.longitude
                        : null,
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
              label: s.arabicAddress,
              controller: _arAddress,
              maxLines: 2,
            ),
            const SizedBox(height: 18),
            Text(
              s.englishContent,
              style: Theme.of(context).textTheme.titleSmall,
            ),
            const SizedBox(height: 10),
            AppTextField(label: s.englishName, controller: _enName),
            const SizedBox(height: 12),
            AppTextField(
              label: s.englishAddress,
              controller: _enAddress,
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
