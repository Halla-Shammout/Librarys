import '../../../core/models/translated_field.dart';
import '../../../core/network/api_client.dart';

class LibraryModel {
  const LibraryModel({
    required this.id,
    required this.phone,
    required this.email,
    required this.isActive,
    required this.translations,
    this.createdAt,
  });

  factory LibraryModel.fromJson(Map<String, dynamic> json) {
    final rawId = json['id'];
    final activeRaw = json['is_active'] ?? json['active'] ?? json['status'];
    final bool isActive = activeRaw is bool
        ? activeRaw
        : activeRaw is num
            ? activeRaw != 0
            : activeRaw?.toString().toLowerCase() == 'active' ||
                activeRaw?.toString() == '1' ||
                activeRaw?.toString().toLowerCase() == 'true';

    return LibraryModel(
      id: rawId is int ? rawId : int.tryParse(rawId?.toString() ?? '') ?? 0,
      phone: json['phone']?.toString() ?? '',
      email: json['email']?.toString() ?? '',
      isActive: isActive,
      translations: json['translations'],
      createdAt: json['created_at']?.toString(),
    );
  }

  final int id;
  final String phone;
  final String email;
  final bool isActive;
  final Object? translations;
  final String? createdAt;

  String name(String locale) =>
      TranslatedField.text(translations, field: 'name', locale: locale);

  String description(String locale) =>
      TranslatedField.text(translations, field: 'description', locale: locale);

  String displayName(String locale) {
    final value = name(locale);
    return value.isEmpty ? '#$id' : value;
  }
}
