# لوحة إدارة المكتبات | Library Management Admin

تطبيق **Flutter Web / Windows** لإدارة المكتبات، مخصّص لدورين فقط:
**Super Admin (المدير العام)** و **Library Manager (مدير المكتبة)**.
باقي الأدوار (Branch Admin، User، Guest) خارج نطاق هذا التطبيق وتتبع تطبيقات/واجهات أخرى.

---

## الأدوار والصلاحيات

| الدور | المسمى في الواجهة | المسؤولية حسب الـ API |
|---|---|---|
| `Super Admin` | المدير العام / Super Admin | عرض المكتبات، إنشاء مكتبة، تفعيل/تعطيل مكتبة، تعيين مدير مكتبة |
| `Library Manager` | مدير المكتبة / Library Manager | عرض الفروع، إنشاء فرع، تفعيل/تعطيل فرع، تعيين مدير فرع |

تسجيل الدخول واحد (`POST /api/dashboard/login`)، وبعده يتم التوجيه تلقائياً حسب الدور العائد من الـ Back-End.
حسابات `Branch Manager` أو المستعيرين تُمنع من دخول اللوحة وتُوجَّه لشاشة «غير مصرح بالدخول».

---

## تغطية الـ Endpoints

كما اتفقنا: **الالتزام بما يقدّمه الـ Back-End فقط** (لا تعديل/حذف للمكتبات أو الفروع، لا إحصائيات، لا شاشات الكتالوج أو الطلبات الخاصة بمدير الفرع).

### مشترك
- `POST /api/dashboard/login`
- `POST /api/dashboard/logout`

### Super Admin
- `GET /api/dashboard/admin/libraries`
- `POST /api/dashboard/admin/libraries`
- `PATCH /api/dashboard/admin/libraries/{library_id}`
- `POST /api/dashboard/admin/libraries/{library_id}/manager`

### Library Manager
- `GET /api/dashboard/branches`
- `POST /api/dashboard/branches`
- `PATCH /api/dashboard/branches/{branch_id}`
- `POST /api/dashboard/branch-managers`

التفاصيل الكاملة للـ request bodies وحالات الاستجابة في [docs/API_COVERAGE.md](docs/API_COVERAGE.md).

---

## القرارات التقنية

| البند | الاختيار | السبب |
|---|---|---|
| State Management | **Riverpod 3** (`Notifier` + `AsyncNotifier`) | حالة جلسة/دور آمنة نوعياً، إعدادات لغة/ثيم، ودورة تحميل/خطأ واضحة لقوائم الـ API بدون boilerplate |
| Architecture | **Feature-first + طبقات `data / domain / presentation`** | فصل واضح بين دوري Super Admin و Library Manager، التزام مباشر بالـ API، وقابلية توسّع بدون تعقيد |
| Routing | `go_router` مع guards حسب الدور | دعم الويب + حماية المسارات من تغيير الرابط يدوياً |
| Networking | `Dio` + Interceptors | حقن `Bearer token` و `locale` تلقائياً وتوحيد معالجة الأخطاء |
| Persistence | `shared_preferences` | يعمل على Web و Windows لحفظ الجلسة واللغة والمظهر |
| الترجمة | كتالوج مكتوب يدوياً `ar / en` | RTL/LTR كامل بدون code generation |
| المظهر | Light / Dark / System | `Material 3` مع حفظ الاختيار |

انظر [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) لهيكل المجلدات وتدفّق البيانات.

---

## التشغيل

### المتطلبات
- Flutter 3.50+ (Dart 3.14+)
- Back-End يعمل على `http://localhost:8000` (أو أي عنوان تمرّره)

### الويب (المنصة الأساسية)
```bash
flutter pub get
flutter run -d chrome --dart-define=API_BASE_URL=http://localhost:8000
```

### Windows
```bash
flutter run -d windows --dart-define=API_BASE_URL=http://localhost:8000
```

### بناء نسخة إنتاج
```bash
flutter build web --release --dart-define=API_BASE_URL=https://your-api.example.com
flutter build windows --release --dart-define=API_BASE_URL=https://your-api.example.com
```

### الاختبارات والتحليل
```bash
flutter analyze
flutter test
```

---

## اللغة والمظهر
- التبديل بين **العربية (RTL)** و **الإنجليزية (LTR)** من أي شاشة عبر أيقونة «اللغة».
- التبديل بين **فاتح / داكن** عبر أيقونة «المظهر» (مع دعم إعداد النظام).
- تُحفظ اللغة والمظهر محلياً بين الجلسات.

---

## لقطات الشاشة | Screenshots

> هذا القسم مهيّأ لإضافة صور المشروع لاحقاً. ضع ملفات الصور داخل مجلد `docs/images/` بالأسماء أدناه وستظهر تلقائياً في هذا الملف.

| # | اللقطة | الملف | الوصف |
|---|---|---|---|
| 1 | شاشة الدخول (عربي / فاتح) | `docs/images/01-login-ar-light.png` | نموذج تسجيل الدخول، تبديل اللغة والمظهر، وعنوان الخادم |
| 2 | لوحة المدير العام | `docs/images/02-super-admin-libraries.png` | قائمة المكتبات مع الحالة وأزرار التفعيل وتعيين مدير المكتبة |
| 3 | إضافة مكتبة | `docs/images/03-create-library-dialog.png` | نموذج إنشاء مكتبة بحقول ترجمة عربية/إنجليزية |
| 4 | لوحة مدير المكتبة | `docs/images/04-library-manager-branches.png` | قائمة الفروع مع الإحداثيات وأزرار التفعيل وتعيين مدير الفرع |
| 5 | الوضع الداكن | `docs/images/05-dark-theme.png` | نفس اللوحة بـ Dark Theme للتأكد من تناسق الألوان |
| 6 | الواجهة الإنجليزية | `docs/images/06-english-ltr.png` | تبديل اللغة إلى الإنجليزية واتجاه LTR |

### 01 — شاشة الدخول | Login
![Login AR Light](docs/images/01-login-ar-light.png)
*تسجيل الدخول الموحّد للمدير العام ومدير المكتبة.*

### 02 — لوحة المدير العام | Super Admin
![Super Admin Libraries](docs/images/02-super-admin-libraries.png)
*إدارة المكتبات: عرض، تفعيل/تعطيل، وتعيين مدير مكتبة.*

### 03 — إضافة مكتبة | Create Library
![Create Library](docs/images/03-create-library-dialog.png)
*إنشاء مكتبة ببيانات عربية وإنجليزية (translations).*

### 04 — لوحة مدير المكتبة | Library Manager
![Library Manager Branches](docs/images/04-library-manager-branches.png)
*إدارة الفروع: عرض، إنشاء، تفعيل/تعطيل، وتعيين مدير فرع.*

### 05 — الوضع الداكن | Dark Theme
![Dark Theme](docs/images/05-dark-theme.png)
*دعم كامل لـ Dark Theme.*

### 06 — الواجهة الإنجليزية | English (LTR)
![English LTR](docs/images/06-english-ltr.png)
*تبديل فوري بين العربية والإنجليزية مع اتجاه مناسب.*

---

## سجل التغييرات
يُدار المشروع عبر Git مع رسالة `commit` واضحة بعد كل تعديل. راجع السجل بـ `git log --oneline`.
