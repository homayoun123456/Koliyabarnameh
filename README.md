# CarePath SaaS — پلتفرم چندزبانه مدیریت مسیر بیمار، پیگیری بعد از ESWL، ریفرال و زمان‌بندی ویزیت

پلتفرم SaaS چندمستاجره (Multi-tenant)، self-hosted و مقاوم در برابر اختلال اینترنت برای:
- CRM / مدیریت بیمار
- اتوماسیون سفر درمان و برنامه مراقبت ۹۰ روزه بعد از ESWL
- KPI بالینی (حداقل ۲۰۰۰ml ادرار روزانه) + هشدار و Escalation
- پیام‌رسانی فردی/گروهی چندکاناله (SMS, Email, WhatsApp, Push)
- نظرسنجی، تحلیل بازخورد و دعوت به ریویو
- **موتور Referral و Affiliate با امتیاز، هدیه اشتراک و کیف پول**
- **موتور زمان‌بندی ویزیت پزشک (ظرفیت روزانه، تعطیلات، مدت ویزیت)**
- چندزبانه: فارسی، ترکی، انگلیسی، عربی، ترکمنی (RTL/LTR)

وضعیت تکمیل فازها و TODOهای باقی‌مانده: **`PROGRESS.md`** — تست بک‌اند: **۵۸ تست سبز**.

## پشته فنی
| لایه | تکنولوژی |
|---|---|
| Backend | Laravel 11 (PHP 8.3) |
| Database | PostgreSQL 16 (dev/test: sqlite) |
| Queue/Cache | Redis + Horizon (dev: database) |
| Admin Panel | FilamentPHP v3 |
| Storage | MinIO (dev: local) |
| Mobile | Flutter (offline-first, SQLite/Drift) |
| Deploy | Docker Compose — قابل استقرار داخل ایران |

## ساختار ریپو
```
backend/   → کد Laravel (migrations, models, services, Filament, tests)
mobile/    → اپ Flutter بیمار
docs/      → PRD، معماری، فازبندی، استقرار
```

## راه‌اندازی سریع محلی (بدون Docker — sqlite)
```bash
cd backend
cp .env.example .env
# در .env این‌ها را ست کنید:
#   DB_CONNECTION=sqlite
#   DB_DATABASE=/absolute/path/backend/database/database.sqlite
#   QUEUE_CONNECTION=database  CACHE_STORE=database  SESSION_DRIVER=file
#   FILESYSTEM_DISK=local      SMS_DRIVER=log        AI_DRIVER=null
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed                                # نقش‌ها + قالب‌ها + قوانین پاداش
php artisan db:seed --class=Database\\Seeders\\DemoSeeder # دموی کامل (پیشنهادی)
php artisan test                                          # باید ۵۸ تست سبز باشد
php artisan serve
```

- پنل: `http://127.0.0.1:8000/admin` — ورود دمو: `admin@carepath.local` / `password`
- API Key دمو: `demo-api-key` (هدر `X-Api-Key`)
- بیمار دمو برای اپ: `09129876543` — در `APP_ENV=local` کد OTP در فیلد `debug_code` پاسخ برمی‌گردد
- صف و زمان‌بند در dev: `php artisan queue:work` و `php artisan schedule:work`

## راه‌اندازی production (Docker)
```bash
cd backend
docker compose up -d postgres redis minio
# .env: pgsql/redis/minio + APP_ENV=production (HTTPS اجباری خودکار)
composer install --no-dev
php artisan key:generate && php artisan migrate --seed
php artisan horizon    # صف‌ها: default, messaging, kpi, alerts, sync
```
جزئیات: `docs/04-deployment-hardening.md`

## اپ Flutter
```bash
cd mobile
flutter pub get
dart run build_runner build --delete-conflicting-outputs
flutter gen-l10n
flutter analyze && flutter test
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000 --dart-define=API_KEY=demo-api-key
```

## نقاط ورود مهم API
| مسیر | توضیح |
|---|---|
| `POST /api/v1/events` | ورودی استاندارد رویداد (X-Api-Key، idempotent) |
| `POST /api/webhooks/woocommerce` و `/wordpress-form` | یکپارچگی سایت‌ها |
| `GET /api/v1/doctors/{id}/slots` + `appointments/hold\|confirm\|cancel` | رزرو (کنسلی → پیشنهاد waitlist) |
| `POST /api/v1/app/otp/request\|verify` | ورود اپ بیمار (Sanctum) |
| `GET /api/v1/app/occurrences` | pull برنامه روز برای اپ |
| `POST /api/v1/app/care-task-responses\|urine-logs\|symptom-reports\|stone-photos` | ثبت‌های آفلاین‌محور با client_uuid |
| `GET /r/{slug}` | لندینگ دعوت (کلیک با IP هش‌شده) |
| `GET\|POST /s/{token}` | نظرسنجی عمومی |

## قواعد کسب‌وکار کلیدی (نشکن)
1. پاداش ۵ رویداد (نصب/ثبت‌نام/خرید/رزرو/ESWL) کاملاً از پنل قابل تنظیم: امتیاز + روز هدیه (۳۰–۳۶۵) + مبلغ نقدی + فعال/غیرفعال
2. کیف پول دولایه: تیک سراسری tenant + override سه‌حالته فردی — مرجع: `Contact::cashRewardsEnabled()`
3. هدیه اشتراک به انتهای اشتراک فعال فعلی زنجیر می‌شود (تمدید هوشمند)
4. هر رویداد فقط یک‌بار per referral پاداش می‌دهد؛ self-referral رد می‌شود
5. ایزوله‌سازی tenant با `BelongsToTenant` — خروج از scope فقط عمدی در jobها
6. اپ offline-first — هیچ ثبتی منتظر شبکه نمی‌ماند (client_uuid)
7. نرم‌افزار توصیه پزشکی تولید نمی‌کند — فقط زمان‌بندی/یادآوری/ثبت/محاسبه/escalation
8. AI و WhatsApp اختیاری با fallback — قطع بین‌الملل هسته را نمی‌خواباند
9. لینک ریویو به همه نمایش داده می‌شود (بدون review-gating)
10. IP کلیک‌ها هش می‌شود؛ داده سلامت حساس است
