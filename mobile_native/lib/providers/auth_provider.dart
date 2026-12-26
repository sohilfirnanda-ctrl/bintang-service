import 'package:flutter/foundation.dart';

import '../models/models.dart';
import '../repositories/repositories.dart';
import '../services/api_client.dart';
import '../services/storage_service.dart';

enum AuthStatus { memeriksa, keluar, masuk }

class AuthProvider extends ChangeNotifier {
  final AuthRepository repo;
  final StorageService storage;

  AuthProvider(this.repo, this.storage);

  AuthStatus status = AuthStatus.memeriksa;
  AppUser? user;
  bool loading = false;

  /// Dipanggil saat aplikasi dibuka: cek apakah token tersimpan masih berlaku.
  Future<void> init() async {
    final token = await storage.getToken();
    if (token == null) {
      status = AuthStatus.keluar;
      notifyListeners();
      return;
    }
    try {
      user = await repo.me();
      status = AuthStatus.masuk;
    } catch (e) {
      if (e is ApiException && e.statusCode == 401) await storage.clearToken();
      status = AuthStatus.keluar;
    }
    notifyListeners();
  }

  /// Mengembalikan pesan error, atau null jika berhasil.
  Future<String?> login(String email, String password) =>
      _proses(() => repo.login(email.trim(), password));

  Future<String?> register(String name, String email, String noHp, String password) =>
      _proses(() => repo.register(name.trim(), email.trim(), noHp.trim(), password));

  Future<String?> _proses(Future<(String, AppUser)> Function() aksi) async {
    loading = true;
    notifyListeners();
    try {
      final (token, u) = await aksi();
      await storage.saveToken(token);
      user = u;
      status = AuthStatus.masuk;
      return null;
    } catch (e) {
      return e.toString();
    } finally {
      loading = false;
      notifyListeners();
    }
  }

  Future<String?> updateProfil(String name, String noHp, String? password) async {
    try {
      user = await repo.updateProfil(name.trim(), noHp.trim(), password);
      notifyListeners();
      return null;
    } catch (e) {
      return e.toString();
    }
  }

  Future<void> logout() async {
    try {
      await repo.logout();
    } catch (_) {
      // abaikan, tetap hapus token lokal
    }
    await paksaKeluar();
  }

  Future<void> paksaKeluar() async {
    await storage.clearToken();
    user = null;
    status = AuthStatus.keluar;
    notifyListeners();
  }
}
