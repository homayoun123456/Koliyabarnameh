# نقشه راه فازها و وضعیت پیاده‌سازی

| فاز | عنوان | وضعیت در این ریپو | خروجی بعدی |
|---|---|---|---|
| 1 | Discovery و مدل دامنه | ✅ docs/01-PRD-summary.md | — |
| 2 | معماری فنی | ✅ docs/02-architecture.md | — |
| 3 | هسته Multi-tenant | ✅ migration 000001 + BelongsToTenant + مدل‌ها | Filament panel، Spatie roles |
| 4 | Contacts/Events/Integrations | ✅ کامل: EventIngestor + API events + webhook ووکامرس/وردپرس + API Key auth | — |
| 5 | Messaging Core | ✅ کامل: درایور کاوه‌نگار (swappable) + TemplateRenderer چندزبانه + SendMessageJob با retry + Seeder قالب‌ها به ۵ زبان | درایور email/whatsapp/push |
| 6 | Survey & Review | ✅ کامل: SurveyScheduler (۹۰ روز بعد) + SendDueSurveysJob + صفحه عمومی token-based + SentimentAnalyzer با fallback بدون AI + task نارضایتی | viewهای Blade چندزبانه |
| 7 | Scheduling Engine | ✅ کامل: API اسلات‌ها + hold/confirm/cancel + ExpireHolds + یادآور ۲۴h/۲h | Filament تنظیم availability + waitlist offer |
| 8 | Post-ESWL Care Plan | ✅ کامل: CarePlanFactory (ساخت خودکار بعد از eswl_completed) + OccurrenceGenerator با task وابسته (۲۰ دقیقه بعد آب) | API پاسخ taskها |
| 9 | Urine KPI | ✅ کامل: API ثبت batch با client_uuid (sync آفلاین) + IntradayUrineCheck ساعت ۱۷ محلی + NightlyKpiSweep per-tenant-timezone | داشبورد Filament |
| 10 | Alerts & Escalation | ✅ کامل: Eventهای دامنه + Listenerها (هشدار بیمار با اعداد واقعی، اینباکس تیم درمان برای high/critical، اطلاع پاداش به معرف) | پیامک به کادر |
| 11 | Broadcasts & Segments | ✅ کامل: SegmentQueryBuilder امن (whitelist) با فیلترهای روزِ بعد از ESWL، KPI دیروز، پایبندی، عکس سنگ + SendScheduledBroadcastsJob چندزبانه و idempotent | Filament segment builder |
| 11.5 | **Referral & Rewards** | ✅ کامل backend: + لندینگ /r/{slug} با click tracking و ip-hash + API کد دعوت برای اپ | پنل افیلیت (۱۴.۵) |
| 12 | اپ Flutter | ✅ اسکلت کامل: Drift (SQLite) + SyncEngine با client_uuid + نوتیفیکیشن محلی + صفحه ثبت ادرار با نوار پیشرفت ۲۰۰۰ml + ARB پنج‌زبانه با RTL خودکار | login/Sanctum + pull occurrences + عکس سنگ |
| 13 | چندزبانه کامل | ✅ SetLocale middleware + lang/*.json پنج زبان + Blade نظرسنجی با dir داینامیک + قالب‌های پیام ۵ زبانه | ترجمه کامل UI پنل Filament |
| 14 | AI Layer | ✅ AiDriver contract + AnthropicDriver با timeout و fallback فوری + اتصال به SentimentAnalyzer | driver OpenAI + تماس/IVR |
| 14.5 | Affiliate Panel | ✅ AffiliateCommissionEngine (percent/fixed/tiered + ضدتکرار + چرخه pending→approved→paid) متصل به روتر دامنه | UI پنل افیلیت + Action تأیید در Filament |
| 15 | Analytics | ✅ ClinicOverviewWidget (پلن‌های فعال، KPI محقق‌نشده دیروز، هشدارهای پرریسک، ویزیت امروز) + NinetyDayReportBuilder (سری روزانه KPI، پایبندی، نتیجه دفع سنگ) | نمودارها + export PDF |
| 16 | Hardening & SaaS | ✅ ۱۰ تست Pest حیاتی + Dockerfile + backup.sh + سند استقرار/امنیت (docs/04) | CI/CD + rate limit + billing tenantها |

## نکات کلیدی سیستم پاداش (نیاز نهایی شما)
1. **جدول `reward_rules`** = تنظیم توسط شما در پنل: برای هر ۵ رویداد، امتیاز + روز هدیه (۳۰-۳۶۵) + مبلغ نقدی + کلید فعال/غیرفعال
2. **`tenants.cash_rewards_enabled`** = تیک سراسری پرداخت نقدی/کیف پول
3. **`contacts.cash_rewards_enabled`** = تیک فردی (null = پیروی از سراسری) — «برای برخی کاربران بتونم تیکش رو فعال کنم» ✅
4. هدیه اشتراک به انتهای اشتراک فعال فعلی اضافه می‌شود (تمدید هوشمند)
5. هر رویداد فقط یک‌بار per معرفی پاداش می‌دهد؛ self-referral رد می‌شود
