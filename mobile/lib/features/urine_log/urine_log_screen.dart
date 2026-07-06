import 'package:drift/drift.dart' show Value;
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:uuid/uuid.dart';

import '../../core/db/local_db.dart';
import '../../core/sync/sync_engine.dart';
import '../../l10n/app_localizations.dart';

/// ثبت ادرار — مهم‌ترین صفحه اپ.
/// همیشه محلی ذخیره می‌شود؛ نوار پیشرفت به‌سمت هدف روزانه ۲۰۰۰ml حتی آفلاین کار می‌کند.
class UrineLogScreen extends ConsumerStatefulWidget {
  const UrineLogScreen({super.key});

  @override
  ConsumerState<UrineLogScreen> createState() => _UrineLogScreenState();
}

class _UrineLogScreenState extends ConsumerState<UrineLogScreen> {
  int _volume = 250;
  int? _painLevel;
  bool _hasBlood = false;
  bool _hasBurning = false;
  int _todayTotal = 0;
  static const int _target = 2000;

  @override
  void initState() {
    super.initState();
    _refreshTotal();
  }

  Future<void> _refreshTotal() async {
    final total = await ref.read(localDbProvider).todayUrineTotal();
    setState(() => _todayTotal = total);
  }

  Future<void> _save() async {
    final db = ref.read(localDbProvider);
    await db.into(db.localUrineLogs).insert(LocalUrineLogsCompanion.insert(
          clientUuid: const Uuid().v4(),
          loggedAt: DateTime.now(),
          volumeMl: _volume,
          hasBlood: Value(_hasBlood),
          hasBurning: Value(_hasBurning),
          painLevel: Value(_painLevel),
        ));

    await _refreshTotal();
    // تلاش برای sync فوری — اگر آفلاین بود، بعداً خودکار می‌رود
    ref.read(syncEngineProvider).syncAll();

    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(AppLocalizations.of(context)!.savedOffline)),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final progress = (_todayTotal / _target).clamp(0.0, 1.0);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.logUrineTitle)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // پیشرفت روزانه به‌سمت KPI بالینی ۲ لیتر
          Text('${l10n.todayTotal}: $_todayTotal / $_target ml',
              style: Theme.of(context).textTheme.titleMedium),
          const SizedBox(height: 8),
          LinearProgressIndicator(value: progress, minHeight: 10),
          const SizedBox(height: 24),

          Text(l10n.volumeMl),
          Slider(
            value: _volume.toDouble(),
            min: 50,
            max: 800,
            divisions: 15,
            label: '$_volume ml',
            onChanged: (v) => setState(() => _volume = v.round()),
          ),

          SwitchListTile(
            title: Text(l10n.hasBlood),
            value: _hasBlood,
            onChanged: (v) => setState(() => _hasBlood = v),
          ),
          SwitchListTile(
            title: Text(l10n.hasBurning),
            value: _hasBurning,
            onChanged: (v) => setState(() => _hasBurning = v),
          ),

          Text(l10n.painLevel),
          Slider(
            value: (_painLevel ?? 0).toDouble(),
            max: 10,
            divisions: 10,
            label: '${_painLevel ?? 0}',
            onChanged: (v) => setState(() => _painLevel = v.round()),
          ),

          const SizedBox(height: 16),
          FilledButton.icon(
            onPressed: _save,
            icon: const Icon(Icons.check),
            label: Text(l10n.save),
          ),
        ],
      ),
    );
  }
}
