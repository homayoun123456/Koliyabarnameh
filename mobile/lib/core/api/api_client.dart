import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

final apiClientProvider = Provider<ApiClient>((ref) => ApiClient());

/// کلاینت HTTP اپ.
/// - X-Api-Key: کلید tenant (اپ per-clinic با dart-define کانفیگ می‌شود)
/// - Authorization: توکن Sanctum بعد از login (در shared_preferences ماندگار است)
class ApiClient {
  ApiClient()
      : _dio = Dio(BaseOptions(
          baseUrl: const String.fromEnvironment(
            'API_BASE_URL',
            defaultValue: 'https://panel.example.ir',
          ),
          connectTimeout: const Duration(seconds: 10),
          headers: {
            'Accept': 'application/json',
            'X-Api-Key': const String.fromEnvironment('API_KEY', defaultValue: ''),
          },
        ));

  final Dio _dio;

  static const _tokenKey = 'auth_token';
  static const _contactKey = 'contact_id';

  String? token;
  int? contactId;

  bool get isLoggedIn => token != null && token!.isNotEmpty;

  /// بازیابی نشست ذخیره‌شده هنگام باز شدن اپ
  Future<void> restoreSession() async {
    final prefs = await SharedPreferences.getInstance();
    token = prefs.getString(_tokenKey);
    contactId = prefs.getInt(_contactKey);
  }

  Future<void> saveSession(String newToken, int newContactId) async {
    token = newToken;
    contactId = newContactId;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_tokenKey, newToken);
    await prefs.setInt(_contactKey, newContactId);
  }

  Future<void> clearSession() async {
    token = null;
    contactId = null;
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);
    await prefs.remove(_contactKey);
  }

  Options get _authOptions => Options(headers: {
        if (token != null) 'Authorization': 'Bearer $token',
      });

  Future<Response> post(String path, {Object? data}) =>
      _dio.post(path, data: data, options: _authOptions);

  Future<Response> get(String path) => _dio.get(path, options: _authOptions);
}
