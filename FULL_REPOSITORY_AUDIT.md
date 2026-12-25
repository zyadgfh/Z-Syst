# تقرير الفحص الشامل لمستودع Z-Syst
**تاريخ الفحص:** 2026-12-24  
**المستودع:** `zyadgfh/Z-Syst` — `/home/user/Z-Syst`  
**الفرع والالتزام:** `arena/4cdb9ffe-z-syst` (`b7d19bf`، شجرة عمل نظيفة)  
**النطاق:** المجلدات والملفات، Laravel، Flutter، Supabase، API، قواعد البيانات، والتبعيات + الخدمات المتصلة (`Supabase`, `Vercel`, `Notion` — فحص للقراءة فقط).

---

## 1. الملخص التنفيذي (Executive Summary)

المستودع يحتوي على **بنية Laravel 12 متقدمة وغنية وظيفياً** (505 ملفات في `app/`، 666 مساراً، 148 موديلاً، 125 migration، 56 ملف اختبار)، لكنه يعاني من **فجوات تشغيلية حرجة وتضخم كبير في الملفات المكررة** تجعل النظام **غير جاهز للإطلاق الإنتاجي بحالته الراهنة**:

| المجال | المكتمل (Completed) | الناقص (Missing) | المعطوب (Broken) | المكرر (Duplicated) |
|---|---|---|---|---|
| **المجلدات والملفات** | هيكلة مشاريع Laravel/Flutter/Docs + نظافة الأسرار (صفر مفاتيح حية مسربة) | ملف `bootstrap/providers.php` / تفعيل `Landing`، ملفات favicon/scss حقيقية | 11 ملفاً صفرياً (0 bytes)، أرشيف `zsyst-apple-design-samples.zip` في الجذر، 4 ملفات `.pyc` متتبَّعة | **275 مجموعة تكرار SHA256** في الأصول، تكرار `lang/*.json`، تكرار شجرتي `documentation/` و`docs/` |
| **Laravel ولوحة الإدارة** | Laravel 12.71 + Supabase Auth/RLS + Sanctum + 63 Admin Controller + 62 Service + Docker/Render | تفعيل `Modules/Landing`، مكتبات S3/Redis في Composer، واجهات ويب وبعض وحدات الأدمن | مسارات بوابات دفع مصرية بصيغة Laravel 5 (`VodafoneCash@view`)، **18 استدعاء `route()` مكسوراً**، View مفقود (`payments.status`)، `Modules/Landing` معطَّل عند الإقلاع، `BroadcastServiceProvider` و`BladeServiceProvider` معطَّلان | مسارات مكررة في `routes/api.php` و`routes/admin.php`، 3 نماذج بتحكمات مكررة (`SaleDetail/SaleDetails` إلخ)، `User extends AppUser` مع `use HasApiTokens` مرتين |
| **Flutter (`pharmacy-store-app-codecanyon-main/`)** | 404 ملفات Dart + دعم عربي شبه مكتمل (`intl_ar.arb` 763 مفتاحاً) + شاشات FEFO/التأمين/الجرد/التنبؤ | تكامل Supabase، شاشات GRN/أوامر الشراء/المخازن/الباركود/الولاء/المحاسبة/الفاتورة الإلكترونية/الورديات/2FA، إذن `INTERNET` في Android Release | **9 استيرادات مكسورة (تمنع البناء)**، نطاق placeholder `YOUR-Z-SYST-DOMAIN`، `license_verifier.dart` (Envato)، إصدار Release بتوقيع Debug، استدعاء `zsyst_api.dart` معطوب لـ4 دوال، ملف `SalesTransaction.dart` صفري | ازدواجية شاشات المصادقة (`sign_in` و`login_form` و`phone_OTP`)، تكرار `medicine_type` و`manufacturer`، بقايا CodeCanyon Acnoo |
| **Supabase** | بنية `app_users` / GoTrue / `SupabaseUserProvider` / `SetSupabaseContext` / `SupabaseStorage` / `VerifySupabaseJwt` / سياسات RLS موثقة في `tools/rls-audit.sql` | كود Edge Function `z-syst-api` غير موجود في Git؛ SQL Snippet غير موجود في migrations؛ غياب SMTP وHIBP في السحابة؛ مشروع السحابة **متوقف (`INACTIVE`)** | انحراف إعدادات `supabase/config.toml` عن السحابة؛ `tools_local/upload_to_supabase.py` به كود ميت غير قابل للوصول؛ عدم تطابق عدد الجداول (88 RLS سحابياً مقابل 151 في migrations) | ازدواجية مسار المصادقة (Sanctum + Supabase JWT + GoTrue + Local Fallback Eloquent) وازدواجية `User` و`AppUser` و`AuthUser` |
| **API** | تغطية REST واسعة (666 مساراً) + OpenAPI 3.1 ذاتي التوليد (`/api/v1/docs`) + حماية `tenant.context`/`business.context`/`permission` | مسارات غير مربوطة (`ZSystPrivacyController`, `ZSystTermsController`, `ZSystLanguageController`)؛ نقص تغطية الاختبارات على عشرات المتحكمات؛ غياب توثيق حقيقي تفصيلي | مسارات API مكررة تحجب نفسها، `POST /admin/pos/sync` يستدعي `Api\OfflineSyncController` داخل `routes/admin.php`، `GET /api/v1/gateways` مطلوب في Flutter وغير موجود في `routes/api.php`، 18 رابط ويب داخلي مكسور | تعريف `barcodes` مرتين، `purchase-orders` + 9 توابع مرتين، `suppliers/top-performers` مرتين، `dashboard-reports/overall` 3 مرات |
| **قواعد البيانات** | 125 migration (151 جدولاً) متوافقة نوعياً مع Production (0 تعارض أنواع صلب في `audit-schema-types.py`) + عزل `business_id` | جدول `stripe_connected_accounts` غير مطبَّق في قاعدة الإنتاج؛ 8 أعمدة في migrations غائبة عن الإنتاج؛ 34 عموداً إنتاجياً بلا migrations؛ فقدان اتصال MySQL في `config/database.php` رغم `RUNBOOK.md` | **51 خطأ ترتيب FK في Migrations** (`app_users` يُنشأ في `2026_11_01` بينما عشرات الجداول من `2023–2026_08` تشير إليه!)؛ `users` تحوّل لـ VIEW يكسر `DatabaseSeeder::truncate('users')` على Postgres؛ 3 تصادمات timestamps | **7 جداول مُنشأة أكثر من مرة** (منها 6 جداول Landing بمخططات متضاربة تماماً + `audit_logs` مرتين)؛ **10 أزواج موديلات مكررة** (`GRNItem/GrnItem`, `SaleDetail/SaleDetails/SaleItem`, إلخ)؛ 9 موديلات يتيمة |
| **التبعيات والنشر والخدمات** | `composer.lock` (92 prod / 42 dev)، `package-lock.json`، `Dockerfile` متعدد المراحل، `render.yaml`، 56 ملف اختبار PHPUnit، 4 GitHub Workflows | `league/flysystem-aws-s3-v3` و`predis/predis` مفقودان من `composer.json` رغم `.env.example`؛ اختبارات Flutter شبه معدومة (ملف واحد)؛ تكامل Notion فارغ (0 نتائج) | مشروع Vercel `z-syst` (**كل عمليات النشر فاشلة `ERROR`**)؛ مشروع Supabase **متوقف `INACTIVE`**؛ CI يدفع `vendor.tar.gz` إلى فرع orphan `ci-runtime`؛ `functions/` قالب Firebase فارغ تماماً | تبعيات Firebase (`functions/`, `firebase.json`, `firestore.rules`) مكررة/متروكة رغم التحول لـ Supabase؛ مشروعا Vercel منفصلان (`z-syst` الفاشل و`z-syst-site` الثابت) |

---

## 2. تفصيل ما تم فحصه (جرد المستودع)

- **إجمالي الملفات (خارج `.git`):** `4,059` ملفاً (`3,490` ملفاً متتبَّعاً في Git).
- **أكبر المجلدات وأعدادها:**
  - `public/`: `595` ملفاً (`34.18 MB`) — جذر الويب، أصول `assets/web/`، `flags/`، `sw.js`، `manus-routes.json`.
  - `documentation/`: `139` ملفاً (`26.16 MB`) — توثيق CodeCanyon الأصلي (`documentation/pharmacy-doc/`) ومربوط بـ `firebase.json`.
  - `pharmacy-store-app-codecanyon-main/`: `691` ملفاً (`21.19 MB`) — تطبيق Flutter الوحيد (`404` ملفات `.dart`).
  - `Modules/Landing/`: `348` ملفاً (`20.83 MB`) — وحدة الصفحة التعريفية (`18` متحكماً، `7` migrations، `6` seeders، `35` قالب Blade).
  - `docs/`: `62` ملفاً (`5.12 MB`) — تقارير التشخيص (`docs/zsyst/01..24`) والعروض التقديمية.
  - `.agents/`: `332` ملفاً (`3.33 MB`) — مهارات وأدوات الوكلاء.
  - `lang/`: `103` ملفات (`2.83 MB`) — ملفات ترجمة JSON (أغلبها رموز دول/لغات مكررة).
  - `app/`: `505` ملفات (`1.76 MB`) — المتحكمات (`63 Admin`, `64 Api`, `6 Auth`, `5 Web`, `1 Payment`)، `143` Model، `62` Service، `24` Middleware، `30` Request، `40` Resource، `9` Console Commands، `10` Exports.
  - `resources/views/`: `200` ملف (`1.05 MB`) — واجهات Blade للأدمن والمصادقة والفواتير والباركود وStripe.
  - `database/`: `182` ملفاً (`0.41 MB`) — `118` migration + `28` seeder + `33` factory + `schema/`.
  - `tests/`: `56` ملفاً (`0.41 MB`) — `42` Feature + `13` Unit.
  - `functions/`: `7` ملفات (`0.26 MB`) — قالب Firebase Cloud Functions.
  - `supabase/`: `3` ملفات (`0.02 MB`) — `config.toml` و`update_2026_10_01.sql`.

---

## 3. المكتمل (Completed)

رغم وجود مشاكل حرجة، توجد أجزاء مبنية بشكل جيد ومكتمل فعلياً داخل الكود:

### 3.1 المجلدات والأمان العام
- **خلو المستودع من الأسرار الحية المسربة (Secrets Scan):** فحص جميع الملفات الـ 3,490 المتتبَّعة في Git لم يُظهر أي مفاتيح حية (`sk_live_`, `whsec_`, `AKIA...`, `ghp_`, `sbp_`, `PRIVATE KEY`, أو JWT Supabase حقيقي) — فقط قيم اختبار وهمية في `.github/workflows/phpunit.yml` ومتغيرات `env(...)` في `supabase/config.toml`.
- **بنية `.gitignore` و`.env.example`:** تغطية منظمة لمتغيرات البيئة (مع ملاحظات على النواقص أدناه).

### 3.2 Laravel ولوحة الإدارة (Backend & Admin)
- **نواة Laravel 12.71 (`laravel/framework v12.71.0`):** إعداد `AppServiceProvider` (فرض HTTPS في الإنتاج، مراقبة `Product::observe(ModelAuditObserver)`، حد زمني عالمي للطلبات الخارجية `timeout=10`)، `AuthServiceProvider` (تسجيل مزود `supabase`)، `RouteServiceProvider` (تحديد المعدلات `api`, `auth-guest`, `auth-reset`)، `Console/Kernel.php` (جدولة 9 مهام يومية ودقيقة واحدة).
- **طبقة الأمان والعزل متعدد المستأجرين (Multi-Tenancy & Security):**
  - `TenantContextMiddleware` (معزول عن الإدخال قبل المصادقة، يعتمد على `TenantResolver::resolve()`).
  - `TenantAccessCheck` (منع العبور بين المستأجرين حتى في Route Model Binding).
  - `EnsureBusinessContext` (فرض وجود `business_id`).
  - `SecurityHeaders`, `BlockInstallerRoutes`, `NormalizeLegacyPayloadKeys`, `HtmlSanitizer` (تُستخدم في مواضع `{!! !!}` الخام الخمسة)، و`HasSupabaseRoles` (توافق كامل مع واجهة Spatie Permissions).
- **إصلاحات أمنية مؤكدة في الكود الحالي (تم إغلاق ثغرات سابقة موثقة):**
  - `Api/ZSystSaleController.php:245-281`: احتساب `total_amount` و`loss_profit` و`purchase_price` على الخادم وإزالتها من `$request->only()` (إغلاق ثغرة `F-01` السابقة في `Vulnscan_results.md`).
  - `Admin/ZSystBusinessCategoryController.php:18-21`: إضافة صلاحيات `create/update/delete` (إغلاق `F-02`).
  - `routes/api.php:155-159`: تقييد تعديلات الاشتراكات بـ `role:shop-owner|admin|superadmin` (إغلاق `F-03`).
- **وحدات أعمال مكتملة في الخلفية ولوحة الأدمن:**
  - إدارة المستخدمين، الشركات (`Business`)، الخطط (`Plans`)، العملات، البنرات، التصنيفات، الوحدات، المصنّعين، العملاء/الموردين (`Parties`)، المنتجات، المخزون، المبيعات والمشتريات والمرتجعات، المصروفات والإيرادات، الوصفات الطبية (`Prescriptions`)، تفاعلات الأدوية (`DrugInteractions`)، تنبيهات الصلاحية (`ExpiryAlerts`)، FEFO، التنبؤ والطلب التلقائي (`Prediction` / `AutoOrder` / `InventoryTurnover`)، الجرد المخزني والمالي (`StockAudit` / `FinancialAudit`)، التأمين (`Insurance` — شركات/وثائق/مطالبات)، المخازن وتحويلاتها (`Warehouses` / `StockTransfers`)، التتبع والاستدعاء الدوائي (`Traceability`)، الولاء وCRM (`Loyalty`)، الإيصالات (`Receipts`)، أوامر الشراء (`PurchaseOrders`)، إذونات الاستلام (`GRN`)، فواتير ومدفوعات الموردين (`SupplierInvoices` / `SupplierPayments`)، انتباه الأطباء (`DoctorAttention`)، الورديات والصندوق (`Shifts`)، العروض (`Promotions`)، المحاسبة (`Accounting`)، تحليلات المنتجات، التدقيق (`AuditLogs`)، المصادقة الثنائية (`TwoFactorController` / `Totp`).
  - تكامل **Stripe Connect V2** (`StripeConnectService`, `StripeWebhookController`, `StripeConnectController`, `StripeConnectStorefrontController` + 5 واجهات Blade + 10 اختبارات Feature).
  - تكامل **ETA للفوترة الإلكترونية المصرية** (هيكل أساسي في `EtaInvoiceController` و`EtaInvoiceService` و`EtaService`).
  - **OpenAPI 3.1 ذاتي التوليد** عبر `ApiDocController` (`GET /api/v1/docs`) مع عارض ويب في `resources/views/admin/api-docs.blade.php`.

### 3.3 قواعد البيانات وSupabase (الطبقة المحلية)
- **توافق أنواع المخطط (Schema Type Families):** أداة `tools/audit-schema-types.py` تؤكد: `migrations declare 151 tables / 1916 columns` مقابل `production has 148 tables / 1907 columns` مع **`0` تعارض أنواع صلب (Hard Type Mismatches)**.
- **محرك Supabase في Laravel:**
  - `App\Auth\SupabaseUserProvider` + `App\Support\Supabase\SupabaseAuthClient` (GoTrue) + `App\Models\AuthUser`.
  - `App\Http\Middleware\SetSupabaseContext` (تفعيل `SET LOCAL ROLE authenticated/anon` و`request.jwt.claims` داخل Transaction لتطبيق RLS).
  - `App\Http\Middleware\VerifySupabaseJwt` (تحقق HS256 HMAC صارم + `iss`/`aud`/`exp`).
  - `App\Services\SupabaseStorage` (رفع/حذف/روابط موقعة لـ `backups` و`uploads` مع تراجع محلي).
  - إصلاح تصعيد الصلاحيات على `app_users` موثق في `tools/rls-audit.sql` و`RUNBOOK.md`.
- **دعم العربية في Laravel وFlutter:**
  - لوحة الأدمن وصفحات الهبوط و`index.html` تدعم العربية وRTL.
  - ملف `pharmacy-store-app-codecanyon-main/lib/l10n/intl_ar.arb` مترجم فعلياً بـ **763 مفتاحاً** من أصل 765 (المفتاح الوحيد المطابق للإنجليزية هو الاختصار `mrp`) ومولَّد في `lib/generated/intl/messages_ar.dart`.

### 3.4 البنية التحتية والاختبارات
- **Docker & Render:** `Dockerfile` متعدد المراحل (nginx + php-fpm + supervisord + ext-redis) + `docker-compose.valkey.yml` + `render.yaml`.
- **الاختبارات (Laravel):** 56 ملف اختبار (`42 Feature` + `13 Unit`) تغطي مسارات حساسة (الأمان، العزل `TenantContextTest`، `SchemaDriftTest`، `MigrationTypeContractTest`، `SupplyChainHardeningTest`، `StripeConnectTest`، `OperationsTest`، `PurchaseOrderTest` وغيرها).
- **CI/CD:** 4 مسارات عمل في `.github/workflows/` (`ci.yml`, `phpunit.yml`, `runtime.yml`, `secret-scan.yml` مع `gitleaks`).
- **الموقع التعريفي الثابت:** `index.html` + `src/main.js` + `src/style.css` يدعم العربية والإنجليزية ويعمل بنجاح كنشر ثابت على Vercel (`z-syst-site` — 3 عمليات نشر `READY`).

---

## 4. الناقص (Missing)

### 4.1 على مستوى Laravel والوحدات
1. **وحدة `Modules/Landing` معطَّلة وغير محمَّلة إطلاقاً عند الإقلاع:**
   - `composer.json` السطر 59 يدرج `"Nwidart\\Modules\\ModulesServiceProvider"` داخل `dont-discover`.
   - `config/app.php` لا يسجّل `Modules\Landing\App\Providers\LandingServiceProvider`.
   - `bootstrap/providers.php` غير موجود في المستودع.
   - `config/modules.php` غير موجود في المستودع.
   - الملف الوحيد الذي يشير للوحدة هو ملف كاش قديم `bootstrap/cache/landing_module.php` الذي لا يُقرأ في `bootstrap/app.php`.
   - **النتيجة:** كل مسارات `/`، `/about-us`، `/blogs`، `/plans`، `/contact-us`، `/api/v1/landing*` وكل واجهات الأدمن الـ 35 (`landing::*`) غير مسجلة فعلياً وقت التشغيل.
2. **مكتبات Composer مطلوبة في الإعدادات ومفقودة من `composer.json` / `composer.lock`:**
   - `league/flysystem-aws-s3-v3`: **غير مثبتة** رغم أن `.env.example` يضبط `FILESYSTEM_DISK=s3` و`BACKUP_DISK=s3`!
   - `predis/predis`: **غير مثبتة** رغم أن `.env.example` يضبط `BROADCAST_DRIVER=redis` و`Dockerfile`/`supervisor.conf` يشغّلان `queue:work redis` (يعتمد على امتداد `ext-redis` فقط ولا يعمل عبر predis).
3. **موفّران (Service Providers) معطَّلان بالتعليق في `config/app.php`:**
   - `App\Providers\BroadcastServiceProvider::class` معلَّق (السطر 224) ← مسارات `routes/channels.php` وPusher/Redis broadcasting لا تعمل.
   - `App\Providers\BladeServiceProvider::class` معلَّق (السطر 228) ← التوجيهات المخصصة `@safe` و`@safeUrl` و`@safeAttr` و`@stripExcept` غير مسجَّلة (وغير مستخدمة حالياً في Views).
4. **ملف Blade مفقود:**
   - `app/Http/Controllers/PaymentController.php:206` يستدعي `view('payments.status')`، بينما `resources/views/payments/` يحتوي 7 ملفات ولا يوجد بها `status.blade.php`.
5. **3 متحكمات بلا أي مسار (Unused / Unrouted Controllers):**
   - `app/Http/Controllers/Admin/ZSystLanguageController.php` (له 4 واجهات Blade في `resources/views/admin/website-setting/languages/` ولا يوجد له مسار واحد في `routes/admin.php`!).
   - `app/Http/Controllers/Api/ZSystPrivacyController.php` (لا يوجد له مسار).
   - `app/Http/Controllers/Api/ZSystTermsController.php` (لا يوجد له مسار).
6. **6 خدمات يتيمة (0 مراجع خارجية في الكود):**
   - `app/Services/IntegrationService.php`
   - `app/Services/Integrations/EtaService.php`
   - `app/Services/Integrations/PaymobService.php`
   - `app/Services/Integrations/WhatsAppService.php`
   - `app/Services/PurchaseReportService.php`
   - `app/Services/TenantService.php`
   - (بالإضافة إلى `app/Services/SecurityService.php` الذي صُرّح بأنه متروك بلا مستدعين منذ 2026-11-13).
7. **نقص إعداد MySQL في `config/database.php`:**
   - `config/database.php` يعرّف اتصالات `sqlite` و`pgsql` و`sqlsrv` فقط — **لا يوجد اتصال `mysql`** رغم أن `RUNBOOK.md` (§1 و§2) يشرح تشغيل المشروع على MySQL (`DB_CONNECTION=mysql`)!
8. **ترجمات PHP مفقودة:**
   - مجلد `lang/` يحتوي على ملفات JSON للدول فقط (`au-en.json`, `bf-fr.json`...) ولا توجد ملفات ترجمة PHP (`lang/ar/*.php` أو `lang/en/*.php`) كما ورد صراحة في تعليق `AdminMiddleware.php`.

### 4.2 على مستوى تطبيق Flutter (`pharmacy-store-app-codecanyon-main/`)
1. **نقص أذونات Android الحرجة لنسخة الإنتاج (Release):**
   - `android/app/src/main/AndroidManifest.xml` **يفتقر إلى `<uses-permission android:name="android.permission.INTERNET" />`** (موجود فقط في `debug/` و`profile/`!) ← **نسخة Release APK لن تستطيع الاتصال بالإنترنت إطلاقاً!**
   - يفتقر كذلك إلى أذونات البلوتوث (`BLUETOOTH`, `BLUETOOTH_CONNECT`, `BLUETOOTH_SCAN`, `BLUETOOTH_ADMIN`) اللازمة لطباعة الإيصالات الحرارية.
2. **غياب تكامل Supabase في تطبيق الموبايل:**
   - **0 ملفات Dart** تشير إلى Supabase (المصادقة كلها تستخدم Laravel Sanctum عبر `SharedPreferences`/`FlutterSecureStorage`).
3. **ميزات كاملة موجودة في Laravel API ومفقودة تماماً من تطبيق Flutter (0 ملفات/شاشات):**
   - استلام البضائع **GRN** (`grn`)
   - أوامر الشراء **Purchase Orders** (`purchase-order`)
   - فواتير الموردين **Supplier Invoices** (`supplier-invoice`)
   - المخازن المتعددة **Warehouses & Stock Transfers** (`warehouse`)
   - التتبع الدوائي والاستدعاء **Traceability & Recalls** (`traceability`, `recall`)
   - الولاء وCRM **Loyalty** (`loyalty`)
   - الورديات والخزينة **Cash Register / Shifts** (`cash.register`, `shift`)
   - العروض والخصومات **Promotions** (`promotion`)
   - المحاسبة **Accounting** (`accounting`)
   - الفاتورة الإلكترونية المصرية **ETA**
   - المصادقة الثنائية **2FA / Two-Factor** (`two.factor`)
   - تكامل الدفع Stripe (`stripe`) والتحقق البيومتري (`biometric`) وتطبيق الوضع الداكن الكامل (`dark` موجود فقط في 5 ملفات بينما `main.dart` يثبّت `theme: lightTheme()` دون `darkTheme`).
4. **نقص مفاتيح ترجمة عربية صغيرة في Flutter:** `intl_ar.arb` يحتوي 763 مفتاحاً مقابل 765 في `intl_en.arb`.
5. **انعدام شبه كامل لاختبارات Flutter:** ملف واحد فقط `test/widget_test.dart` (اختبار عدّاد افتراضي لاختبار قالب Flutter!).

### 4.3 على مستوى Supabase والخدمات السحابية المتصلة
1. **غياب Edge Function `z-syst-api` من المستودع:**
   - في مشروع Supabase السحابي (`atvttthrqsybjjwrbiyl`) توجد Edge Function نشطة `z-syst-api` (الإصدار `v4`، تعتمد `jsr:@supabase/supabase-js@2.116.0`، `verify_jwt: true`) — **لا يوجد لها أي ملف كود داخل المستودع** (`supabase/` يحتوي فقط `config.toml` و`update_2026_10_01.sql`).
2. **غياب SQL Snippet من المستودع:**
   - يوجد Snippet محفوظ في لوحة Supabase (`Atomic Pharmacy Sale Creation with Inventory Checks` بتاريخ 2026-05-29، يعرّف `create_sale_with_items` و`get_inventory_alerts`) — غير موجود في أي ملف migration أو SQL في Git.
3. **غياب 63 جدولاً من تغطية RLS المسجَّلة:** سكربت `tools/rls-audit.sql` يغطي 88 جدولاً سحابياً مقابل 151 جدولاً في migrations المستودع.
4. **إعدادات Supabase Auth ناقصة في السحابة:**
   - `smtp_host: null` (البريد يعتمد على SMTP الافتراضي لـ Supabase والمقيود بـ `rate_limit_email_sent: 2` رسالة/ساعة!).
   - `password_hibp_enabled: false` (فحص كلمات المرور المسربة معطل).
5. **Notion فارغ:** البحث في الموصل المتصل (`notion`) عن `Z-Syst` و`ZSyst` و`صيدلية` أعاد **0 نتائج**.
6. **لا توجد اختبارات E2E (Dusk / Playwright / Cypress)** ولا اختبارات `Module/Landing` ولا اختبارات لتطبيق Flutter ولا اختبارات حقيقية ضد PostgreSQL في CI (كل الـ CI يعمل على SQLite فقط!).

---

## 5. المعطوب (Broken)

### 5.1 أخطاء حرجة في تطبيق Flutter (`pharmacy-store-app-codecanyon-main/`) — **التطبيق لا يُبنى (Build Failure)**
1. **9 استيرادات Dart مكسورة فعلياً (ملفات/مسارات غير موجودة — تفشل عملية الترجمة `flutter build`):**
   - `lib/Screens/Fefo/fefo_logs_screen.dart:4` → `import 'package:mobile_pos/Provider/language_provider.dart';`
   - `lib/Screens/Fefo/fefo_report_screen.dart` → `package:mobile_pos/Provider/language_provider.dart`
   - `lib/Screens/Fefo/fefo_settings_screen.dart` → `package:mobile_pos/Provider/language_provider.dart`
   - (المسار الصحيح الفعلي هو `lib/Screens/language/language_provider.dart` وليس `lib/Provider/`!)
   - `lib/Screens/FinancialAudit/repo/financial_audit_repo.dart:6` → `import 'model/financial_audit_model.dart';` (المجلد `model/` شقيق لـ `repo/` وليس داخله!)
   - `lib/Screens/StockAudit/repo/stock_audit_repo.dart:6` → `import 'model/stock_audit_model.dart';` (نفس الخطأ!)
   - `lib/Screens/Loss_Profit/loss_profit_screen.dart:10` → `import '../../../constant.dart';` (يخرج خارج `lib/`! الصحيح `../../constant.dart`)
   - `lib/Screens/Purchase List/purchase_list_screen.dart:13` → `import '../../../constant.dart';` (يخرج خارج `lib/`! الصحيح `../../constant.dart`)
   - `lib/Screens/Sales List/sales_list_screen.dart:14` → `import '../../../constant.dart';` (يخرج خارج `lib/`! الصحيح `../../constant.dart`)
   - `lib/Screens/Authentication/forgot password/forgot_password.dart` → استيراد خاطئ لـ `../../../../widgets/buttons widgets/button_widgets.dart` (مسار غير موجود خارج `lib/`).
2. **نطاق API Placeholder مضبوط في الكود:**
   - `lib/app_config/api_config.dart`: `static const String domain = 'https://YOUR-Z-SYST-DOMAIN/';` و`devDomain = 'http://10.0.2.2:8080/'`.
3. **طلب API معطوب داخل `lib/Repository/API/zsyst_api.dart`:**
   - دوال `stockTakeOpen` و`stockTakeCurrent` و`stockTakeScan` و`syncOfflineSales` تستقبل المعامل `bearerToken` لكنها تستدعي `_send(...)` الذي يتجاهله ويستخدم `this.token` الفارغ.
   - دالة طباعة الجرعات تستدعي `_u('../admin/dose/$payload').resolveUri(_u(''))` بمسار نسبي مكسور.
4. **مسار API مطلوب من Flutter وغير موجود في `routes/api.php`:**
   - `lib/Screens/subscription/Repo/subscriptionPlanRepo.dart:43` يطلب `GET ${APIConfig.url}/gateways` (`/api/v1/gateways`) — لا يوجد هذا المسار في `routes/api.php`!
5. **إعدادات إصدار Android/iOS مكسورة للإنتاج:**
   - `android/app/build.gradle`: `namespace` و`applicationId` ما زالا `com.example.acnoo_pharmacy_app`، وإعداد `release` موقّع بـ `signingConfig = signingConfigs.debug`!
   - `android/app/src/main/AndroidManifest.xml`: `android:label="Pharmacy"` + إذن خطير `MANAGE_EXTERNAL_STORAGE` + **غياب إذن `INTERNET`**.
   - `ios/Runner/Info.plist` و`project.pbxproj`: `CFBundleDisplayName = "Acnoo Pharmacy App"` و`PRODUCT_BUNDLE_IDENTIFIER = com.example.acnooPharmacyApp`.
   - `lib/app_config/app_config.dart`: اسم التطبيق `"Pharmacy Store"` و`purchaseCode = 'Please enter your purchase code'`.
   - `lib/GlobalComponents/license_verifier.dart`: نافذة خطأ CodeCanyon/Envato (`"Please buy our product from envato to get a new purchase code"`).
6. **ملف Dart صفري (0 bytes):**
   - `lib/Screens/Sales/Model/SalesTransaction.dart` فارغ تماماً.
7. **تبعيات غير منضبطة أو خاطئة في `pubspec.yaml`:**
   - `intl:` بلا تحديد إصدار (غير مقيد!)، و`intl_utils: ^2.8.8` موجود في `dependencies` بدلاً من `dev_dependencies` (مع أنه أداة توليد!).
   - `fonts/` يحتوي `NotoSansBengali-Regular.ttf` (خط بنغالي غير مستخدم لواجهة عربية!) بينما `NotoSans-Regular.ttf` غير مدرج في `pubspec.yaml`.
   - `ios/Podfile` غير موجود داخل `ios/`.

### 5.2 أخطاء حرجة في Laravel والـ Routes والـ Views
1. **مسارات بوابات الدفع المصرية في `routes/web.php:18-46` مكسورة 100% على Laravel 12:**
   - تستخدم صيغة string controllers المحذوفة منذ Laravel 8 (`'namespace' => 'App\Library'`, `'VodafoneCash@view'`, `'OrangeCash@view'`, `'InstaPay@view'`, `'BankCard@view'`, `'Fawry@view'`, `'CashPayment@view'`). أي طلب لأي من المسارات الـ 12 سيرمي استثناء `Target class [VodafoneCash] does not exist` (500)!
2. **18 استدعاء `route('...')` مكسوراً في Blade Views وControllers (تُحدث `Route [xxx] not defined` 500 عند فتح الصفحات/القوائم):**
   - `route('admin.languages.index')` (4 مواضع في `Admin/ZSystLanguageController.php`)
   - `route('admin.products.create')`, `edit`, `show`, `destroy`, `export` (5 مواضع في `resources/views/admin/products/index.blade.php` — المسارات المعرّفة هي `index` و`store` فقط في `routes/admin.php:439-440`)
   - `route('admin.sales.index')` (`resources/views/admin/pharmacy-dashboard.blade.php:189`)
   - `route('admin.loyalty.customers')` (`resources/views/admin/loyalty/index.blade.php:110`)
   - `route('admin.stock.adjust')`, `route('admin.stock.show')`, `route('admin.warehouse.index')` (3 مواضع في `resources/views/admin/warehouse/index.blade.php`)
   - `route('admin.traceability.logs')` (موضعان في `resources/views/admin/traceability/index.blade.php`) و`route('admin.traceability.recalls.store')` (`resources/views/admin/traceability/initiate-recall.blade.php:20`)
   - `route('admin.website-setting.languages.create|edit|store|update')` (4 مواضع في `resources/views/admin/website-setting/languages/*`).
3. **ملف Blade مفقود:**
   - `app/Http/Controllers/PaymentController.php:206` يستدعي `view('payments.status')` → خطأ 500 (`View [payments.status] not found`).
4. **وحدة `Modules/Landing` معطَّلة فعلياً رغم وجود 348 ملفاً:**
   - بسبب `dont-discover` في `composer.json` وعدم تسجيل `LandingServiceProvider` في `config/app.php`، كل مسارات الصفحة الرئيسية `/` و`/blogs` و`/plans` و`/api/v1/landing` ولوحة تحكم الموقع غير محمَّلة.
   - داخل الوحدة نفسها: خطأ إملائي في اسم المتحكم `ZSystPrivacyPloicyController.php`، وملف 0 bytes `Modules/Landing/resources/assets/sass/app.scss`، واعتماد واسع على كلاسات `App\Models\Option` و`App\Models\Plan` و`App\Models\BusinessCategory` و`App\Helpers\HasUploader` التي إما غير موجودة أو تغيّرت بعد التحول لـ Supabase!
5. **خطأ في `app/Models/User.php`:**
   - السطران 29 و32 يكرران `use HasApiTokens;` داخل نفس الكلاس (بالإضافة إلى وراثته من `AppUser` الذي يستخدمه أيضاً)، و`$fillable` فارغ (يرث من `AppUser`).
6. **خطأ في `app/Http/Middleware/DemoMode.php`:**
   - يستدعي `User::findOrFail($request->route('profile'))` حيث معرفات `app_users` أصبحت `UUID` بينما بعض مسارات الأدوار/المستخدمين القديمة تفترض معرّفات رقمية، كما يستدعي `Route::currentRouteName()` مقارنة بـ `'admin.users.delete-all'` (صحيح) لكنه لا يغطي مسارات Supabase الجديدة.
7. **ثغرات/ملاحظات أمنية متبقية من `Vulnscan_results.md` و`routes/web.php`:**
   - `routes/web.php:11-13`: `GET /payments-gateways/{plan_id}/{business_id}` و`POST /payments/{plan_id}/{gateway_id}` غير محمية بـ `auth` (محمية بـ `throttle:20,1` فقط — يمكن لغير مصادَق إغراق جدول معاملات البوابة).
   - `app/Http/Controllers/Admin/SystemSettingController.php` ما زال يكتب مباشرة إلى ملف `.env` عبر `writeEnv()` (موثق في `PROJECT_ISSUES_AND_FIXES.md §0.3`).
   - `app/Http/Controllers/Api/ZSystSaleController.php:261`: `taxAmount` لا يزال يؤخذ من مدخل العميل (`$request->tax_amount ?? 0`) دون مطابقته مع جدول `taxes` المرتبط بالفاتورة (رغم تقييده بـ `>= 0`).
   - `app/Services/Integrations/EtaService.php:50,59`: يحتوي `TODO` صريحاً لعدم اكتمال خريطة وحدات الضرائب المصرية (`LTR/KGM/EA`) و`taxableItems => []`.

### 5.3 أخطاء حرجة في قواعد البيانات والـ Migrations
1. **51 خطأ ترتيب مفاتيح أجنبية (FK Ordering Bugs) — `php artisan migrate:fresh` سيفشل حتماً على PostgreSQL!**
   - السبب الجذري: جدول `app_users` أُنشئ في migration بتاريخ **`2026_11_01_000001_create_app_users_table.php`**، بينما **49 عموداً في أكثر من 25 جدولاً أقدم** (من `2023_12_24` حتى `2026_08_07`: `expenses`, `purchases`, `sales`, `due_collects`, `incomes`, `prescriptions`, `auto_order_suggestions`, `stock_audits`, `stock_reconciliations`, `financial_audit_logs`, `stock_movements`, `insurance_claims`, `audit_logs` x2, `warehouses`, `recall_traceability`, `loyalty_crm`, `receipts`, `barcodes`, `purchase_orders`, `supplier_invoices`, `doctor_attention`, `grn`, `supplier_management`, `payment_tracking`, `credit_debit`, `approval_workflow`, `budgets`, `quality_standards`, `subscription_system`) تعرّف `foreignUuid('user_id')->constrained('app_users')`!
   - كذلك `Modules/Landing/.../2025_01_13_092835_create_comments_table.php` يشير إلى `blogs` و`comments` (موجودة لاحقاً في `2026_11_10`).
   - **لماذا لم يظهر الخطأ في CI؟** لأن CI يشغّل SQLite دون تفعيل `PRAGMA foreign_keys = ON` على مستوى DDL في migrations؛ أما على **PostgreSQL** (سواء محلي أو Supabase) فسيصبح الترحيل الجديد مستحيلاً!
   - يضاف إلى ذلك ما وثّقه الكود نفسه في `ZSystSaleController.php:286`: جدول `sales.user_id` ما زال يحمل FK قديماً من نوع `integer` نحو جدول `users` بينما `auth()->id()` أصبح `UUID` في `app_users`، فتم ترقيعها بتخزين `user_id` داخل `sales.meta`!
2. **تصادمات Timestamps في `database/migrations/` (3 تصادمات):**
   - `2014_10_11_000001` → **4 ملفات** (`business_categories`, `businesses`, `currencies`, `gateways`).
   - `2014_10_12_100000` → **ملفان** (`password_reset_tokens`, `password_resets`).
   - `2023_12_24_171614` → **3 ملفات** (`box_sizes`, `medicine_types`, `products`).
3. **فشل `DatabaseSeeder::clearTables()` على PostgreSQL:**
   - `database/seeders/DatabaseSeeder.php` ينفّذ `DB::table('users')->truncate()`، لكن migration `2026_11_08_000003_replace_legacy_users_table_with_view.php` حوّل `users` إلى **`VIEW`** فوق `app_users` — وPostgreSQL **يرفض تنفيذ `TRUNCATE` على View**!
4. **أوامر `DB::statement` غير محروسة حسب نوع المحرك (تتعطل على MySQL):**
   - `2026_11_12_000001_enforce_tenant_ownership_on_business_id.php` (الأسطر 98، 121، 179): أوامر `ALTER TABLE ... ALTER COLUMN ... SET NOT NULL` خاصة بـ PostgreSQL دون فحص `getDriverName() === 'pgsql'`!
5. **انحراف المخطط بين الـ Migrations وقاعدة الإنتاج (`audit-schema-types.py`):**
   - جدول `stripe_connected_accounts` (من migration `2026_11_16_000001`) **غير موجود في قاعدة الإنتاج**.
   - 8 أعمدة مُصرَّحة في migrations غير موجودة في الإنتاج (`auto_order_suggestions.{enabled,max_stock_level,min_stock_level}`, `goods_received_notes.verified_by`, `prescriptions.reviewed_by`, `purchase_orders.{approved_by,rejected_by}`, `traceability_logs.user_id`).
   - 34 عموداً موجودة في قاعدة الإنتاج بلا migrations مقابلة (منها `suppliers.name` مقابل `company_name`، `suppliers.status` مقابل `is_active`، `stock_audit_details.counted_quantity` مقابل `physical_quantity`، `receipt_settings.header/footer` مقابل `receipt_header/footer`...).

### 5.4 أخطاء في Supabase وVercel وCI/CD
1. **مشروع Supabase السحابي `Z-Syst` (`atvttthrqsybjjwrbiyl`) متوقف (`INACTIVE / PAUSED`):**
   - `get_project_health` أعاد `400 No active services` و`list_migrations` أعاد `544 Connection timeout` — قاعدة الإنتاج السحابية متوقفة حالياً (عادة بسبب الخطة المجانية بعد فترة خمول).
2. **انحراف إعدادات `supabase/config.toml` و`supabase/update_2026_10_01.sql` عن إعدادات السحابة الفعلية:**
   - السحابة: `site_url: https://app.z-syst.com`، `disable_signup: true`، `mfa_totp_enroll_enabled: true`، `external_email_enabled: true`.
   - `supabase/config.toml`: `site_url = "http://127.0.0.1:8000"`، `enable_signup = true`، `enable_signup = false` للموبايل، `mfa.totp_enroll_enabled = false`، `password_hibp_enabled = false`.
   - `supabase/update_2026_10_01.sql`: يوثّق تعارضاً غير محسوم بين أعمدة camelCase وsnake_case في Supabase (`products."productName"` مقابل `products.product_name`).
3. **خطأ هيكلي في `tools_local/upload_to_supabase.py`:**
   - كود مكرر غير قابل للوصول بعد `return 2`.
4. **فشل جميع عمليات نشر مشروع Vercel `z-syst`:**
   - `z-syst` (`z-syst.vercel.app`): جميع عمليات النشر فاشلة (`ERROR`):
     - `dpl_7jMciGzkAnCgTajZe2UvTGuuknBH` (2026-07-18): `STATIC_BUILD_NO_OUT_DIR` (`No Output Directory named "dist" found`).
     - `dpl_D4CnAaSQyrHnHX2xjdBuDxHVboXY` (2026-11-04): `git_info_fail` (`GitHub fetch error - status: 404`).
     - يحتوي المشروع على ~30 متغير بيئة Laravel فارغة (`""`) مع إعداد `framework: vite` و`buildCommand: npm run build` — خلط معماري كامل بين تطبيق Vite ثابت وتطبيق Laravel PHP!
5. **ملفات صفرية بايت (11 ملفاً فارغاً):**
   - `public/favicon.ico` (0 bytes — أيقونة المتصفح مكسورة!)
   - `pharmacy-store-app-codecanyon-main/lib/Screens/Sales/Model/SalesTransaction.dart` (0 bytes)
   - `Modules/Landing/resources/assets/sass/app.scss` (0 bytes)
   - + 8 ملفات فارغة أخرى (`.gitkeep` وملفات هيكلية).

---

## 6. المكرر (Duplicated)

### 6.1 المجلدات والأصول والملفات
1. **275 مجموعة تكرار مطابقة تماماً (SHA256) في ملفات الأصول والقوالب:**
   - مرآة كاملة لمجلد `Modules/Landing/resources/assets/web/` داخل `public/assets/web/` (تكرار مئات ملفات CSS/JS/الصور/الخطوط مثل `slick.min.js` و`slick-theme.css`).
   - صور متطابقة بالبايت: `logo.png` == `favicon.png`، `shape-01.png` == `shape-02.png`، `Body.jpg` == `Video.jpg`.
   - قوالب Blade مكررة: `resources/views/layouts/master.blade.php` == `Modules/Landing/resources/views/...` وقوالب `excel-csv.blade.php` المتطابقة عبر 7 مجلدات أدمن.
2. **تكرار هائل في ملفات الترجمة `lang/*.json`:**
   - عشرات الملفات المتطابقة بايتاً ببايت (مثلاً `lang/bf-fr.json` مطابق لـ 5 ملفات `*-fr.json`، `lang/cl-es.json` مطابق لـ 8 ملفات `*-es.json`، `lang/au-en.json` مطابق لـ 11 ملف `*-en.json`).
3. **ازدواجية شجرتي التوثيق:**
   - `documentation/` (`26.16 MB` — توثيق CodeCanyon HTML القديم ومربوط بـ `firebase.json`) في مقابل `docs/` (`5.12 MB` — تقارير Z-Syst الحديثة).
4. **تكرار مهارات الوكلاء والأدوات:**
   - `.agents/skills/supabase*` مكررة بالكامل داخل `agent/skills/supabase*`.
   - `.agents/skills/design/references/slides-*` مكررة داخل `.agents/skills/slides/references/*`.
   - `public/manus-routes.json` مكرر في `vercel-public/manus-routes.json`.
5. **تكرار ملف `config/app.php` للموفّرين:**
   - `AuthServiceProvider` مكرر في السطرين 192 و223، و`BroadcastServiceProvider` مكرر في السطرين 193 و224 (الأول مفعّل والثاني معلَّق!).

### 6.2 تكرار المسارات في Laravel (Routes Duplication)
1. **في `routes/api.php`:**
   - `GET /api/v1/suppliers/top-performers` معرَّف **مرتين** بنفس الاسم (`L139` و`L142`).
   - `Route::apiResource('barcodes', Api\BarcodeController::class)` معرَّف **مرتين** (`L70` تحت `/v1/barcodes` و`L398` تحت `/admin/barcodes`).
   - `GET barcodes/search` معرَّف **مرتين** (`L82` و`L397`).
   - `purchase-orders` + 9 مسارات فرعية (`pending`, `overdue`, `statistics`, `show`, `send`, `approve`, `reject`, `cancel`, `convert`) معرَّفة **مرتين** (`L117–126` تحت `/v1/purchase-orders` و`L414–423` تحت `/purchase-orders` كـ legacy aliases).
2. **في `routes/admin.php`:**
   - `GET dashboard-reports/overall` معرَّف **3 مرات** بنفس الاسم `admin.dashboard-reports.overall` (`L291` داخل مجموعة الأدمن، `L441` داخلها مرة ثانية، `L446` خارجها!).
   - `POST pos/sync` معرَّف **مرتين**: في `routes/api.php:406` (`/api/v1/pos/sync`) وفي `routes/admin.php:422` (`/admin/pos/sync` يستدعي `Api\OfflineSyncController`!).

### 6.3 تكرار جداول الـ Migrations والموديلات (Database & Models Duplication)
1. **7 جداول مُنشأة أكثر من مرة في الـ Migrations (6 منها بمخططات متضاربة!):**
   - `audit_logs`: مُنشأ في `2026_08_01_000001` (غير محروس بـ `hasTable`) ومرة ثانية في `2026_08_07_000001` (محروس بـ `hasTable`).
   - **6 جداول مكررة بين `Modules/Landing/Database/migrations/2025_01_13_*` و`database/migrations/2026_11_10_000004..000009*` بمخططات مختلفة:**
     - `blogs`: (`descriptions`, `meta`, `string user_id`) ضد (`content`, `jsonb tags`, `uuid user_id`).
     - `comments`: (يحتوي `comment_id`) ضد (بدون `comment_id`).
     - `features`: (يحتوي `bg_color`) ضد (يحتوي `description`).
     - `messages`: (يحتوي `phone`, `company_name`) ضد (يحتوي `subject`).
     - `pos_app_interfaces`: (يحتوي `status`) ضد (يحتوي `title`, `description`).
     - `testimonials`: (بدون `status`) ضد (يحتوي `status`).
2. **10 مجموعات موديلات Eloquent مكررة ومتضاربة في `app/Models/`:**
   - `GRNItem.php` (`grn_items`، 11 حقلاً) مقابل `GrnItem.php` (فارغ 0 حقول — **تصادم حالة أحرف يكسر macOS/Windows!**).
   - `DoctorAttentionSetting.php` و`DoctorAttentionSettings.php` (**نفس الجدول `doctor_attention_settings`** بنفس الـ 14 حقلاً).
   - `SaleDetail.php` و`SaleDetails.php` (**كلاهما `sale_details`!**) + `SaleItem.php` (`sale_items`).
   - `PurchaseDetail.php` و`PurchaseDetails.php` (**كلاهما `purchase_details`!**) + `PurchaseItem.php` (`purchase_items`).
   - `SaleReturnDetail.php` و`SaleReturnDetails.php` (**كلاهما `sale_return_details`!**) + `SaleReturnItem.php` (`sale_return_items`).
   - `PurchaseReturnDetail.php` (`purchase_return_details`) + `PurchaseReturnItem.php` (`purchase_return_items`).
   - `StockAudit` + `StockAuditDetail` مقابل `StockTake` + `StockTakeItem` (نظاما جرد متوازيان!).
   - `User` و`AppUser` (**كلاهما `$table = 'app_users'`**) + `AuthUser` (`auth.users`).
   - `Plan` + `SubscriptionPlan`، و`PlanSubscribe` + `Subscription`.
3. **9 موديلات Eloquent يتيمة (0 مراجع خارج نفس الملف):**
   - `CashRegisterTransaction`, `CouponRedemption`, `FinancialTransaction`, `PrescriptionItem`, `PrescriptionRefill`, `PurchaseReturnItem`, `SaleReturnDetail`, `SaleReturnItem`, `StockTakeItem`.

### 6.4 التكرار في Flutter وFirebase وVercel
- **Flutter:** شاشات مصادقة متعددة مكررة (`login_form.dart`, `sign_in.dart`, `sign_in_repo.dart`, `phone_OTP_screen.dart`, `verify_email.dart`)، وشاشات مكررة لـ `medicine type` و`manufacturer` و`supplier`/`vendor`.
- **Firebase:** `firebase.json`، `firestore.rules`، `firestore.indexes.json`، و`functions/` (552 حزمة في `functions/package-lock.json` مقابل ملف `index.ts` واحد بداخله `helloWorld` معلَّق بتعليق!) — كلها بقايا قالب قديم بعد الانتقال إلى Supabase.
- **Vercel:** مشروعان منفصلان (`z-syst` الفاشل و`z-syst-site` الثابت) لنفس المستودع، بالإضافة إلى نسختي `public/manus-routes.json` و`vercel-public/manus-routes.json`.

---

## 7. التبعيات والبنية التحتية والخدمات المتصلة (Dependencies & Ops)

### 7.1 التبعيات
| المنظومة | الوضع | أبرز الملاحظات |
|---|---|---|
| **PHP (`composer.json` / `composer.lock`)** | `92` prod + `42` dev | `laravel/framework v12.71.0`، `laravel/sanctum v4.3.3`، `barryvdh/laravel-dompdf v3.1.2`، `maatwebsite/excel 3.1.70`، `nwidart/laravel-modules v12.0.5`، `spatie/laravel-permission 6.25.0`، `stripe/stripe-php v23.0.0`، `guzzlehttp/guzzle 7.15.5`. **ينقص:** `league/flysystem-aws-s3-v3` و`predis/predis`. اسم الحزمة لا يزال `"laravel/laravel"`. |
| **Node الجذر (`package.json` / `package-lock.json`)** | `85` مدخل | `vite 7.3.8`، `supabase 2.122.1` — نظيف وخفيف للموقع التعريفي فقط. |
| **Node Firebase (`functions/package-lock.json`)** | `552` مدخل | `firebase-admin 14.5.0`، `firebase-functions 7.3.0`، `express 5.2.1`، `typescript 6.0.3`، `eslint 8.57.1` (قديم/EOL) — **مجلد ميت بالكامل** (`helloWorld` معلَّق). |
| **Flutter (`pubspec.yaml` / `pubspec.lock`)** | Dart `>=3.10.0-0 <4.0.0` / Flutter `>=3.27.0` | `intl:` غير مقيد، `intl_utils` في `dependencies` بدل `dev_dependencies`، `license_verifier` يتصل بـ `api.envato.com`، `app_config` يحمل بيانات Acnoo CodeCanyon. |

### 7.2 الخدمات السحابية المتصلة (Read-Only Audit)
- **Supabase (`Z-Syst`, `atvttthrqsybjjwrbiyl`, `eu-central-1`, Postgres 17):** حالته **`INACTIVE` (متوقف)**؛ Edge Function `z-syst-api` v4 نشطة سحابياً لكنها غائبة عن Git؛ 88 جدول RLS سحابياً مقابل 151 في الملفات؛ إعدادات Auth السحابية تفتقر لـ SMTP وHIBP.
- **Vercel (`zyadgams-projects`):**
  - `z-syst` (`z-syst.vercel.app`): **فاشل 100%** (آخر نشر فاشل `dpl_D4CnAaSQyrHnHX2xjdBuDxHVboXY` بسبب `git_info_fail 404`، وسابقاً `STATIC_BUILD_NO_OUT_DIR`، و~30 متغير Laravel فارغ).
  - `z-syst-site` (`z-syst-site.vercel.app`): **يعمل بنجاح** كنشر ثابت (`READY`، 3 عمليات نشر).
- **Notion:** متصل لكن لا توجد أي صفحات أو قواعد بيانات تخص Z-Syst (`0` نتائج).

### 7.3 CI/CD والاختبارات (`.github/workflows/`)
- `phpunit.yml` و`ci.yml` و`runtime.yml` تمنح `permissions: contents: write` وتدفع أرشيف `vendor.tar.gz` وملفات سجلات إلى فرع orphan اسمه `ci-runtime` (ممارسة غير آمنة وتضخّم المستودع وتكرر عمل CI).
- `phpunit.yml` يشغّل `migrate:fresh` على `sqlite :memory:` في خطوة منفصلة عن خطوة `php artisan test` (عملية PHP منفصلة تفقد الذاكرة!).
- `runtime.yml` يعمل بـ `if: always()` ويدفع الفشل كنجاح دون إيقاف، ولا يوجد أي Workflow لبناء Flutter (`flutter analyze` / `flutter test`).

---

## 8. خطة الإصلاح ذات الأولوية (Prioritized Action Plan)

### 🔴 P0 — حرج (يمنع التشغيل والبناء والنشر)
1. **إصلاح بناء Flutter فوراً:** تصحيح الـ 9 استيرادات المكسورة، ضبط `APIConfig.domain`، إضافة `INTERNET` وأذونات البلوتوث إلى `AndroidManifest.xml`، تغيير `applicationId`/`CFBundleIdentifier` والتوقيع، وإزالة/تعطيل `license_verifier.dart` وملف `SalesTransaction.dart` الصفري، وإصلاح `zsyst_api.dart`.
2. **إصلاح ترحيل قاعدة البيانات على PostgreSQL:** حل مشكلة ترتيب إنشاء `app_users` (51 FK bug)، إزالة `DB::table('users')->truncate()` من `DatabaseSeeder`، حراسة `DB::statement` الخاصة بـ Postgres، وتوحيد الـ 7 جداول المكررة بمخططاتها المتضاربة.
3. **إعادة تنشيط مشروع Supabase ومزامنة الكود:** استعادة مشروع `atvttthrqsybjjwrbiyl`، نسخ Edge Function `z-syst-api` وSQL Snippet إلى Git، ضبط SMTP وHIBP، وتوحيد `supabase/config.toml`.
4. **إصلاح مسارات Laravel المعطوبة:** إصلاح 12 مسار بوابات الدفع في `routes/web.php` (تحويلها لـ `[Class::class, 'view']`)، إصلاح الـ 18 استدعاء `route('...')` المكسور، وإنشاء `resources/views/payments/status.blade.php`.
5. **حسم وحدة `Modules/Landing`:** إما تفعيل `LandingServiceProvider` بشكل صحيح في `config/app.php` وحل تعارضات موديلاتها، أو اعتماد الموقع الثابت `z-syst-site` وإزالة 348 ملفاً ميتاً ومكرراً.
6. **تنظيف Vercel:** فصل مشروع `z-syst` عن Laravel (إما تحويله لواجهة أمامية حقيقية أو إلغاؤه/توجيهه لـ Render/Docker، والإبقاء على `z-syst-site` للموقع التعريفي).

### 🟠 P1 — عالٍ (يمنع اكتمال الوظائف الأساسية)
1. **إضافة `league/flysystem-aws-s3-v3` و`predis/predis`** إلى `composer.json` أو تعديل `.env.example` ليتطابق مع التبعيات المثبتة.
2. **حسم الازدواجية في الـ Models والـ Routes:** دمج الموديلات العشرة المكررة (`GRNItem/GrnItem`, `SaleDetail/SaleDetails`, `PurchaseDetail/PurchaseDetails`, `DoctorAttentionSetting/Settings`, `User/AppUser`)، وإزالة المسارات المكررة في `routes/api.php` و`routes/admin.php`، وتوجيه `pos/sync` من مكان واحد (`routes/api.php`).
3. **ربط المسارات المفقودة أو حذف الكود اليتيم:** `ZSystLanguageController`، `ZSystPrivacyController`، `ZSystTermsController`، وتوحيد مسار `GET /api/v1/gateways` مع Flutter.
4. **استكمال أعمدة الإنتاج المفقودة** (`stripe_connected_accounts` + 8 أعمدة + 34 عموداً غير موثقة في migrations).
5. **حماية `POST /payments/*` بـ `auth`** وإيقاف الكتابة المباشرة إلى `.env` في `SystemSettingController`.

### 🟡 P2 — متوسط (الجودة والنظافة والاختبارات)
1. **إزالة التكرار والتضخم:** حذف `zsyst-apple-design-samples.zip` (4.6 MB) وملفات `.pyc` الـ 4، مراجعة الـ 275 مجموعة أصول مكررة، توحيد `documentation/` و`docs/`، حذف `functions/` الفارغ (Firebase) إن لم يُستخدم.
2. **إضافة اتصال `mysql` في `config/database.php`** أو تحديث `RUNBOOK.md` ليطابق PostgreSQL حصراً، وإزالة `use HasApiTokens;` المكرر في `app/Models/User.php` وتفعيل أو حذف `BladeServiceProvider` و`BroadcastServiceProvider`.
3. **إصلاح CI/CD:** إيقاف دفع `vendor.tar.gz` إلى فرع `ci-runtime`، إضافة `flutter analyze` و`flutter test`، وإضافة خطوة اختبار حقيقية على PostgreSQL (بدلاً من SQLite وحده) وإضافة `ios/Podfile` واختبارات Flutter حقيقية.
4. **توحيد مسار المصادقة** بين Laravel Sanctum وSupabase JWT وتقليص الازدواجية، واستكمال TODO وحدة الضرائب في `EtaService`.

---

## 10. سجل الإصلاحات المنفّذة والتحقق (2026-12-24)

بناءً على موافقة المستخدم («ابدأ»)، نُفّذت الإصلاحات الحرجة (P0) وإصلاحات P1/P2 الآمنة داخل المستودع محليًا على الفرع `arena/4cdb9ffe-z-syst` (مع إبقاء الخدمات السحابية `Supabase` و`Vercel` للقراءة فقط):

1. **تطبيق Flutter (`pharmacy-store-app-codecanyon-main/`):**
   - إصلاح **8 استيرادات Dart نشطة معطوبة** في 8 ملفات (`Fefo` ×3، `FinancialAudit`، `StockAudit`، `Loss_Profit`، `Purchase List`، `Sales List`) — أصبح العدد **0** عبر جميع ملفات Dart الـ 403.
   - إصلاح `lib/Repository/API/zsyst_api.dart` (تمرير `bearerToken` في `stockTakeOpen`/`stockTakeCurrent`/`stockTakeScan`/`syncOfflineSales`، توحيد `_headersFor`، وإصلاح مسار `doseLookup` ليطابق `GET /admin/dose/{payload}`).
   - إصلاح `lib/app_config/api_config.dart` (نطاق إنتاج افتراضي `https://app.z-syst.com/` مع دعم `--dart-define=ZSYST_API_URL` ومنفذ تطوير محلي `8000`) و`lib/app_config/app_config.dart` و`lib/Screens/widget/about_comapny.dart` و`lib/GlobalComponents/license_verifier.dart` و`lib/Screens/Authentication/Repo/licnese_repo.dart` (إزالة الارتباط والتوكن المضمّن لـ Envato وربط التحقق بالـ Backend).
   - تحديث `android/app/src/main/AndroidManifest.xml` (إضافة أذونات `INTERNET` و`ACCESS_NETWORK_STATE` و`BLUETOOTH*` وتحديث الاسم إلى `Z-Syst Pharmacy`)، و`android/app/build.gradle` (`com.zsyst.pharmacy` وإعداد توقيع `release` عبر `key.properties` مع تحذير واضح)، و`ios/Runner/Info.plist` و`project.pbxproj` (`Z-Syst Pharmacy` / `com.zsyst.pharmacy`).
   - تحديث `pubspec.yaml` (`intl: ^0.20.2`، نقل `intl_utils: ^2.8.10` إلى `dev_dependencies`، وإضافة `NotoSans-Regular.ttf` مع الإبقاء على `NotoSansBengali-Regular.ttf`) وحذف الملف الفارغ غير المستخدم `SalesTransaction.dart`.

2. **مسارات وقوالب وتهيئة Laravel:**
   - تحويل المسارات الـ 12 لبوابات الدفع المصرية في `routes/web.php` من صيغة Laravel 5 (`'VodafoneCash@view'`) إلى صيغة Laravel 12 الحديثة (`Route::controller(...)`).
   - إنشاء `resources/views/payments/status.blade.php` المفقود والمطلوب في `PaymentController::orderStatus()`.
   - إصلاح جميع استدعاءات `route('...')` المعطوبة في القوالب والمتحكمات: ربط `ZSystLanguageController` بمسارات `admin.website-setting.languages.*` في `routes/admin.php` وإصلاح أسماء المسارات فيها، استكمال دوال ومسارات `Admin\ProductController` (`create/show/edit/update/destroy/export`) مع عزل المستأجر، وإصلاح الروابط المعطوبة في `products/index` و`pharmacy-dashboard` و`loyalty/index` و`warehouse/index` و`traceability/index` و`traceability/initiate-recall` و`accounting/index`، وحماية قائمة `Frontend Module` في `side-bar.blade.php` بـ `@if(Route::has(...))` لمنع انهيار كل صفحات الإدارة.
   - إضافة مسار `GET /api/v1/gateways` (لربط شاشة الاشتراكات في Flutter)، وربط نقاط `/api/v1/landing*` (لدعم `LandingApiTest`)، وإزالة المسارات المكررة فعليًا في `routes/api.php` و`routes/admin.php`.
   - إصلاح `app/Models/User.php` (إزالة `use HasApiTokens;` المكرر)، و`app/Models/Gateway.php` (`manual_data` المكرر)، و`app/Models/Language.php` (إضافة `code` إلى `$fillable`)، و`app/Http/Controllers/Admin/SaleController.php` (`permission:sales-read`)، وتفعيل `BladeServiceProvider` في `config/app.php`، وإضافة اتصال `mysql` في `config/database.php`.

3. **قاعدة البيانات والترحيلات والـ Seeders:**
   - حل جميع مشاكل ترتيب المفاتيح الأجنبية لجدول `app_users` (30 هجرة / 51 مرجع FK قبل `2026_11_01_000001`) عبر إضافة هجرتين تراكميتين آمنتين (`2014_10_12_000001_create_app_users_table.php` و`2023_12_24_000001_add_branch_id_to_app_users_table.php`) وحراسة `2026_11_01_000001` بـ `Schema::hasTable('app_users')` — أصبح العدد **0**.
   - تحصين `2026_11_08_000003_replace_legacy_users_table_with_view.php` عبر فحص نوع الـ View حسب المحرك (`pgsql`/`mysql`/`sqlite`)، وحراسة `2026_08_01_000001_create_audit_logs_table.php` و6 هجرات في `Modules/Landing/Database/migrations/` بـ `Schema::hasTable(...)` — أصبح عدد `DB::statement` غير المحمي **0**.
   - إصلاح `DatabaseSeeder::clearTables()` (استبدال `truncate('users')` بـ `truncate('app_users')` مع تخطي الـ Views بأمان) وتحصين `BusinessSeeder.php` بـ `$this->command?->...`.

4. **التنظيف والمحاذاة المحلية مع Supabase:**
   - إزالة `zsyst-apple-design-samples.zip` (4.60 MB) و4 ملفات `.pyc` المتتبعة.
   - توليد أيقونة صالحة `public/favicon.ico` (147 bytes).
   - إصلاح الكود غير القابل للوصول في `tools_local/upload_to_supabase.py`، ومحاذاة `supabase/config.toml` مع إعدادات `Z-Syst` Auth السحابية، وحفظ نسخة مرجعية من Snippet Supabase السحابي في `supabase/snippets/2026_05_29_atomic_pharmacy_sale_creation.sql` مع تنبيه اختلاف المخطط.

5. **التحقق الثابت (Static Verification):**
   - فحص بنية وتوازن 25 ملف PHP و13 ملف Blade وملفات XML وTOML وICO: **0 أخطاء**.
   - فحص استيرادات Dart في 403 ملفات: **0 استيرادات معطوبة**.
   - فحص `route('...')` عبر القوالب والمتحكمات: **0 مسارات معطوبة غير محمية**.
   - تشغيل أدوات المشروع `python3 tools/audit-schema-types.py` و`python3 tools/php-structure-check.py`: **0 مشاكل جديدة**.

### 10.1 الخطوة الثانية — تحصين الـ Backend والأمان والنماذج والضرائب و CI/CD (2026-12-24، بدون أي تعديل في Flutter)

التزامًا بتوجيه المستخدم (**عدم تعديل أي ملف داخل `pharmacy-store-app-codecanyon-main/`** تمهيدًا لاستبداله بتطبيق Expo)، تم تنفيذ الخطوة الثانية بالكامل داخل مشروع Laravel والـ Config و CI/CD:

1. **تحصين المسارات والأمان (P1)**:
   - `routes/web.php`: إضافة middleware `'auth'` بجانب `'throttle:20,1'` على مساري الدفع اليدوي `payments-gateways.index` و `payments-gateways.payment` (متوافق مع `ManualPaymentsTest` و `SecurityFixesTest`)، وإضافة `'throttle:30,1'` على مسارات بوابات الدفع المصرية الست (`/*-cash/status`, `/instapay|bank-card|fawry/status`).
   - `routes/admin.php`: إغلاق فجوة Middleware في مجموعة `/admin/*` (التي كانت تبدأ قبل قسم `Sales Operations Unit` عند السطر 368 وتترك أكثر من 50 مسارًا إداريًا — بما فيها `POST /admin/pos/sync` و `accounting` و `deliveries` و `eta` و `products` و `sales` و `purchases` و `business/upgrade-plan` — خارج `['auth', 'admin', 'tenant.check']`) وإعادتها جميعًا داخل المجموعة المحمية نفسها دون تغيير أي URI أو اسم مسار، مع تقييد `pos/sync` و `pos/interactions` و `pos/dose-labels` و `pos.dose.lookup.post` بصلاحية `permission:sales-create`.
   - `app/Http/Controllers/Admin/BarcodeController.php` + `routes/admin.php`: إضافة مسار `admin.barcodes.download` قبل `{barcode}`، وتصحيح استدعاءات `route('barcodes.download', $pdfPath)` الخمسة لتستخدم `route('admin.barcodes.download', basename($pdfPath))`، وتحصيل `download()` ضد Path Traversal عبر `basename()` والتحقق من `realpath()` داخل `storage/app/public`.
2. **إكمال الفوترة الإلكترونية المصرية ETA (P2)**:
   - `app/Services/Integrations/EtaService.php`: إصلاح قراءة الكمية (`$line->quantities ?? $line->qty ?? 0` بدل `$line->qty` التي كانت تعيد صفرًا)، وتحميل علاقات `product.unit` و `product.tax` بدون N+1، وإضافة `mapUnitToEtaUnitType()` لتحويل الوحدات الصيدلانية (علبة/كجم/جم/لتر/مل/شريط/قرص) إلى أكواد EGS الرسمية (`BOX`/`KGM`/`GRM`/`LTR`/`MLT`/`EA`) بدل `'LTR'` الثابتة، وحساب `taxableItems` و `taxTotals` (`taxType: 'T1'`, `subType: 'V009'`) من ضريبة الصنف أو `sale->tax_amount`.
3. **توحيد النماذج المكررة مع الحفاظ على التوافق الخلفي وعقود الاختبارات (P1)**:
   - ترحيل `app/Models/QualityCheck.php` من الاسم المهجور `GrnItem` إلى `GRNItem`.
   - دمج النماذج المكررة على نفس الجداول في نموذج واحد أساسي مع إبقاء الآخر كـ Alias متوافق خلفيًا (`@deprecated`) بنفس نمط `GrnItem extends GRNItem`:
     - `DoctorAttentionSettings` (+ استعادة casts الثلاثة المفقودة) ← `DoctorAttentionSetting`
     - `SaleDetails` (+ casts وعلاقة `business()`) ← `SaleDetail`
     - `PurchaseDetails` (+ casts وعلاقتا `business()` و `purchase()`) ← `PurchaseDetail`
     - `SaleReturnDetails` (+ `public $timestamps = false;` و casts وعلاقة `business()` مطابقة لملف الهجرة) ← `SaleReturnDetail`
4. **الـ Config و CI/CD وتنظيف المستودع وملف مطابقة Supabase المحلي (P1/P2)**:
   - `.env.example`: مواءمة القيم الافتراضية مع `composer.json` و `render.yaml` (`BROADCAST_DRIVER=log`، `FILESYSTEM_DISK=local`، `BACKUP_DISK=local`) لمنع فشل الإقلاع المحلي/CI بسبب حزم `redis`/`s3` غير المثبتة.
   - `.github/workflows/ci.yml` و `.github/workflows/phpunit.yml`: إزالة تكرار `sqlite, pdo_sqlite`، وتشديد `permissions: contents: read`، واستبدال الدفع القسري لفرع `ci-runtime` بـ `actions/upload-artifact@v4`، وإضافة وظيفة CI جديدة `schema-drift-pgsql` (حاوية `postgres:17-alpine`) لاختبار الهجرات و `SchemaDriftTest` و `MigrationTypeContractTest` على PostgreSQL حقيقي. (بدون أي تعديل على وظيفة `flutter:`.)
   - إزالة مجلد `functions/` (نموذج Firebase CLI فارغ ومعطّل بالكامل وغير مرتبط بـ `firebase.json` أو أي ملف آخر).
   - إنشاء ملف هجرة SQL محلي آمن وقابل لإعادة التشغيل في `supabase/migrations/2026_11_16_000001_create_stripe_connected_accounts_table.sql` لسد الفجوة الوحيدة المتبقية بين هجرات Laravel ومخطط Supabase بمجرد إعادة تنشيط المشروع (دون أي تعديل سحابي مباشر).
5. **التحقق الساكن للخطوة الثانية**:
   - `tools/audit-schema-types.py`: `0 new` في جميع الفحوصات.
   - `tools/php-structure-check.py`: `checked 35 file(s), problems in 0`.
   - `0` متحكمات مفقودة في `routes/admin.php` و `0` عروض Blade مفقودة في متحكمات الإدارة، وصحة ملفات JSON/XML/YAML/SQL، و `0` تعديلات جديدة داخل `pharmacy-store-app-codecanyon-main/`.

### 10.2 الخطوة الثالثة — إصلاحات الـ API ولوحة الإدارة والأمان والعروض (2026-12-24، بدون أي تعديل في Flutter)

استكمالًا لمعالجة الملاحظات المتبقية في الـ Laravel Backend والـ Views والـ API (مع إبقاء Flutter `pharmacy-store-app-codecanyon-main/` دون أي تعديل):

1. **إصلاح أمني ووظيفي في تنزيل الباركود و SVG (P1)**:
   - `app/Http/Controllers/Admin/BarcodeController.php`: إصلاح `download()` لدعم مسارات الباركود الفعلية (`barcodes/{business_id}/...`) مع تقييد الامتدادات المسموحة (`pdf`, `png`, `svg`) والتحقق من `realpath()` داخل `storage/app/public` ومنع Path Traversal وفرض العزل بين المستأجرين (Tenant Isolation) لغير `superadmin`.
   - `app/Support/Barcode/BarcodeRenderer.php`: تشديد ترميز XML/UTF-8 في `svg()` (`ENT_QUOTES | ENT_SUBSTITUTE | ENT_XML1, 'UTF-8'`).
2. **منع تسريب أسرار بوابات الدفع واشتقاق الضريبة على الخادم (P1)**:
   - `routes/api.php`: تقييد استجابة `GET /api/v1/gateways` بأعمدة العرض العامة فقط دون تسريب حقول الأسرار (`data` و `manual_data`)، وإضافة مسارين عامين محميَّين بـ `throttle:60,1` لكل من `GET /api/v1/privacy-policy` و `GET /api/v1/terms`.
   - `app/Http/Controllers/Api/ZSystSaleController.php`: حساب `tax_amount` على الخادم من جدول `taxes` النشط (`products.tax_id` و `request->tax_id`) في كل من `store()` و `update()` بدلًا من الثقة في قيمة `tax_amount` القادمة من العميل.
   - `app/Http/Controllers/Admin/SaleController.php`: التحديث لاستخدام `SaleDetails` وتحميل آمن null-safe لسعر الشراء.
3. **ربط وإصلاح إدارة اللغات وملف الخصوصية والشروط (P1)**:
   - `routes/admin.php` + `app/Http/Controllers/Admin/ZSystLanguageController.php` + `resources/views/admin/website-setting/languages/{create,edit,datas}.blade.php`: ربط مسارات `admin.website-setting.languages.*` بصلاحية `role:superadmin`، وتصحيح التحقق والحقول لتطابق جدول `languages` دون إحداث Schema Drift، وإضافة زر الحذف وإصلاح الحقول الناقصة (`status` ورفع `icon`).
   - `app/Http/Controllers/Api/ZSystPrivacyController.php` و `ZSystTermsController.php`: إصلاح انهيار `Attempt to read property "value" on null` عبر null-safe `first()?->value`.
4. **إصلاح انهيار القائمة الجانبية و 229 خطأ عرض في Blade (P1/P2)**:
   - `resources/views/layouts/partials/side-bar.blade.php`: حراسة جميع روابط `Modules/Landing` السبعة بـ `Route::has(...)` لمنع خطأ 500 في لوحة الإدارة عند تعطيل `Modules/Landing`، وإضافة رابط «اللغات» الآمن لـ `superadmin`.
   - إصلاح **229 تسمية مكسورة** بصيغة `{ __('...') }` (بقوس واحد) إلى `{{ __('...') }}` (بقوسين) عبر **21 ملف Blade** في `resources/views/admin/` (مثل `barcodes`, `insurance`, `grn`, `audit-logs`, `pos`, `stock-transfers`, `subscriptions`, `supplier-payments`, `tenant-payment-settings`).
5. **تحصين `DemoMode` و `TenantService` وتصحيحات `Modules/Landing` (P2)**:
   - `app/Http/Middleware/DemoMode.php`: معالجة معرفات `UUID` وكائنات `User` والنماذج بأمان دون انهيار 500.
   - `app/Services/TenantService.php`: فحص `app()->bound('current_tenant')` وحماية `Auth::user()` من `null`.
   - `Modules/Landing/`: إنشاء المتحكم بالاسم الصحيح `ZSystPrivacyPolicyController.php` مع إبقاء `ZSystPrivacyPloicyController.php` كـ Alias متوافق خلفيًا، وإصلاح ملف `app.scss` الصفري (0 bytes).
6. **التحقق الساكن للخطوة الثالثة**:
   - `tools/audit-schema-types.py`: `0 new` في جميع الفحوصات.
   - `tools/php-structure-check.py`: `checked 43 file(s), problems in 0`.
   - فحص 33 ملف Blade معدَّل (توازن التوجيهات والأقواس + `0` أخطاء `{ __('...') }` متبقية) وتطابق جميع `route -> controller -> method`.

### 10.3 الخطوة الرابعة — تنشيط ومزامنة مشروع Supabase السحابي `Z-Syst` (`atvttthrqsybjjwrbiyl`) (2026-12-24)

بعد قيام المستخدم بإعادة تنشيط مشروع Supabase (`Z-Syst` — `atvttthrqsybjjwrbiyl`) وتأجيل Expo/Flutter إلى وقت لاحق، تم تنفيذ فحص شامل وتطبيق مزامنة آمنة وإضافية بالكامل (دون حذف أو مساس بأي بيانات مستخدمين):

1. **الحالة التشغيلية للمشروع (`ACTIVE_HEALTHY`)**:
   - جميع الخدمات الثماني تعمل بنجاح (`auth` GoTrue `v2.200.0`, `db` PG `17.6.1.127`, `db_postgres_user`, `pooler`, `realtime`, `rest`, `storage`, `pg_bouncer`).
   - قاعدة البيانات التشغيلية خالية من أي بيانات مستخدمين بعد (`auth.users=0`, `app_users=0`, `businesses=0`, `products=0`, `sales=0`, `purchases=0`, `stocks=0`)، وتحتوي مسبقًا على **6 باقات EGP** في `public.plans` (`Standard/Plus/Max` شهري وسنوي) ودالة الحافة `z-syst-api` (`ACTIVE` v5، `verify_jwt: true`).
2. **الترحيلات السحابية المُطبَّقة على `Z-Syst` (إضافية بالكامل وIdempotent)**:
   - `create_stripe_connected_accounts_table`: إنشاء جدول `public.stripe_connected_accounts` مع الفهارس وتفعيل **RLS** كامل وسياسات العزل للمستخدم/المستأجر (4 سياسات `authenticated` + `REVOKE ALL FROM anon`)، وتسجيله في `public.migrations`.
   - `sync_missing_laravel_columns_and_migration_ledger`: إضافة الأعمدة الثمانية الناقصة من ترحيلات Laravel (`auto_order_suggestions.{min_stock_level,max_stock_level,enabled}`, `goods_received_notes.verified_by`, `prescriptions.reviewed_by`, `purchase_orders.{approved_by,rejected_by}`, `traceability_logs.user_id`) + `languages.code` + إنشاء حاوية التخزين الخاصة `backups` (50 MB) لتتوافق مع `uploads`، ومزامنة سجل `public.migrations` ليصبح **120 / 120** مطابقًا 100% لـ `database/migrations/`.
   - `seed_platform_reference_data`: تهيئة البيانات المرجعية الأساسية للمنصة فقط (`languages`: 4 لغات تشمل `ar` و `en`، `currencies`: `EGP` افتراضية + `USD` + `EUR`، `business_categories`: 8 تصنيفات صيدليات، `gateways`: `Manual` مفعّل و6 بوابات تلقائية معطّلة افتراضيًا، `options`: إعداد `general`) دون إنشاء أي مستخدمين أو منشآت وهمية.
3. **تحديث إعدادات Supabase Auth السحابية**:
   - تحديث `uri_allow_list` ليشمل بالإضافة إلى روابط الإنتاج و `localhost:3000` روابط التطوير المحلي (`http://127.0.0.1:8000/**` و `http://localhost:8000/**`).
   - **ملاحظات تتطلب ضبطًا يدويًا في لوحة Supabase Dashboard** (لأن أداة الموصل لا تتيح تعديلها أو تتطلب بيانات المستخدم):
     - **SMTP**: `smtp_host` لا يزال `null` — يجب إعداد خادم SMTP مخصص في `Authentication → Email` حتى تعمل رسائل إعادة تعيين كلمة المرور وتأكيد البريد للمستخدمين الفعليين.
     - **حماية كلمات المرور**: `password_hibp_enabled = false` و `password_min_length = 6` — يُنصح بتفعيل `Leaked Password Protection (HIBP)` ورفع الحد الأدنى إلى `8` من لوحة التحكم.
     - **دالة الحافة `z-syst-api` (v5)**: موجودة ونشطة على السحابة لكن لم يُرفق مصدرها النصي (TypeScript) في المستودع؛ يُنصح بتنزيلها من لوحة Supabase إلى `supabase/functions/z-syst-api/index.ts`.
4. **مزامنة المستودع المحلي مع السحابة**:
   - تحديث `supabase/migrations/2026_11_16_000001_create_stripe_connected_accounts_table.sql` (ليشمل RLS والسياسات) وإضافة `supabase/migrations/2026_12_24_000001_sync_missing_laravel_columns_and_storage.sql`.
   - مواءدة `supabase/config.toml` مع إعدادات `Z-Syst` الفعلية (`additional_redirect_urls`, `enable_confirmations = true`, `secure_password_change = true`, `max_frequency = "60s"`, `otp_length = 8`).
   - إضافة عمود `code` إلى `database/migrations/2024_04_15_110711_create_languages_table.php` لمطابقة جدول `languages` الحي.
   - تحديث لقطتَي الإنتاج `database/schema/production_tables.txt` (148 علاقة شاملة `stripe_connected_accounts` واستثناء جداول `sentinel_*` الخاصة بـ Supabase) و `database/schema/production_column_types.txt`.
   - **نتيجة التحقق الساكن**: `python3 tools/audit-schema-types.py` → **`TABLE-LEVEL GAPS: 0`** و **`COLUMNS DECLARED BY A MIGRATION, ABSENT FROM PRODUCTION: 0 new, 0 accepted`** و **`NEW FINDINGS: 0`**، و `missing from migrations: []` لجميع العلاقات الـ 148.

**متابعة تنفيذية (2026-12-24 — استجابة لطلبات المستخدم 1 و 2 و 3):**
- **فحص `zsyst_qa.rls_audit()` بعد الترحيلات**: الفحوصات `4/5/6/7` نجحت بالكامل (`true`) ولم تتسبب إضافة `stripe_connected_accounts` أو `backups` في أي تراجع أمني. الفحوصات `1/2/3` تُشير إلى الجداول السبعة التحتية لـ Laravel بدون RLS (`cache`, `cache_locks`, `failed_jobs`, `job_batches`, `jobs`, `personal_access_tokens`, `sessions`)، وجداول `sentinel_*` الأربعة، وسياسات القراءة العامة الخمس (`blogs`, `comments`, `features`, `pos_app_interfaces`, `testimonials`).
- **تفعيل HIBP ورفع `password_min_length` إلى `8` (البند 2)**: أُعيدت محاولة التعديل عبر `update_auth_config` وأكدت أداة التحقق عدم دعم حقلي `password_hibp_enabled` و `password_min_length` في مخطط موصل Supabase (تُدار حصريًا عبر لوحة Supabase Dashboard أو `sbp_` token). كما أُرسل للمستخدم الدليل الكامل لبنية **Gmail SMTP** لـ Supabase و Laravel (البند 1).
- **توثيق دالة الحافة `z-syst-api` v5 (البند 3)**: أكدت `get_edge_function` أن جسم الدالة يُعاد كأرشيف ثنائي مضغوط `ESZIP2.3` مقتطع (`truncated: true`) وليس كود TypeScript مصدريًا، ولا يوجد المصدر في Git. أُنشئ ملف `supabase/functions/z-syst-api/README.md` متضمنًا كل البيانات الوصفية الحية (`id`, `version: 5`, `ezbr_sha256`, `entrypoint_path`, `import_map_path`, التبعيات) وأوامر التنزيل المباشر دون كتابة كود وهمي.

**استكمال تنفيذي في المستودع (2026-12-24 — تنفيذ كل ما هو متاح آليًا داخل البيئة):**
- **توحيد سياسة كلمات المرور على 8 أحرف في Laravel**: تعديل `app/Http/Controllers/Admin/ZSystBusinessController.php` (السطران 82 و 169) من `min:6` إلى `min:8` ليصبح `0` مسارات تقبل أقل من 8 أحرف في كامل `app/Http/`.
- **تهيئة Gmail SMTP في المستودع**: تحديث `config/mail.php` (الافتراضي `smtp.gmail.com`) ومواءمة `.env.example` و `.env.production.example` و `supabase/config.toml` (بنية `[auth.email.smtp]` لـ Gmail وتفعيل `password_hibp_enabled = true` محليًا).
- **أتمتة المهام المحجوبة شبكيًا في سكربت واحد جاهز للتنفيذ على جهازك**: إنشاء السكربت التنفيذي `supabase/apply-auth-hardening.sh` (تم التحقق منه عبر `bash -n`) لتنفيذ تفعيل HIBP ورفع `password_min_length=8` وGmail SMTP وتنزيل مصدر `z-syst-api` في أمر واحد من أي جهاز متصل بـ `api.supabase.com`.
- **التحقق الحي من `storage.objects`**: تأكيد وجود السياسات الأربع المعزولة للمستأجرين على `uploads` وخلو `backups` من أي وصول عميل (service-role فقط).

### 10.4 متابعة حية لمشروع `Z-Syst` (`atvttthrqsybjjwrbiyl`) — 2026-12-24
- **تأكيد الإعدادات الحيّة على `Z-Syst`**: تفعيل Gmail SMTP (`smtp.gmail.com:587`، `rate_limit_email_sent = 30`) ورفع `password_min_length` إلى `8` وإنشاء المستخدم الأول في `auth.users` (`38e5cdcc-d28e-4487-a7e1-e37cf006943c`، `zyadgamal796@gmail.com`).
- **تفعيل HIBP (`password_hibp_enabled`)**: مؤكَّد من Supabase نفسها أن الميزة مقتصرة على **Pro Plan** فقط ومرفوضة على الخطة المجانية الحالية لمشروع `Z-Syst` (تم تحديث التعليق في `supabase/config.toml` بعدم طلب تفعيله مجددًا ما لم تتم الترقية إلى Pro).
- **إنشاء حساب `superadmin` فقط (بطلب المستخدم)**: إدراج المستخدم `38e5cdcc-d28e-4487-a7e1-e37cf006943c` في `public.app_users` بدور `superadmin` وحالة `active` ولغة `ar` و `business_id = NULL` وبدون حفظ كلمة مرور (`password = NULL`) ودون إنشاء أي سجل في `businesses` (`businesses = 0`). اجتاز فحص `zsyst_qa.rls_audit()` (الفحوصات `4/5/6/7` ناجحة بالكامل).

### 10.5 Permanent Removal of Render (`render.yaml` and `onrender.com`)

- **Deleted `render.yaml`** completely from the repository root (removing the Render Blueprint, `z-syst-api` web service, `z-syst-scheduler` cron service, Render persistent disk configuration, and `https://z-syst-api.onrender.com`).
- **Purged every `onrender.com` URL and Render-specific reference** across `.env.production.example`, `docs/supabase-jwt-cors.md`, `RUNBOOK.md` (§7 updated to document permanent Render removal + Supabase + generic Docker/VPS), `Dockerfile`, `docker/deploy.sh`, `docker/entrypoint.sh`, `docker/nginx.conf.template`, `docker/php-fpm-pool.conf`, `docker/php.ini`, `docker/supervisord.conf`, `.dockerignore`, `.gitleaks.toml`, `routes/api.php`, `app/Http/Middleware/TrustProxies.php`, `app/Providers/AppServiceProvider.php`, and `config/filesystems.php`.
- **Verified zero Render / `onrender.com` references remain** across tracked source/config/docs, zero Flutter files touched, and no tests or CI workflows broken.
