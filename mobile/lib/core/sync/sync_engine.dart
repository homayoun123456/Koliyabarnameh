import 'dart:async';
import 'dart:convert';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:dio/dio.dart';
import 'package:drift/drift.dart' show Value;
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../api/api_client.dart';
import '../db/local_db.dart';
import '../notifications/local_notifier.dart';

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
    if (_syncing || !_api.isLoggedIn) return;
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

    final response = await _api.post('/api/v1/app/urine-logs', data: {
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
        final payload = jsonDecode(item.payloadJson) as Map<String, dynamic>;

        if (payload['_type'] == 'multipart') {
          // عکس سنگ: فایل + فیلدها به‌صورت FormData
          final fields = Map<String, dynamic>.from(payload['fields'] as Map);
          final form = FormData.fromMap({
            ...fields,
            'image': await MultipartFile.fromFile(payload['file_path'] as String),
          });
          await _api.post(item.endpoint, data: form);
        } else {
          await _api.post(item.endpoint, data: payload);

          // پاسخ task ارسال شد → occurrence محلی synced
          if (item.endpoint == '/api/v1/app/care-task-responses') {
            for (final r in (payload['responses'] as List)) {
              await _db.markOccurrenceSynced(r['occurrence_id'] as int);
            }
          }
        }

        await (_db.delete(_db.outbox)..where((t) => t.id.equals(item.id))).go();
      } on DioException catch (e) {
        final status = e.response?.statusCode ?? 0;
        if (status >= 400 && status < 500 && status != 401 && status != 429) {
          // خطای دائمی سمت داده (مثلاً validation) — دور انداختن تا صف قفل نشود
          await (_db.delete(_db.outbox)..where((t) => t.id.equals(item.id))).go();
          continue;
        }
        break; // خطای شبکه/سرور: ترتیب حفظ شود؛ در sync بعدی ادامه می‌دهیم
      }
    }
  }

  /// دریافت occurrenceهای امروز و زمان‌بندی نوتیفیکیشن محلی برای هرکدام
  Future<void> _pullTodayOccurrences() async {
    final response = await _api.get('/api/v1/app/occurrences');
    final data = response.data as Map<String, dynamic>;
    final occurrences = (data['occurrences'] as List?) ?? [];
    if (occurrences.isEmpty) return;

    await _db.upsertOccurrences([
      for (final o in occurrences)
        LocalTaskOccurrencesCompanion.insert(
          id: o['id'] as int,
          taskType: o['task_type'] as String,
          title: o['title'] as String,
          instructions: Value(o['instructions'] as String?),
          dueAt: DateTime.parse(o['due_at'] as String).toLocal(),
          status: Value(o['status'] as String),
          synced: const Value(true),
        ),
    ]);

    // یادآور محلی برای هر task هنوز-انجام‌نشده آینده
    for (final o in occurrences) {
      if (o['status'] == 'pending') {
        await LocalNotifier.schedule(
          id: o['id'] as int,
          title: o['title'] as String,
          body: (o['instructions'] as String?) ?? '',
          at: DateTime.parse(o['due_at'] as String).toLocal(),
        );
      }
    }
  }
}
