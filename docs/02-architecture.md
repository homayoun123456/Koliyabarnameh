# معماری فنی — فاز ۲

## اصول
1. **Event-driven**: هر اتفاق مهم یک Event در جدول `events` + Laravel Event → Listenerهای صف‌بندی‌شده
2. **Multi-tenancy**: single app + shared DB + `tenant_id` روی همه جداول + Global Scope اجباری (`BelongsToTenant` trait)
3. **Offline-resilient**: هسته بدون وابستگی به سرویس خارجی؛ AI و WhatsApp اختیاری با fallback
4. **UTC everywhere**: ذخیره UTC، رندر per-tenant timezone/calendar
5. **Idempotency**: `idempotency_key` یکتا روی events و webhookها

## جریان داده
```
WooCommerce/WordPress/App/Operator
        → POST /api/v1/events (API key per tenant)
        → events table (idempotent)
        → Event Dispatcher
        → [JourneyEngine | RewardEngine | AlertRuleEngine | MessagingEngine]
        → messages / rewards / alerts / tasks
```

## سرویس‌های دامنه (app/Services)
- `RewardEngine` — تحقق پاداش referral: امتیاز + روز اشتراک هدیه + واریز کیف پول (با چک toggle سراسری/فردی)
- `SlotGenerator` — محاسبه real-time اسلات‌های ویزیت از rules − تعطیلات − رزروها، با سقف روزانه
- `UrineKpiCalculator` — جمع روزانه ادرار، مقایسه با هدف، snapshot، رویداد miss
- `AlertRuleEngine` — قوانین escalation (۱ روز → هشدار بیمار، ۲ روز → alert تیم، ۳ روز → task تماس، درد+کم‌ادراری → high risk)

## صف‌ها (Redis)
`default`, `messaging`, `kpi` (محاسبه شبانه), `alerts`, `sync` (اپ موبایل)

## Cron / Scheduler
- هر ساعت: ارزیابی روند ادرار روز جاری (هشدار ملایم عصر)
- 00:15 هر شب per-tenant-timezone: `CalculateDailyKpiJob` برای همه care planهای فعال
- هر ۵ دقیقه: انقضای holdهای رزرو، ارسال broadcastهای زمان‌بندی‌شده
- روزانه: یادآور ویزیت ۲۴h/۲h، انقضای پاداش‌ها

## چندزبانه
- جدول `translations` (group_key, item_key, locale, value، tenant_id nullable برای override)
- `locale` روی tenant (پیش‌فرض) و contact/user (ترجیحی)
- Flutter: ARB files + سرور locale-aware templates
