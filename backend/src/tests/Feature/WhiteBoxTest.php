<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Layanan;
use App\Models\Mekanik;
use App\Models\Motor;
use App\Models\Pengaturan;
use App\Models\SukuCadang;
use App\Models\User;
use App\Support\JadwalBengkel;
use App\Support\PengingatServis;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BengkelTestCase;

/**
 * White box: menguji jalur di dalam kode (basis path) dan cabang yang belum tersentuh uji lain.
 * Penjelasan jalur ada di docs/PENGUJIAN.md.
 */
class WhiteBoxTest extends BengkelTestCase
{
    /** BookingController::masalahJadwal(): V(G) = 5, jadi ada 5 jalur. */
    #[DataProvider('jalurJadwal')]
    public function test_jalur_dasar_masalah_jadwal(string $jalur, ?string $pesan): void
    {
        Carbon::setTestNow(now()->setTime(10, 30));
        $hari = now()->toDateString();
        $jam = '14:00';
        $motor2 = $this->budi->motors()->create(['plat_nomor' => 'BL 2 B', 'merek' => 'Yamaha', 'tipe' => 'Mio']);
        match ($jalur) {
            'tutup' => Pengaturan::create(['kunci' => 'tanggal_libur', 'nilai' => $hari]),
            'lewat' => $jam = '09:00',
            'ganda' => $this->buatBooking(['tanggal' => $hari, 'jam' => '15:00']),
            'penuh' => [$this->aturKapasitas(1), $this->buatBooking(['tanggal' => $hari, 'jam' => $jam, 'motor_id' => $motor2->id])],
            'lolos' => null,
        };
        $r = $this->postJson('/api/booking', $this->dataBooking(['tanggal' => $hari, 'jam' => $jam]), $this->sebagai($this->budi));
        $pesan ? $r->assertUnprocessable()->assertJsonPath('message', $pesan) : $r->assertCreated();
    }

    public static function jalurJadwal(): array
    {
        return [
            'jalur 1: hari tutup' => ['tutup', 'Bengkel libur pada tanggal ini. Pilih tanggal lain.'],
            'jalur 2: jam sudah lewat' => ['lewat', 'Jam 09:00 hari ini sudah lewat. Pilih jam lain.'],
            'jalur 3: motor sudah booking' => ['ganda', 'Motor ini sudah punya booking aktif di tanggal tersebut.'],
            'jalur 4: slot penuh' => ['penuh', 'Slot jam 14:00 sudah penuh. Pilih jam lain.'],
            'jalur 5: jadwal bisa dipakai' => ['lolos', null],
        ];
    }

    /** BookingController::bayar(): V(G) = 7. Enam jalur lain ada di tabel keputusan pembayaran (BlackBoxTest). */
    public function test_jalur_bayar_tunai_mencatat_kembalian_dan_komisi(): void
    {
        $this->mekanik->update(['komisi_persen' => 33]);
        $id = $this->mulai($h = $this->sebagai($this->admin));
        $this->ubahStatus($id, 'selesai', $h)->assertOk();
        $this->postJson("/api/admin/booking/$id/bayar", ['metode' => 'tunai', 'nominal' => 60000], $h)->assertOk()
            ->assertJsonPath('message', 'Pembayaran diterima. Kembalian Rp 5.000')->assertJsonPath('data.nominal_bayar', 60000);
        $this->assertSame(18150, Booking::find($id)->komisi);
    }

    /** JadwalBengkel::perkiraanSelesai(): setiap cabang dan batas perulangan. */
    #[DataProvider('jalurPerkiraan')]
    public function test_jalur_dasar_perkiraan_selesai(string $mulai, int $menit, string $harapan): void
    {
        Pengaturan::updateOrCreate(['kunci' => 'hari_buka'], ['nilai' => '1,2,3,4,5,6']);
        $this->assertSame($harapan, JadwalBengkel::perkiraanSelesai(Carbon::parse($mulai), $menit)->format('Y-m-d H:i'));
    }

    public static function jalurPerkiraan(): array
    {
        return [ // 4 Januari 2027 = Senin, 3 Januari = Minggu (tutup)
            'hari tutup dihitung langsung' => ['2027-01-03 10:00', 30, '2027-01-03 10:30'],
            'mulai pukul 17.00 dihitung langsung' => ['2027-01-04 17:00', 30, '2027-01-04 17:30'],
            'mulai pukul 16.59' => ['2027-01-04 16:59', 1, '2027-01-04 17:00'],
            'pas sampai istirahat' => ['2027-01-04 11:00', 60, '2027-01-04 12:00'],
            'lewat 1 menit dari istirahat' => ['2027-01-04 11:00', 61, '2027-01-04 13:01'],
            'sebelum buka' => ['2027-01-04 06:00', 30, '2027-01-04 08:30'],
            'lanjut besok' => ['2027-01-04 16:00', 90, '2027-01-05 08:30'],
            'Sabtu sore lanjut Senin' => ['2027-01-09 16:30', 60, '2027-01-11 08:30'],
        ];
    }

    public function test_perkiraan_selesai_berhenti_walau_tidak_ada_hari_kerja(): void
    {
        $libur = collect(range(1, 70))->map(fn ($i) => Carbon::parse('2027-01-04')->addDays($i)->toDateString())->implode(',');
        Pengaturan::create(['kunci' => 'tanggal_libur', 'nilai' => $libur]);
        $this->assertSame('2027-03-05', JadwalBengkel::perkiraanSelesai(Carbon::parse('2027-01-04 16:00'), 120)->toDateString());
    }

    #[DataProvider('kasusHari')]
    public function test_label_hari_buka(string $nilai, string $harapan): void
    {
        $this->assertSame($harapan, JadwalBengkel::labelHari($nilai));
    }

    public static function kasusHari(): array
    {
        return ['semua' => ['1,2,3,4,5,6,7', 'Setiap hari'], 'berurutan' => ['1,2,3', 'Senin–Rabu'], 'dua hari' => ['1,2', 'Senin, Selasa'], 'terputus' => ['1,3,5', 'Senin, Rabu, Jumat'], 'satu' => ['7', 'Minggu']];
    }

    public function test_hari_buka_berikutnya_null_jika_semua_libur(): void
    {
        Pengaturan::create(['kunci' => 'tanggal_libur', 'nilai' => collect(range(1, 32))->map(fn ($i) => now()->addDays($i)->toDateString())->implode(',')]);
        $this->assertNull(JadwalBengkel::bukaBerikutnya(now()));
    }

    /** PengingatServis::perkiraanKm(): batas 14 hari dan kilometer yang tidak naik. */
    #[DataProvider('jalurKm')]
    public function test_jalur_dasar_perkiraan_kilometer(int $jarakHari, ?int $kmAwal, ?int $kmAkhir, ?int $harapan): void
    {
        foreach ([[$jarakHari + 70, $kmAwal], [70, $kmAkhir]] as [$lalu, $km]) {
            Booking::create(['kode' => 'T'.$lalu, 'user_id' => $this->budi->id, 'motor_id' => $this->motorBudi->id, 'tanggal' => now()->subDays($lalu)->toDateString(), 'jam' => '09:00', 'status' => 'diambil', 'kilometer' => $km]);
        }
        $this->assertSame($harapan, PengingatServis::daftar()->first()['perkiraan_km']);
    }

    public static function jalurKm(): array
    {
        return ['jarak 13 hari' => [13, 1000, 1500, null], 'jarak 14 hari' => [14, 1000, 1140, 700], 'kilometer tidak naik' => [30, 1000, 1000, null], 'kilometer kosong' => [30, null, 1000, null]];
    }

    /** Potongan ikut turun jika biayanya mengecil, supaya jasa + part - potongan selalu sama dengan total. */
    public function test_potongan_menyesuaikan_saat_part_dihapus(): void
    {
        $id = $this->mulai($h = $this->sebagai($this->admin));
        $part = $this->postJson("/api/admin/booking/$id/sukucadang", ['suku_cadang_id' => $this->busi->id, 'jumlah' => 2], $h)->json('data.suku_cadangs.0.pivot.id');
        $this->setujui($id, $this->admin)->assertOk();
        $this->ubahStatus($id, 'dikerjakan', $h, ['potongan' => 100000])->assertOk()->assertJsonPath('data.total_biaya', 11000);
        $this->deleteJson("/api/admin/booking/$id/sukucadang/$part", [], $h)->assertOk()
            ->assertJsonPath('data.total_biaya', 0)->assertJsonPath('data.potongan', 55000);
        $this->deleteJson("/api/admin/booking/$id/sukucadang/$part", [], $h)->assertNotFound();
    }

    public function test_jalur_ubah_status_dan_ubah_jadwal(): void
    {
        $id = $this->mulai($h = $this->sebagai($this->admin));
        $this->putJson("/api/booking/$id/jadwal", ['tanggal' => now()->addDays(2)->toDateString(), 'jam' => '10:00'], $h)->assertUnprocessable();
        $this->ubahStatus($id, 'dikerjakan', $h, ['catatan_mekanik' => 'Ganti busi'])->assertJsonPath('data.catatan_mekanik', 'Ganti busi');
        $this->ubahStatus($id, 'selesai', $h)->assertOk();
        $this->postJson("/api/booking/$id/persetujuan", ['setuju' => true], $h)->assertUnprocessable(); // tidak ada yang menunggu
        $this->postJson("/api/admin/booking/$id/bayar", ['metode' => 'transfer'], $h)->assertOk();
        $this->ubahStatus($id, 'dikerjakan', $h)->assertUnprocessable(); // sudah lunas
        $this->ubahStatus($id, 'diambil', $h)->assertOk();
        $this->postJson("/api/booking/$id/persetujuan", ['setuju' => true], $h)->assertUnprocessable();
        $this->getJson('/api/booking?status=diambil&bayar=lunas&tanggal='.now()->addDay()->toDateString(), $h)->assertJsonCount(1, 'data');
        $this->getJson('/api/slot?tanggal='.now()->addDay()->toDateString(), $h)->assertOk()->assertJsonPath('data.1.terisi', 1);
    }

    /** Laporan per mekanik: nama kembar tidak tercampur, dan komisi dari servis bulan lalu tetap muncul. */
    public function test_laporan_mekanik_nama_sama_dan_komisi_bulan_lalu(): void
    {
        $kembar = Mekanik::create(['nama' => 'Rahmat', 'aktif' => true]);
        Carbon::setTestNow(Carbon::parse('2027-02-10 10:00'));
        $isi = fn ($m, $tgl, $komisi) => Booking::create(['kode' => uniqid(), 'user_id' => $this->budi->id, 'motor_id' => $this->motorBudi->id, 'mekanik_id' => $m->id, 'tanggal' => $tgl, 'jam' => '09:00',
            'status' => 'diambil', 'status_bayar' => 'lunas', 'metode_bayar' => 'tunai', 'total_biaya' => 100000, 'dibayar_at' => '2027-02-05 10:00', 'komisi' => $komisi]);
        $isi($this->mekanik, '2027-02-04', 10000);
        $isi($kembar, '2027-02-04', 5000);
        $isi(Mekanik::create(['nama' => 'Dedi', 'aktif' => true]), '2027-01-30', 7000);

        $d = $this->getJson('/api/admin/laporan?bulan=2027-02', $this->sebagai($this->admin))->assertOk()->json('data');
        $this->assertCount(3, $d['mekanik']);
        $this->assertSame(22000, $d['ringkasan']['komisi']);
        $this->assertSame(22000, array_sum(array_column($d['mekanik'], 'komisi')));
    }

    public function test_motor_diubah_dan_hanya_oleh_pemiliknya(): void
    {
        $isi = ['plat_nomor' => 'bl  1234  ab', 'merek' => 'Honda', 'tipe' => 'Vario 160'];
        $alamat = '/api/motor/'.$this->motorBudi->id;
        $this->putJson($alamat, $isi, $this->sebagai($this->budi))->assertOk()->assertJsonPath('data.plat_nomor', 'BL 1234 AB');
        $this->putJson($alamat, $isi, $this->sebagai($this->rina))->assertForbidden();
        $this->deleteJson($alamat, [], $this->sebagai($this->rina))->assertForbidden();
    }

    public function test_layanan_tambah_ubah_hapus(): void
    {
        $h = $this->sebagai($this->admin);
        $isi = ['nama' => 'Tune Up', 'harga' => 150000, 'estimasi_menit' => 90, 'aktif' => false];
        $id = $this->postJson('/api/admin/layanan', $isi, $h)->assertCreated()->json('data.id');
        $this->getJson('/api/layanan', $h)->assertJsonCount(2, 'data');
        $this->getJson('/api/layanan', $this->sebagai($this->budi))->assertJsonCount(1, 'data');
        $this->putJson("/api/admin/layanan/$id", ['aktif' => true] + $isi, $h)->assertOk();
        $this->deleteJson("/api/admin/layanan/$id", [], $h)->assertOk();
        $this->assertNull(Layanan::find($id));
    }

    public function test_suku_cadang_ubah_koreksi_dan_hapus(): void
    {
        $h = $this->sebagai($this->admin);
        $isi = ['kode' => 'kmp', 'nama' => 'Kampas', 'kategori' => '', 'satuan' => 'set', 'harga' => 1000, 'harga_modal' => null, 'stok' => 0, 'stok_minimum' => 1];
        $id = $this->postJson('/api/admin/sukucadang', $isi, $h)->assertCreated()->assertJsonPath('data.kode', 'KMP')->assertJsonPath('data.kategori', 'Lainnya')->json('data.id');
        $this->putJson("/api/admin/sukucadang/$id", ['stok' => 4] + $isi, $h)->assertOk()->assertJsonPath('data.stok', 4);
        $this->putJson("/api/admin/sukucadang/$id", ['stok' => 4, 'nama' => 'Kampas Rem'] + $isi, $h)->assertOk();
        $this->getJson("/api/admin/sukucadang/$id/mutasi", $h)->assertJsonCount(1, 'data')->assertJsonPath('data.0.jenis', 'koreksi');
        $this->deleteJson("/api/admin/sukucadang/$id", [], $h)->assertOk();
        $this->assertNull(SukuCadang::find($id));
    }

    public function test_akun_mekanik_diubah_dinonaktifkan_dan_dihapus(): void
    {
        $h = $this->sebagai($this->admin);
        $isi = ['nama' => 'Agus', 'email' => 'agus@tes.com', 'password' => 'rahasia', 'aktif' => true];
        $id = $this->postJson('/api/admin/mekanik', $isi, $h)->assertCreated()->json('data.id');
        $akun = User::where('email', 'agus@tes.com')->first();
        $lama = $this->sebagai($akun);
        $this->putJson("/api/admin/mekanik/$id", ['password' => 'rahasia2'] + $isi, $h)->assertOk();
        $this->getJson('/api/me', $lama)->assertUnauthorized(); // password diganti = keluar
        $this->putJson("/api/admin/mekanik/$id", ['aktif' => false, 'password' => null] + $isi, $h)->assertOk();
        $this->postJson('/api/login', ['email' => 'agus@tes.com', 'password' => 'rahasia2'])->assertForbidden();
        $this->getJson('/api/admin/mekanik', $h)->assertJsonCount(2, 'data');
        $this->deleteJson("/api/admin/mekanik/$id", [], $h)->assertOk();
        $this->assertNull($akun->fresh());

        $this->buatBooking();
        Booking::query()->update(['mekanik_id' => $this->mekanik->id]);
        $this->deleteJson('/api/admin/mekanik/'.$this->mekanik->id, [], $h)->assertOk();
        $this->assertFalse($this->mekanik->fresh()->aktif);
    }

    public function test_profil_dan_ganti_password(): void
    {
        $lain = $this->sebagai($this->budi);
        $ini = $this->sebagai($this->budi);
        $this->putJson('/api/profil', ['name' => 'Budi S', 'no_hp' => '081277778888'], $ini)->assertOk()->assertJsonPath('user.name', 'Budi S');
        $this->getJson('/api/me', $lain)->assertOk();
        $this->putJson('/api/profil', ['name' => 'Budi S', 'no_hp' => '081277778888', 'password' => 'baru123'], $ini)->assertOk();
        $this->getJson('/api/me', $lain)->assertUnauthorized();
        $this->getJson('/api/me', $ini)->assertOk();
    }

    public function test_ringkasan_dashboard(): void
    {
        Carbon::setTestNow(now()->setTime(7, 0));
        $h = $this->sebagai($this->admin);
        $id = $this->buatBooking(['tanggal' => now()->toDateString()]);
        $this->ubahStatus($id, 'dikerjakan', $h, ['mekanik_id' => $this->mekanik->id])->assertOk();
        $this->ubahStatus($id, 'selesai', $h)->assertOk();
        $this->getJson('/api/admin/dashboard', $h)->assertJsonPath('data.belum_dibayar', 1)->assertJsonPath('data.tagihan_belum_dibayar', 55000);
        $this->postJson("/api/admin/booking/$id/bayar", ['metode' => 'tunai', 'nominal' => 55000], $h)->assertOk();
        $this->postJson("/api/booking/$id/ulasan", ['rating' => 4, 'ulasan' => 'Rapi'], $this->sebagai($this->budi))->assertOk();
        $this->getJson('/api/admin/dashboard', $h)->assertOk()
            ->assertJsonPath('data.booking_hari_ini', 1)->assertJsonPath('data.selesai', 1)->assertJsonPath('data.belum_dibayar', 0)
            ->assertJsonPath('data.pendapatan_hari_ini', 55000)->assertJsonPath('data.grafik.6.pendapatan', 55000)
            ->assertJsonPath('data.layanan_terlaris.0.nama', 'Ganti Oli')->assertJsonPath('data.ulasan_terbaru.0.ulasan', 'Rapi');
        $this->getJson('/api/versi', $h)->assertOk();
    }

    public function test_servis_langsung_untuk_pelanggan_lama_dan_foto_yang_hilang(): void
    {
        $h = $this->sebagai($this->admin);
        $this->postJson('/api/admin/servis-langsung', ['motor_id' => $this->motorBudi->id, 'layanan_ids' => [$this->oli->id]], $h)->assertCreated();
        $this->postJson('/api/admin/servis-langsung', ['motor_id' => $this->motorBudi->id, 'layanan_ids' => [$this->oli->id]], $h)->assertUnprocessable();
        $this->postJson('/api/admin/servis-langsung', ['user_id' => $this->rina->id, 'plat_nomor' => 'BL 7 R', 'merek' => 'Honda', 'tipe' => 'Beat', 'layanan_ids' => [$this->oli->id]], $h)->assertCreated();
        $this->assertSame($this->rina->id, Motor::where('plat_nomor', 'BL 7 R')->value('user_id'));
        $this->getJson('/api/admin/pelanggan/'.$this->admin->id, $h)->assertNotFound();
        $this->getJson('/api/ping')->assertOk();
    }

    public function test_pelanggan_membatalkan_dan_slot_terbuka_lagi(): void
    {
        $this->aturKapasitas(1);
        $id = $this->buatBooking();
        $this->postJson("/api/booking/$id/batal", [], $this->sebagai($this->rina))->assertForbidden();
        $this->postJson("/api/booking/$id/batal", [], $this->sebagai($this->budi))->assertOk()->assertJsonPath('data.status', 'dibatalkan');
        $this->buatBooking(); // slot dan motor yang sama bisa dipakai lagi
    }

    public function test_setelah_ditutup_foto_dan_part_tidak_bisa_dihapus(): void
    {
        Storage::fake('local');
        $id = $this->mulai($h = $this->sebagai($this->admin));
        $part = $this->postJson("/api/admin/booking/$id/sukucadang", ['suku_cadang_id' => $this->busi->id, 'jumlah' => 1], $h)->json('data.suku_cadangs.0.pivot.id');
        $foto = $this->post("/api/booking/$id/foto", ['jenis' => 'hasil', 'foto' => UploadedFile::fake()->image('a.jpg')], $h)->assertCreated()->json('data.fotos.0.id');
        $this->setujui($id, $this->budi)->assertOk();
        $this->ubahStatus($id, 'selesai', $h)->assertOk();
        $this->postJson("/api/admin/booking/$id/bayar", ['metode' => 'qris'], $h)->assertOk();
        $this->deleteJson("/api/admin/booking/$id/sukucadang/$part", [], $h)->assertUnprocessable();
        $this->ubahStatus($id, 'diambil', $h)->assertOk();
        $this->deleteJson("/api/foto/$foto", [], $h)->assertUnprocessable();
    }

    public function test_komisi_dihitung_dari_jasa_setelah_dibayar(): void
    {
        $akun = User::create(['name' => 'Rahmat', 'email' => 'rahmat@tes.com', 'role' => 'mekanik', 'password' => 'rahasia']);
        $this->mekanik->update(['user_id' => $akun->id, 'komisi_persen' => 15]);
        $m = $this->sebagai($akun);
        $id = $this->mulai($h = $this->sebagai($this->admin));
        $this->ubahStatus($id, 'selesai', $h)->assertOk();
        $this->getJson('/api/mekanik/komisi', $m)->assertJsonPath('data.total', 0);
        $this->postJson("/api/admin/booking/$id/bayar", ['metode' => 'qris'], $h)->assertOk();
        $this->getJson('/api/mekanik/komisi', $m)->assertJsonPath('data.total', 8250)->assertJsonPath('data.servis', 1);
    }

    public function test_ubah_pelanggan_tanpa_dan_dengan_password(): void
    {
        $h = $this->sebagai($this->admin);
        $isi = ['name' => 'Rina M', 'no_hp' => '085261234567', 'email' => 'RINA@tes.com'];
        $lama = $this->sebagai($this->rina);
        $this->putJson('/api/admin/pelanggan/'.$this->rina->id, $isi, $h)->assertOk();
        $this->getJson('/api/me', $lama)->assertOk();
        $this->assertSame('rina@tes.com', $this->rina->fresh()->email);
        $this->putJson('/api/admin/pelanggan/'.$this->rina->id, ['password' => 'baru123'] + $isi, $h)->assertOk();
        $this->getJson('/api/me', $lama)->assertUnauthorized();
        $this->putJson('/api/admin/pelanggan/'.$this->rina->id, ['email' => 'Budi@tes.com'] + $isi, $h)->assertUnprocessable();
    }

    private function mulai(array $h): int
    {
        $id = $this->buatBooking();
        $this->ubahStatus($id, 'dikerjakan', $h, ['mekanik_id' => $this->mekanik->id])->assertOk();

        return $id;
    }
}
