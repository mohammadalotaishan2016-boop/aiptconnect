# POA — المعمارية المستهدفة

**النسخة الإنجليزية (مصدر التصميم):** [ARCHITECTURE.md](ARCHITECTURE.md)  
**التشغيل اليومي** (المسارات، الـ seeders، استكشاف الأخطاء): [README.md](README.md)

نص التوكيل المصدّق (Legalized) للمحاكم مقفول باختبارات في  
[`Tests/Unit/POALegalizedCourtWordingTest.php`](Tests/Unit/POALegalizedCourtWordingTest.php) — لا تُعِد صياغته.

---

## 1. لماذا هذا الملف؟

الوحدة كبرت بتراكم إصلاحات فوق بعض. النتيجة كانت أكثر من «حقيقة» واحدة:

- الإنشاء يحفظ `rendered_*`، لكن صفحة العرض وملف PDF كانا **يعيدان التركيب** من البيانات الحية
- بيانات الموكل (إنجليزي/عربي) موزعة بين الفورم، وجداول الموديولات، وعمود إنجليزي فقط على `poa_documents`
- قواعد Legalized و Signed مخلوطة بين الـ seeders والـ profile والـ composer والـ display
- معاينة الـ wizard ≠ صفحة المستند

يصعب الإجابة عن: «السطر ده في التوكيل جاي منين؟»

هذه المعمارية تقفل **مصدر حقيقة واحد** و**مسار عرض واحد**.

---

## 2. قرارات مقفولة

### 2.1 مصدر الحقيقة = حمولة المستند المجمّدة

بعد **الإنشاء** (أو **إعادة التوليد** الصريحة)، مستند الـ POA يملك كل ما يلزم للعرض:

| المحفوظ على المستند | الدور |
|---------------------|--------|
| `applicant_name`, `applicant_name_ar`, `applicant_address`, `applicant_address_ar` | بيانات الطرف باللغتين |
| الجداول الوسيطة (وكلاء، إجراءات، موضوعات، صلاحيات، دول) | نطاق التوكيل |
| `rendered_content_en` / `rendered_content_ar` | الأقسام القانونية بعد التركيب |
| `rendered_html_snapshot` (اختياري) | تعديل المستخدم عندما يحمل العلامة `data-poa-user-edited` |

**صفحة العرض وملف PDF يقرآن المحتوى المحفوظ** (أو نسخة التعديل اليدوي).  
ممنوع عليهما:

- إعادة البحث عن الموكل في العلامات / البراءات / التقاضي
- إعادة تطبيق الـ seeders أو تعديل البنود الحية على توكيل صادر بالفعل

**إعادة التركيب فقط في:**

- **معاينة** الـ wizard (قبل الحفظ)
- **إعادة توليد** صريحة
- **أول إنشاء** أو حفظ كمسودة

هذا يمنع انحراف نص المحكمة، ويمنع ظهور عربي غلط لأن البحث عن الموكل اتنفّذ تاني.

```mermaid
flowchart LR
  wizard[Wizard] --> resolve[ResolveApplicant]
  resolve --> compose[Composer]
  compose --> store[poa_documents_pivots_rendered]
  store --> show[Show]
  store --> pdf[PDF]
  preview[Preview] --> compose
```

### 2.2 الموكل: خطوة حل واحدة قبل التركيب

`POAApplicantResolver` يغذّي المعاينة والحفظ.

| الوضع | السلوك |
|-------|--------|
| **existing** | تحميل الحقول الثنائية من الموديول بـ `applicant_id` + `source_module` ثم **نسخها** على التوكيل |
| **new** | إنشاء سجل الموكل في الموديول أولاً → أخذ `id` → **نسخ** الحقول على التوكيل. `applicant_id` مطلوب بعد الإنشاء |

القواعد:

- شكل الفورم المستهدف: `applicant_name` / `applicant_name_ar` / `applicant_address` / `applicant_address_ar`  
  مؤقتاً: تحويل `*_en` إلى هذه الأسماء **مرة واحدة** على حافة الـ HTTP، وليس في أي مكان آخر.
- `applicant_id` على التوكيل **رابط تتبع**، وليس ربطاً حياً وقت العرض.
- **ممنوع** استدعاء `documentFields()` من طبقة العرض عند فتح المستند.
- قاعدة الـ id القديم: التحويل إلى Add new يمسح `applicant_id`. السيرفر لا يقبل id متبقياً لا يخص الموكل الذي أُنشئ في نفس العملية (وجوده في الموديول وحده لا يكفي).

### 2.3 استراتيجيات الأنواع (Signed / Legalized / Draft)

ثلاثة أنواع، والاختلافات معزولة. لا خلط بين النصوص القانونية.

| الموضوع | Signed / Draft | Legalized |
|---------|----------------|-----------|
| التخطيط | `single_column` | `bilingual_table` |
| البنود | `signedClauses` (والمسودة نسخة منها) | `legalizedClauses` فقط (نص المحكمة) |
| فقرة التعيين | `POAAgentFormatter` من الوكلاء المختارين | `POALegalizedCountryProfile` حسب دولة القالب |
| المعالج | خطوات الدول + الوكلاء | القالب يحدد الدولة والوكلاء |
| قائمة الصلاحيات | أسطر عادية بنقطة | نقاط المحكمة (`formatCourtPowerBullets`) |

لا «تُصلَح» صياغة Signed لتصبح Legalized، ولا يُخفَّف نص Legalized ليطابق Signed.

### 2.4 مسار عرض واحد

```mermaid
flowchart TB
  sections[Plain_EN_AR_sections]
  composer[POADocumentComposer]
  display[POADocumentDisplayService]
  sheet[sheet.blade.php]
  pdf[POAPdfRenderer]

  composer --> sections
  sections --> display
  display --> sheet
  sheet --> pdf
```

| الطبقة | الناتج |
|--------|--------|
| **Composer** | نصوص الأقسام EN/AR + العناوين |
| **Display** | HTML فقط (`formatSection` و `sheet`) من هذه النصوص |
| **PDF** | نفس HTML صفحة العرض |

معاينة الـ wizard تستخدم نفس مسار الـ sheet، وليس HTML مختلفاً.

تعديل المستخدم: اللقطة التي فيها `data-poa-user-edited` هي المعتمدة حتى Reset أو إعادة التوليد.

### 2.5 حدود الخدمات

| الخدمة | مسموح | ممنوع |
|--------|--------|--------|
| `POAApplicantLookupService` | بحث / إيجاد / `documentFields` | معرفة HTML التوكيل أو البنود |
| `POAApplicantResolver` | existing أو new → بيانات موكل موحّدة | لمس البنود القانونية |
| `POADocumentComposer` | البنود + المتغيرات → أقسام | بحث عن الموكل وقت العرض |
| `POADocumentDisplayService` | الأقسام → HTML | إعادة جلب الموكل أو إعادة زرع البنود |
| `POADocumentService` | الحفظ وتنسيق الإنشاء والتوقيع | تنسيق HTML |
| `POALegalizedCountryProfile` | نص التعيين وأكواد الوكلاء لكل دولة | امتلاك البنود القانونية |
| `POAPdfRenderer` | تغليف mPDF للـ sheet | تركيب النص |
| `POAListFormatter` / `POAAgentFormatter` / Transliterator | تنسيق وقت التركيب فقط | أن تكون مصدر الحقيقة عند فتح الصفحة |

### 2.6 حالة التنفيذ

القرارات أعلاه مطبّقة في الكود:

1. أعمدة `applicant_name_ar` و `applicant_address_ar` و `rendered_payload` على `poa_documents`
2. الإنشاء يحفظ هذه الحمولة؛ العرض و PDF يستدعيان `ensureFrozen()` ثم يعرضان الأقسام المحفوظة
3. طبقة العرض لا تستدعي `documentFields()`
4. `POAApplicantResolver::normalizeFieldNames()` هو المكان الوحيد لتحويل `*_en`
5. معاينة الـ wizard تستخدم `renderFromComposed()` (نفس الـ sheet)
6. وضع Add new يمسح `applicant_id` داخل `StorePOADocumentRequest`

المستندات القديمة تُجمَّد عند أول فتح (بحث واحد فقط إذا لم يكن العربي محفوظاً من قبل).

---

## 3. أين أغيّر ماذا؟

| المطلوب | المكان |
|---------|--------|
| فقرات نص المحكمة في Legalized | `Database/Seeders/POAClausesSeeder.php` → `legalizedClauses()` ثم إعادة الـ seed، مع اختبار `POALegalizedCourtWordingTest` |
| نصوص نقاط الصلاحيات | `Database/Seeders/POALegalPowersSeeder.php` |
| سطور تعيين دول الخليج ومصر | `Services/POALegalizedCountryProfile.php` |
| نص بنود Signed | `POAClausesSeeder.php` → `signedClauses()` |
| ملء المتغيرات | `Services/POADocumentComposer.php` |
| تحويل الأقسام إلى HTML | `Services/POADocumentDisplayService.php` + `Resources/views/documents/partials/sheet.blade.php` |
| حفظ الإنشاء والتوقيع | `Services/POADocumentService.php` |
| واجهة المعالج وأسماء الحقول | `Resources/views/wizard/create.blade.php` + `Http/Requests/StorePOADocumentRequest.php` |
| البحث عن الموكل عبر الموديولات | `Services/POAApplicantLookupService.php` |
| قوالب Legalized الناقصة | `php artisan poa:ensure-legalized-templates` (ومع `--agents`) |
| الصلاحيات | `Policies/POADocumentPolicy.php` + `POAPermissionSeeder` |

---

## 4. أنماط ممنوعة (لا تُعاد)

1. **البحث الحي عن الموكل** في صفحة العرض أو PDF كمسار العرض الأساسي
2. **إعادة التركيب في كل فتح** من البنود الحالية لتوكيل صادر
3. **نسخ نص Signed** إلى Legalized أو العكس
4. **اسمان للحقل نفسه** (`applicant_name` و `applicant_name_en`) بعد حافة الـ HTTP
5. **`applicant_id` في Add new** لمجرد أنه موجود في الموديول، بدون ربط بعملية الإنشاء الحالية
6. **معاينة بشكل وHTML العرض بشكل آخر** وعلامات ترقيم مختلفة
7. **رسائل commit** مثل `create` أو `last` — اكتب السبب (مثال: `fix(poa): freeze rendered content on show`)
8. **طبقة العرض تغيّر ترقيم نص المحكمة** (تحويل الفاصلة `،` أو `,` إلى نقطة بالقوة)

---

## 5. الوضع السابق مقابل الهدف

| الموضوع | السابق (المشكلة) | الهدف |
|---------|------------------|--------|
| صفحة العرض | غالباً تعيد التركيب وقد تعيد جلب العربي | تقرأ `rendered_*` المجمّد أو نسخة التعديل |
| عربي الموكل | غير محفوظ على `poa_documents` | يُحفظ على المستند عند الإنشاء |
| Add new | غير واضح: نص فقط أم إنشاء سجل مع id قديم | إنشاء سجل ثم نسخ الحقول والـ id |
| المعاينة مقابل العرض | مساران مختلفان | نفس sheet |
| نص Legalized | سهل «إصلاحه» ليطابق Signed | مقفول بالـ seeder والاختبارات |

---

## 6. ملفات مرتبطة

- التنسيق: `Http/Controllers/POAWizardController.php` و `POADocumentController.php`
- التركيب والعرض و PDF: مجلد `Services/`
- البيانات الأساسية: `Database/Seeders/`
- ورقة المستند: `Resources/views/documents/partials/sheet.blade.php`
