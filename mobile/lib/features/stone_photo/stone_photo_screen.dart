import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';
import 'package:uuid/uuid.dart';

import '../../core/db/local_db.dart';
import '../../core/sync/sync_engine.dart';
import '../../l10n/app_localizations.dart';

/// آپلود عکس سنگ دفع‌شده — عکس محلی کپی و از طریق Outbox (multipart) ارسال می‌شود؛
/// آفلاین بودن مانع ثبت نیست.
class StonePhotoScreen extends ConsumerStatefulWidget {
  const StonePhotoScreen({super.key});

  @override
  ConsumerState<StonePhotoScreen> createState() => _StonePhotoScreenState();
}

class _StonePhotoScreenState extends ConsumerState<StonePhotoScreen> {
  File? _image;
  final _descriptionController = TextEditingController();
  bool _saving = false;

  Future<void> _pick(ImageSource source) async {
    final picked = await ImagePicker().pickImage(source: source, imageQuality: 80);
    if (picked != null) {
      setState(() => _image = File(picked.path));
    }
  }

  Future<void> _save() async {
    if (_image == null) return;
    setState(() => _saving = true);

    // کپی پایدار — فایل موقت picker ممکن است پاک شود، Outbox باید بعداً بفرستد
    final dir = await getApplicationDocumentsDirectory();
    final stored = await _image!
        .copy(p.join(dir.path, 'stone_${DateTime.now().millisecondsSinceEpoch}.jpg'));

    final db = ref.read(localDbProvider);
    await db.into(db.outbox).insert(OutboxCompanion.insert(
          endpoint: '/api/v1/app/stone-photos',
          payloadJson: jsonEncode({
            '_type': 'multipart',
            'file_path': stored.path,
            'fields': {
              'client_uuid': const Uuid().v4(),
              'description': _descriptionController.text.trim(),
              'reported_at': DateTime.now().toUtc().toIso8601String(),
            },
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
      appBar: AppBar(title: Text(l10n.stonePhotoTitle)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (_image != null)
            ClipRRect(
              borderRadius: BorderRadius.circular(12),
              child: Image.file(_image!, height: 240, fit: BoxFit.cover),
            )
          else
            Container(
              height: 240,
              decoration: BoxDecoration(
                color: Colors.grey.shade200,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Icon(Icons.photo_camera, size: 64, color: Colors.grey.shade400),
            ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  icon: const Icon(Icons.photo_camera),
                  label: Text(l10n.takePhoto),
                  onPressed: () => _pick(ImageSource.camera),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: OutlinedButton.icon(
                  icon: const Icon(Icons.photo_library),
                  label: Text(l10n.fromGallery),
                  onPressed: () => _pick(ImageSource.gallery),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          TextField(
            controller: _descriptionController,
            maxLines: 2,
            decoration: InputDecoration(
              labelText: l10n.notes,
              border: const OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 16),
          FilledButton.icon(
            onPressed: _image == null || _saving ? null : _save,
            icon: const Icon(Icons.cloud_upload),
            label: Text(l10n.save),
          ),
        ],
      ),
    );
  }
}
