<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Mekanik;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BengkelTestCase;

/**
 * Black box: menguji masukan dan hasil tanpa melihat isi kode.
 * Teknik: partisi ekuivalensi, analisis nilai batas, tabel keputusan, dan transisi status.
 */
class BlackBoxTest extends BengkelTestCase
{
    /* ---------- Partisi ekuivalensi & nilai batas ---------- */

    #[DataProvider('kasusDaftar')]
    public function test_daftar_akun(array $ubah, int $harapan): void
    {
        $this->postJson('/api/register', $ubah + ['name' => 'Siti', 'email' => 'siti@tes.com', 'no_hp' => '081234567890', 'password' => 'rahasia'])->assertStatus($harapan);
    }

    public static function kasusDaftar(): array
    {
        return [
            'data benar' => [[], 201],
            'nama kosong' => [['name' => ''], 422],
            'nama 100 huruf' => [['name' => str_repeat('a', 100)], 201],
            'nama 101 huruf' => [['name' => str_repeat('a', 101)], 422],
            'email salah format' => [['email' => 'siti.tes.com'], 422],
            'email sudah dipakai' => [['email' => 'budi@tes.com'], 422],
            'email sama beda huruf besar' => [['email' => 'Budi@Tes.com'], 422],
            'nomor hp berisi huruf' => [['no_hp' => 'nomorsaya1'], 422],
            'nomor hp 8 angka' => [['no_hp' => '08123456'], 422],
            'nomor hp 9 angka' => [['no_hp' => '081234567'], 201],
            'nomor hp 15 angka' => [['no_hp' => '081234567890123'], 201],
            'nomor hp 16 angka' => [['no_hp' => '0812345678901234'], 422],
            'nomor hp format +62' => [['no_hp' => '+62 812-3456-7890'], 201],
            'password 5 huruf' => [['password' => 'abcde'], 422],
            'password 6 huruf' => [['password' => 'abcdef'], 201],
        ];
    }

    #[DataProvider('kasusMasuk')]
    public function test_masuk(string $email, string $password, int $harapan): void
    {
        $this->postJson('/api/login', ['email' => $email, 'password' => $password])->assertStatus($harapan);
    }

    public static function kasusMasuk(): array
    {
        return [
            'benar' => ['budi@tes.com', 'rahasia', 200],
            'email diketik dengan huruf besar' => ['Budi@Tes.com', 'rahasia', 200],
            'password salah' => ['budi@tes.com', 'Rahasia', 401],
            'email tidak terdaftar' => ['tidakada@tes.com', 'rahasia', 401],
            'email kosong' => ['', 'rahasia', 422],
            'password kosong' => ['budi@tes.com', '', 422],
            'sql injection' => ["' OR '1'='1", "' OR '1'='1", 422],
        ];
    }

    public function test_akun_lama_dengan_email_huruf_besar_tetap_bisa_masuk(): void
    {
        $this->rina->getConnection()->table('users')->where('id', $this->rina->id)->update(['email' => 'Rina@Tes.com']);
        $this->postJson('/api/login', ['email' => 'rina@tes.com', 'password' => 'rahasia'])->assertOk();
        $this->postJson('/api/login', ['email' => 'Rina@Tes.com', 'password' => 'rahasia'])->assertOk();
    }

    #[DataProvider('kasusMotor')]
    public function test_tambah_motor(array $ubah, int $harapan): void
    {
        $this->postJson('/api/motor', $ubah + ['plat_nomor' => 'BL 9 ZZ', 'merek' => 'Honda', 'tipe' => 'Beat', 'tahun' => 2020, 'kilometer_terakhir' => 10], $this->sebagai($this->budi))->assertStatus($harapan);
    }

    public static function kasusMotor(): array
    {
        $tahunDepan = (int) date('Y') + 1;

        return [
            'data benar' => [[], 201],
            'plat kosong' => [['plat_nomor' => ' '], 422],
            'plat 16 huruf' => [['plat_nomor' => str_repeat('B', 16)], 422],
            'plat berisi simbol' => [['plat_nomor' => '<b>BL</b>'], 422],
            'plat yang sama, spasi dan huruf berbeda' => [['plat_nomor' => 'bl1234ab'], 422],
            'tahun 1979' => [['tahun' => 1979], 422],
            'tahun 1980' => [['tahun' => 1980], 201],
            'tahun depan' => [['tahun' => $tahunDepan], 201],
            'dua tahun lagi' => [['tahun' => $tahunDepan + 1], 422],
            'kilometer minus' => [['kilometer_terakhir' => -1], 422],
            'kilometer 0' => [['kilometer_terakhir' => 0], 201],
            'kilometer 9.999.999' => [['kilometer_terakhir' => 9999999], 201],
            'kilometer 10.000.000' => [['kilometer_terakhir' => 10000000], 422],
        ];
    }

    #[DataProvider('kasusBooking')]
    public function test_buat_booking(array $ubah, int $harapan): void
    {
        Carbon::setTestNow(now()->setTime(7, 0));
        if (isset($ubah['hari'])) {
            $ubah['tanggal'] = now()->addDays($ubah['hari'])->format($ubah['format'] ?? 'Y-m-d');
        }
        if (($ubah['layanan_ids'] ?? null) === 'ganda') {
            $ubah['layanan_ids'] = [$this->oli->id, $this->oli->id];
        }
        $this->postJson('/api/booking', $this->dataBooking($ubah), $this->sebagai($this->budi))->assertStatus($harapan);
    }

    public static function kasusBooking(): array
    {
        return [
            'kemarin' => [['hari' => -1], 422],
            'hari ini' => [['hari' => 0], 201],
            '30 hari lagi' => [['hari' => 30], 201],
            '31 hari lagi' => [['hari' => 31], 422],
            'tanggal ditulis dengan kata' => [['tanggal' => 'tomorrow'], 422],
            'tanggal format hari-bulan-tahun' => [['hari' => 2, 'format' => 'd-m-Y'], 422],
            'tanggal disertai jam' => [['hari' => 2, 'format' => 'Y-m-d 10:00'], 422],
            'jam 07:00' => [['jam' => '07:00'], 422],
            'jam 08:00' => [['jam' => '08:00'], 201],
            'jam istirahat 12:00' => [['jam' => '12:00'], 422],
            'jam 16:00' => [['jam' => '16:00'], 201],
            'jam 17:00' => [['jam' => '17:00'], 422],
            'keluhan 500 huruf' => [['keluhan' => str_repeat('a', 500)], 201],
            'keluhan 501 huruf' => [['keluhan' => str_repeat('a', 501)], 422],
            'tanpa layanan' => [['layanan_ids' => []], 422],
            'layanan ganda' => [['layanan_ids' => 'ganda'], 422],
            'layanan tidak ada' => [['layanan_ids' => [9999]], 422],
            'kilometer minus' => [['kilometer' => -1], 422],
            'kilometer terlalu besar' => [['kilometer' => 10000000], 422],
        ];
    }

    #[DataProvider('kasusJumlahPart')]
    public function test_jumlah_suku_cadang(mixed $jumlah, int $harapan, int $sisa): void
    {
        $id = $this->mulai($h = $this->sebagai($this->admin));
        $this->postJson("/api/admin/booking/$id/sukucadang", ['suku_cadang_id' => $this->busi->id, 'jumlah' => $jumlah], $h)->assertStatus($harapan);
        $this->assertSame($sisa, $this->busi->fresh()->stok);
    }

    public static function kasusJumlahPart(): array
    {
        return ['0' => [0, 422, 5], '1' => [1, 200, 4], 'sama dengan stok' => [5, 200, 0], 'stok + 1' => [6, 422, 5], '101' => [101, 422, 5], 'minus' => [-1, 422, 5], 'pecahan' => [1.5, 422, 5]];
    }

    #[DataProvider('kasusRating')]
    public function test_rating(mixed $rating, int $harapan): void
    {
        $id = $this->buatBooking();
        Booking::find($id)->update(['status' => 'selesai']);
        $this->postJson("/api/booking/$id/ulasan", ['rating' => $rating], $this->sebagai($this->budi))->assertStatus($harapan);
    }

    public static function kasusRating(): array
    {
        return ['kosong' => [null, 422], '0' => [0, 422], '1' => [1, 200], '5' => [5, 200], '6' => [6, 422]];
    }

    #[DataProvider('kasusAdmin')]
    public function test_formulir_admin(string $alamat, array $data, int $harapan): void
    {
        $this->postJson("/api/admin/$alamat", $data, $this->sebagai($this->admin))->assertStatus($harapan);
    }

    public static function kasusAdmin(): array
    {
        $part = ['kode' => 'KMP', 'nama' => 'Kampas', 'satuan' => 'set', 'harga' => 1000, 'stok' => 1, 'stok_minimum' => 1];
        $jasa = ['nama' => 'Servis', 'harga' => 1000, 'estimasi_menit' => 5];
        $keluar = ['tanggal' => date('Y-m-d', time() - 86400), 'kategori' => 'Gaji', 'jumlah' => 1];

        return [
            'part benar' => ['sukucadang', $part, 201],
            'part kode sama, huruf kecil' => ['sukucadang', ['kode' => 'busi'] + $part, 422],
            'part harga minus' => ['sukucadang', ['harga' => -1] + $part, 422],
            'part harga terlalu besar' => ['sukucadang', ['harga' => 1000000001] + $part, 422],
            'part stok terlalu besar' => ['sukucadang', ['stok' => 1000001] + $part, 422],
            'layanan estimasi 4 menit' => ['layanan', ['estimasi_menit' => 4] + $jasa, 422],
            'layanan estimasi 5 menit' => ['layanan', $jasa, 201],
            'layanan estimasi 2.881 menit' => ['layanan', ['estimasi_menit' => 2881] + $jasa, 422],
            'mekanik komisi 0' => ['mekanik', ['nama' => 'A', 'komisi_persen' => 0], 201],
            'mekanik komisi 100' => ['mekanik', ['nama' => 'A', 'komisi_persen' => 100], 201],
            'mekanik komisi 101' => ['mekanik', ['nama' => 'A', 'komisi_persen' => 101], 422],
            'mekanik email tanpa password' => ['mekanik', ['nama' => 'A', 'email' => 'a@tes.com'], 422],
            'mekanik email beda huruf besar' => ['mekanik', ['nama' => 'A', 'email' => 'BUDI@tes.com', 'password' => 'rahasia'], 422],
            'pengeluaran Rp 0' => ['pengeluaran', ['jumlah' => 0] + $keluar, 422],
            'pengeluaran Rp 1' => ['pengeluaran', $keluar, 201],
            'pengeluaran besok' => ['pengeluaran', ['tanggal' => date('Y-m-d', time() + 172800)] + $keluar, 422],
            'pengeluaran kategori asing' => ['pengeluaran', ['kategori' => 'Liburan'] + $keluar, 422],
            'servis langsung nomor hp huruf' => ['servis-langsung', ['nama' => 'X', 'no_hp' => 'tidak punya', 'plat_nomor' => 'BL 1 X', 'merek' => 'Honda', 'tipe' => 'Beat', 'layanan_ids' => [1]], 422],
        ];
    }

    #[DataProvider('kasusFilter')]
    public function test_alamat_dengan_nilai_aneh_tidak_membuat_server_error(string $alamat): void
    {
        $kode = $this->getJson($alamat, $this->sebagai($this->admin))->status();
        $this->assertLessThan(500, $kode, "$alamat menjawab $kode");
    }

    public static function kasusFilter(): array
    {
        return array_map(fn ($a) => [$a], array_combine($x = ['/api/booking?status[]=menunggu', '/api/booking?tanggal[]=1', '/api/booking?tanggal=abc', '/api/booking?bayar[]=lunas', '/api/booking/abc', '/api/booking/999999',
            '/api/slot', '/api/slot?tanggal=abc', '/api/slot?tanggal[]=1', '/api/admin/laporan?bulan=2026-13', '/api/admin/laporan?bulan[]=1', '/api/admin/pengeluaran?bulan=x',
            "/api/admin/pelanggan?q=' OR 1=1 --", '/api/admin/pelanggan?q[]=a', '/api/gambar/lain', '/api/foto/1'], $x));
    }

    /* ---------- Tabel keputusan ---------- */

    #[DataProvider('kasusBayar')]
    public function test_tabel_keputusan_pembayaran(string $status, bool $lunas, bool $partMenunggu, string $metode, ?int $nominal, int $harapan): void
    {
        $id = $this->mulai($h = $this->sebagai($this->admin));
        if ($partMenunggu) {
            $this->postJson("/api/admin/booking/$id/sukucadang", ['suku_cadang_id' => $this->busi->id, 'jumlah' => 1], $h)->assertOk();
        }
        Booking::find($id)->update(['status' => $status, 'status_bayar' => $lunas ? 'lunas' : 'belum']);
        $this->postJson("/api/admin/booking/$id/bayar", ['metode' => $metode, 'nominal' => $nominal], $h)->assertStatus($harapan);
    }

    public static function kasusBayar(): array
    {
        return [ // status, sudah lunas, ada part menunggu, metode, nominal, harapan (total 55.000)
            'belum selesai' => ['dikerjakan', false, false, 'tunai', 55000, 422],
            'sudah lunas' => ['selesai', true, false, 'tunai', 55000, 422],
            'part belum diputuskan' => ['selesai', false, true, 'tunai', 100000, 422],
            'metode asing' => ['selesai', false, false, 'cek', 55000, 422],
            'tunai kurang Rp 1' => ['selesai', false, false, 'tunai', 54999, 422],
            'tunai pas' => ['selesai', false, false, 'tunai', 55000, 200],
            'tunai lebih' => ['selesai', false, false, 'tunai', 55001, 200],
            'tunai tanpa nominal' => ['selesai', false, false, 'tunai', null, 422],
            'transfer' => ['selesai', false, false, 'transfer', null, 200],
            'qris' => ['selesai', false, false, 'qris', null, 200],
        ];
    }

    #[DataProvider('kasusPotongan')]
    public function test_potongan_harga(int $potongan, int $harapan): void
    {
        $id = $this->mulai($h = $this->sebagai($this->admin));
        $this->ubahStatus($id, 'dikerjakan', $h, ['potongan' => $potongan])->assertStatus($harapan);
    }

    public static function kasusPotongan(): array
    {
        return ['minus' => [-1, 422], '0' => [0, 200], 'sama dengan total' => [55000, 200], 'total + 1' => [55001, 422]];
    }

    /** Setiap alamat admin dan mekanik dicoba oleh setiap peran. */
    public function test_tabel_hak_akses_semua_alamat(): void
    {
        $akun = User::create(['name' => 'Rahmat', 'email' => 'rahmat@tes.com', 'role' => 'mekanik', 'password' => 'rahasia']);
        $this->mekanik->update(['user_id' => $akun->id]);
        $peran = ['pelanggan' => $this->sebagai($this->budi), 'mekanik' => $this->sebagai($akun), 'admin' => $this->sebagai($this->admin)];
        $diuji = 0;

        foreach (Route::getRoutes() as $r) {
            if (! preg_match('#^api/(admin|mekanik)/#', $r->uri(), $m)) {
                continue;
            }
            $alamat = '/'.preg_replace('/\{[^}]+\}/', '1', str_replace('{jenis}', 'logo', $r->uri()));
            $cara = $r->methods()[0];
            $this->json($cara, $alamat)->assertStatus(401);
            foreach ($peran as $nama => $h) {
                if ($nama !== $m[1]) {
                    $this->assertSame(403, $this->json($cara, $alamat, [], $h)->status(), "$nama membuka $cara $alamat");
                    $diuji++;
                }
            }
        }
        $this->assertGreaterThan(60, $diuji);
    }

    /* ---------- Transisi status ---------- */

    #[DataProvider('kasusTransisi')]
    public function test_transisi_status(string $dari, string $ke, bool $boleh): void
    {
        $id = $this->buatBooking();
        Booking::find($id)->update(['status' => $dari, 'mekanik_id' => $this->mekanik->id, 'status_bayar' => $dari === 'diambil' || $ke === 'diambil' ? 'lunas' : 'belum']);
        $this->ubahStatus($id, $ke, $this->sebagai($this->admin))->assertStatus($boleh ? 200 : 422);
        $this->assertSame($boleh ? $ke : $dari, Booking::find($id)->status);
    }

    public static function kasusTransisi(): array
    {
        $boleh = ['menunggu-dikerjakan', 'menunggu-dibatalkan', 'dikerjakan-selesai', 'dikerjakan-dibatalkan', 'selesai-dikerjakan', 'selesai-diambil'];
        $semua = ['menunggu', 'dikerjakan', 'selesai', 'diambil', 'dibatalkan'];
        $kasus = [];
        foreach ($semua as $a) {
            foreach ($semua as $b) {
                $kasus["$a ke $b"] = [$a, $b, $a === $b || in_array("$a-$b", $boleh)]; // status sama = menyimpan catatan saja
            }
        }

        return $kasus;
    }

    /* ---------- Skenario ---------- */

    public function test_tagihan_tidak_bisa_berubah_setelah_lunas(): void
    {
        $id = $this->mulai($h = $this->sebagai($this->admin));
        $this->ubahStatus($id, 'selesai', $h)->assertOk();
        $this->postJson("/api/admin/booking/$id/sukucadang", ['suku_cadang_id' => $this->busi->id, 'jumlah' => 1], $h)->assertOk();
        $this->postJson("/api/admin/booking/$id/bayar", ['metode' => 'qris'], $h)->assertUnprocessable();

        Booking::find($id)->update(['status_bayar' => 'lunas']);
        $this->setujui($id, $this->budi)->assertUnprocessable();
        $this->assertSame(55000, Booking::find($id)->total_biaya);
    }

    public function test_mekanik_tidak_bisa_diganti_setelah_lunas(): void
    {
        $lain = Mekanik::create(['nama' => 'Dedi', 'aktif' => true]);
        $id = $this->mulai($h = $this->sebagai($this->admin));
        $this->ubahStatus($id, 'selesai', $h)->assertOk();
        $this->postJson("/api/admin/booking/$id/bayar", ['metode' => 'qris'], $h)->assertOk();
        $this->ubahStatus($id, 'diambil', $h, ['mekanik_id' => $lain->id])->assertUnprocessable();
        $this->ubahStatus($id, 'diambil', $h)->assertOk();
    }

    public function test_mekanik_nonaktif_tidak_bisa_diberi_tugas(): void
    {
        $libur = Mekanik::create(['nama' => 'Dedi', 'aktif' => false]);
        $id = $this->buatBooking();
        $this->ubahStatus($id, 'dikerjakan', $this->sebagai($this->admin), ['mekanik_id' => $libur->id])->assertUnprocessable();
    }

    public function test_waktu_selesai_diperbarui_jika_dikerjakan_ulang(): void
    {
        Carbon::setTestNow(now()->setTime(9, 0));
        $id = $this->mulai($h = $this->sebagai($this->admin));
        $this->ubahStatus($id, 'selesai', $h)->assertOk();
        $this->ubahStatus($id, 'dikerjakan', $h)->assertOk()->assertJsonPath('data.waktu_selesai', null);
        Carbon::setTestNow(now()->setTime(11, 0));
        $this->ubahStatus($id, 'selesai', $h)->assertOk()->assertJsonPath('data.waktu_selesai', now()->format('Y-m-d').' 11:00');
    }

    public function test_ukuran_gambar_di_batas_maksimal(): void
    {
        Storage::fake('local');
        $h = $this->sebagai($this->admin);
        file_put_contents($palsu = tempnam(sys_get_temp_dir(), 'uji'), '<?php echo 1;'); // skrip yang menyamar jadi gambar
        $this->post('/api/admin/gambar/logo', ['gambar' => UploadedFile::fake()->image('a.png')->size(2048)], $h + ['Accept' => 'application/json'])->assertOk();
        $this->post('/api/admin/gambar/logo', ['gambar' => UploadedFile::fake()->image('a.png')->size(2049)], $h + ['Accept' => 'application/json'])->assertUnprocessable();
        $this->post('/api/admin/gambar/logo', ['gambar' => new UploadedFile($palsu, 'a.png', 'image/png', null, true)], $h + ['Accept' => 'application/json'])->assertUnprocessable();
    }

    private function mulai(array $h): int
    {
        $id = $this->buatBooking();
        $this->ubahStatus($id, 'dikerjakan', $h, ['mekanik_id' => $this->mekanik->id])->assertOk();

        return $id;
    }
}
