# وحدة POA — Power of Attorney (التوكيل)

**تصميم الوحدة:** [ARCHITECTURE.md](ARCHITECTURE.md) (English) · [ARCHITECTURE.ar.md](ARCHITECTURE.ar.md) (عربي) — مصدر الحقيقة لقرارات التصميم (تجميد المستند، الموكل، Legalized مقابل Signed، مسار العرض). هذا الـ README للتوثيق التشغيلي.

توثيق شامل لوحدة إنشاء وإدارة توكيلات AIP&T: التوكيل الموقّع، التوكيل المصدّق (GCC)، المعاينة، PDF، التوقيع الإلكتروني، التقارير، والأمان.

---

## المحتويات

1. [نظرة عامة](#1-نظرة-عامة)
2. [أنواع التوكيل](#2-أنواع-التوكيل)
3. [مسارات النظام (Routes)](#3-مسارات-النظام-routes)
4. [معالج الإنشاء (Wizard)](#4-معالج-الإنشاء-wizard)
5. [التوكيل المصدّق — Legalized POA](#5-التوكيل-المصدّق--legalized-poa)
6. [تكوين المستند والعرض](#6-تكوين-المستند-والعرض)
7. [المعاينة و PDF](#7-المعاينة-و-pdf)
8. [التوقيع الإلكتروني](#8-التوقيع-الإلكتروني)
9. [التقارير](#9-التقارير)
10. [لوحة الإدارة (Admin)](#10-لوحة-الإدارة-admin)
11. [الأمان والصلاحيات](#11-الأمان-والصلاحيات)
12. [التثبيت والـ Seeders](#12-التثبيت-والـ-seeders)
13. [هيكل الملفات](#13-هيكل-الملفات)
14. [استكشاف الأخطاء](#14-استكشاف-الأخطاء)

---

## 1. نظرة عامة

الوحدة مسؤولة عن:

| الوظيفة | الوصف |
|---------|--------|
| **إنشاء توكيل** | معالج خطوة بخطوة (Wizard) |
| **توليد نص قانوني** | من Clauses + Templates + بيانات المتقدم |
| **معاينة + PDF** | جدول ثنائي اللغة (EN \| AR) على صفحة A4 |
| **توقيع إلكتروني** | Canvas + كود تحقق |
| **تقارير** | إحصائيات + تصدير CSV |
| **إدارة** | وكلاء، قوالب، بنود، Actions، Subjects |

**Base URL:** `/poa`  
**المصادقة:** كل المسارات تتطلب تسجيل دخول (`auth`) + صلاحيات Spatie.

---

## 2. أنواع التوكيل

| Code | الاسم | الوصف |
|------|-------|--------|
| `signed` | Signed POA | توكيل موقّع عادي |
| `legalized` | Legalized POA | توكيل مصدّق — تصميم GCC ثنائي اللغة |
| `draft` | Draft POA | مسودة |

---

## 3. مسارات النظام (Routes)

| Method | المسار | الاسم | الصلاحية / الحماية |
|--------|--------|-------|---------------------|
| GET | `/poa` | `poa.dashboard` | `poa-document-list` أو `poa-document-list-all` |
| GET | `/poa/documents` | `poa.documents.index` | نفس أعلاه |
| GET | `/poa/documents/{reference}` | `poa.documents.show` | Policy: `view` |
| GET | `/poa/documents/{reference}/download` | `poa.documents.download` | Policy: `download` + throttle 30/د |
| GET | `/poa/create` | `poa.wizard.create` | `poa-document-create` |
| POST | `/poa/store` | `poa.wizard.store` | `poa-document-create` |
| POST | `/poa/preview` | `poa.wizard.preview` | `poa-document-create` + throttle 30/د |
| GET | `/poa/applicants` | `poa.wizard.applicants` | `poa-document-create` |
| GET | `/poa/sign/{reference}` | `poa.sign.show` | Policy: `sign` |
| POST | `/poa/sign/{reference}` | `poa.sign.store` | Policy: `sign` + throttle 10/د |
| POST | `/poa/verify/{reference}` | `poa.sign.verify` | Policy: `view` + throttle 5/د |
| GET | `/poa/reports` | `poa.reports.index` | `poa-document-list` أو `list-all` |
| GET | `/poa/reports/export` | `poa.reports.export` | `poa-report-export` |
| GET | `/poa/admin/*` | `poa.admin.*` | `poa-admin-manage` |

**Redirects قديمة:**
- `/trademarks/poa/select` → `/poa/create`
- `/trademarks/poa` → `/poa/admin/templates`

---

## 4. معالج الإنشاء (Wizard)

**المسار:** `/poa/create`

### التوكيل العادي (Signed / Draft)

```
النوع → المتقدم → الوكلاء → الدولة → النطاق (Actions/Subjects) → المدة → المراجعة → حفظ
```

### التوكيل المصدّق (Legalized)

```
النوع → المتقدم → النطاق → المدة → المراجعة → حفظ
```

**ملاحظات مهمة للـ Legalized:**
- **لا** يُطلب من المستخدم اختيار الوكلاء يدوياً
- **لا** يُطلب اختيار الدولة منفصلة — الدولة تأتي من القالب (Template)
- النظام يضبط الوكلاء والدولة تلقائياً من `POALegalizedCountryProfile`

### مصادر المتقدم (Applicant)

| Module | الجدول |
|--------|--------|
| `trademarks` | `applicants` |
| `patent` | `pt_applicants` |
| `litigation` | `li_clients` |

---

## 5. التوكيل المصدّق — Legalized POA

### الدول المدعومة (GCC + مصر)

| Code | الدولة |
|------|--------|
| SA | السعودية |
| BH | البحرين |
| KW | الكويت |
| AE | الإمارات |
| QA | قطر |
| OM | عُمان |
| EG | مصر |

### ما الذي يتغيّر حسب الدولة؟

- **بلوک التعيين** (Have appointed / قد عينا)
- **عناوين الوكلاء** بالإنجليزي والعربي
- **اسم الدولة** في النص العربي

**ما يبقى مشتركاً:** باقي البنود القانونية (Clauses) — Actions، Subjects، Legal Powers، المدة، إلخ.

### الملف المركزي

```
Services/POALegalizedCountryProfile.php
```

- `definitions()` — بيانات كل دولة
- `resolve($countryId)` — اختيار البروفايل
- `agentIds($profile)` — IDs الوكلاء من الـ Seeder
- `formatAgentsBlock()` — تنسيق بلوك التعيين
- `wizardDefaults()` / `wizardProfiles()` — بيانات الـ Wizard

---

## 6. تكوين المستند والعرض

### تدفق البيانات

```
Wizard / Store
    ↓
POADocumentService::create()
    ↓
POADocumentComposer::compose()   ← يجمع Clauses + Agents + Scope
    ↓
POADocument (DB)                 ← rendered_content_en/ar + snapshot
    ↓
POADocumentDisplayService::renderSheet()
    ↓
sheet.blade.php                  ← HTML للمعاينة و PDF
```

### الخدمات الرئيسية

| Service | الدور |
|---------|-------|
| `POADocumentComposer` | تجميع النص من البنود والمتغيرات |
| `POADocumentDisplayService` | تنسيق HTML (party block، bullets، توقيع) |
| `POADocumentService` | إنشاء + توقيع |
| `POAPdfRenderer` | توليد PDF عبر mPDF |
| `POAListFormatter` | قوائم Actions / Subjects |
| `POAAgentFormatter` | تنسيق بلوك الوكلاء |

### تنسيق الأقسام العربية

`POADocumentDisplayService` يتعرّف على:

- `أنا الموقع أدناه:` / `المقيم في:` — المتقدم (Legalized)
- `أنا/نحن:` / `من:` — المتقدم (Signed)
- `قد عينا:` / `قد عيننا:` — التعيين
- `مجتمعين...` — نطاق العمل + bullets (`•`)
- `الاسم:` / `التوقيع:` — التوقيع اليدوي

---

## 7. المعاينة و PDF

### المعاينة (Document Preview)

**المسار:** `/poa/documents/{reference}`

- جدول ثنائي العمود: **English | Arabic**
- خط Times New Roman 10pt
- حدود سوداء — تصميم GCC Typical
- EN: محاذاة يسار | AR: محاذاة يمين (RTL)
- **المعاينة = PDF** (نفس CSS من `pdf-compact-styles.blade.php`)

### خيارات التصدير (شريط الأدوات)

| الخيار | الوظيفة |
|--------|---------|
| Language | Both / English / Arabic |
| Signature | Normal (print & sign) / E-sign |
| Align | Left / Center / Right / Justified |
| Download PDF | تحميل مع نفس الخيارات |
| Print | طباعة |

### PDF

- **محرك:** mPDF 8.x
- **صفحة واحدة A4** (محاولات تلقائية لتقليل الحجم)
- **خط:** Liberation Serif / Times New Roman
- **مصدر HTML:** `renderSheet()` فقط — بدون wrapper إضافي

**الملفات:**

```
Services/POAPdfRenderer.php
Resources/views/pdf/partials/pdf-compact-styles.blade.php
Resources/views/documents/partials/sheet.blade.php
```

---

## 8. التوقيع الإلكتروني

### التدفق

1. المستخدم يفتح `/poa/sign/{reference}`
2. يرسم التوقيع على Canvas
3. POST → `signature_data` (PNG base64)
4. يُنشأ `POASignature` + كود تحقق 32 حرف
5. حالة المستند → `signed`

### التحقق من التوقيع

```
POST /poa/verify/{reference}
Body: verification_code
```

### قواعد الأمان للتوقيع

| القاعدة | التفاصيل |
|---------|----------|
| صيغة الصورة | PNG فقط (`data:image/png;base64,...`) |
| الحجم الأقصى | 500 KB |
| Magic bytes | `\x89PNG\r\n\x1a\n` |
| كود التحقق | 32 حرف عشوائي (`Str::random(32)`) |
| عرض الصورة | `POASignature::safeSignatureData()` — PNG فقط |

**Rule:** `Rules/ValidPoaSignatureData.php`

---

## 9. التقارير

**المسار:** `/poa/reports`

- KPIs: إجمالي، موقّع، مسودة، ...
- Charts: حسب النوع، الدولة، الوكيل، المصدر
- فلاتر: تاريخ، حالة، نوع، module، ...

**التصدير CSV:** `/poa/reports/export`  
يتطلب `poa-report-export`.  
البيانات **م scoped** — المستخدم العادي يرى مستنداته فقط.

---

## 10. لوحة الإدارة (Admin)

**Base:** `/poa/admin/` — يتطلب `poa-admin-manage`

| القسم | المسار | الوظيفة |
|-------|--------|---------|
| Agents | `/poa/admin/agents` | إدارة الوكلاء |
| Templates | `/poa/admin/templates` | القوالب + Clauses |
| Actions | `/poa/admin/actions` | إجراءات النطاق |
| Subjects | `/poa/admin/subjects` | موضوعات النطاق |
| Clauses | `/poa/admin/clauses` | البنود القانونية |

---

## 11. الأمان والصلاحيات

### الصلاحيات (Spatie Permission)

| Permission | المعنى | من يحتاجها؟ |
|------------|--------|-------------|
| `poa-document-list` | عرض قائمة مستنداته | موظف عادي |
| `poa-document-list-all` | عرض كل المستندات | مدير |
| `poa-document-view` | عرض/تحميل مستنداته | موظف عادي |
| `poa-document-view-all` | عرض/تحميل أي مستند | مدير |
| `poa-document-create` | إنشاء توكيل | موظف إنشاء |
| `poa-document-sign` | توقيع أي مستند | مدير / موثّق |
| `poa-admin-manage` | لوحة الإدارة | أدمن POA |
| `poa-report-export` | تصدير CSV | مدير |

### Policy — `POADocumentPolicy`

| Method | المنطق |
|--------|--------|
| `viewAny` | `list` أو `list-all` |
| `view` | `view-all` **أو** (`view` + أنا المنشئ) |
| `create` | `poa-document-create` |
| `sign` | `sign` **أو** (منشئ + `create`) — والمستند غير موقّع |
| `download` | نفس `view` |
| `exportReports` | `poa-report-export` |

### Scoping — `POADocumentAccessService`

- بدون `list-all` / `view-all` → `WHERE created_by = current_user`
- `findAccessibleByReference()` → 403 إذا لا يملك صلاحية

### Rate Limiting

| Endpoint | الحد |
|----------|------|
| Download PDF | 30 / دقيقة |
| Preview | 30 / دقيقة |
| Sign | 10 / دقيقة |
| Verify | 5 / دقيقة |

### XSS

- HTML المُعرَض عبر `{!! !!}` يمر عبر `formatSection()` مع `e()` escape
- `agentBlockHtml()` يسمح بـ `<strong>` فقط
- صورة التوقيع: PNG آمن فقط

### تسجيل Policy

```php
// app/Providers/AuthServiceProvider.php
\Modules\POA\Entities\POADocument::class => \Modules\POA\Policies\POADocumentPolicy::class,
```

### صلاحيات موظف عادي (مثال)

```
poa-document-list
poa-document-view
poa-document-create
```

### صلاحيات مدير POA (مثال)

```
poa-document-list-all
poa-document-view-all
poa-document-create
poa-document-sign
poa-report-export
poa-admin-manage
```

---

## 12. التثبيت والـ Seeders

### Migrations

```bash
php artisan migrate
```

### Seed كامل للوحدة

```bash
php artisan module:seed POA
```

**ترتيب الـ Seeders:**

1. `POAPermissionSeeder` — الصلاحيات
2. `POATypesSeeder`
3. `POAAgentsSeeder`
4. `POAActionsSeeder` / `POASubjectMattersSeeder`
5. `POADurationTypesSeeder` / `POALegalPowersSeeder`
6. `POAClausesSeeder`
7. `POATemplatesSeeder`
8. `POAActionSubjectMatterSeeder`

### Seed الصلاحيات فقط

```bash
php artisan module:seed POA --class=POAPermissionSeeder
```

**تلقائياً:** SuperAdmin + Role ID 2 يحصلون على كل صلاحيات POA.

### تعيين صلاحيات لـ Role يدوياً

```php
$role = Spatie\Permission\Models\Role::findByName('YourRole');
$role->givePermissionTo([
    'poa-document-list',
    'poa-document-view',
    'poa-document-create',
]);
```

---

## 13. هيكل الملفات

```
Modules/POA/
├── Config/
├── Database/
│   ├── Migrations/
│   └── Seeders/
│       ├── POAPermissionSeeder.php      ← صلاحيات
│       ├── POAAgentsSeeder.php
│       ├── POAClausesSeeder.php
│       ├── POATemplatesSeeder.php
│       └── ...
├── Entities/
│   ├── POADocument.php
│   ├── POASignature.php
│   ├── POAAgent.php
│   ├── POATemplate.php
│   └── ...
├── Http/
│   ├── Controllers/
│   │   ├── POAWizardController.php
│   │   ├── POADocumentController.php
│   │   ├── POASignatureController.php
│   │   └── ...
│   └── Requests/
├── Policies/
│   └── POADocumentPolicy.php            ← Authorization
├── Rules/
│   └── ValidPoaSignatureData.php        ← تحقق التوقيع
├── Routes/
│   └── web.php
├── Services/
│   ├── POADocumentComposer.php          ← تجميع النص
│   ├── POADocumentDisplayService.php    ← HTML formatting
│   ├── POADocumentService.php           ← create + sign
│   ├── POADocumentAccessService.php     ← scoping
│   ├── POAPdfRenderer.php               ← PDF
│   ├── POALegalizedCountryProfile.php   ← GCC profiles
│   ├── POAReportService.php
│   └── ...
├── Resources/views/
│   ├── wizard/create.blade.php
│   ├── documents/
│   │   ├── show.blade.php               ← المعاينة
│   │   └── partials/sheet.blade.php     ← جدول ثنائي اللغة
│   ├── pdf/partials/
│   │   └── pdf-compact-styles.blade.php
│   └── admin/
└── README.md                              ← هذا الملف
```

---

## Production: Legalized Country Template shows only Saudi Arabia

**Cause:** Production DB still has the old single Saudi Legalized template. Multi-country templates (Bahrain, Kuwait, UAE, Qatar, Oman, Egypt) are created by `POATemplatesSeeder`, which must be run after deploy.

**Fix on production server:**

```bash
# 1) Inspect (safe)
php artisan poa:ensure-legalized-templates --dry-run

# 2) Create missing country templates (+ agents with codes)
php artisan poa:ensure-legalized-templates --agents

# Or only templates:
php artisan module:seed POA --class=POATemplatesSeeder --force
```

Then hard-refresh `/poa/create` and select **Legalized POA** — the Country Template dropdown should list all GCC + Egypt.

---

## 14. استكشاف الأخطاء

### تشغيل الاختبارات قبل الـ Push

```bash
# Unit tests (ListFormatter + Signature rule + Policy)
php vendor/bin/phpunit --testsuite POA

# Deep live-DB verification (compose all GCC countries, PDF, permissions, routes)
php Modules/POA/Tests/deep_verify.php

# HTTP smoke (admin 200 + denied user 403)
php Modules/POA/Tests/http_smoke.php
```

### 403 Forbidden على `/poa`

**السبب:** المستخدم بدون صلاحيات POA.  
**الحل:** عيّن `poa-document-list` على الأقل.

### 403 على مستند معيّن

**السبب:** ليس المنشئ ولا يملك `poa-document-view-all`.  
**الحل:** أعطِ `view-all` أو تأكد أن `created_by` = المستخدم.

### 403 على `/poa/admin`

**السبب:** بدون `poa-admin-manage`.

### العربي في منتصف العمود

**السبب:** CSS justify يتجاوز RTL.  
**الحل:** تأكد من تحميل `pdf-compact-styles` في `show.blade.php` و overrides في `page-styles`.

### PDF أكثر من صفحة

**السبب:** محتوى طويل أو CSS زائد.  
**الحل:** `POAPdfRenderer` يحاول تلقائياً 10pt → 9pt → margins أصغر.

### التوقيع مرفوض

**السبب:** ليس PNG أو أكبر من 500KB.  
**الحل:** ارسم على Canvas (يُصدّر PNG تلقائياً).

### لا يظهر زر Sign

**السبب:** Policy `sign` — يحتاج `poa-document-sign` أو أن يكون منشئ المستند.

---

## مرجع سريع — رقم المستند

**Format:** `POA-{UNIQID}-{YYYYMMDD}`  
**مثال:** `POA-6AA95864DD146-20260915`

---

## Dependencies

- Laravel 9+
- Spatie Laravel Permission
- mPDF 8.x (PDF + Arabic shaping)
- jQuery + Bootstrap (Wizard UI)

---

*آخر تحديث: سبتمبر 2026 — AIP&T POA Module*
