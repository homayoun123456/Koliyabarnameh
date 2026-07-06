import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:uuid/uuid.dart';

import '../../core/api/api_client.dart';
import '../../core/sync/sync_engine.dart';
import '../../l10n/app_localizations.dart';
import '../tasks/task_list_screen.dart';

/// ورود با موبایل + کد یک‌بارمصرف (Sanctum).
/// بعد از ورود: token و contact_id ذخیره و sync اولیه اجرا می‌شود.
class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _phoneController = TextEditingController();
  final _codeController = TextEditingController();
  bool _codeSent = false;
  bool _busy = false;
  String? _error;

  Future<void> _requestCode() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(apiClientProvider).post('/api/v1/app/otp/request', data: {
        'phone': _phoneController.text.trim(),
      });
      setState(() => _codeSent = true);
    } catch (_) {
      if (mounted) {
        setState(() => _error = AppLocalizations.of(context)!.loginError);
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _verify() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    final api = ref.read(apiClientProvider);
    try {
      // شناسه پایدار نصب برای ثبت دستگاه/push
      final prefs = await SharedPreferences.getInstance();
      var deviceUuid = prefs.getString('device_uuid');
      if (deviceUuid == null) {
        deviceUuid = const Uuid().v4();
        await prefs.setString('device_uuid', deviceUuid);
      }

      final response = await api.post('/api/v1/app/otp/verify', data: {
        'phone': _phoneController.text.trim(),
        'code': _codeController.text.trim(),
        'device_uuid': deviceUuid,
      });

      await api.saveSession(
        response.data['token'] as String,
        response.data['contact_id'] as int,
      );

      // pull اولیه برنامه مراقبت + زمان‌بندی یادآورها
      await ref.read(syncEngineProvider).syncAll();

      if (mounted) {
        Navigator.of(context).pushReplacement(
          MaterialPageRoute(builder: (_) => const TaskListScreen()),
        );
      }
    } catch (_) {
      if (mounted) {
        setState(() => _error = AppLocalizations.of(context)!.loginError);
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;

    return Scaffold(
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(24),
          children: [
            const SizedBox(height: 48),
            Icon(Icons.water_drop, size: 72, color: Theme.of(context).colorScheme.primary),
            const SizedBox(height: 16),
            Text(l10n.appTitle,
                textAlign: TextAlign.center,
                style: Theme.of(context).textTheme.headlineSmall),
            const SizedBox(height: 32),

            TextField(
              controller: _phoneController,
              keyboardType: TextInputType.phone,
              enabled: !_codeSent,
              textDirection: TextDirection.ltr,
              decoration: InputDecoration(
                labelText: l10n.phoneNumber,
                border: const OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 16),

            if (_codeSent)
              TextField(
                controller: _codeController,
                keyboardType: TextInputType.number,
                maxLength: 6,
                textDirection: TextDirection.ltr,
                decoration: InputDecoration(
                  labelText: l10n.otpCode,
                  border: const OutlineInputBorder(),
                ),
              ),

            if (_error != null)
              Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: Text(_error!,
                    style: TextStyle(color: Theme.of(context).colorScheme.error)),
              ),

            FilledButton(
              onPressed: _busy ? null : (_codeSent ? _verify : _requestCode),
              child: _busy
                  ? const SizedBox(
                      width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2))
                  : Text(_codeSent ? l10n.login : l10n.sendCode),
            ),

            if (_codeSent)
              TextButton(
                onPressed: _busy ? null : () => setState(() => _codeSent = false),
                child: Text(l10n.changePhone),
              ),
          ],
        ),
      ),
    );
  }
}
