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

## پشته فنی
| لایه | تکنولوژی |
|---|---|
| Backend | Laravel 11 (PHP 8.3) |
| Database | PostgreSQL 16 |
| Queue/Cache | Redis |
| Admin Panel | FilamentPHP v3 |
| Storage | MinIO (self-hosted) |
| Mobile | Flutter (offline-first, SQLite/Drift) |
| Deploy | Docker Compose — قابل استقرار داخل ایران |

## ساختار ریپو
```
backend/   → کد Laravel (migrations, models, services, config)
mobile/    → اپ Flutter بیمار (فاز ۱۲)
docs/      → PRD، ERD، فازبندی
```

## راه‌اندازی سریع
```bash
cd backend
cp .env.example .env
docker compose up -d          # postgres + redis + minio + app
composer install
php artisan key:generate
php artisan migrate --seed
```

## وضعیت فازها
- [x] فاز ۱ — Discovery و مدل دامنه (docs/)
- [x] فاز ۲ — معماری فنی (docs/02-architecture.md)
- [x] فاز ۳ — هسته Multi-tenant (migrations + models + trait)
- [x] Schema کامل همه ماژول‌ها (فازهای ۴ تا ۱۱ + Referral + Scheduling)
- [x] سرویس‌های هسته: RewardEngine, SlotGenerator, UrineKpiCalculator, AlertRuleEngine
- [ ] فاز ۴+ — Controllerها، Filament Resources، APIها (مرحله بعد)
- [ ] فاز ۱۲ — اپ Flutter
