# CarePath Patient App (Flutter)

## راه‌اندازی
```bash
flutter pub get
dart run build_runner build   # تولید local_db.g.dart (Drift)
flutter gen-l10n              # تولید AppLocalizations از ARBها
flutter run --dart-define=API_BASE_URL=https://panel.example.ir
```

## معماری offline-first
1. سرور برنامه ۹۰ روزه را می‌سازد → اپ occurrenceها را pull و در SQLite ذخیره می‌کند
2. نوتیفیکیشن‌ها **محلی** زمان‌بندی می‌شوند (قطع اینترنت = یادآورها ادامه دارند)
3. هر ثبت (ادرار/درد/علائم) اول محلی با `client_uuid` ذخیره می‌شود
4. SyncEngine با برگشت اتصال، batch می‌فرستد — سرور duplicateها را بی‌خطر رد می‌کند
5. جهت RTL/LTR خودکار از locale (fa/ar → راست‌به‌چپ)
