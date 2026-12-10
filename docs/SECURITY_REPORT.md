# تقرير الفحص الأمني

- التاريخ: 2026-12-10
- المشروع: LaravelInventoryWithPOS (commit e65b0d0)
- المهارات المستخدمة: `security-audit` (lufox-digital، OWASP) و `lc-security-audit` (LaraClaude)
- الطريقة: فحص بدون تعديل أي ملف كود. سكريبتات المهارة لم تشغل. التحقق تم باختبار مؤقت خارج المشروع على قاعدة SQLite في الذاكرة.
- ملاحظة: ملف `references/file-upload-security.md` من مهارة lufox لم يثبت لأن Windows Defender صنفه كملف خبيث.

## المشاكل

| # | المشكلة | الملف والسطر | الخطورة | الحل المقترح | التحقق |
|---|---|---|---|---|---|
| S1 | لوحة التحكم بلا صلاحيات: الكاشير يرى المبيعات والمشتريات والمصاريف وصافي النقد، مع أن صفحات المشتريات والمصاريف ترجع له 403 | `routes/web.php:42`، `app/Http/Controllers/HomeController.php:17-45` | عالية | إظهار كل رقم حسب صلاحية المستخدم أو منع الصفحة | مؤكدة |
| S2 | من يملك `create user` أو `update user` يقدر ينشئ مستخدم بدور admin | `app/Http/Requests/UserFormRequest.php:24-25`، `app/Http/Controllers/UserController.php:60,116` | عالية (مشروطة) | منع إسناد دور admin أو تعديل مستخدم admin لغير الـ admin | مؤكدة |
| S3 | من يملك `delete user` يقدر يعطل الـ admin الوحيد | `app/Http/Controllers/UserController.php:123-137` | متوسطة | نفس فحص آخر admin الموجود في `destroy` | مؤكدة |
| S4 | لا يوجد تحديد لعدد محاولات الدخول أو طلب استعادة كلمة المرور | `routes/web.php:27,30,32` | عالية | `throttle` أو `RateLimiter` حسب البريد وعنوان IP | مؤكدة: 30 محاولة خاطئة متتالية دون حظر |
| S5 | رسالة الدخول تكشف إن كان البريد مسجلاً | `app/Models/User.php:73-84` | متوسطة | رسالة واحدة لكل حالات الفشل | مؤكدة |
| S6 | صورة المنتج والتصنيف تحفظ دون فحص النوع أو الحجم | `app/Utils/AppUtils.php:34-41`، `ProductFormRequest.php:37`، `CategoryFormRequest.php:35` | متوسطة | فك base64 ثم التحقق من النوع الفعلي والحجم | مؤكدة: نص PHP حفظ كملف `.png` |
| S7 | مكتبات فيها ثغرات معلنة: `laravel/framework` 13.44.1 و `nesbot/carbon` 3.15.1 و `guzzlehttp/guzzle` 7.17.0 | `composer.lock` | متوسطة | تحديث المكتبات الثلاث | مؤكدة بـ `composer audit`. أما `npm audit` فصفر |
| S8 | حساب `admin@test.com` بكلمة مرور معروفة ينشأ عند `db:seed` في أي بيئة، حتى الإنتاج | `database/seeders/DatabaseSeeder.php:17`، `CreateAdminSeeder.php:22` | عالية عند النشر | إنشاؤه في بيئة local و testing فقط، أو أخذ كلمة المرور من `.env` | من قراءة الكود |
| S9 | الكاشير يقدر يجعل الخادم يرسل POST لعناوين الشبكة الداخلية على منافذ الطابعة ومسار يختاره | `app/Http/Controllers/OrderController.php:367-394`، `app/Services/ThermalReceiptService.php:34,348` | منخفضة | أخذ المسار والعنوان من الإعدادات فقط | مؤكدة جزئياً: الخادم حاول الاتصال بالمسار المرسل |
| S10 | لا توجد ترويسات أمان (`X-Frame-Options`، `X-Content-Type-Options`، CSP) | `bootstrap/app.php:17-26` | منخفضة | middleware يضيف الترويسات | مؤكدة |
| S11 | الحد الأدنى لكلمة المرور 6 أحرف | `UserFormRequest.php:23`، `ProfileController.php:44`، `AuthController.php:87` | منخفضة | `Password::defaults()` بثمانية أحرف على الأقل | من قراءة الكود |

## إنذارات خاطئة أو مبالغ فيها

| الإنذار | الملف | السبب |
|---|---|---|
| حقن SQL في `selectRaw` | `HomeController.php:121` | النص ثابت ولا يدخله أي مُدخل من المستخدم |
| حقن SQL في البحث `like "%{$search}%"` | `OrderController.php:85-86` | القيمة تمرر كـ binding، والمتغير داخل القيمة وليس داخل جملة SQL |
| Mass Assignment | `app/Models/*` | كل النماذج العشرة تعرف `$fillable` |
| XSS في Blade | `resources/views` | لا يوجد أي `{!! !!}` |
| XSS في شاشة البيع | `public/assets/js/pos.js` | القيم تمر على `escapeHtml` ورسائل الخطأ تعرض بـ `.text()` |
| XSS في رسائل التنبيه | `layouts/master.blade.php:79` | مكتبة التنبيه تعرض HTML، لكن الرسائل المرسلة لها ثابتة أو رقم فاتورة. تقوية مستقبلية وليست ثغرة |
| CSRF | `routes/web.php` | كل المسارات ضمن مجموعة web، ولا يوجد استثناء |
| `APP_DEBUG=true` | `.env.example:4` | ملف مثال للتطوير المحلي. يصبح مشكلة فقط إن نسخ كما هو للإنتاج |

## ترتيب الأولويات

S1 ثم S2 مع S3 ثم S4 ثم S6 ثم S7 ثم S5.
