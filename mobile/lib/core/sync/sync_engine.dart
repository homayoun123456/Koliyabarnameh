import 'dart:async';
import 'dart:convert';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../api/api_client.dart';
import '../db/local_db.dart';

final localDbProvider = Provider<LocalDb>((ref) => LocalDb());
final syncEngineProvider = Provider<SyncEngine>(
  (ref) => SyncEngine(ref.read(localDbProvider), ref.read(apiClientProvider)),
);

/// موتور همگام‌سازی — قلب رفتار offline-first:
/// ۱) هر داده اول محلی ذخیره می‌شود (کاربر هرگز منتظر شبکه نمی‌ماند)
/// ۲) با برگشت اتصال، batch به سرور می‌رود
/// ۳) client_uuid روی هر رکورد = ارسال دوباره بی‌خطر است (سرور duplicate برمی‌گرداند)
class SyncEngine {
  SyncEngine(this._db, this._api);

  final LocalDb _db;
  final ApiClient _api;
  StreamSubscription? _sub;
  bool _syncing = false;

  void watchConnectivity() {
    _sub ??= Connectivity().onConnectivityChanged.listen((results) {
      if (!results.contains(ConnectivityResult.none)) {
        syncAll();
      }
    });
  }

  Future<void> syncAll() async {
    if (_syncing) return;
    _syncing = true;
    try {
      await _pushUrineLogs();
      await _pushOutbox();
      await _pullTodayOccurrences();
    } catch (_) {
      // شبکه ناپایدار — تلاش بعدی با رویداد اتصال بعدی
    } finally {
      _syncing = false;
    }
  }

  Future<void> _pushUrineLogs() async {
    final pending = await _db.unsyncedUrineLogs();
    if (pending.isEmpty) return;

    final response = await _api.post('/api/v1/urine-logs', data: {
      'contact_id': _api.contactId,
      'logs': pending
          .map((l) => {
                'client_uuid': l.clientUuid,
                'logged_at': l.loggedAt.toUtc().toIso8601String(),
                'volume_ml': l.volumeMl,
                'urine_color': l.urineColor,
                'has_blood': l.hasBlood,
                'has_burning': l.hasBurning,
                'pain_level': l.painLevel,
                'notes': l.notes,
              })
          .toList(),
    });

    // created و duplicate هر دو یعنی سرور دارد → محلی synced شود
    final results = (response.data['results'] as List)
        .map((r) => r['client_uuid'] as String)
        .toList();
    await _db.markUrineSynced(results);
  }

  Future<void> _pushOutbox() async {
    final items = await _db.select(_db.outbox).get();
    for (final item in items) {
      try {
        await _api.post(item.endpoint, data: jsonDecode(item.payloadJson));
        await (_db.delete(_db.outbox)
              ..where((t) => t.id.equals(item.id)))
            .go();
      } on DioException {
        break; // ترتیب حفظ شود؛ در sync بعدی ادامه می‌دهیم
      }
    }
  }

  /// دریافت occurrenceهای امروز/فردا و زمان‌بندی نوتیفیکیشن محلی برای هرکدام
  Future<void> _pullTodayOccurrences() async {
    // GET /api/v1/care-plans/current/occurrences → upsert در LocalTaskOccurrences
    // سپس LocalNotifier.scheduleFor(occurrences)
    // (endpoint سمت سرور در فاز تکمیلی پاسخ taskها اضافه می‌شود)
  }
}
