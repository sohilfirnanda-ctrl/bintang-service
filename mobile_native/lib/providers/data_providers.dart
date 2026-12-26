import 'package:flutter/foundation.dart';

import '../models/models.dart';
import '../repositories/repositories.dart';

/// Pola umum: loading + error + data.
mixin _Muat on ChangeNotifier {
  bool loading = false;
  String? error;

  Future<void> muat(Future<void> Function() aksi) async {
    loading = true;
    error = null;
    notifyListeners();
    try {
      await aksi();
    } catch (e) {
      error = e.toString();
    } finally {
      loading = false;
      notifyListeners();
    }
  }

  /// Untuk aksi simpan/hapus: kembalikan pesan error atau null.
  Future<String?> aksi(Future<void> Function() fn) async {
    try {
      await fn();
      notifyListeners();
      return null;
    } catch (e) {
      return e.toString();
    }
  }
}

class MotorProvider extends ChangeNotifier with _Muat {
  final MotorRepository repo;
  MotorProvider(this.repo);

  List<Motor> motors = [];
  bool sudahDimuat = false;

  Future<void> load() => muat(() async {
        motors = await repo.semua();
        sudahDimuat = true;
      });

  Future<String?> simpan(Motor? lama, Map<String, dynamic> data) => aksi(() async {
        if (lama == null) {
          await repo.tambah(data);
        } else {
          await repo.ubah(lama.id, data);
        }
        motors = await repo.semua();
      });

  Future<String?> hapus(Motor m) => aksi(() async {
        await repo.hapus(m.id);
        motors.removeWhere((x) => x.id == m.id);
      });

  void reset() {
    motors = [];
    sudahDimuat = false;
  }
}

class LayananProvider extends ChangeNotifier with _Muat {
  final LayananRepository repo;
  LayananProvider(this.repo);

  List<Layanan> layanans = [];

  Future<void> load() => muat(() async {
        layanans = await repo.semua();
      });

  Future<String?> simpan(Layanan? lama, Map<String, dynamic> data) => aksi(() async {
        if (lama == null) {
          await repo.tambah(data);
        } else {
          await repo.ubah(lama.id, data);
        }
        layanans = await repo.semua();
      });

  Future<String?> hapus(Layanan l) => aksi(() async {
        await repo.hapus(l.id);
        layanans.removeWhere((x) => x.id == l.id);
      });

  void reset() => layanans = [];
}

/// Booking milik pelanggan yang sedang login.
class BookingProvider extends ChangeNotifier with _Muat {
  final BookingRepository repo;
  BookingProvider(this.repo);

  List<Booking> bookings = [];

  List<Booking> get aktif => bookings.where((b) => b.aktif).toList();

  Future<void> load() => muat(() async {
        bookings = await repo.semua();
      });

  Future<List<SlotJam>> slot(DateTime tgl) {
    final m = tgl.month.toString().padLeft(2, '0');
    final d = tgl.day.toString().padLeft(2, '0');
    return repo.slot('${tgl.year}-$m-$d');
  }

  Future<Booking> buat(Map<String, dynamic> data) async {
    final b = await repo.buat(data);
    bookings.insert(0, b);
    notifyListeners();
    return b;
  }

  Future<Booking> detail(int id) => repo.detail(id);

  Future<Booking> batal(int id) async {
    final b = await repo.batal(id);
    _ganti(b);
    return b;
  }

  void _ganti(Booking b) {
    final i = bookings.indexWhere((x) => x.id == b.id);
    if (i >= 0) bookings[i] = b;
    notifyListeners();
  }

  /// Tanggal servis terakhir (selesai/diambil) untuk motor tertentu.
  DateTime? servisTerakhir(int motorId) {
    final list = bookings.where((b) => b.motor?.id == motorId && b.tuntas && b.tanggal != null).toList()
      ..sort((a, b) => b.tanggal!.compareTo(a.tanggal!));
    return list.isEmpty ? null : list.first.tanggal;
  }

  void reset() => bookings = [];
}

/// Data khusus admin bengkel.
class AdminProvider extends ChangeNotifier with _Muat {
  final BookingRepository repo;
  AdminProvider(this.repo);

  DashboardData? dashboard;
  List<Booking> antreanHariIni = [];
  List<Booking> bookings = [];

  Future<void> loadDashboard() => muat(() async {
        final now = DateTime.now();
        final m = now.month.toString().padLeft(2, '0');
        final d = now.day.toString().padLeft(2, '0');
        final hasil = await Future.wait([
          repo.dashboard(),
          repo.semua(tanggal: '${now.year}-$m-$d'),
        ]);
        dashboard = hasil[0] as DashboardData;
        antreanHariIni = (hasil[1] as List<Booking>)..sort((a, b) => a.jam.compareTo(b.jam));
      });

  Future<void> loadBookings({String? status, String? tanggal}) => muat(() async {
        bookings = await repo.semua(status: status, tanggal: tanggal);
      });

  Future<Booking> ubahStatus(int id, String status, {String? catatan, int? totalBiaya}) async {
    final b = await repo.ubahStatus(id, status, catatan: catatan, totalBiaya: totalBiaya);
    for (final list in [bookings, antreanHariIni]) {
      final i = list.indexWhere((x) => x.id == b.id);
      if (i >= 0) list[i] = b;
    }
    notifyListeners();
    return b;
  }

  void reset() {
    dashboard = null;
    antreanHariIni = [];
    bookings = [];
  }
}
