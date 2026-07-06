import 'dart:io';

import 'package:drift/drift.dart';
import 'package:drift/native.dart';
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';

part 'local_db.g.dart';

/// occurrenceهای برنامه مراقبت — از سرور دریافت و محلی نگهداری می‌شوند
/// تا یادآورها بدون اینترنت هم کار کنند.
class LocalTaskOccurrences extends Table {
  IntColumn get id => integer()(); // id سرور
  TextColumn get taskType => text()(); // water_intake | exercise | log_urine | ...
  TextColumn get title => text()();
  TextColumn get instructions => text().nullable()();
  DateTimeColumn get dueAt => dateTime()();
  TextColumn get status => text().withDefault(const Constant('pending'))();
  BoolColumn get synced => boolean().withDefault(const Constant(true))();

  @override
  Set<Column> get primaryKey => {id};
}

/// ثبت‌های ادرار — همیشه اول محلی ذخیره می‌شوند (offline-first)
class LocalUrineLogs extends Table {
  TextColumn get clientUuid => text()(); // کلید idempotency برای سرور
  DateTimeColumn get loggedAt => dateTime()();
  IntColumn get volumeMl => integer()();
  TextColumn get urineColor => text().nullable()();
  BoolColumn get hasBlood => boolean().withDefault(const Constant(false))();
  BoolColumn get hasBurning => boolean().withDefault(const Constant(false))();
  IntColumn get painLevel => integer().nullable()();
  TextColumn get notes => text().nullable()();
  BoolColumn get synced => boolean().withDefault(const Constant(false))();

  @override
  Set<Column> get primaryKey => {clientUuid};
}

/// Outbox عمومی — هر عمل کاربر که باید به سرور برسد (پاسخ task، علائم، عکس سنگ)
class Outbox extends Table {
  IntColumn get id => integer().autoIncrement()();
  TextColumn get endpoint => text()(); // مثلاً /api/v1/app/care-task-responses
  TextColumn get payloadJson => text()();
  IntColumn get attempts => integer().withDefault(const Constant(0))();
  DateTimeColumn get createdAt => dateTime().withDefault(currentDateAndTime)();
}

@DriftDatabase(tables: [LocalTaskOccurrences, LocalUrineLogs, Outbox])
class LocalDb extends _$LocalDb {
  LocalDb() : super(_open());

  /// برای تست‌ها: دیتابیس in-memory
  LocalDb.withExecutor(super.executor);

  @override
  int get schemaVersion => 1;

  /// جمع ادرار امروز — برای نمایش پیشرفت به‌سمت هدف ۲۰۰۰ml حتی آفلاین
  Future<int> todayUrineTotal() async {
    final start = DateTime.now();
    final dayStart = DateTime(start.year, start.month, start.day);
    final rows = await (select(localUrineLogs)
          ..where((t) => t.loggedAt.isBiggerOrEqualValue(dayStart)))
        .get();
    return rows.fold<int>(0, (sum, r) => sum + r.volumeMl);
  }

  Future<List<LocalUrineLog>> unsyncedUrineLogs() =>
      (select(localUrineLogs)..where((t) => t.synced.equals(false))).get();

  Future<void> markUrineSynced(List<String> uuids) =>
      (update(localUrineLogs)..where((t) => t.clientUuid.isIn(uuids)))
          .write(const LocalUrineLogsCompanion(synced: Value(true)));

  /// استریم taskهای امروز برای TaskListScreen (کار می‌کند حتی آفلاین)
  Stream<List<LocalTaskOccurrence>> watchTodayOccurrences() {
    final now = DateTime.now();
    final dayStart = DateTime(now.year, now.month, now.day);
    final dayEnd = dayStart.add(const Duration(days: 1));

    return (select(localTaskOccurrences)
          ..where((t) =>
              t.dueAt.isBiggerOrEqualValue(dayStart) &
              t.dueAt.isSmallerThanValue(dayEnd))
          ..orderBy([(t) => OrderingTerm.asc(t.dueAt)]))
        .watch();
  }

  /// upsert occurrenceهای دریافتی از سرور — وضعیت done محلیِ ارسال‌نشده حفظ می‌شود
  Future<void> upsertOccurrences(List<LocalTaskOccurrencesCompanion> rows) async {
    await batch((b) {
      for (final row in rows) {
        b.insert(localTaskOccurrences, row,
            onConflict: DoUpdate(
              (old) => LocalTaskOccurrencesCompanion(
                taskType: row.taskType,
                title: row.title,
                instructions: row.instructions,
                dueAt: row.dueAt,
                // فقط اگر تغییر محلی pending نداریم، status سرور را بپذیر
                status: row.status,
              ),
              where: (old) => old.synced.equals(true),
            ));
      }
    });
  }

  /// «انجام شد» محلی — تا sync بعدی synced=false می‌ماند
  Future<void> markOccurrenceDoneLocally(int id) =>
      (update(localTaskOccurrences)..where((t) => t.id.equals(id))).write(
        const LocalTaskOccurrencesCompanion(
          status: Value('done'),
          synced: Value(false),
        ),
      );

  Future<void> markOccurrenceSynced(int id) =>
      (update(localTaskOccurrences)..where((t) => t.id.equals(id))).write(
        const LocalTaskOccurrencesCompanion(synced: Value(true)),
      );
}

LazyDatabase _open() => LazyDatabase(() async {
      final dir = await getApplicationDocumentsDirectory();
      return NativeDatabase(File(p.join(dir.path, 'carepath.sqlite')));
    });
