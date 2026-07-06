import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../l10n/app_localizations.dart';
import '../urine_log/urine_log_screen.dart';

/// لیست taskهای امروز از دیتابیس محلی (کار می‌کند حتی آفلاین).
/// نسخه کامل: StreamBuilder روی Drift + دکمه انجام‌شد → Outbox → sync.
class TaskListScreen extends ConsumerWidget {
  const TaskListScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context)!;

    return Scaffold(
      appBar: AppBar(title: Text(l10n.appTitle)),
      body: Center(child: Text(l10n.todayTasks)),
      floatingActionButton: FloatingActionButton.extended(
        icon: const Icon(Icons.water_drop),
        label: Text(l10n.logUrineTitle),
        onPressed: () => Navigator.of(context).push(
          MaterialPageRoute(builder: (_) => const UrineLogScreen()),
        ),
      ),
    );
  }
}
