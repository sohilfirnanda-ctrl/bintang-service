import 'dart:io';

import 'package:shared_preferences/shared_preferences.dart';

/// Menyimpan alamat server Laravel (laptop) di HP.
class ServerStore {
  static const _kunci = 'alamat_server';

  /// Alamat laptop jika aplikasi dijalankan di emulator Android.
  static const bawaan = 'http://10.0.2.2:8000';

  /// "192.168.1.5" -> "http://192.168.1.5:8000"
  static String normalisasi(String input) {
    var s = input.trim();
    if (s.isEmpty) return s;
    if (!s.startsWith('http://') && !s.startsWith('https://')) s = 'http://$s';
    while (s.endsWith('/')) {
      s = s.substring(0, s.length - 1);
    }
    for (final akhiran in ['/app/index.html', '/api']) {
      if (s.endsWith(akhiran)) s = s.substring(0, s.length - akhiran.length);
    }
    final uri = Uri.tryParse(s);
    if (uri != null && !uri.hasPort && uri.scheme == 'http' && RegExp(r'^\d+\.\d+\.\d+\.\d+$').hasMatch(uri.host)) {
      s = '$s:8000';
    }
    return s;
  }

  static Future<String?> ambil() async {
    final p = await SharedPreferences.getInstance();
    return p.getString(_kunci);
  }

  static Future<void> simpan(String alamat) async {
    final p = await SharedPreferences.getInstance();
    await p.setString(_kunci, normalisasi(alamat));
  }

  /// Mengembalikan null jika server bisa dihubungi, atau pesan kesalahan.
  static Future<String?> tesKoneksi(String alamat) async {
    final client = HttpClient()..connectionTimeout = const Duration(seconds: 5);
    try {
      final req = await client.getUrl(Uri.parse('${normalisasi(alamat)}/api/ping'));
      req.headers.set('Accept', 'application/json');
      final res = await req.close().timeout(const Duration(seconds: 6));
      await res.drain<void>();
      return res.statusCode == 200 ? null : 'Server menjawab dengan kode ${res.statusCode}.';
    } catch (_) {
      return 'Tidak bisa terhubung. Pastikan HP dan laptop memakai WiFi yang sama, '
          'dan jendela 2-JALANKAN-APLIKASI masih terbuka.';
    } finally {
      client.close(force: true);
    }
  }
}
