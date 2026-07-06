import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'core/api/api_client.dart';
import 'core/notifications/local_notifier.dart';
import 'core/sync/sync_engine.dart';
import 'features/auth/login_screen.dart';
import 'features/tasks/task_list_screen.dart';
import 'l10n/app_localizations.dart';

/// نقطه ورود اپ بیمار.
/// اصل طراحی: «یادآورها نباید با قطع اینترنت بایستند».
/// سرور برنامه مراقبت را می‌سازد → اپ دریافت و در SQLite ذخیره می‌کند →
/// نوتیفیکیشن‌ها «محلی» زمان‌بندی می‌شوند → پاسخ‌ها آفلاین ثبت و بعداً sync می‌شوند.
Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await LocalNotifier.init();

  // بازیابی نشست و زبان ذخیره‌شده قبل از رندر
  final api = ApiClient();
  await api.restoreSession();
  final prefs = await SharedPreferences.getInstance();
  final savedLocale = prefs.getString('locale') ?? 'fa';

  runApp(ProviderScope(
    overrides: [
      apiClientProvider.overrideWithValue(api),
      localeProvider.overrideWith((ref) => LocaleController(Locale(savedLocale))),
    ],
    child: CarePathApp(loggedIn: api.isLoggedIn),
  ));
}

class CarePathApp extends ConsumerWidget {
  const CarePathApp({super.key, required this.loggedIn});

  final bool loggedIn;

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
      home: loggedIn ? const TaskListScreen() : const LoginScreen(),
    );
  }
}

/// زبان کاربر — انتخاب دستی، ماندگار در shared_preferences؛ پیش‌فرض fa
class LocaleController extends StateNotifier<Locale> {
  LocaleController(super.initial);

  Future<void> setLocale(Locale locale) async {
    state = locale;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('locale', locale.languageCode);
  }
}

final localeProvider = StateNotifierProvider<LocaleController, Locale>(
  (ref) => LocaleController(const Locale('fa')),
);
