import '../core/format.dart';

class AppUser {
  final int id;
  final String name;
  final String email;
  final String noHp;
  final String role;

  AppUser({required this.id, required this.name, required this.email, required this.noHp, required this.role});

  bool get isAdmin => role == 'admin';

  factory AppUser.fromJson(Map<String, dynamic> j) => AppUser(
        id: toInt(j['id']),
        name: (j['name'] ?? '').toString(),
        email: (j['email'] ?? '').toString(),
        noHp: (j['no_hp'] ?? '').toString(),
        role: (j['role'] ?? 'pelanggan').toString(),
      );
}

class Motor {
  final int id;
  final String platNomor;
  final String merek;
  final String tipe;
  final int? tahun;
  final int kilometerTerakhir;

  Motor({
    required this.id,
    required this.platNomor,
    required this.merek,
    required this.tipe,
    this.tahun,
    required this.kilometerTerakhir,
  });

  String get nama => '$merek $tipe';

  factory Motor.fromJson(Map<String, dynamic> j) => Motor(
        id: toInt(j['id']),
        platNomor: (j['plat_nomor'] ?? '').toString(),
        merek: (j['merek'] ?? '').toString(),
        tipe: (j['tipe'] ?? '').toString(),
        tahun: j['tahun'] == null ? null : toInt(j['tahun']),
        kilometerTerakhir: toInt(j['kilometer_terakhir']),
      );

  Map<String, dynamic> toJson() => {
        'plat_nomor': platNomor,
        'merek': merek,
        'tipe': tipe,
        'tahun': tahun,
        'kilometer_terakhir': kilometerTerakhir,
      };
}

class Layanan {
  final int id;
  final String nama;
  final String deskripsi;
  final int harga;
  final int estimasiMenit;
  final bool aktif;

  Layanan({
    required this.id,
    required this.nama,
    required this.deskripsi,
    required this.harga,
    required this.estimasiMenit,
    required this.aktif,
  });

  factory Layanan.fromJson(Map<String, dynamic> j) {
    // Jika layanan berasal dari booking, harga diambil dari pivot (harga saat booking)
    final pivot = j['pivot'];
    final harga = pivot is Map && pivot['harga'] != null ? toInt(pivot['harga']) : toInt(j['harga']);
    final aktifRaw = j['aktif'];
    return Layanan(
      id: toInt(j['id']),
      nama: (j['nama'] ?? '').toString(),
      deskripsi: (j['deskripsi'] ?? '').toString(),
      harga: harga,
      estimasiMenit: toInt(j['estimasi_menit']),
      aktif: aktifRaw == null || aktifRaw == true || aktifRaw == 1 || aktifRaw == '1',
    );
  }

  Map<String, dynamic> toJson() => {
        'nama': nama,
        'deskripsi': deskripsi,
        'harga': harga,
        'estimasi_menit': estimasiMenit,
        'aktif': aktif,
      };
}

class Booking {
  final int id;
  final String kode;
  final DateTime? tanggal;
  final String jam;
  final String keluhan;
  final int? kilometer;
  final String status;
  final String catatanMekanik;
  final int totalBiaya;
  final Motor? motor;
  final List<Layanan> layanans;
  final String namaPelanggan;
  final String hpPelanggan;
  final DateTime? dibuat;

  Booking({
    required this.id,
    required this.kode,
    required this.tanggal,
    required this.jam,
    required this.keluhan,
    required this.kilometer,
    required this.status,
    required this.catatanMekanik,
    required this.totalBiaya,
    required this.motor,
    required this.layanans,
    required this.namaPelanggan,
    required this.hpPelanggan,
    required this.dibuat,
  });

  bool get aktif => status == 'menunggu' || status == 'dikerjakan' || status == 'selesai';
  bool get tuntas => status == 'selesai' || status == 'diambil';

  factory Booking.fromJson(Map<String, dynamic> j) {
    final user = j['user'];
    final motor = j['motor'];
    final lay = j['layanans'];
    return Booking(
      id: toInt(j['id']),
      kode: (j['kode'] ?? '').toString(),
      tanggal: toDate(j['tanggal']),
      jam: (j['jam'] ?? '').toString(),
      keluhan: (j['keluhan'] ?? '').toString(),
      kilometer: j['kilometer'] == null ? null : toInt(j['kilometer']),
      status: (j['status'] ?? 'menunggu').toString(),
      catatanMekanik: (j['catatan_mekanik'] ?? '').toString(),
      totalBiaya: toInt(j['total_biaya']),
      motor: motor is Map<String, dynamic> ? Motor.fromJson(motor) : null,
      layanans: lay is List
          ? lay.whereType<Map<String, dynamic>>().map(Layanan.fromJson).toList()
          : <Layanan>[],
      namaPelanggan: user is Map ? (user['name'] ?? '').toString() : '',
      hpPelanggan: user is Map ? (user['no_hp'] ?? '').toString() : '',
      dibuat: toDate(j['created_at']),
    );
  }
}

class SlotJam {
  final String jam;
  final int sisa;
  SlotJam(this.jam, this.sisa);

  factory SlotJam.fromJson(Map<String, dynamic> j) => SlotJam((j['jam'] ?? '').toString(), toInt(j['sisa']));
}

class DashboardData {
  final int bookingHariIni;
  final int menunggu;
  final int dikerjakan;
  final int selesai;
  final int pendapatanHariIni;
  final int pendapatanBulanIni;
  final int totalPelanggan;

  DashboardData({
    required this.bookingHariIni,
    required this.menunggu,
    required this.dikerjakan,
    required this.selesai,
    required this.pendapatanHariIni,
    required this.pendapatanBulanIni,
    required this.totalPelanggan,
  });

  factory DashboardData.fromJson(Map<String, dynamic> j) => DashboardData(
        bookingHariIni: toInt(j['booking_hari_ini']),
        menunggu: toInt(j['menunggu']),
        dikerjakan: toInt(j['dikerjakan']),
        selesai: toInt(j['selesai']),
        pendapatanHariIni: toInt(j['pendapatan_hari_ini']),
        pendapatanBulanIni: toInt(j['pendapatan_bulan_ini']),
        totalPelanggan: toInt(j['total_pelanggan']),
      );
}
