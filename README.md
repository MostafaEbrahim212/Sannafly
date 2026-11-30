<div align="center">

# ⚡ Sannafly Cloud — Multi-Tenant SaaS E-Commerce Platform

**منصة تجارة إلكترونية سحابية متعددة المتاجر (Multi-Tenant SaaS) ثنائية اللغة (عربي RTL / إنجليزي LTR) وقابلة للتخصيص الكامل (White-Label)**

*Production-Ready Single-Database Multi-Tenant SaaS E-Commerce & White-Label Catalog Platform built with Laravel 13, Inertia.js 3, React 19, TypeScript 5 & Tailwind CSS 4*

<p>
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13" />
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3+" />
  <img src="https://img.shields.io/badge/React-19-61DAFB?style=for-the-badge&logo=react&logoColor=black" alt="React 19" />
  <img src="https://img.shields.io/badge/TypeScript-5-3178C6?style=for-the-badge&logo=typescript&logoColor=white" alt="TypeScript 5" />
  <img src="https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4" />
  <img src="https://img.shields.io/badge/Inertia.js-3-9553E9?style=for-the-badge" alt="Inertia.js 3" />
  <img src="https://img.shields.io/badge/Pest-233_Tests-F5A623?style=for-the-badge" alt="Pest Tests" />
</p>

[دليل المعمارية](docs/SAAS_ARCHITECTURE.md) • [التدقيق الأمني](docs/SAAS_SECURITY_AUDIT.md) • [قاعدة البيانات](docs/SAAS_DATABASE.md) • [إعداد SaaS محلياً](docs/SAAS_SETUP.md) • [دليل النشر](docs/SAAS_DEPLOYMENT.md)

</div>

---

## 📋 نظرة عامة (Overview)

**Sannafly** يدعم التشغيل كمنصة **Multi-Tenant SaaS** (عند تفعيل `SAAS_MODE=true`) بحيث يمتلك كل تاجر متجره المستقل على نطاق فرعي (`{subdomain}.yourdomain.com`) أو نطاق مخصص (`shop.example.com`)، مع الحفاظ الكامل على وضع المتجر الفردي (`SAAS_MODE=false`) للتوافق العكسي.

### استراتيجية الفروع (Git Branches)
| الفرع | الغرض |
| :--- | :--- |
| `main` | التطبيق الأساسي بنسخة **Multi-Tenant SaaS** الكاملة وجميع الاختبارات والتوثيق. |
| `standalone-original` | النسخة الفردية الأصلية المحفوظة قبل التحول السحابي (`a5fa5ab`). |
| `single-tenant-edition` | مرجع تاريخي إضافي لنفس النسخة الفردية (`a5fa5ab`). |

---

## 🏗️ المعمارية السحابية (Multi-Tenant SaaS Architecture)

### 1. عزل البيانات بقاعدة بيانات واحدة (Single-DB `tenant_id` Isolation)
اختيرت استراتيجية قاعدة البيانات المشتركة مع عمود `tenant_id` لتوافق الاستضافة المشتركة والخوادم التقليدية:
- **حقل السياق المركزي:** [TenantContext.php](app/Services/Tenancy/TenantContext.php) (Singleton) يحفظ المتجر الحالي للطلب أو المهمة (`runForTenant()`).
- **حلّ النطاق:** [TenantResolver.php](app/Services/Tenancy/TenantResolver.php) و[ResolveTenant.php](app/Http/Middleware/ResolveTenant.php) يحلّان النطاق الفرعي (`*.platform_domain`) أو النطاق المخصص الموثق (`tenant_domains`) أو `SAAS_DEFAULT_DOMAIN`.
- **النطاق العام للموديلات:** [TenantScope.php](app/Models/Scopes/TenantScope.php) و[BelongsToTenant.php](app/Models/Concerns/BelongsToTenant.php) يفرضان تصفية تلقائية على `SELECT`/`UPDATE`/`DELETE` وملء `tenant_id` عند `creating` على **28 موديل** و**29 جدولاً** مع فهارس فريدة مركبة `(tenant_id, sku)`, `(tenant_id, slug)`, `(tenant_id, code)`, `(tenant_id, order_number)`, `(tenant_id, email)`, `(tenant_id, key)`.
- **عزل الكاش والملفات:**
  - مفاتيح كاش الإعدادات في [SettingsService.php](app/Services/SettingsService.php) معزولة بـ `catalogflow.settings.tenant.{id}`.
  - تخزين الصور في [ImageService.php](app/Services/ImageService.php) تحت مسار `tenants/{id}/...` مع منع حذف ملفات متجر آخر.

### 2. الباقات والحدود ودورة حياة الاشتراك (Plans, Quotas & Lifecycle)
- **البذور الافتراضية:** [SaasPlansSeeder.php](database/seeders/SaasPlansSeeder.php) (`starter`, `growth`, `enterprise`).
- **فرض الحدود في الخادم (Backend Enforcement):** [QuotaService.php](app/Services/Saas/QuotaService.php) يفرض الحدود (`-1` = غير محدود) في:
  - المنتجات (`max_products`) ← [ProductController.php](app/Http/Controllers/Admin/ProductController.php)
  - الموظفين والدعوات (`max_staff`) ← [UserController.php](app/Http/Controllers/Admin/UserController.php) و[TeamInvitationController.php](app/Http/Controllers/Admin/TeamInvitationController.php)
  - الطلبات الشهرية (`max_orders_per_month`) ← [OrderService.php](app/Services/OrderService.php)
  - النطاقات الخاصة (`max_custom_domains` و`custom_domains`) ← [DomainController.php](app/Http/Controllers/Admin/DomainController.php)
  - التحليلات المتقدمة (`analytics`) ← [AnalyticsController.php](app/Http/Controllers/Admin/AnalyticsController.php)
- **دورة حياة الاشتراك:** [SubscriptionService.php](app/Services/Saas/SubscriptionService.php) و[ProcessSaasSubscriptionsCommand.php](app/Console/Commands/ProcessSaasSubscriptionsCommand.php) (`php artisan saas:process-subscriptions`) يعالجان التجارب المجانية، الانتقال لفترة السماح (`past_due`)، والإيقاف/التعليق بشكل Idempotent.

### 3. الفصل الأمني بين المنصة والمتاجر (Platform vs Tenant Isolation)
- **لوحة السوبر أدمن (`/super-admin`):**
  - بوابة دخول وخروج معزولة تماماً: `/super-admin/login` و`/super-admin/logout` ([SuperAdmin\AuthController.php](app/Http/Controllers/SuperAdmin/AuthController.php)).
  - محمية بميدلوير [EnsureSuperAdmin.php](app/Http/Middleware/EnsureSuperAdmin.php) (`super_admin`) الذي يشترط `users.is_super_admin === true`.
  - منع حساب السوبر أدمن من دخول مسارات متاجر التجار `/admin/*` داخل [CheckPermission.php](app/Http/Middleware/CheckPermission.php) (`403`).
- **توجيه التجار التلقائي للنطاق الفرعي:**
  - عند تسجيل متجر جديد أو تسجيل دخول التاجر من النطاق الرئيسي (`localhost` أو `127.0.0.1`)، يتم توليد رابط موقّع مؤقت (`/saas/handoff/{user}`) في [AuthController.php](app/Http/Controllers/Auth/AuthController.php) و[SaasOnboardingController.php](app/Http/Controllers/Saas/SaasOnboardingController.php) ينقله مباشرة إلى `{subdomain}.{platform_domain}/admin` دون طلب إعادة دخول.
- **قفل التثبيت (`/install`):**
  - في وضع `SAAS_MODE=true`، يتحقق [InstallerService.php](app/Services/InstallerService.php) من وجود حساب `is_super_admin` ليقفل `/install` (`404`)، وعند التثبيت لأول مرة في وضع SaaS ينشئ خطة الأسعار وحساب الـ Platform Super Admin ويوجه إلى `/super-admin/login`.

---

## 🗺️ خريطة المسارات الرئيسية (Route Map for Reviewers)

### أ. المنصة العامة والتسجيل الذاتي (Platform Root)
| المسار | الوصف | الملف المسؤول |
| :--- | :--- | :--- |
| `GET /` | في `SAAS_MODE=true` على الدومين الرئيسي: صفحة الهبوط والباقات القابلة للتخصيص. على subdomain المتجر: واجهة المتجر. | [StorefrontController.php](app/Http/Controllers/StorefrontController.php) |
| `GET /saas/pricing` | عرض الباقات ومميزاتها مع التبديل بين الشهري/السنوي و`AR/EN` و`Dark/Light`. | [SaasOnboardingController.php](app/Http/Controllers/Saas/SaasOnboardingController.php) |
| `GET/POST /saas/register` | التسجيل الذاتي وإنشاء متجر جديد ذرياً (`TenantProvisioningService`) مع بيانات تمهيدية بدون منتجات. | [TenantProvisioningService.php](app/Services/Saas/TenantProvisioningService.php) |
| `GET /saas/handoff/{user}` | تسجيل دخول موقّع عبر النطاقات الفرعية (`signed URL`). | [SaasOnboardingController.php](app/Http/Controllers/Saas/SaasOnboardingController.php) |
| `GET/POST /saas/invitations/{token}` | قبول دعوة الانضمام لفريق عمل المتجر. | [TeamInvitationController.php](app/Http/Controllers/Admin/TeamInvitationController.php) |
| `POST /saas/webhooks/{driver}` | استقبال Webhooks الدفع مع التحقق بـ HMAC-SHA256 والـ Idempotency. | [SaasWebhookController.php](app/Http/Controllers/Saas/SaasWebhookController.php) |
| `GET /locale/{locale}` | تبديل اللغة (`ar` / `en`) في كل الصفحات واللوحات. | [StorefrontController.php](app/Http/Controllers/StorefrontController.php) |

### ب. لوحة تحكم السوبر أدمن (`/super-admin`)
| المسار | الوصف | الملف |
| :--- | :--- | :--- |
| `GET/POST /super-admin/login` | تسجيل دخول إدارة المنصة (حسابات `is_super_admin` فقط). | [SuperAdmin\AuthController.php](app/Http/Controllers/SuperAdmin/AuthController.php) |
| `GET /super-admin` | إحصائيات المنصة الحقيقية، أحدث المتاجر، وتوزيع الباقات. | [SuperAdmin\DashboardController.php](app/Http/Controllers/SuperAdmin/DashboardController.php) |
| `GET/POST /super-admin/tenants` | إدارة المتاجر، البحث، الإنشاء، التفعيل/الإيقاف/الأرشفة، تغيير الباقة، والتمديد. | [SuperAdmin\TenantController.php](app/Http/Controllers/SuperAdmin/TenantController.php) |
| `GET/POST/PUT /super-admin/plans` | إنشاء وتعديل الباقات وحدودها ومميزاتها مع مسح كاش الاستهلاك فوراً. | [SuperAdmin\PlanController.php](app/Http/Controllers/SuperAdmin/PlanController.php) |
| `GET/POST /super-admin/billing` | مراجعة واعتماد أو رفض مدفوعات التحويل البنكي للاشتراكات. | [SuperAdmin\BillingController.php](app/Http/Controllers/SuperAdmin/BillingController.php) |
| `GET/POST /super-admin/settings` | إعدادات المنصة العامة وتخصيص صفحة الهبوط (العناوين، الأزرار، الألوان). | [PlatformSettingsController.php](app/Http/Controllers/SuperAdmin/PlatformSettingsController.php) |

### ج. لوحة تحكم التاجر (`/admin` على نطاق المتجر الفرعي)
- **معالج التجهيز الأولي:** `/admin/setup` ([SetupController.php](app/Http/Controllers/Admin/SetupController.php))
- **الكتالوج والمنتجات:** `/admin/products` (مع إضافة سريعة للأقسام `/admin/categories/quick` والبراندات `/admin/brands/quick` والخصائص ثنائية اللغة `/admin/attributes/quick`)
- **الاشتراك والاستهلاك:** `/admin/subscription` ([SubscriptionController.php](app/Http/Controllers/Admin/SubscriptionController.php))
- **النطاقات الخاصة:** `/admin/domains` مع التحقق عبر DNS TXT ([DomainController.php](app/Http/Controllers/Admin/DomainController.php), [DnsVerifier.php](app/Services/Saas/DnsVerifier.php))
- **دعوات الفريق:** `/admin/team/invitations` ([TeamInvitationController.php](app/Http/Controllers/Admin/TeamInvitationController.php))

---

## ⚙️ الإعداد والتشغيل المحلي (Local Setup)

1. تثبيت الاعتماديات وبناء الواجهة:
   ```bash
   composer install
   npm install
   npm run build
   ```
2. إعداد ملف `.env`:
   ```env
   SAAS_MODE=true
   SAAS_PLATFORM_DOMAIN=localhost
   SAAS_DEFAULT_DOMAIN=
   SAAS_ALLOW_CUSTOM_DOMAINS=true
   SAAS_TRIAL_DAYS=14
   SAAS_GRACE_DAYS=7
   ```
3. تهيئة قاعدة البيانات (في وضع `SAAS_MODE=true`، يقوم `DatabaseSeeder` بزرع الباقات وإنشاء حساب السوبر أدمن فقط دون أي منتجات تجريبية):
   ```bash
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```
4. بيانات حساب الـ Platform Super Admin الافتراضي (يمكن تغييرها عبر `SAAS_SUPER_ADMIN_EMAIL` و`SAAS_SUPER_ADMIN_PASSWORD` في `.env`):
   - **البريد:** `super@sannafly.com`
   - **كلمة المرور:** `Sannafly@2026!`
   - **رابط الدخول:** `http://localhost:8000/super-admin/login`

---

## 🧪 التحقق والاختبارات (Verification Suite for Reviewers)

تم التحقق من كافة الفحوصات التالية بعد آخر تعديل:

```bash
# 1. فحص تنسيق الكود (Laravel Pint)
php ./vendor/bin/pint --test

# 2. فحص أنواع TypeScript
npx tsc --noEmit

# 3. اختبارات الواجهة (Vitest — 2 files, 3 tests)
npm test

# 4. بناء أصول الإنتاج (Vite)
npm run build

# 5. اختبارات الخادم الشاملة (Pest — 233 tests, 1,348 assertions)
php artisan test --exclude-group=mysql
```

### ملفات اختبارات الـ SaaS المخصصة للمراجعة
- [SaasTenancyFoundationTest.php](tests/Feature/SaasTenancyFoundationTest.php) — حلّ النطاقات، `TenantContext`، وميدلوير `ResolveTenant`.
- [SaasTenantIsolationTest.php](tests/Feature/SaasTenantIsolationTest.php) — العزل التام لقاعدة البيانات، الكاش، التخزين، وحماية IDOR.
- [SaasPlansQuotasAndLifecycleTest.php](tests/Feature/SaasPlansQuotasAndLifecycleTest.php) — فرض حدود الباقات ودورة حياة الاشتراك (`saas:process-subscriptions`).
- [SaasSuperAdminTest.php](tests/Feature/SaasSuperAdminTest.php) — صلاحيات السوبر أدمن، إدارة المتاجر، الباقات، واعتماد الفواتير.
- [SaasOnboardingAndBillingTest.php](tests/Feature/SaasOnboardingAndBillingTest.php) — التسجيل الذاتي، البيانات التمهيدية بدون منتجات، وتوقيع الـ Webhooks.
- [SaasTenantDashboardAndDomainsTest.php](tests/Feature/SaasTenantDashboardAndDomainsTest.php) — اشتراك المتجر، دعوات الفريق، والتحقق من الدومين الخاص.
- [SaasRoutesAndLinksAuditTest.php](tests/Feature/SaasRoutesAndLinksAuditTest.php) — فحص كافة المسارات والروابط وتبديل اللغة.
- [SaasAdversarialEdgeCasesTest.php](tests/Feature/SaasAdversarialEdgeCasesTest.php) — اختبارات السيناريوهات العكسية والأخطاء (`403`, `404`, `410`, `503`, IDOR, Webhooks مزيفة).

---

## 📚 ملفات التوثيق التفصيلية (`docs/`)

- [تحليل التحول إلى SaaS](docs/SAAS_ANALYSIS.md)
- [خارطة الطريق](docs/SAAS_ROADMAP.md)
- [سجل التطوير](docs/DEVELOPMENT_LOG.md)
- [معمارية النظام](docs/SAAS_ARCHITECTURE.md)
- [هيكل قاعدة البيانات](docs/SAAS_DATABASE.md)
- [التدقيق الأمني](docs/SAAS_SECURITY_AUDIT.md)
- [دليل الإعداد المحلي](docs/SAAS_SETUP.md)
- [دليل النشر على الإنتاج](docs/SAAS_DEPLOYMENT.md)
- [دليل الاختبارات](docs/SAAS_TESTING.md)
