import 'package:flutter_local_notifications/flutter_local_notifications.dart';

/// نوتیفیکیشن‌های «محلی» — یادآور آب/ورزش/ثبت ادرار حتی بدون اینترنت.
/// اپ occurrenceهای دریافتی از سرور را یک‌جا برای روز زمان‌بندی می‌کند.
class LocalNotifier {
  static final _plugin = FlutterLocalNotificationsPlugin();

  static Future<void> init() async {
    await _plugin.initialize(const InitializationSettings(
      android: AndroidInitializationSettings('@mipmap/ic_launcher'),
      iOS: DarwinInitializationSettings(),
    ));
  }

  static Future<void> schedule({
    required int id,
    required String title,
    required String body,
    required DateTime at,
  }) async {
    if (at.isBefore(DateTime.now())) return;
    await _plugin.zonedSchedule(
      id,
      title,
      body,
      // در نسخه کامل: tz.TZDateTime با timezone دستگاه
      // ignore: deprecated_member_use
      _toTz(at),
      const NotificationDetails(
        android: AndroidNotificationDetails(
          'care_plan',
          'Care plan reminders',
          importance: Importance.high,
          priority: Priority.high,
        ),
      ),
      androidScheduleMode: AndroidScheduleMode.inexactAllowWhileIdle,
      uiLocalNotificationDateInterpretation:
          UILocalNotificationDateInterpretation.absoluteTime,
    );
  }

  static dynamic _toTz(DateTime dt) => dt; // placeholder — با پکیج timezone تکمیل می‌شود
}
