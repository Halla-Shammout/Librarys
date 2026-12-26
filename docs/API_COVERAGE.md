# تغطية الـ API | API Coverage

المصدر: `Library_Management_API.postman_collection.json` — قسم **Dashboard API**.
المتغيرات: `base_url` (افتراضي `http://localhost:8000`)، `token`، `locale` (`ar` / `en`).

كل الطلبات ترسل `Accept: application/json`، و`locale` كـ query parameter، و`Authorization: Bearer {{token}}` عدا تسجيل الدخول.

## المسارات المُنفَّذة

| الدور | الطريقة | المسار | بيانات الطلب | مكان الاستخدام |
|---|---|---|---|---|
| مشترك | POST | `/api/dashboard/login` | `phone`, `password` | `AuthApi.login` |
| مشترك | POST | `/api/dashboard/logout` | — | `AuthApi.logout` |
| Super Admin | GET | `/api/dashboard/admin/libraries` | — | `LibrariesApi.list` |
| Super Admin | POST | `/api/dashboard/admin/libraries` | `phone`, `email`, `translations[]` | `LibrariesApi.create` |
| Super Admin | PATCH | `/api/dashboard/admin/libraries/{library_id}` | `is_active` | `LibrariesApi.setActive` |
| Super Admin | POST | `/api/dashboard/admin/libraries/{library_id}/manager` | `first_name`, `last_name`, `phone`, `password` | `LibrariesApi.assignManager` |
| Library Manager | GET | `/api/dashboard/branches` | — | `BranchesApi.list` |
| Library Manager | POST | `/api/dashboard/branches` | `phone`, `latitude`, `longitude`, `translations[]` | `BranchesApi.create` |
| Library Manager | PATCH | `/api/dashboard/branches/{branch_id}` | `is_active` | `BranchesApi.setActive` |
| Library Manager | POST | `/api/dashboard/branch-managers` | `first_name`, `last_name`, `phone`, `password`, `branch_id` | `BranchesApi.assignManager` |

## أمثلة الـ payload (من الـ Collection)

### Create Library
```json
{
  "phone": "0111234567",
  "email": "library@example.com",
  "translations": [
    {"locale": "ar", "name": "مكتبة النور", "description": "مكتبة عامة"},
    {"locale": "en", "name": "Al Noor Library", "description": "Public library"}
  ]
}
```

### Create Branch
```json
{
  "phone": "0110000000",
  "latitude": 33.5138,
  "longitude": 36.2765,
  "translations": [
    {"locale": "ar", "name": "الفرع الرئيسي", "address": "دمشق"},
    {"locale": "en", "name": "Main Branch", "address": "Damascus"}
  ]
}
```

### Assign Library Manager
```json
{
  "first_name": "ليان",
  "last_name": "خالد",
  "phone": "0911000001",
  "password": "password123"
}
```

### Assign Branch Manager
```json
{
  "first_name": "مازن",
  "last_name": "علي",
  "phone": "0922000001",
  "password": "password123",
  "branch_id": 1
}
```

## ملاحظات على الاستجابة
- الـ Postman test script يقرأ `json.token` من استجابة Login → نتعامل مع `token` في الجذر أو داخل `data`، ومع الدور من `user.role` أو `role`.
- قارئات النماذج تتعامل مع غلاف `{data: ...}` أو `{data: {data: [...]}}` أو الاستجابة المباشرة، ومع `translations` كمصفوفة أو خريطة حسب `locale`.

## مسارات خارج النطاق (لم تُطبَّق)
- **Branch Manager — Catalog / Orders / Finance / Borrowing Settings / Scans**: تخص تطبيق/لوحة مدير الفرع.
- **App API (الزائر والمستعير)**: تطبيق منفصل (تسجيل، كتالوج، طلبات، إشعارات، مفضلة).
