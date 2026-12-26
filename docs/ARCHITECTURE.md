# المعمارية وإدارة الحالة | Architecture & State Management

## القرار: Riverpod 3 + Feature-first Layered

### لماذا Riverpod؟
- **الجلسة والدور:** `AuthController` (`Notifier<AuthSession>`) يحمل التوكن والدور حالةً عالمية، ويُستعاد من `SharedPreferences` عند بدء التطبيق قبل تشغيل واجهة المستخدم.
- **بيانات الـ API:** `LibrariesController` و `BranchesController` (`AsyncNotifier<List<...>>`) يوفّران دورة `loading / data / error` موحّدة للشاشات، مع إعادة تحميل بعد كل عملية كتابة.
- **الإعدادات:** `LocaleController` و `ThemeModeController` (`Notifier`) يحدّثان `MaterialApp` ويحفظان الاختيار محلياً.
- **فصل الـ BuildContext:** المنطق يعيش في الـ providers، والواجهة تستخدم `ref.watch / ref.read` فقط.
- **بدون code generation:** تقليل التعقيد مع الحفاظ على type-safety.

### لماذا Feature-first + طبقات؟
كل دور له وحدة مستقلة، وداخل كل وحدة فصل بسيط:

```text
presentation  (Screen + Dialogs + AsyncNotifier)
      │
      ▼
domain        (AdminRole / كيانات بسيطة عند الحاجة)
      ▲
      │
data          (Model + Api + Repository)
```

- `Api` يتعامل مع `Dio` والمسارات والـ payload فقط.
- `Repository` يوفّر واجهة نظيفة للـ controller (طبقة رقيقة لأن نطاق الـ API محدد).
- `Controller` ينفّذ العمليات ويعيد تحميل القائمة، ويترك عرض الأخطاء للواجهة عبر `ApiException`.

لا توجد طبقات أو use-cases زائدة عن الحاجة (التزام بمبدأ «أقل تعقيد ممكن»).

---

## هيكل المشروع

```text
lib/
  main.dart                       # تهيئة SharedPreferences + ProviderScope
  app.dart                        # MaterialApp.router + locale/theme/RTL
  core/
    config/api_config.dart        # API_BASE_URL عبر --dart-define
    network/
      api_client.dart             # Dio + interceptor (Bearer, locale) + helpers
      api_exception.dart          # خطأ موحّد + validation errors
    storage/app_preferences.dart  # جلسة/لغة/ثيم محفوظة محلياً
    l10n/app_strings.dart         # كتالوج ar/en + LocaleController
    theme/app_theme.dart          # Light/Dark + ThemeModeController
    routing/app_router.dart       # go_router + role guards + UnauthorizedScreen
    models/translated_field.dart  # قراءة حقول translations (list أو map)
    widgets/
      app_ui.dart                 # حقول، أزرار، حالة، حوار تأكيد، SnackBar
      manager_form_dialog.dart    # نموذج تعيين مدير (مشترك بين الدورين)
  features/
    auth/
      domain/admin_role.dart
      data/{auth_api,auth_repository}.dart
      presentation/{auth_controller,login_screen}.dart
    libraries/                    # Super Admin
      data/{library_model,libraries_api,libraries_repository}.dart
      presentation/{libraries_controller,libraries_screen,library_form_dialog}.dart
    branches/                     # Library Manager
      data/{branch_model,branches_api,branches_repository}.dart
      presentation/{branches_controller,branches_screen,branch_form_dialog}.dart
    shell/presentation/dashboard_shell.dart   # إطار متجاوب (Rail / Drawer)
```

---

## تدفّق البيانات (مثال: إنشاء مكتبة)

1. المستخدم يملأ `LibraryFormDialog` → يُرجع `LibraryFormData` (مع `translations`).
2. `LibrariesScreen` يستدعي `librariesControllerProvider.notifier.createLibrary(...)`.
3. `LibrariesController` → `LibrariesRepository` → `LibrariesApi` → `Dio POST /api/dashboard/admin/libraries`.
4. `ApiClient` interceptor يضيف `locale` و `Authorization: Bearer <token>`.
5. عند النجاح يُعاد تحميل القائمة (`reload`) وتظهر رسالة نجاح؛ عند الفشل يُرمى `ApiException` وتُعرض رسالة الـ Back-End أو رسالة التحقق.

---

## الأمان وتوجيه الدور

- `AuthRepository.login` يحفظ التوكن والدور في `SharedPreferences`.
- `createAppRouter` يقرأ `authControllerProvider` في كل `redirect`:
  - بدون توكن → `/login`
  - دور غير مدعوم → `/unauthorized`
  - `super_admin` → `/libraries` فقط
  - `library_manager` → `/branches` فقط
- محاولة فتح مسار الدور الآخر عبر الرابط تُعاد توجيهها إلى مسار الدور الصحيح.
- `ApiClient` يقرأ التوكن عند كل طلب (lazy)، فلا يبقى توكن قديم بعد تسجيل الخروج.

---

## التوافق مع الويب و Windows
- `shared_preferences` و `dio` و `go_router` و `flutter_riverpod` تدعم المنصتين دون كود مخصّص لكل منصة.
- الواجهة متجاوبة: `NavigationRail` للشاشات العريضة (≥900px) و `Drawer` للشاشات الأصغر، مع حد أقصى لعرض المحتوى (1280px).
- تُستخدم خطوط النظام لضمان عرض عربي/إنجليزي جيد على الويب وWindows بدون تحميل خطوط خارجية.
