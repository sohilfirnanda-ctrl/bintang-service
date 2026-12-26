# Laporan Pengujian Bintang Service

Versi yang diuji: 3.3. Database memakai SQLite sementara, jadi data aplikasi tidak ikut berubah.

## Ringkasan

| | Sebelum | Sesudah |
|---|---|---|
| Uji otomatis backend | 67 | 258 |
| Pemeriksaan (assertion) | 511 | 1.072 |
| Cakupan baris kode | 78,8% | 99,2% |
| Cakupan cabang | belum diukur | 98,0% (744 dari 759) |
| Kompleksitas fungsi tertinggi | 34 | 11 |
| Hasil | | semua lulus |

Uji baru dijalankan lebih dulu pada kode lama. Dari 253 uji, 27 gagal karena kesalahan aplikasi dan 2 gagal karena kesalahan penulisan uji. Semuanya sudah diperbaiki.

Menjalankan ulang: klik `3-UJI-OTOMATIS.bat`. Kodenya ada di `backend/src/tests/Feature`.

## 1. Black box

Menguji masukan dan hasil tanpa melihat isi kode (`BlackBoxTest.php`).

### 1.1 Partisi ekuivalensi dan nilai batas

| Fitur | Diterima | Ditolak |
|---|---|---|
| Nama akun | 100 huruf | kosong, 101 huruf |
| Nomor HP | 9 dan 15 angka, format +62 | 8 dan 16 angka, berisi huruf |
| Password | 6 huruf | 5 huruf |
| Tanggal booking | hari ini, 30 hari lagi | kemarin, 31 hari lagi, format lain |
| Jam booking | 08:00, 16:00 | 07:00, 12:00, 17:00 |
| Keluhan | 500 huruf | 501 huruf |
| Tahun motor | 1980, tahun depan | 1979, dua tahun lagi |
| Kilometer | 0, 9.999.999 | -1, 10.000.000 |
| Jumlah suku cadang (stok 5) | 1, 5 | 0, 6, 101, -1, 1,5 |
| Potongan (total 55.000) | 0, 55.000 | -1, 55.001 |
| Rating | 1, 5 | kosong, 0, 6 |
| Komisi mekanik | 0, 100 | 101 |
| Gambar logo | 2.048 KB | 2.049 KB, skrip yang menyamar jadi PNG |

### 1.2 Tabel keputusan: menerima pembayaran

| Servis selesai | Sudah lunas | Ada part menunggu | Metode | Uang | Hasil |
|---|---|---|---|---|---|
| Tidak | - | - | tunai | cukup | Ditolak |
| Ya | Ya | - | tunai | cukup | Ditolak |
| Ya | Tidak | Ya | tunai | cukup | Ditolak |
| Ya | Tidak | Tidak | tidak dikenal | cukup | Ditolak |
| Ya | Tidak | Tidak | tunai | kurang Rp 1 atau kosong | Ditolak |
| Ya | Tidak | Tidak | tunai | pas atau lebih | Diterima |
| Ya | Tidak | Tidak | transfer / QRIS | - | Diterima |

### 1.3 Transisi status

Semua 25 pasangan status dicoba. "Sama" berarti status tetap dan hanya catatan yang disimpan.

| Dari \ Ke | menunggu | dikerjakan | selesai | diambil | dibatalkan |
|---|---|---|---|---|---|
| menunggu | sama | boleh | tolak | tolak | boleh |
| dikerjakan | tolak | sama | boleh | tolak | boleh |
| selesai | tolak | boleh | sama | boleh | tolak |
| diambil | tolak | tolak | tolak | sama | tolak |
| dibatalkan | tolak | tolak | tolak | tolak | sama |

### 1.4 Hak akses dan masukan berbahaya

- Setiap alamat khusus admin dan mekanik dicoba tanpa login dan dengan peran lain. Tanpa login dijawab 401, peran lain dijawab 403.
- SQL injection di halaman masuk dan pencarian tidak berpengaruh.
- Skrip di nama, tipe motor, dan keluhan tampil sebagai teks biasa di semua halaman admin.
- Klik ganda pada tombol booking hanya membuat satu booking.
- Saat koneksi putus muncul pesan dan tombol **Coba Lagi**.

Bagian layar diuji di Chrome, terpisah dari uji otomatis backend.

## 2. White box

Menguji jalur di dalam kode (`WhiteBoxTest.php` dan `CadanganTest.php`).

### 2.1 Basis path: `BookingController::masalahJadwal()`

```mermaid
flowchart TD
  A([Mulai]) --> B{Bengkel tutup?}
  B -- ya --> R1[Hari tutup]
  B -- tidak --> C{Jam sudah lewat?}
  C -- ya --> R2[Jam lewat]
  C -- tidak --> D{Motor sudah booking?}
  D -- ya --> R3[Motor ganda]
  D -- tidak --> E{Slot penuh?}
  E -- ya --> R4[Slot penuh]
  E -- tidak --> R5[Jadwal bisa dipakai]
```

Kompleksitas V(G) = jumlah keputusan + 1 = 4 + 1 = **5**, jadi ada 5 jalur dasar.

| Jalur | Data uji | Hasil |
|---|---|---|
| 1. A-B-R1 | Tanggal libur | Ditolak, hari tutup |
| 2. A-B-C-R2 | Sekarang 10.30, pilih 09:00 | Ditolak, jam lewat |
| 3. A-B-C-D-R3 | Motor sudah booking jam 15:00 | Ditolak, motor ganda |
| 4. A-B-C-D-E-R4 | Kapasitas 1 dan sudah terisi | Ditolak, slot penuh |
| 5. A-B-C-D-E-R5 | Semua syarat terpenuhi | Diterima |

### 2.2 Cabang dan perulangan: `JadwalBengkel::perkiraanSelesai()`

| Mulai | Lama | Perkiraan selesai | Yang diuji |
|---|---|---|---|
| Minggu 10.00 (tutup) | 30 menit | Minggu 10.30 | Lembur dihitung langsung |
| Senin 17.00 | 30 menit | Senin 17.30 | Batas jam tutup |
| Senin 16.59 | 1 menit | Senin 17.00 | Satu menit sebelum tutup |
| Senin 11.00 | 60 menit | Senin 12.00 | Pas sampai istirahat |
| Senin 11.00 | 61 menit | Senin 13.01 | Melewati istirahat |
| Senin 06.00 | 30 menit | Senin 08.30 | Sebelum buka |
| Senin 16.00 | 90 menit | Selasa 08.30 | Lanjut besok |
| Sabtu 16.30 | 60 menit | Senin 08.30 | Melewati Minggu |
| 70 hari libur berturut-turut | 120 menit | Berhenti setelah 60 putaran | Perulangan tidak macet |

### 2.3 Kompleksitas

Fungsi `ubahStatus()` semula bernilai 34 sehingga sulit diuji. Sekarang dipecah menjadi `masalahAlur()`, `masalahPotongan()`, `masalahMekanik()`, dan `terapkanStatus()`, masing-masing paling tinggi 10. Rata-rata seluruh aplikasi 2,33 dari 163 fungsi.

### 2.4 Yang belum tersentuh uji

Sisa 15 cabang sebagian besar menangani kegagalan yang sulit dibuat dengan sengaja, misalnya ruang penyimpanan penuh saat mencadangkan.

## 3. Kesalahan yang ditemukan dan diperbaiki

| No | Kesalahan | Perbaikan |
|---|---|---|
| 1 | Bisa dibayar saat ada part menunggu persetujuan, lalu tagihan berubah setelah lunas | Pembayaran ditahan sampai part diputuskan, dan part dikunci setelah lunas |
| 2 | Kode suku cadang yang sama dengan huruf kecil membuat server error 500 | Kode disamakan sebelum diperiksa |
| 3 | `Budi@Gmail.com` tidak bisa masuk dan bisa membuat akun ganda | Huruf besar dan kecil dianggap sama, email lama dirapikan |
| 4 | Tanggal booking dengan format lain diterima | Hanya format `2026-12-31` yang diterima |
| 5 | Nomor HP boleh berisi huruf atau terlalu pendek | Wajib 9 sampai 15 angka |
| 6 | Plat boleh berisi simbol dan motor yang sama bisa didaftarkan dua kali | Plat diperiksa dan disamakan penulisannya |
| 7 | Mekanik bisa diganti setelah lunas, padahal komisi sudah dihitung | Dikunci setelah lunas |
| 8 | Mekanik nonaktif masih bisa diberi tugas | Ditolak |
| 9 | Jam selesai tidak berubah jika servis dikerjakan ulang | Dicatat ulang |
| 10 | Potongan bisa melebihi biaya setelah part dihapus | Potongan ikut menyesuaikan |
| 11 | Laporan mencampur mekanik bernama sama, dan komisi dari servis bulan lalu tidak muncul per mekanik | Dikelompokkan menurut nomor mekanik |
| 12 | Tanpa login bisa menebak nomor data yang ada | Hak akses diperiksa sebelum data dicari |
| 13 | Harga, stok, dan kilometer tidak punya batas atas | Diberi batas |
| 14 | Angka ringkas keliru: Rp 999.999 tampil "1000 rb", miliaran tampil "1500 jt" | Pembulatan diperbaiki |

## 4. Yang belum diuji

- Aplikasi Android di HP sungguhan.
- File `.bat` di Windows sungguhan. Baru dicoba di emulator.
- Banyak pengguna sekaligus dalam waktu bersamaan.
