import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

final apiClientProvider = Provider<ApiClient>((ref) => ApiClient());

class ApiClient {
  ApiClient()
      : _dio = Dio(BaseOptions(
          baseUrl: const String.fromEnvironment(
            'API_BASE_URL',
            defaultValue: 'https://panel.example.ir',
          ),
          connectTimeout: const Duration(seconds: 10),
          headers: {'Accept': 'application/json'},
        ));

  final Dio _dio;

  /// بعد از login مقداردهی می‌شوند (Sanctum token + contact id)
  String? token;
  int? contactId;

  Future<Response> post(String path, {Object? data}) => _dio.post(
        path,
        data: data,
        options: Options(headers: {
          if (token != null) 'Authorization': 'Bearer $token',
        }),
      );

  Future<Response> get(String path) => _dio.get(
        path,
        options: Options(headers: {
          if (token != null) 'Authorization': 'Bearer $token',
        }),
      );
}
