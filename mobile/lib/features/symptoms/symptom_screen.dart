import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:uuid/uuid.dart';

import '../../core/db/local_db.dart';
import '../../core/sync/sync_engine.dart';
import '../../l10n/app_localizations.dart';

/// ثبت علائم (درد/خون/سوزش/تب) — آفلاین‌محور از طریق Outbox.
/// درد شدید سمت سرور بلافاصله هشدار تیم درمان می‌سازد.
class SymptomScreen extends ConsumerStatefulWidget {
  const SymptomScreen({super.key});

  @override
  ConsumerState<SymptomScreen> createState() => _SymptomScreenState();
}

class _SymptomScreenState extends ConsumerState<SymptomScreen> {
  int _painLevel = 0;
  bool _hasBlood = false;
  bool _hasBurning = false;
  bool _hasFever = false;
  final _notesController = TextEditingController();

  Future<void> _save() async {
    final db = ref.read(localDbProvider);

    await db.into(db.outbox).insert(OutboxCompanion.insert(
          endpoint: '/api/v1/app/symptom-reports',
          payloadJson: jsonEncode({
            'client_uuid': const Uuid().v4(),
            'pain_level': _painLevel,
            'has_blood': _hasBlood,
            'has_burning': _hasBurning,
            'has_fever': _hasFever,
            'notes': _notesController.text.trim().isEmpty
                ? null
                : _notesController.text.trim(),
            'reported_at': DateTime.now().toUtc().toIso8601String(),
          }),
        ));

    ref.read(syncEngineProvider).syncAll();

    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(AppLocalizations.of(context)!.savedOffline)),
      );
      Navigator.of(context).pop();
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;

    return Scaffold(
      appBar: AppBar(title: Text(l10n.logSymptomsTitle)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text(l10n.painLevel),
          Slider(
            value: _painLevel.toDouble(),
            max: 10,
            divisions: 10,
            label: '$_painLevel',
            onChanged: (v) => setState(() => _painLevel = v.round()),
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
          SwitchListTile(
            title: Text(l10n.hasFever),
            value: _hasFever,
            onChanged: (v) => setState(() => _hasFever = v),
          ),
          TextField(
            controller: _notesController,
            maxLines: 3,
            decoration: InputDecoration(
              labelText: l10n.notes,
              border: const OutlineInputBorder(),
            ),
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
