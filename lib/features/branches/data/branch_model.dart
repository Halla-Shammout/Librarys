import '../../../core/models/translated_field.dart';
import '../../../core/network/api_client.dart';

class BranchModel {
  const BranchModel({
    required this.id,
    required this.phone,
    required this.latitude,
    required this.longitude,
    required this.isActive,
    required this.translations,
    this.libraryId,
  });

  factory BranchModel.fromJson(Map<String, dynamic> json) {
    final rawId = json['id'];
    final rawLib = json['library_id'];
    final activeRaw = json['is_active'] ?? json['active'] ?? json['status'];
    final bool isActive = activeRaw is bool
        ? activeRaw
        : activeRaw is num
            ? activeRaw != 0
            : activeRaw?.toString().toLowerCase() == 'active' ||
                activeRaw?.toString() == '1' ||
                activeRaw?.toString().toLowerCase() == 'true';

    return BranchModel(
      id: rawId is int ? rawId : int.tryParse(rawId?.toString() ?? '') ?? 0,
      libraryId: rawLib == null
          ? null
          : (rawLib is int ? rawLib : int.tryParse(rawLib.toString())),
      phone: json['phone']?.toString() ?? '',
      latitude: double.tryParse((json['latitude'] ?? json['lat'])?.toString()),
      longitude: double.tryParse((json['longitude'] ?? json['lng'])?.toString()),
      isActive: isActive,
      translations: json['translations'],
    );
  }

  final int id;
  final int? libraryId;
  final String phone;
  final double? latitude;
  final double? longitude;
  final bool isActive;
  final Object? translations;

  String name(String locale) =>
      TranslatedField.text(translations, field: 'name', locale: locale);

  String address(String locale) =>
      TranslatedField.text(translations, field: 'address', locale: locale);

  String displayName(String locale) {
    final value = name(locale);
    return value.isEmpty ? '#$id' : value;
  }

  String get coordinatesLabel => (latitude != null && longitude != null)
      ? '${latitude!.toStringAsFixed(5)}, ${longitude!.toStringAsFixed(5)}'
      : '';
}
