import 'package:dio/dio.dart';

import 'storage_service.dart';

class ApiException implements Exception {
  final String message;
  final int? statusCode;
  ApiException(this.message, [this.statusCode]);

  @override
  String toString() => message;
}

/// Satu-satunya pintu ke backend Laravel (pakai Dio).
class ApiClient {
  final StorageService storage;
  final Dio dio;

  /// Dipanggil saat server membalas 401 (token habis) -> paksa logout.
  void Function()? onUnauthorized;

  ApiClient(this.storage)
      : dio = Dio(BaseOptions(
          connectTimeout: const Duration(seconds: 10),
          receiveTimeout: const Duration(seconds: 15),
          headers: {'Accept': 'application/json'},
        )) {
    dio.interceptors.add(InterceptorsWrapper(
      onRequest: (options, handler) async {
        options.baseUrl = await storage.getBaseUrl();
        final token = await storage.getToken();
        if (token != null && token.isNotEmpty) {
          options.headers['Authorization'] = 'Bearer $token';
        }
        handler.next(options);
      },
      onError: (e, handler) {
        final path = e.requestOptions.path;
        if (e.response?.statusCode == 401 && !path.contains('login')) {
          onUnauthorized?.call();
        }
        handler.next(e);
      },
    ));
  }

  Future<dynamic> get(String path, {Map<String, dynamic>? query}) =>
      _jalankan(() => dio.get(path, queryParameters: query));

  Future<dynamic> post(String path, [Map<String, dynamic>? data]) => _jalankan(() => dio.post(path, data: data));

  Future<dynamic> put(String path, [Map<String, dynamic>? data]) => _jalankan(() => dio.put(path, data: data));

  Future<dynamic> delete(String path) => _jalankan(() => dio.delete(path));

  Future<dynamic> _jalankan(Future<Response> Function() request) async {
    try {
      final res = await request();
      return res.data;
    } on DioException catch (e) {
      throw _ubahError(e);
    }
  }

  ApiException _ubahError(DioException e) {
    final res = e.response;
    if (res == null) {
      return ApiException(
        'Tidak bisa terhubung ke server.\nPastikan backend sudah jalan dan alamat server benar.',
      );
    }
    final data = res.data;
    if (data is Map) {
      final errors = data['errors'];
      if (errors is Map && errors.isNotEmpty) {
        final first = errors.values.first;
        if (first is List && first.isNotEmpty) {
          return ApiException(first.first.toString(), res.statusCode);
        }
      }
      if (data['message'] != null && data['message'].toString().isNotEmpty) {
        return ApiException(data['message'].toString(), res.statusCode);
      }
    }
    return ApiException('Terjadi kesalahan server (${res.statusCode}).', res.statusCode);
  }
}
