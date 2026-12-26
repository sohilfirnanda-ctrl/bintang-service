import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Menyimpan token login dan alamat server secara aman.
class StorageService {
  static const _kToken = 'auth_token';
  static const _kBaseUrl = 'base_url';

  final FlutterSecureStorage _storage = const FlutterSecureStorage();

  /// Alamat default:
  /// - Chrome/Web  : http://localhost:8000/api
  /// - Emulator HP : http://10.0.2.2:8000/api  (10.0.2.2 = localhost laptop)
  /// - HP asli     : ubah lewat "Pengaturan Server" di halaman login,
  ///                 isi dengan IP laptop, contoh http://192.168.1.5:8000/api
  static String get defaultBaseUrl {
    if (kIsWeb) return 'http://localhost:8000/api';
    if (defaultTargetPlatform == TargetPlatform.android) return 'http://10.0.2.2:8000/api';
    return 'http://localhost:8000/api';
  }

  String? _cacheBaseUrl;

  Future<String?> getToken() => _storage.read(key: _kToken);
  Future<void> saveToken(String token) => _storage.write(key: _kToken, value: token);
  Future<void> clearToken() => _storage.delete(key: _kToken);

  Future<String> getBaseUrl() async {
    if (_cacheBaseUrl != null) return _cacheBaseUrl!;
    final saved = await _storage.read(key: _kBaseUrl);
    _cacheBaseUrl = (saved == null || saved.isEmpty) ? defaultBaseUrl : saved;
    return _cacheBaseUrl!;
  }

  Future<void> saveBaseUrl(String url) async {
    var u = url.trim();
    while (u.endsWith('/')) {
      u = u.substring(0, u.length - 1);
    }
    _cacheBaseUrl = u;
    await _storage.write(key: _kBaseUrl, value: u);
  }
}
