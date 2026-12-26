<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Layanan;
use App\Models\Mekanik;
use App\Models\SukuCadang;
use App\Models\Motor;
use App\Models\Pengeluaran;
use App\Models\StokMutasi;
use App\Models\User;
use App\Support\JadwalBengkel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    private $mekanik;

    private $part;

    /** Suku cadang yang biasa dipakai per layanan (untuk data contoh). */
    private const PART_LAYANAN = [
        'Tune Up' => ['BUSI-NGK', 1], 'Ganti Kampas Rem' => ['KMP-DPN', 1], 'Ganti Ban' => ['BAN-1490', 1],
        'Servis CVT' => ['ROLLER', 1], 'Cek Kelistrikan & Aki' => ['LMP-LED', 1], 'Kuras Radiator' => ['COOLANT', 1],
        'Servis Ringan' => ['FLT-UDR', 1],
    ];

    public function run(): void
    {
        foreach (['foto-servis', 'bengkel'] as $folder) {
            Storage::disk('local')->deleteDirectory($folder); // gambar lama ikut dibersihkan
        }
        mt_srand(2026); // data contoh selalu sama setiap reset

        $admin = User::create([
            'name' => 'Admin Bintang Service', 'email' => 'admin@bintang.com',
            'no_hp' => '081200000001', 'password' => 'password', 'role' => 'admin',
        ]);

        // ---------- Katalog layanan lengkap ----------
        $katalog = require database_path('data/layanan.php');

        $semuaLayanan = collect();
        foreach ($katalog as $kategori => $daftar) {
            foreach ($daftar as [$nama, $desk, $harga, $menit]) {
                $semuaLayanan[$nama] = Layanan::create([
                    'nama' => $nama, 'kategori' => $kategori, 'deskripsi' => $desk,
                    'harga' => $harga, 'estimasi_menit' => $menit,
                ]);
            }
        }

        // Layanan yang paling sering dipesan (dipakai untuk data contoh booking)
        $L = collect(['Ganti Oli Mesin', 'Servis Ringan', 'Tune Up', 'Servis CVT', 'Ganti Kampas Rem',
            'Ganti Ban', 'Cek Kelistrikan & Aki', 'Kuras Radiator'])->map(fn ($n) => $semuaLayanan[$n]);

        // ---------- Mekanik ----------
        $this->mekanik = collect([
            ['Rahmat Hidayat', '081360001111', 'Mesin & tune up', 'rahmat@bintang.com'],
            ['Dedi Kurniawan', '081360002222', 'CVT & motor matic', 'dedi@bintang.com'],
            ['Agus Salim', '081360003333', 'Kelistrikan & injeksi', 'agus@bintang.com'],
        ])->map(function ($m) {
            $akun = User::create(['name' => $m[0], 'email' => $m[3], 'no_hp' => $m[1], 'password' => 'password', 'role' => 'mekanik']);

            return Mekanik::create(['nama' => $m[0], 'no_hp' => $m[1], 'spesialis' => $m[2], 'user_id' => $akun->id, 'komisi_persen' => 20]);
        });

        // ---------- Suku cadang ----------
        $this->part = collect(require database_path('data/suku_cadang.php'))
            ->flatMap(fn ($daftar, $kategori) => collect($daftar)->map(fn ($p) => [$kategori, ...$p]))
            ->mapWithKeys(fn ($p) => [$p[1] => SukuCadang::create([
                'kategori' => $p[0], 'kode' => $p[1], 'nama' => $p[2], 'cocok' => $p[3], 'satuan' => $p[4],
                'harga' => $p[5], 'harga_modal' => (int) (round($p[5] * 0.78 / 500) * 500), 'stok' => $p[6], 'stok_minimum' => $p[7],
            ])]);

        // ---------- Pelanggan & motor ----------
        $data = [
            ['Budi Santoso', 'budi@gmail.com', '081277778888', [
                ['BL 1234 AB', 'Honda', 'Vario 125', 2021, 18500],
                ['BL 5678 CD', 'Yamaha', 'NMAX 155', 2022, 9200],
            ]],
            ['Rina Marlina', 'rina@gmail.com', '085261234567', [['BL 3321 KA', 'Honda', 'Beat', 2020, 24100]]],
            ['Andi Saputra', 'andi@gmail.com', '082166554433', [['BL 7788 RF', 'Yamaha', 'Aerox 155', 2023, 6100]]],
            ['Siti Rahmah', 'siti@gmail.com', '081399887766', [['BL 4455 ZA', 'Suzuki', 'Nex II', 2019, 31000]]],
            ['Fajar Hidayat', 'fajar@gmail.com', '087755443322', [['BL 9012 MH', 'Honda', 'PCX 160', 2022, 15400]]],
        ];

        $pelanggan = [];
        foreach ($data as [$nama, $email, $hp, $motors]) {
            $u = User::create(['name' => $nama, 'email' => $email, 'no_hp' => $hp, 'password' => 'password']);
            $u->setRelation('daftarMotor', collect($motors)->map(fn ($m) => Motor::create([
                'user_id' => $u->id, 'plat_nomor' => $m[0], 'merek' => $m[1], 'tipe' => $m[2],
                'tahun' => $m[3], 'kilometer_terakhir' => $m[4],
            ])));
            $pelanggan[] = $u;
        }
        [$budi, $rina, $andi, $siti, $fajar] = $pelanggan;

        $ulasan = [
            [5, 'Pelayanan cepat, motor jadi enteng lagi. Mantap!'],
            [5, 'Booking lewat aplikasi, datang langsung dikerjakan. Tidak perlu antre.'],
            [4, 'Hasil servis bagus, mekaniknya ramah.'],
            [5, 'Harga sesuai daftar, tidak ada biaya tersembunyi.'],
            [4, 'Bisa pantau status servis dari HP, sangat membantu.'],
            [null, null],
        ];
        $jamSlot = ['08:00', '09:00', '10:00', '11:00', '13:00', '14:00', '15:00'];

        // ---------- Riwayat 10 hari terakhir (sudah diambil) ----------
        for ($hari = 10; $hari >= 1; $hari--) {
            if (JadwalBengkel::alasanTutup(now()->subDays($hari))) {
                continue;
            }
            $jumlah = mt_rand(1, 3);
            for ($k = 0; $k < $jumlah; $k++) {
                $u = $pelanggan[mt_rand(0, 4)];
                $motor = $u->daftarMotor->random();
                $idx = array_rand([0, 1, 2, 3, 4, 5, 6, 7], mt_rand(1, 2));
                $batal = mt_rand(1, 10) === 1;
                [$rating, $teks] = $ulasan[mt_rand(0, 5)];
                $this->buat($u, $motor, now()->subDays($hari), $jamSlot[$k * 2], $batal ? 'dibatalkan' : 'diambil',
                    (array) $idx, $L, $batal ? null : 'Servis selesai sesuai keluhan.', $batal ? null : $rating, $teks);
            }
        }

        // Riwayat lama Budi (untuk pengingat servis)
        $this->buat($budi, $budi->daftarMotor[0], $this->hariBuka(30), '09:00', 'diambil', [0, 1], $L,
            'Oli sudah diganti, rantai disetel.', 5, 'Mantap, motor jadi enak lagi.');
        $this->buat($budi, $budi->daftarMotor[1], $this->hariBuka(75), '10:00', 'diambil', [3], $L,
            'Roller sudah aus, disarankan ganti bulan depan.', 4, null);

        // ---------- Hari ini ----------
        $this->buat($rina, $rina->daftarMotor[0], now(), '08:00', 'selesai', [0, 4], $L, 'Kampas rem belakang sudah diganti.');
        $this->buat($budi, $budi->daftarMotor[1], now(), '09:00', 'dikerjakan', [0, 6], $L, 'Sedang ganti oli, aki dicek.', null, null, 'Lampu depan kadang mati');
        $this->buat($andi, $andi->daftarMotor[0], now(), '10:00', 'menunggu', [3], $L, null, null, null, 'Ada bunyi kasar dari CVT');
        $this->buat($budi, $budi->daftarMotor[0], now(), '13:00', 'menunggu', [2], $L, null, null, null, 'Tarikan berat dan mesin agak bergetar');
        $this->buat($fajar, $fajar->daftarMotor[0], now(), '14:00', 'menunggu', [1, 5], $L, null, null, null, 'Ban depan tipis');

        // ---------- Hari buka berikutnya ----------
        $this->buat($siti, $siti->daftarMotor[0], Carbon::parse(JadwalBengkel::bukaBerikutnya(now())), '09:00', 'menunggu', [2, 7], $L, null, null, null, 'Mesin cepat panas');

        // ---------- Pelanggan lama tanpa akun, sudah waktunya servis lagi ----------
        foreach ([
            ['Yusuf Hanafi', '081360554411', ['BL 2468 JS', 'Honda', 'Supra X 125', 2018], [[78, 42100]]],
            ['Maya Sari', '085277889900', ['BL 6677 LM', 'Yamaha', 'Fino 125', 2020], [[66, 21300]]],
            ['Hendra Gunawan', '082233445566', ['BL 1357 PO', 'Honda', 'Beat Street', 2021], [[56, 30000], [28, 34200]]], // pemakaian tinggi
        ] as [$nama, $hp, $m, $servis]) {
            $u = User::create(['name' => $nama, 'no_hp' => $hp, 'email' => null, 'password' => Str::random(40)]);
            $motor = Motor::create(['user_id' => $u->id, 'plat_nomor' => $m[0], 'merek' => $m[1], 'tipe' => $m[2], 'tahun' => $m[3], 'kilometer_terakhir' => 0]);
            foreach ($servis as [$hariLalu, $km]) {
                $motor->update(['kilometer_terakhir' => $km]);
                $this->buat($u, $motor, $this->hariBuka($hariLalu), '10:00', 'diambil', [0, 1], $L, 'Servis rutin selesai.');
            }
        }

        // Suku cadang yang masih menunggu persetujuan Budi
        $lampu = $this->part['LMP-LED'];
        $kerja = Booking::where('user_id', $budi->id)->where('status', 'dikerjakan')->first();
        $kerja->sukuCadangs()->attach($lampu->id, ['jumlah' => 1, 'harga' => $lampu->harga, 'harga_modal' => $lampu->harga_modal, 'status' => 'menunggu']);

        $this->riwayatStok($admin);

        // ---------- Pengeluaran bulan ini ----------
        foreach ([['Sewa', 750000, 'Sewa tempat', 25], ['Listrik & Air', 185000, 'Token listrik', 12], ['Internet & Pulsa', 60000, 'Paket internet', 9],
            ['Belanja Stok', 487500, '12 botol oli mesin', 6], ['Lainnya', 35000, 'Kain lap dan sabun', 2]] as [$kategori, $jumlah, $ket, $hariLalu]) {
            $tanggal = now()->subDays($hariLalu)->max(now()->startOfMonth());
            Pengeluaran::create(['tanggal' => $tanggal->toDateString(), 'kategori' => $kategori, 'jumlah' => $jumlah, 'keterangan' => $ket, 'user_id' => $admin->id]);
        }
    }

    /** Sekian hari lalu, mundur jika jatuh pada hari tutup. */
    private function hariBuka(int $hariLalu): Carbon
    {
        $t = now()->subDays($hariLalu);
        while (JadwalBengkel::alasanTutup($t)) {
            $t->subDay();
        }

        return $t;
    }

    /** Riwayat stok contoh: stok awal, lalu pemakaian di setiap servis. Hasil akhirnya sama dengan stok sekarang. */
    private function riwayatStok(User $admin): void
    {
        $pemakaian = DB::table('booking_suku_cadang')->join('bookings', 'bookings.id', '=', 'booking_suku_cadang.booking_id')
            ->orderByRaw('bookings.waktu_selesai is null')->orderBy('bookings.waktu_selesai')
            ->get(['suku_cadang_id', 'booking_id', 'jumlah', 'waktu_selesai'])->groupBy('suku_cadang_id');

        foreach ($this->part as $p) {
            $pakai = $pemakaian[$p->id] ?? collect();
            $stok = $p->stok + $pakai->sum('jumlah');
            $this->catat($p->id, $admin->id, null, 'awal', $stok, $stok, now()->subDays(90)->setTime(8, 30));
            foreach ($pakai as $x) {
                $stok -= $x->jumlah;
                $this->catat($p->id, $admin->id, $x->booking_id, 'pakai', -$x->jumlah, $stok, $x->waktu_selesai ?? now());
            }
        }
    }

    private function catat(int $part, int $user, ?int $booking, string $jenis, int $jumlah, int $stokAkhir, $waktu): void
    {
        StokMutasi::forceCreate(['suku_cadang_id' => $part, 'user_id' => $user, 'booking_id' => $booking, 'jenis' => $jenis,
            'jumlah' => $jumlah, 'stok_akhir' => $stokAkhir, 'created_at' => $waktu, 'updated_at' => $waktu]);
    }

    private function buat(User $u, Motor $m, Carbon $tgl, string $jam, string $status, array $idx, $L,
        ?string $catatan = null, ?int $rating = null, ?string $ulasan = null, ?string $keluhan = null): void
    {
        $dipilih = collect($idx)->map(fn ($i) => $L[$i]);
        $mulai = Carbon::parse($tgl->toDateString().' '.$jam);
        $menit = $dipilih->sum('estimasi_menit');
        $urut = ['menunggu' => 0, 'dikerjakan' => 1, 'selesai' => 2, 'diambil' => 3, 'dibatalkan' => -1][$status];

        $b = Booking::create([
            'kode' => 'BS-'.$tgl->format('ymd').'-'.strtoupper(substr(md5(uniqid('', true)), 0, 4)),
            'user_id' => $u->id,
            'motor_id' => $m->id,
            'tanggal' => $tgl->toDateString(),
            'jam' => $jam,
            'keluhan' => $keluhan,
            'kilometer' => $m->kilometer_terakhir + mt_rand(0, 900),
            'status' => $status,
            'catatan_mekanik' => $catatan,
            'total_biaya' => $dipilih->sum('harga'),
            'waktu_dikerjakan' => $urut >= 1 ? $mulai->copy()->addMinutes(10) : null,
            'waktu_selesai' => $urut >= 2 ? $mulai->copy()->addMinutes(10 + $menit) : null,
            'waktu_diambil' => $urut >= 3 ? $mulai->copy()->addMinutes(40 + $menit) : null,
            'rating' => $status === 'diambil' ? $rating : null,
            'ulasan' => $status === 'diambil' && $rating ? $ulasan : null,
        ]);

        foreach ($dipilih as $l) {
            $b->layanans()->attach($l->id, ['harga' => $l->harga]);
        }

        // Mekanik, suku cadang, dan pembayaran
        if ($urut >= 1) {
            $b->mekanik_id = $this->mekanik[mt_rand(0, $this->mekanik->count() - 1)]->id;
            if ($urut >= 2) {
                foreach ($dipilih as $l) {
                    if (isset(self::PART_LAYANAN[$l->nama]) && mt_rand(1, 3) > 1) {
                        [$kode, $jml] = self::PART_LAYANAN[$l->nama];
                        $p = $this->part[$kode];
                        $b->sukuCadangs()->attach($p->id, ['jumlah' => $jml, 'harga' => $p->harga, 'harga_modal' => $p->harga_modal,
                            'status' => 'disetujui', 'diputuskan_oleh' => $u->id, 'diputuskan_at' => $b->waktu_dikerjakan]);
                    }
                }
            }
        }
        if ($status === 'diambil') {
            $b->status_bayar = 'lunas';
            $b->metode_bayar = ['tunai', 'transfer', 'qris', 'tunai'][mt_rand(0, 3)];
            $b->dibayar_at = $b->waktu_diambil;
        }
        $b->hitungUlangTotal();
        $b->komisi = $status === 'diambil' ? (int) round($b->total_jasa * 0.2) : 0;
        if ($status === 'diambil') {
            $b->nominal_bayar = $b->total_biaya;
            $b->save();
        }

        // Waktu booking dibuat: sekitar 14 jam sebelum jadwal (agar timeline realistis)
        $dibuat = $mulai->copy()->subHours(14)->addMinutes(mt_rand(0, 50));
        if ($dibuat->isFuture()) {
            $dibuat = now()->subMinutes(mt_rand(20, 90));
        }
        $diubah = collect([$dibuat, $b->waktu_dikerjakan, $b->waktu_selesai, $b->waktu_diambil])->filter()->max();
        $b->timestamps = false;
        $b->forceFill(['created_at' => $dibuat, 'updated_at' => $diubah])->save();
    }
}
