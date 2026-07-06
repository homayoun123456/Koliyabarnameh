# فاز ۱۶ — استقرار، امنیت و آمادگی SaaS

## استقرار داخل ایران (مقاوم در برابر اختلال بین‌الملل)
```bash
git clone <repo> /opt/carepath && cd /opt/carepath/backend
cp .env.example .env   # مقادیر production
docker compose up -d
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan storage:link
```
- سرور اصلی: دیتاسنتر داخل ایران (آروان/پارس‌پک/ابرآمد یا سرور اختصاصی)
- Storage: MinIO داخلی — هیچ وابستگی به S3 خارجی
- SMS: کاوه‌نگار (درایور swappable — ملی‌پیامک/قاصدک با یک کلاس جدید)
- AI: اختیاری با timeout ۱۲ ثانیه و fallback فوری به Rule Engine — قطع OpenAI/Anthropic = صفر اختلال در هسته

## چک‌لیست امنیت
- [x] API Keyها فقط hash (sha256) در DB — کلید خام فقط یک‌بار نمایش
- [x] ایزوله‌سازی tenant با Global Scope اجباری + پرشدن خودکار tenant_id
- [x] IP کلیک‌های referral هش می‌شود (حریم خصوصی)
- [x] SegmentQueryBuilder فقط whitelist — کلید ناشناخته اجرا نمی‌شود
- [x] Idempotency در events، urine_logs (client_uuid) و broadcast recipients
- [x] قفل ردیف (lockForUpdate) در کیف پول و hold رزرو — ضد race condition
- [ ] production: HTTPS اجباری، rate limit روی /api و /r/{slug}، fail2ban
- [ ] رمزنگاری at-rest دیسک DB (LUKS) — داده سلامت حساس است
- [ ] backup آفسایت دوم (سرور جدا داخل کشور)

## Observability
- Laravel Horizon: مانیتور صف‌ها (messaging/kpi/alerts/sync)
- `webhook_logs` و `audit_logs`: ردگیری کامل ورودی‌ها و تغییرات
- هشدار failure صف: Horizon notification → پیامک به ادمین فنی

## اجرای تست‌ها
```bash
docker compose exec app php artisan test
# پوشش فعلی: RewardEngine (تیک نقدی سراسری/فردی، idempotency، self-referral)،
# SlotGenerator (سقف روزانه، ضد double-booking)، UrineKpi (سناریوی 2050ml از سند)
```

## آمادگی فروش SaaS
- ساخت tenant جدید = یک رکورد + seed قوانین پاداش + صدور API Key
- تنظیمات per-tenant: زبان، تقویم (جلالی/میلادی)، timezone، لینک ریویو، لندینگ دعوت، toggle نقدی
- گام بعد تجاری: جدول plans/billing برای اشتراک خود tenantها (فاز تجاری‌سازی)
