import '../models/models.dart';
import '../services/api_client.dart';

/// Repository = lapisan yang menerjemahkan JSON dari API menjadi model Dart.

class AuthRepository {
  final ApiClient api;
  AuthRepository(this.api);

  /// Mengembalikan (token, user)
  Future<(String, AppUser)> login(String email, String password) async {
    final res = await api.post('/login', {'email': email, 'password': password});
    return (res['token'].toString(), AppUser.fromJson(res['user']));
  }

  Future<(String, AppUser)> register(String name, String email, String noHp, String password) async {
    final res = await api.post('/register', {
      'name': name,
      'email': email,
      'no_hp': noHp,
      'password': password,
    });
    return (res['token'].toString(), AppUser.fromJson(res['user']));
  }

  Future<AppUser> me() async {
    final res = await api.get('/me');
    return AppUser.fromJson(res['user']);
  }

  Future<AppUser> updateProfil(String name, String noHp, String? password) async {
    final res = await api.put('/profil', {
      'name': name,
      'no_hp': noHp,
      if (password != null && password.isNotEmpty) 'password': password,
    });
    return AppUser.fromJson(res['user']);
  }

  Future<void> logout() => api.post('/logout');

  Future<String> ping() async {
    final res = await api.get('/ping');
    return res['message'].toString();
  }
}

class MotorRepository {
  final ApiClient api;
  MotorRepository(this.api);

  Future<List<Motor>> semua() async {
    final res = await api.get('/motor');
    return (res['data'] as List).map((e) => Motor.fromJson(e)).toList();
  }

  Future<Motor> tambah(Map<String, dynamic> data) async {
    final res = await api.post('/motor', data);
    return Motor.fromJson(res['data']);
  }

  Future<Motor> ubah(int id, Map<String, dynamic> data) async {
    final res = await api.put('/motor/$id', data);
    return Motor.fromJson(res['data']);
  }

  Future<void> hapus(int id) => api.delete('/motor/$id');
}

class LayananRepository {
  final ApiClient api;
  LayananRepository(this.api);

  Future<List<Layanan>> semua() async {
    final res = await api.get('/layanan');
    return (res['data'] as List).map((e) => Layanan.fromJson(e)).toList();
  }

  Future<void> tambah(Map<String, dynamic> data) => api.post('/admin/layanan', data);
  Future<void> ubah(int id, Map<String, dynamic> data) => api.put('/admin/layanan/$id', data);
  Future<void> hapus(int id) => api.delete('/admin/layanan/$id');
}

class BookingRepository {
  final ApiClient api;
  BookingRepository(this.api);

  Future<List<Booking>> semua({String? status, String? tanggal}) async {
    final res = await api.get('/booking', query: {
      if (status != null) 'status': status,
      if (tanggal != null) 'tanggal': tanggal,
    });
    return (res['data'] as List).map((e) => Booking.fromJson(e)).toList();
  }

  Future<Booking> detail(int id) async {
    final res = await api.get('/booking/$id');
    return Booking.fromJson(res['data']);
  }

  Future<List<SlotJam>> slot(String tanggal) async {
    final res = await api.get('/slot', query: {'tanggal': tanggal});
    return (res['data'] as List).map((e) => SlotJam.fromJson(e)).toList();
  }

  Future<Booking> buat(Map<String, dynamic> data) async {
    final res = await api.post('/booking', data);
    return Booking.fromJson(res['data']);
  }

  Future<Booking> batal(int id) async {
    final res = await api.post('/booking/$id/batal');
    return Booking.fromJson(res['data']);
  }

  Future<Booking> ubahStatus(int id, String status, {String? catatan, int? totalBiaya}) async {
    final res = await api.put('/admin/booking/$id/status', {
      'status': status,
      if (catatan != null) 'catatan_mekanik': catatan,
      if (totalBiaya != null) 'total_biaya': totalBiaya,
    });
    return Booking.fromJson(res['data']);
  }

  Future<DashboardData> dashboard() async {
    final res = await api.get('/admin/dashboard');
    return DashboardData.fromJson(res['data']);
  }
}
