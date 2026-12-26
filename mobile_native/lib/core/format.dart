const _bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const _hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

/// 150000 -> "Rp 150.000"
String rupiah(int nilai) {
  final s = nilai.abs().toString();
  final buf = StringBuffer();
  for (int i = 0; i < s.length; i++) {
    if (i > 0 && (s.length - i) % 3 == 0) buf.write('.');
    buf.write(s[i]);
  }
  return '${nilai < 0 ? '-' : ''}Rp $buf';
}

/// "2026-11-28" -> "Sabtu, 28 Nov 2026"
String tanggalPanjang(DateTime? t) {
  if (t == null) return '-';
  return '${_hari[t.weekday - 1]}, ${t.day} ${_bulan[t.month - 1]} ${t.year}';
}

/// "28 Nov 2026"
String tanggalPendek(DateTime? t) {
  if (t == null) return '-';
  return '${t.day} ${_bulan[t.month - 1]} ${t.year}';
}

/// DateTime -> "2026-11-28" (format untuk dikirim ke API)
String tanggalApi(DateTime t) {
  final m = t.month.toString().padLeft(2, '0');
  final d = t.day.toString().padLeft(2, '0');
  return '${t.year}-$m-$d';
}

int toInt(dynamic v) {
  if (v == null) return 0;
  if (v is int) return v;
  if (v is num) return v.toInt();
  return int.tryParse(v.toString()) ?? 0;
}

DateTime? toDate(dynamic v) {
  if (v == null) return null;
  return DateTime.tryParse(v.toString());
}
