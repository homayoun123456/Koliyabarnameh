import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_client.dart';
import '../../l10n/app_localizations.dart';

/// «دعوت از دوستان» — کد/لینک از API + امتیاز فعلی کاربر.
class InviteScreen extends ConsumerStatefulWidget {
  const InviteScreen({super.key});

  @override
  ConsumerState<InviteScreen> createState() => _InviteScreenState();
}

class _InviteScreenState extends ConsumerState<InviteScreen> {
  String? _code;
  String? _link;
  int _points = 0;
  bool _loading = true;
  bool _offline = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final response =
          await ref.read(apiClientProvider).get('/api/v1/app/referral-code');
      setState(() {
        _code = response.data['code'] as String?;
        _link = response.data['invite_link'] as String?;
        _points = (response.data['points_balance'] as num?)?.toInt() ?? 0;
        _loading = false;
      });
    } catch (_) {
      setState(() {
        _loading = false;
        _offline = true; // کد دعوت به اینترنت نیاز دارد
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;

    return Scaffold(
      appBar: AppBar(title: Text(l10n.inviteFriends)),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _offline
              ? Center(child: Text(l10n.needsInternet))
              : ListView(
                  padding: const EdgeInsets.all(24),
                  children: [
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          children: [
                            Text(l10n.yourPoints),
                            Text('$_points',
                                style: Theme.of(context).textTheme.displaySmall),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 24),
                    Text(l10n.yourInviteCode,
                        style: Theme.of(context).textTheme.titleMedium),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Expanded(
                          child: SelectableText(
                            _code ?? '—',
                            textDirection: TextDirection.ltr,
                            style: Theme.of(context)
                                .textTheme
                                .headlineMedium
                                ?.copyWith(letterSpacing: 2),
                          ),
                        ),
                        IconButton(
                          icon: const Icon(Icons.copy),
                          onPressed: _code == null
                              ? null
                              : () {
                                  Clipboard.setData(ClipboardData(text: _code!));
                                  ScaffoldMessenger.of(context).showSnackBar(
                                    SnackBar(content: Text(l10n.copied)),
                                  );
                                },
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                    Text(l10n.yourInviteLink,
                        style: Theme.of(context).textTheme.titleMedium),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Expanded(
                          child: SelectableText(_link ?? '—',
                              textDirection: TextDirection.ltr),
                        ),
                        IconButton(
                          icon: const Icon(Icons.copy),
                          onPressed: _link == null
                              ? null
                              : () {
                                  Clipboard.setData(ClipboardData(text: _link!));
                                  ScaffoldMessenger.of(context).showSnackBar(
                                    SnackBar(content: Text(l10n.copied)),
                                  );
                                },
                        ),
                      ],
                    ),
                    const SizedBox(height: 24),
                    Text(l10n.inviteHint, style: Theme.of(context).textTheme.bodyMedium),
                  ],
                ),
    );
  }
}
