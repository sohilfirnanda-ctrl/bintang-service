# Bintang Service

**Aplikasi Booking dan Monitoring Servis Sepeda Motor Berbasis Mobile**

Pelanggan memesan jadwal servis dari HP dan memantau pengerjaannya secara langsung. Mekanik mengambil tugas dan mencatat suku cadang. Admin mengatur antrean, stok, pembayaran, dan laporan.

![Tampilan di HP](docs/tampilan.png)

![Tampilan di laptop](docs/tampilan-laptop.png)

Dikembangkan oleh **Zacky Sohil Firnanda** sebagai proyek mata kuliah Pemrograman Mobile.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 13 (PHP 8.3+), REST API, SQLite |
| Aplikasi web | HTML, CSS, JavaScript tanpa framework |
| Aplikasi Android | Flutter + WebView, kamera dan galeri HP |
| Pengujian | PHPUnit (258 uji otomatis), GitHub Actions |

## Fitur

**Pelanggan**
- Katalog 36 layanan dalam 7 kategori, booking dengan kuota per jam
- Foto kerusakan motor saat booking
- Ubah jadwal selama servis belum dimulai
- Menyetujui atau menolak biaya suku cadang sebelum dipasang
- Status servis real-time dengan perkiraan jam selesai, foto hasil servis, nota, rating dan ulasan
- Riwayat servis, data motor, pengingat servis berkala

**Mekanik**
- Antrean hari ini dan daftar tugas sendiri
- Mencatat satu atau beberapa suku cadang sekaligus, catatan servis, dan foto hasil

**Admin**
- Ringkasan harian, antrean, pembayaran tunai/transfer/QRIS (dicatat manual)
- 124 suku cadang contoh dalam 9 kategori, bisa dicari lewat nama, kode, atau tipe motor; ada peringatan stok dan riwayat setiap perubahan
- Pengeluaran bengkel dan komisi mekanik (persen dari jasa)
- Laporan bulanan sampai laba bersih menurut tanggal bayar, cetak, dan unduh CSV
- Logo bengkel dan QRIS bisa diganti dari menu
- Tampilan bergaya iOS dengan efek kaca yang bisa diatur, animasi perpindahan halaman, dan mode gelap
- Kelola layanan, mekanik beserta akunnya, hari buka, tanggal libur, dan pengaturan bengkel

**Tampilan**
- Responsive: menu bawah di HP, menu samping di tablet dan laptop, jumlah kolom mengikuti lebar layar
- Mode gelap otomatis, dan Mode HP untuk melihat tampilan ponsel di laptop

**Untuk pemakaian harian di bengkel**
- Servis langsung untuk pelanggan yang datang tanpa booking atau tanpa aplikasi
- Buku pelanggan: motor, riwayat, total belanja, dan pembuatan akun login
- Pengingat servis berdasarkan jumlah hari atau perkiraan kilometer, dikirim admin lewat WhatsApp
- Cadangan data harian otomatis, unduh cadangan, dan pemulihan data

**Aturan bisnis dan keamanan**
- Alur status: menunggu → dikerjakan → selesai → diambil; motor tidak bisa diambil sebelum lunas
- Booking ditolak di hari tutup, tanggal libur, dan jam yang sudah lewat
- Biaya suku cadang baru masuk total setelah disetujui; servis tidak bisa diselesaikan selama masih ada yang menunggu
- Booking yang dibatalkan mengembalikan stok; riwayat servis tidak hilang saat motor atau layanan dihapus
- Password di-hash dengan bcrypt, token login per perangkat berlaku 7 hari
- Login, daftar, dan reset password dibatasi 6 percobaan per menit
- Foto disimpan di folder privat dan dibuka lewat alamat bertanda tangan yang berlaku sementara

## Menjalankan di Windows

Kebutuhan: **PHP 8.3+** dan **Composer**. Tidak memerlukan XAMPP atau MySQL.

1. Klik `1-SETUP.bat` (butuh internet). Aman dijalankan lagi untuk memperbarui aplikasi, data yang ada tidak dihapus.
2. Klik `2-JALANKAN-APLIKASI.bat`. Browser membuka http://localhost:8000.
3. Klik `3-UJI-OTOMATIS.bat` untuk menjalankan pengujian (opsional).

### Mengelola data

| File | Kegunaan |
|---|---|
| `4-RESET-DATA.bat` | Kembali ke data contoh, atau mulai dari kosong untuk bengkel sungguhan. Data lama dicadangkan dulu. |
| `5-PULIHKAN-DATA.bat` | Seret file cadangan `.zip` ke file ini untuk memulihkan data. |

### Membuka lewat internet untuk sementara

Klik `6-ONLINE-SEMENTARA.bat` saat aplikasi berjalan. File ini memakai Cloudflare Tunnel (gratis, tanpa akun) dan menampilkan alamat `https://....trycloudflare.com` yang bisa dibuka dari HP mana pun. Alamatnya berganti setiap kali dijalankan, dan laptop harus tetap menyala.

Aplikasi menolak dibuka ke internet selama akun admin atau mekanik masih memakai password bawaan. Untuk pemakaian tetap, pasang di server berbayar.

Cadangan harian ada di `backend/laravel/storage/app/private/cadangan` (14 terakhir). Simpan salinannya di luar laptop.

### Akun contoh

Semua akun memakai password `password`.

| Peran | Email |
|---|---|
| Admin | admin@bintang.com |
| Mekanik | rahmat@bintang.com, dedi@bintang.com, agus@bintang.com |
| Pelanggan | budi@gmail.com, rina@gmail.com |

> Akun ini hanya untuk percobaan. Ganti passwordnya sebelum aplikasi dipakai sungguhan.

## Aplikasi Android

File APK dibuat otomatis oleh GitHub Actions: buka tab **Actions** → **Buat APK** → proses terbaru → unduh **Bintang-Service-APK**.

Untuk membuatnya di laptop (butuh Flutter SDK dan Android Studio), jalankan `mobile/SETUP-FLUTTER.bat` lalu `mobile/JALANKAN-FLUTTER.bat`.

Menghubungkan HP ke server:

1. Sambungkan HP dan laptop ke WiFi yang sama, lalu jalankan `2-JALANKAN-APLIKASI.bat`.
2. Jika Windows Firewall muncul, pilih **Allow access**.
3. Buka aplikasi di HP, isi IP laptop yang tampil di jendela tersebut, tekan **Tes Koneksi**, lalu **Simpan & Buka Aplikasi**.

Di Android, nota dikirim lewat WhatsApp. Cetak laporan dan unduh CSV tersedia di browser laptop.

## Struktur folder

```
├── backend/src/          kode Laravel (disalin ke backend/laravel saat setup)
│   ├── app/              model, controller, middleware
│   ├── database/         migrasi dan data contoh
│   ├── public/app/       aplikasi web
│   ├── routes/api.php    daftar endpoint
│   └── tests/Feature/    uji otomatis
├── mobile/               aplikasi Android (Flutter + WebView)
├── mobile_native/        versi Flutter native: Dio, Provider, Repository (fitur inti)
├── docs/                 laporan pengujian, koleksi Postman, dan gambar
└── .github/workflows/    uji backend dan pembuatan APK otomatis
```

## API

Alamat dasar `http://localhost:8000/api`, dengan header `Authorization: Bearer <token>`. Contoh permintaan ada di `docs/Bintang-Service.postman_collection.json`.

| Method | Endpoint | Akses |
|---|---|---|
| POST | /register, /login, /lupa-password, /reset-password | publik |
| GET, PUT, POST | /me, /profil, /logout | login |
| GET | /versi, /layanan, /slot?tanggal= | login |
| GET, POST, PUT, DELETE | /motor | pemilik |
| GET, POST | /booking, /booking/{id} | sesuai peran |
| POST | /booking/{id}/batal, /booking/{id}/ulasan | pemilik |
| PUT | /booking/{id}/jadwal | pemilik, admin |
| POST | /booking/{id}/persetujuan | pemilik; mekanik dan admin hanya mencatat persetujuan |
| POST, DELETE | /booking/{id}/foto, /foto/{id} | pemilik, mekanik, admin |
| PUT, POST, DELETE | /mekanik/booking/{id}/status, /sukucadang | mekanik |
| GET | /admin/dashboard, /admin/laporan?bulan= | admin |
| PUT, POST, DELETE | /admin/booking/{id}/status, /sukucadang, /bayar | admin |
| GET, POST, PUT, DELETE | /admin/sukucadang, /admin/mekanik, /admin/layanan | admin |
| GET | /admin/sukucadang/{id}/mutasi | admin |
| PUT | /admin/pengaturan | admin |
| POST | /admin/servis-langsung | admin |
| GET, PUT | /admin/pelanggan, /admin/pelanggan/{id} | admin |
| GET, POST | /admin/pengingat, /admin/pengingat/{motor} | admin |
| GET | /admin/cadangan | admin |
| GET, POST, PUT, DELETE | /admin/pengeluaran | admin |
| POST, DELETE | /admin/gambar/logo, /admin/gambar/qris | admin |
| GET | /mekanik/komisi | mekanik |

## Rencana pengembangan

- Notifikasi push saat aplikasi tertutup
- Konfirmasi QRIS otomatis (sekarang dikonfirmasi admin)
- Server tetap supaya alamatnya tidak berganti dan laptop tidak harus menyala
