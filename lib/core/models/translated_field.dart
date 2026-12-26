import '../network/api_client.dart';

/// Helpers for the API's multilingual `translations` payload.
///
/// Accepts both shapes:
/// - `[{'locale': 'ar', 'name': '...'}, {'locale': 'en', 'name': '...'}]`
/// - `{'ar': {'name': '...'}, 'en': {'name': '...'}}`
class TranslatedField {
  static Map<String, Map<String, dynamic>> index(Object? translations) {
    final result = <String, Map<String, dynamic>>{};
    if (translations is List) {
      for (final item in translations) {
        final map = mapOf(item);
        final locale = map['locale']?.toString();
        if (locale != null && locale.isNotEmpty) {
          result[locale] = map;
        }
      }
    } else if (translations is Map) {
      translations.forEach((key, value) {
        result[key.toString()] = mapOf(value);
      });
    }
    return result;
  }

  static String text(
    Object? translations, {
    required String field,
    required String locale,
    String fallbackLocale = 'ar',
  }) {
    final entries = index(translations);
    final chosen = entries[locale] ?? entries[fallbackLocale];
    if (chosen != null && chosen[field] != null) {
      return chosen[field].toString();
    }
    for (final value in entries.values) {
      if (value[field] != null) return value[field].toString();
    }
    return '';
  }
}
