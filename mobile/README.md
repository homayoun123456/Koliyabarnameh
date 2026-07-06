# CarePath Patient App (Flutter)

## راه‌اندازی
```bash
flutter pub get
dart run build_runner build --delete-conflicting-outputs   # تولید local_db.g.dart (Drift)
flutter gen-l10n              # تولید AppLocalizations از ARBها
flutter analyze
flutter test                  # تست‌های widget صفحه ثبت ادرار
flutter run \
  --dart-define=API_BASE_URL=https://panel.example.ir \
  --dart-define=API_KEY=<plain-api-key-tenant>
```

- `API_KEY` = کلید API همان کلینیک (tenant) در جدول `api_keys` — اپ per-clinic کانفیگ می‌شود.
- ورود: موبایل → کد OTP پیامکی → توکن Sanctum (در `shared_preferences` ماندگار است).

## معماری offline-first
1. سرور برنامه ۹۰ روزه را می‌سازد → اپ occurrenceها را از `/api/v1/app/occurrences` pull و در SQLite ذخیره می‌کند
2. نوتیفیکیشن‌ها **محلی** زمان‌بندی می‌شوند (پکیج timezone؛ قطع اینترنت = یادآورها ادامه دارند)
3. هر ثبت (ادرار/پاسخ task/علائم/عکس سنگ) اول محلی با `client_uuid` ذخیره می‌شود
4. SyncEngine با برگشت اتصال، batch می‌فرستد — سرور duplicateها را بی‌خطر رد می‌کند
   (عکس سنگ به‌صورت multipart از Outbox ارسال می‌شود)
5. جهت RTL/LTR خودکار از locale (fa/ar → راست‌به‌چپ)؛ سوییچ زبان از منوی بالای لیست کارها

## صفحه‌ها
- `LoginScreen` — ورود OTP
- `TaskListScreen` — کارهای امروز (Stream روی Drift) + «انجام شد» → Outbox
- `UrineLogScreen` — ثبت ادرار با نوار پیشرفت ۲۰۰۰ml (کاملاً آفلاین)
- `SymptomScreen` — درد/خون/سوزش/تب (درد شدید → هشدار فوری تیم درمان سمت سرور)
- `StonePhotoScreen` — عکس سنگ (دوربین/گالری → Outbox multipart)
- `InviteScreen` — کد/لینک دعوت + امتیاز
