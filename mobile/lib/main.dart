import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'core/notifications/local_notifier.dart';
import 'core/sync/sync_engine.dart';
import 'features/tasks/task_list_screen.dart';
import 'l10n/app_localizations.dart';

/// نقطه ورود اپ بیمار.
/// اصل طراحی: «یادآورها نباید با قطع اینترنت بایستند».
/// سرور برنامه مراقبت را می‌سازد → اپ دریافت و در SQLite ذخیره می‌کند →
/// نوتیفیکیشن‌ها «محلی» زمان‌بندی می‌شوند → پاسخ‌ها آفلاین ثبت و بعداً sync می‌شوند.
Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await LocalNotifier.init();
  runApp(const ProviderScope(child: CarePathApp()));
}

class CarePathApp extends ConsumerWidget {
  const CarePathApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    // شروع sync پس‌زمینه هنگام برگشت اتصال
    ref.read(syncEngineProvider).watchConnectivity();

    final locale = ref.watch(localeProvider);

    return MaterialApp(
      title: 'CarePath',
      locale: locale,
      supportedLocales: const [
        Locale('fa'), // فارسی — RTL
        Locale('ar'), // العربية — RTL
        Locale('tr'), // Türkçe
        Locale('en'), // English
        Locale('tk'), // Türkmen
      ],
      localizationsDelegates: const [
        AppLocalizations.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate, // جهت RTL/LTR خودکار از locale
        GlobalCupertinoLocalizations.delegate,
      ],
      theme: ThemeData(
        colorSchemeSeed: const Color(0xFF0D9488),
        useMaterial3: true,
        fontFamily: 'Vazirmatn',
      ),
      home: const TaskListScreen(),
    );
  }
}

/// زبان کاربر — از پروفایل سرور یا انتخاب دستی؛ پیش‌فرض fa
final localeProvider = StateProvider<Locale>((ref) => const Locale('fa'));
