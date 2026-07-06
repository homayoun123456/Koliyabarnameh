# PRD خلاصه — CarePath SaaS

## چشم‌انداز
حلقه کامل: **رشد (Referral/Affiliate) → رزرو هوشمند ویزیت → درمان ESWL → پیگیری ۹۰ روزه و KPI بالینی → هشدار → رضایت‌سنجی → رشد دوباره**

## کاربران
Super Admin، مالک Tenant/ادمین کلینیک، پزشک، منشی/اپراتور، مدیر CRM، بیمار/کاربر اپ، افیلیت‌ها (پزشک معرف، اینفلوئنسر، کلینیک همکار)

## ماژول‌ها
A. SaaS Core / Tenancy — B. Contacts — C. Event Engine — D. Integrations (WooCommerce/WordPress/API) — E. Messaging — F. Survey & Review — G. Journey — H. Post-ESWL Care Plan — I. Urine KPI — J. Alerts & Escalation — K. Broadcasts & Segments — L. AI Layer — **M. Referral & Rewards** — **N. Doctor Scheduling**

## ماژول M — سیستم پاداش (نیاز جدید تأییدشده)
### رویدادهای واجد شرایط (Qualifying Events) — هرکدام امتیاز و هدیه جدا:
| رویداد | امتیاز پیش‌فرض | هدیه اشتراک پیش‌فرض |
|---|---|---|
| نصب اپ (app_install) | 10 | ۱ ماه (30 روز) |
| ثبت‌نام (signup) | 20 | ۲ ماه (60 روز) |
| خرید اشتراک (subscription_purchase) | 50 | ۴ ماه (120 روز) |
| رزرو ویزیت (visit_booked) | 80 | ۶ ماه (180 روز) |
| تکمیل ESWL (eswl_completed) | 150 | ۱۲ ماه (365 روز) |

**همه مقادیر (امتیاز، تعداد روز هدیه از ۳۰ تا ۳۶۵، فعال/غیرفعال بودن هر rule) توسط ادمین در پنل قابل تنظیم است** — جدول `reward_rules`.

### پاداش نقدی / کیف پول:
- سوییچ سراسری در تنظیمات tenant: `cash_rewards_enabled` (تیک روشن/خاموش)
- **Override به‌ازای هر کاربر**: فیلد `cash_rewards_enabled` روی contact (null = پیروی از tenant، true/false = تنظیم اختصاصی)
- در صورت فعال بودن، مبلغ `cash_amount` از reward_rule به کیف پول (`wallets` + `wallet_transactions`) واریز می‌شود
- کیف پول قابل استفاده برای خرید اشتراک/ویزیت یا درخواست تسویه

### ضدتقلب:
self-referral ممنوع، شماره تکراری، پنجره attribution قابل تنظیم (پیش‌فرض ۳۰ روز)، first-touch پیش‌فرض

## ماژول N — زمان‌بندی پزشک
- قالب هفتگی ساعات ویزیت per پزشک
- انواع ویزیت با مدت و buffer قابل تنظیم
- **سقف ویزیت روزانه** (مستقل از اسلات‌های خالی)
- تعطیلات رسمی (import per کشور)، مرخصی دستی، بلاک بازه‌ای
- اسلات‌ها on-the-fly محاسبه می‌شوند؛ hold ده‌دقیقه‌ای هنگام رزرو
- Waitlist + یادآور ۲۴h و ۲h + پیگیری no-show
- همه زمان‌ها UTC؛ نمایش با تقویم جلالی/میلادی per tenant

## KPI بالینی
هدف: ≥ 2000ml ادرار در ۲۴ ساعت. ثبت هر نوبت ادرار (زمان، حجم، رنگ، خون، سوزش، درد). Snapshot روزانه. هشدار ۴ سطحی: بیمار → روزانه → تیم درمان (۲-۳ روز متوالی) → High Risk.

## چندزبانه
fa, tr, en, ar, tk — UI + templateها + محتوا + نظرسنجی + پیام‌های referral. RTL برای fa/ar.
