import 'package:flutter_test/flutter_test.dart';
import 'package:library_management_admin/core/models/translated_field.dart';
import 'package:library_management_admin/features/branches/data/branch_model.dart';
import 'package:library_management_admin/features/libraries/data/library_model.dart';

void main() {
  group('TranslatedField', () {
    final list = [
      {'locale': 'ar', 'name': 'مكتبة النور', 'description': 'مكتبة عامة'},
      {
        'locale': 'en',
        'name': 'Al Noor Library',
        'description': 'Public library',
      },
    ];

    test('reads translations list with locale and fallback', () {
      expect(
        TranslatedField.text(list, field: 'name', locale: 'ar'),
        'مكتبة النور',
      );
      expect(
        TranslatedField.text(list, field: 'name', locale: 'en'),
        'Al Noor Library',
      );
      expect(
        TranslatedField.text(
          list,
          field: 'name',
          locale: 'fr',
          fallbackLocale: 'en',
        ),
        'Al Noor Library',
      );
    });

    test('also supports locale-keyed translation maps', () {
      final map = {
        'ar': {'name': 'الفرع الرئيسي'},
        'en': {'name': 'Main Branch'},
      };
      expect(
        TranslatedField.text(map, field: 'name', locale: 'en'),
        'Main Branch',
      );
    });
  });

  test('LibraryModel parses active flag and localized fields', () {
    final model = LibraryModel.fromJson({
      'id': 3,
      'phone': '0111234567',
      'email': 'library@example.com',
      'is_active': true,
      'translations': [
        {'locale': 'ar', 'name': 'مكتبة النور'},
        {'locale': 'en', 'name': 'Al Noor Library'},
      ],
    });
    expect(model.id, 3);
    expect(model.isActive, isTrue);
    expect(model.displayName('ar'), 'مكتبة النور');
    expect(model.displayName('en'), 'Al Noor Library');
  });

  test('BranchModel parses coordinates and inactive status', () {
    final model = BranchModel.fromJson({
      'id': 7,
      'is_active': 0,
      'latitude': '33.5138',
      'longitude': 36.2765,
      'translations': [
        {'locale': 'ar', 'name': 'الفرع الرئيسي', 'address': 'دمشق'},
      ],
    });
    expect(model.isActive, isFalse);
    expect(model.latitude, 33.5138);
    expect(model.coordinatesLabel, '33.51380, 36.27650');
    expect(model.address('ar'), 'دمشق');
  });
}
