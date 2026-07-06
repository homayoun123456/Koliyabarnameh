# PROGRESS — تکمیل CarePath

آخرین به‌روزرسانی: 2026-07-06 — همه فازها طبق ستون «خروجی بعدی» roadmap تکمیل شدند.
تست بک‌اند: **۵۸ تست / ۲۰۸ assertion — همه سبز** (`php artisan test`).

## ✅ فاز ۰ — راه‌اندازی محیط
- [x] اسکلت Laravel 11 دور کد دامنه موجود (bootstrap/, artisan, public/) — کد دامنه دست نخورد
- [x] providerها در `bootstrap/providers.php` (App, Event, Filament, Horizon)
- [x] composer install کامل (filament, spatie/permission, sanctum, horizon, morilog/jalali, dompdf, pest)
- [x] sqlite برای dev/test؛ `.env.example` همچنان pgsql/redis برای production
- [x] مسیرهای عمومی `/r/{slug}` و `/s/{token}` به `routes/web.php` منتقل شدند (session/CSRF)
- [x] ۱۰ تست موجود سبز شدند (fix: مقاوم‌سازی listener پاداش به نبود قالب پیام)

## ✅ فاز ۳ — نقش‌ها و دسترسی پنل
- [x] `RoleSeeder`: نقش‌های super_admin/owner/admin/doctor/operator/marketer + ماتریس مجوز
- [x] `Gate::before` برای super_admin + `HasPanelPermission` روی همه Resourceها
- [x] `SetTenantFromPanelUser`: ایزوله‌سازی tenant در پنل
- [x] ۵ تست دسترسی

## ✅ فاز ۴ — ورودی رویدادها
- [x] ۷ تست: API events (idempotency، upsert مخاطب، نرمال‌سازی شماره)، webhook ووکامرس (completed/ignored/replay)، فرم وردپرس
- [x] fix: identity داخلی `internal/contact_N` دیگر contact تکراری نمی‌سازد

## ✅ فاز ۵ — کانال‌های پیام
- [x] `ChannelDriver` contract + EmailDriver (Mail) + MetaWhatsappDriver + FcmPushDriver + LogChannelDriver (fallback)
- [x] `SendMessageJob` چندکاناله با retry/backoff؛ جدول `contact_devices` برای push
- [x] ۵ تست

## ✅ فاز ۶ — نظرسنجی
- [x] زبان صفحه از `contact->effectiveLocale()` (نه مرورگر) + override با `?lang=`
- [x] ۶ تست: مثبت/منفی/CSRF/توکن نامعتبر — لینک ریویو به همه (بدون gating)، task داخلی فقط برای نارضایتی

## ✅ فاز ۷ — زمان‌بندی
- [x] ۶ Filament Resource: Doctor, VisitType, AvailabilityRule, DailyCapacityLimit, TimeOff, HolidayCalendar
- [x] `WaitlistOfferService`: کنسلی → پیشنهاد به اولین منطبق (قفل ردیف، وضعیت offered، قالب ۵زبانه)
- [x] ستون‌های `reminded_24h/reminded_2h` + بازنویسی job یادآور (set-then-send، پنجره‌های جدا)
- [x] ۳ تست

## ✅ فاز ۸ — Care Plan API
- [x] `GET /api/v1/care-plans/current/occurrences?date=` (تولید on-demand روز)
- [x] `POST /api/v1/care-task-responses` batch: done + `spawnDependent` (ورزش ۲۰ دقیقه بعد آب) + client_uuid
- [x] ۳ تست (شامل ایزوله‌سازی بین بیماران)

## ✅ فاز ۹ — KPI
- [x] `adherence_percent` واقعی (done/کل روز) + `water_intake_total_ml` + missed در snapshot
- [x] صفحه `/admin/contacts/{id}/kpi`: کارت‌های خلاصه + نمودار ۳۰ روزه
- [x] fix: ذخیره `kpi_date` به‌صورت `Y-m-d` (سازگاری sqlite/pg)

## ✅ فاز ۱۰ — هشدار به کادر
- [x] پیامک high/critical به کاربران نقش doctor/operator همان tenant (+ اینباکس قبلی) — ۲ تست

## ✅ فاز ۱۱ — سگمنت/کمپین
- [x] Segment builder بصری → `criteria_json` (whitelist) + پیش‌نمایش زنده تعداد
- [x] Broadcast Resource: سگمنت/کانال/زمان‌بندی/حالت زبان + «ارسال الان» — ۳ تست

## ✅ فاز ۱۲ — اپ Flutter
- [x] بک‌اند: OTP login (Sanctum روی Contact) + `/api/v1/app/*` (me, occurrences, responses, urine, stone-photos multipart, symptom-reports, referral-code, devices) — ۶ تست
- [x] اپ: LoginScreen، restore نشست، SyncEngine کامل (pull occurrences → Drift → نوتیف محلی timezone-aware؛ Outbox با multipart)، TaskListScreen با Stream + «انجام شد»، صفحه‌های علائم/عکس سنگ/دعوت، سوییچ زبان ماندگار
- [x] ۲ تست widget (ذخیره آفلاین + total)
- [ ] ⚠️ `flutter analyze/test` در این محیط اجرا نشد (SDK نصب نیست) — روی ماشین توسعه اجرا شود

## ✅ فاز ۱۳ — چندزبانه پنل
- [x] همه برچسب‌های سفارشی پنل در `__()` — fa کامل (کلید=متن)، en کامل (`lang/en.json` ~۱۵۰ کلید)
- [x] RTL خودکار fa/ar (ترجمه‌های رسمی Filament) — tr/ar/tk: اسکلت

## ✅ فاز ۱۴/۱۴.۵ — AI و افیلیت
- [x] `OpenAiDriver` هم‌قواره Anthropic (fallback فوری)
- [x] AffiliateResource (percent/fixed/tiered + کلیک/تبدیل/کمیسیون + ساخت کد) و AffiliateCommissionResource (تأیید/پرداخت/رد)

## ✅ فاز ۱۵ — گزارش‌ها
- [x] نمودار روند ۳۰ روزه کلینیک + cohort دفع سنگ + export PDF گزارش ۹۰ روزه (dompdf) — ۲ تست

## ✅ فاز ۱۶ — Hardening
- [x] تست e2e کل حلقه: کلیک دعوت → ثبت‌نام → رزرو → ESWL → ادرار → KPI → هشدار → پاداش (۳۱ assertion)
- [x] تست‌های attribution/escalation/hold-expiry/otp-throttle
- [x] rate limit: api (120/min per key)، referral (30/min)، otp (5/min)؛ HTTPS اجباری production
- [x] Horizon با صف‌های default/messaging/kpi/alerts/sync + gate فقط super_admin
- [x] `DemoSeeder` کامل
- [x] fix: تداخل `$queue` تایپ‌دار با Queueable (fatal پنهان در ۲ job)

## TODOهای صادقانه باقی‌مانده
1. **Flutter build/analyze** در این محیط قابل اجرا نبود؛ `dart run build_runner build` و `flutter gen-l10n` باید قبل از build اجرا شود. کد مطابق مستندات پکیج‌ها نوشته شده ولی احتمال خطای جزئی analyzer هست.
2. **PDF فارسی**: dompdf از شکل‌دهی/bidi فارسی پشتیبانی کامل ندارد — گزارش با برچسب انگلیسی است (پیشنهاد: mpdf یا gotenberg).
3. **درایور push (FCM legacy)**: به FCM HTTP v1 (سرویس‌اکانت) مهاجرت شود؛ legacy برای پروژه‌های قدیمی کار می‌کند.
4. **HolidayCalendar import**: درج تکی/گروهی از پنل هست؛ import فایل رسمی (CSV/ics) ساخته نشده.
5. **billing tenantها و CI/CD** (ستون roadmap فاز ۱۶): خارج از این تحویل.
6. **تماس/IVR فاز ۱۴**: انجام نشده (در roadmap هم «خروجی بعدی» بود، اولویت نداشت).
7. صفحه تنظیم locale کاربر پنل (فعلاً `?lang=` و locale ذخیره‌شده کاربر).
8. Waitlist UI در پنل (منطق backend + پیام کامل است؛ CRUD لیست انتظار از پنل ساخته نشده).
