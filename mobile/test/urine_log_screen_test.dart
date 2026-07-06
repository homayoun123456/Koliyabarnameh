import 'package:carepath_patient/core/api/api_client.dart';
import 'package:carepath_patient/core/db/local_db.dart';
import 'package:carepath_patient/core/sync/sync_engine.dart';
import 'package:carepath_patient/features/urine_log/urine_log_screen.dart';
import 'package:carepath_patient/l10n/app_localizations.dart';
import 'package:drift/native.dart';
import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

/// تست‌های حداقلی صفحه ثبت ادرار:
/// ۱) ذخیره آفلاین (synced=false) بدون نیاز به شبکه
/// ۲) محاسبه مجموع امروز
class _NoopSyncEngine extends SyncEngine {
  _NoopSyncEngine(super.db, super.api);

  @override
  Future<void> syncAll() async {} // در تست، شبکه‌ای در کار نیست
}

Widget _wrap(LocalDb db) {
  final api = ApiClient();

  return ProviderScope(
    overrides: [
      localDbProvider.overrideWithValue(db),
      apiClientProvider.overrideWithValue(api),
      syncEngineProvider.overrideWithValue(_NoopSyncEngine(db, api)),
    ],
    child: const MaterialApp(
      locale: Locale('fa'),
      supportedLocales: [Locale('fa')],
      localizationsDelegates: [
        AppLocalizations.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      home: UrineLogScreen(),
    ),
  );
}

void main() {
  late LocalDb db;

  setUp(() => db = LocalDb.withExecutor(NativeDatabase.memory()));
  tearDown(() async => db.close());

  testWidgets('saves urine log locally with synced=false (offline-first)',
      (tester) async {
    await tester.pumpWidget(_wrap(db));
    await tester.pumpAndSettle();

    await tester.tap(find.byType(FilledButton));
    await tester.pumpAndSettle();

    final rows = await db.select(db.localUrineLogs).get();
    expect(rows.length, 1);
    expect(rows.single.volumeMl, 250); // مقدار پیش‌فرض اسلایدر
    expect(rows.single.synced, isFalse); // منتظر شبکه نمانده
    expect(rows.single.clientUuid, isNotEmpty); // کلید idempotency برای sync
  });

  testWidgets('computes today total towards the 2000ml target', (tester) async {
    // دو ثبت قبلی امروز
    for (final volume in [400, 350]) {
      await db.into(db.localUrineLogs).insert(LocalUrineLogsCompanion.insert(
            clientUuid: 'uuid-$volume',
            loggedAt: DateTime.now(),
            volumeMl: volume,
          ));
    }

    await tester.pumpWidget(_wrap(db));
    await tester.pumpAndSettle();

    expect(find.textContaining('750'), findsOneWidget);

    await tester.tap(find.byType(FilledButton)); // ‎+250 پیش‌فرض
    await tester.pumpAndSettle();

    expect(find.textContaining('1000'), findsOneWidget);
    expect(await db.todayUrineTotal(), 1000);
  });
}
