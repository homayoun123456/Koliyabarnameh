import 'dart:convert';

import 'package:drift/drift.dart' show Value;
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:uuid/uuid.dart';

import '../../core/db/local_db.dart';
import '../../core/sync/sync_engine.dart';
import '../../l10n/app_localizations.dart';
import '../../main.dart';
import '../invite/invite_screen.dart';
import '../stone_photo/stone_photo_screen.dart';
import '../symptoms/symptom_screen.dart';
import '../urine_log/urine_log_screen.dart';

/// لیست taskهای امروز از دیتابیس محلی (کار می‌کند حتی آفلاین).
/// دکمه «انجام شد» → وضعیت محلی + Outbox → sync در پس‌زمینه.
class TaskListScreen extends ConsumerWidget {
  const TaskListScreen({super.key});

  Future<void> _markDone(WidgetRef ref, LocalTaskOccurrence occurrence) async {
    final db = ref.read(localDbProvider);

    await db.markOccurrenceDoneLocally(occurrence.id);

    // پاسخ سرور از طریق Outbox — آفلاین هم از دست نمی‌رود
    await db.into(db.outbox).insert(OutboxCompanion.insert(
          endpoint: '/api/v1/app/care-task-responses',
          payloadJson: jsonEncode({
            'responses': [
              {
                'client_uuid': const Uuid().v4(),
                'occurrence_id': occurrence.id,
                'responded_at': DateTime.now().toUtc().toIso8601String(),
                'data': occurrence.taskType == 'water_intake' ? {'water_ml': 250} : null,
              },
            ],
          }),
        ));

    ref.read(syncEngineProvider).syncAll();
  }

  IconData _iconFor(String type) => switch (type) {
        'water_intake' => Icons.local_drink,
        'exercise' => Icons.directions_walk,
        'log_urine' => Icons.water_drop,
        'log_pain' => Icons.sick,
        'log_symptoms' => Icons.report_problem,
        'stone_photo' => Icons.photo_camera,
        _ => Icons.check_circle_outline,
      };

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context)!;
    final db = ref.watch(localDbProvider);

    // شروع sync پس‌زمینه هنگام برگشت اتصال
    ref.read(syncEngineProvider).watchConnectivity();

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.appTitle),
        actions: [
          IconButton(
            icon: const Icon(Icons.card_giftcard),
            tooltip: l10n.inviteFriends,
            onPressed: () => Navigator.of(context)
                .push(MaterialPageRoute(builder: (_) => const InviteScreen())),
          ),
          PopupMenuButton<String>(
            icon: const Icon(Icons.language),
            onSelected: (code) =>
                ref.read(localeProvider.notifier).setLocale(Locale(code)),
            itemBuilder: (_) => const [
              PopupMenuItem(value: 'fa', child: Text('فارسی')),
              PopupMenuItem(value: 'ar', child: Text('العربية')),
              PopupMenuItem(value: 'tr', child: Text('Türkçe')),
              PopupMenuItem(value: 'en', child: Text('English')),
              PopupMenuItem(value: 'tk', child: Text('Türkmen')),
            ],
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () => ref.read(syncEngineProvider).syncAll(),
        child: StreamBuilder<List<LocalTaskOccurrence>>(
          stream: db.watchTodayOccurrences(),
          builder: (context, snapshot) {
            final occurrences = snapshot.data ?? [];

            if (occurrences.isEmpty) {
              return ListView(
                children: [
                  const SizedBox(height: 120),
                  Icon(Icons.task_alt, size: 64, color: Colors.grey.shade400),
                  const SizedBox(height: 16),
                  Center(child: Text(l10n.noTasksToday)),
                ],
              );
            }

            return ListView.builder(
              itemCount: occurrences.length,
              itemBuilder: (context, index) {
                final o = occurrences[index];
                final done = o.status == 'done';
                final time = TimeOfDay.fromDateTime(o.dueAt).format(context);

                return ListTile(
                  leading: Icon(_iconFor(o.taskType),
                      color: done ? Colors.grey : Theme.of(context).colorScheme.primary),
                  title: Text(
                    o.title,
                    style: done
                        ? const TextStyle(decoration: TextDecoration.lineThrough)
                        : null,
                  ),
                  subtitle: Text('$time${o.instructions != null ? ' — ${o.instructions}' : ''}',
                      maxLines: 2, overflow: TextOverflow.ellipsis),
                  trailing: done
                      ? const Icon(Icons.check_circle, color: Colors.green)
                      : FilledButton.tonal(
                          onPressed: () => _markDone(ref, o),
                          child: Text(l10n.markDone),
                        ),
                );
              },
            );
          },
        ),
      ),
      floatingActionButton: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          FloatingActionButton.small(
            heroTag: 'symptoms',
            tooltip: l10n.logSymptomsTitle,
            child: const Icon(Icons.report_problem),
            onPressed: () => Navigator.of(context)
                .push(MaterialPageRoute(builder: (_) => const SymptomScreen())),
          ),
          const SizedBox(height: 8),
          FloatingActionButton.small(
            heroTag: 'stone',
            tooltip: l10n.stonePhotoTitle,
            child: const Icon(Icons.photo_camera),
            onPressed: () => Navigator.of(context)
                .push(MaterialPageRoute(builder: (_) => const StonePhotoScreen())),
          ),
          const SizedBox(height: 8),
          FloatingActionButton.extended(
            heroTag: 'urine',
            icon: const Icon(Icons.water_drop),
            label: Text(l10n.logUrineTitle),
            onPressed: () => Navigator.of(context)
                .push(MaterialPageRoute(builder: (_) => const UrineLogScreen())),
          ),
        ],
      ),
    );
  }
}
