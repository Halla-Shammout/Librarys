import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../storage/app_preferences.dart';

/// Lightweight, strongly typed bilingual catalog (no code generation needed).
class AppStrings {
  AppStrings(this.locale);

  final Locale locale;

  bool get isArabic => locale.languageCode == 'ar';

  static const supportedLocales = [Locale('ar'), Locale('en')];

  static AppStrings of(BuildContext context) {
    final locale = Localizations.maybeLocaleOf(context);
    final isAr = locale != null
        ? locale.languageCode == 'ar'
        : Directionality.of(context) == TextDirection.rtl;
    return AppStrings(isAr ? const Locale('ar') : const Locale('en'));
  }

  String _t(String ar, String en) => isArabic ? ar : en;

  String get appName => _t('إدارة المكتبات', 'Library Admin');
  String get loginTitle => _t('تسجيل الدخول', 'Sign in');
  String get loginSubtitle => _t(
    'لوحة تحكم المدير العام ومدير المكتبة',
    'Super Admin & Library Manager dashboard',
  );
  String get phone => _t('رقم الهاتف', 'Phone number');
  String get password => _t('كلمة المرور', 'Password');
  String get phoneHint => _t('مثال: 0991234567', 'e.g. 0991234567');
  String get passwordHint => _t('أدخل كلمة المرور', 'Enter your password');
  String get signIn => _t('دخول', 'Sign in');
  String get signingIn => _t('جارٍ تسجيل الدخول...', 'Signing in...');
  String get showPassword => _t('إظهار كلمة المرور', 'Show password');
  String get hidePassword => _t('إخفاء كلمة المرور', 'Hide password');
  String get logout => _t('تسجيل الخروج', 'Sign out');
  String get logoutConfirm =>
      _t('هل أنت متأكد من تسجيل الخروج؟', 'Are you sure you want to sign out?');
  String get requiredField => _t('هذا الحقل مطلوب', 'This field is required');
  String get passwordMismatch =>
      _t('كلمتا المرور غير متطابقتين', 'Passwords do not match');
  String get apiBaseUrlNote => _t('الخادم: ', 'Server: ');

  String get superAdmin => _t('المدير العام', 'Super Admin');
  String get libraryManager => _t('مدير المكتبة', 'Library Manager');
  String get role => _t('الدور', 'Role');

  String get libraries => _t('المكتبات', 'Libraries');
  String get branches => _t('الفروع', 'Branches');
  String get addLibrary => _t('إضافة مكتبة', 'Add library');
  String get addBranch => _t('إضافة فرع', 'Add branch');
  String get create => _t('إنشاء', 'Create');
  String get cancel => _t('إلغاء', 'Cancel');
  String get close => _t('إغلاق', 'Close');
  String get confirm => _t('تأكيد', 'Confirm');
  String get save => _t('حفظ', 'Save');
  String get refresh => _t('تحديث', 'Refresh');
  String get search => _t('بحث...', 'Search...');
  String get actions => _t('الإجراءات', 'Actions');
  String get status => _t('الحالة', 'Status');
  String get active => _t('نشط', 'Active');
  String get inactive => _t('غير نشط', 'Inactive');
  String get activate => _t('تفعيل', 'Activate');
  String get deactivate => _t('تعطيل', 'Deactivate');
  String get confirmActivate =>
      _t('هل تريد تفعيل هذا العنصر؟', 'Activate this item?');
  String get confirmDeactivate =>
      _t('هل تريد تعطيل هذا العنصر؟', 'Deactivate this item?');

  String get name => _t('الاسم', 'Name');
  String get description => _t('الوصف', 'Description');
  String get email => _t('البريد الإلكتروني', 'Email');
  String get phoneOptional => _t('الهاتف (اختياري)', 'Phone (optional)');
  String get arabicContent => _t('المحتوى العربي', 'Arabic content');
  String get englishContent => _t('المحتوى الإنجليزي', 'English content');
  String get arabicName => _t('الاسم بالعربية', 'Arabic name');
  String get englishName => _t('الاسم بالإنجليزية', 'English name');
  String get arabicDescription => _t('الوصف بالعربية', 'Arabic description');
  String get englishDescription =>
      _t('الوصف بالإنجليزية', 'English description');
  String get arabicAddress => _t('العنوان بالعربية', 'Arabic address');
  String get englishAddress => _t('العنوان بالإنجليزية', 'English address');
  String get latitude => _t('خط العرض', 'Latitude');
  String get longitude => _t('خط الطول', 'Longitude');
  String get address => _t('العنوان', 'Address');
  String get location => _t('الموقع', 'Location');

  String get assignManager => _t('تعيين مدير', 'Assign manager');
  String get assignLibraryManager =>
      _t('تعيين مدير مكتبة', 'Assign library manager');
  String get assignBranchManager =>
      _t('تعيين مدير فرع', 'Assign branch manager');
  String get firstName => _t('الاسم الأول', 'First name');
  String get lastName => _t('اسم العائلة', 'Last name');
  String get managerPassword => _t('كلمة مرور المدير', 'Manager password');
  String get managerCredentials =>
      _t('بيانات حساب المدير', 'Manager account details');

  String get libraryCreated =>
      _t('تم إنشاء المكتبة بنجاح', 'Library created successfully');
  String get libraryStatusUpdated =>
      _t('تم تحديث حالة المكتبة', 'Library status updated');
  String get libraryManagerAssigned => _t(
    'تم تعيين مدير المكتبة بنجاح',
    'Library manager assigned successfully',
  );
  String get branchCreated =>
      _t('تم إنشاء الفرع بنجاح', 'Branch created successfully');
  String get branchStatusUpdated =>
      _t('تم تحديث حالة الفرع', 'Branch status updated');
  String get branchManagerAssigned =>
      _t('تم تعيين مدير الفرع بنجاح', 'Branch manager assigned successfully');

  String get noLibraries => _t('لا توجد مكتبات بعد', 'No libraries yet');
  String get noLibrariesSubtitle => _t(
    'ابدأ بإضافة أول مكتبة من الزر أعلاه',
    'Start by adding your first library above',
  );
  String get noBranches => _t('لا توجد فروع بعد', 'No branches yet');
  String get noBranchesSubtitle => _t(
    'ابدأ بإضافة أول فرع من الزر أعلاه',
    'Start by adding your first branch above',
  );
  String get noSearchResults =>
      _t('لا توجد نتائج مطابقة', 'No matching results');

  String get errorTitle => _t('حدث خطأ', 'Something went wrong');
  String get retry => _t('إعادة المحاولة', 'Retry');
  String get loading => _t('جارٍ التحميل...', 'Loading...');
  String get theme => _t('المظهر', 'Theme');
  String get lightTheme => _t('فاتح', 'Light');
  String get darkTheme => _t('داكن', 'Dark');
  String get systemTheme => _t('تلقائي', 'System');
  String get language => _t('اللغة', 'Language');
  String get unauthorizedTitle => _t('غير مصرح بالدخول', 'Access denied');
  String get unauthorizedDesc => _t(
    'هذا الحساب لا يملك صلاحية الدخول إلى لوحة الإدارة هذه.',
    'This account is not allowed to access this dashboard.',
  );
}

/// Persisted locale state; drives both `MaterialApp.locale` and `AppStrings`.
class LocaleController extends Notifier<Locale> {
  @override
  Locale build() {
    final code = ref.watch(appPreferencesProvider).locale;
    return code == 'en' ? const Locale('en') : const Locale('ar');
  }

  Future<void> setLocale(Locale locale) async {
    state = locale;
    await ref.read(appPreferencesProvider).setLocale(locale.languageCode);
  }

  Future<void> toggle() async {
    await setLocale(
      state.languageCode == 'ar' ? const Locale('en') : const Locale('ar'),
    );
  }
}

final localeControllerProvider = NotifierProvider<LocaleController, Locale>(
  LocaleController.new,
);
