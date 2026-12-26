<?php

namespace Tests\Feature;

use App\Models\Pengeluaran;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\BengkelTestCase;

/** Pengeluaran, komisi, laba bersih, serta logo dan QRIS */
class KeuanganTest extends BengkelTestCase
{
    private function servisDibayar(string $servis, string $bayar): int
    {
        $this->travelTo(Carbon::parse($servis.' 07:00'));
        $id = $this->buatBooking(['tanggal' => $servis]);
        $h = $this->sebagai($this->admin);
        $this->ubahStatus($id, 'dikerjakan', $h, ['mekanik_id' => $this->mekanik->id])->assertOk();
        $this->postJson("/api/admin/booking/$id/sukucadang", ['suku_cadang_id' => $this->busi->id, 'jumlah' => 1], $h)->assertOk();
        $this->setujui($id, $this->admin)->assertOk();
        $this->ubahStatus($id, 'selesai', $h)->assertOk();
        $this->travelTo(Carbon::parse($bayar.' 09:00'));
        $this->postJson("/api/admin/booking/$id/bayar", ['metode' => 'qris'], $this->sebagai($this->admin))->assertOk();

        return $id;
    }

    private function laporan(string $bulan): array
    {
        return $this->getJson('/api/admin/laporan?bulan='.$bulan, $this->sebagai($this->admin))->assertOk()->json('data');
    }

    public function test_uang_masuk_laporan_menurut_tanggal_bayar(): void
    {
        $this->servisDibayar('2027-01-30', '2027-02-01');

        $januari = $this->laporan('2027-01');
        $this->assertSame([1, 0], [$januari['ringkasan']['servis_selesai'], $januari['ringkasan']['pendapatan_total']]);

        $februari = $this->laporan('2027-02');
        $this->assertSame([0, 83000], [$februari['ringkasan']['servis_selesai'], $februari['ringkasan']['pendapatan_total']]);
        $this->assertSame(83000, $februari['per_hari'][0]['pendapatan']);
        $this->assertSame(['2027-01-30', '2027-02-01'], [$februari['transaksi'][0]['tanggal'], $februari['transaksi'][0]['tanggal_bayar']]);
    }

    public function test_pembayaran_malam_terakhir_bulan_tidak_terlewat(): void
    {
        $id = $this->servisDibayar('2027-01-30', '2027-01-31');
        \App\Models\Booking::find($id)->update(['dibayar_at' => '2027-01-31 23:59:30']);
        $this->assertSame(83000, $this->laporan('2027-01')['ringkasan']['pendapatan_total']);
    }

    public function test_laba_bersih_dikurangi_komisi_dan_operasional_bukan_belanja_stok(): void
    {
        $this->mekanik->update(['komisi_persen' => 20]);
        $this->servisDibayar('2027-02-02', '2027-02-02');
        $h = $this->sebagai($this->admin);
        foreach (['Sewa' => 10000, 'Listrik & Air' => 5000, Pengeluaran::BELANJA_STOK => 200000] as $kategori => $jumlah) {
            $this->postJson('/api/admin/pengeluaran', ['tanggal' => '2027-02-02', 'kategori' => $kategori, 'jumlah' => $jumlah], $h)->assertCreated();
        }
        $this->mekanik->update(['komisi_persen' => 50]); // tidak mengubah komisi yang sudah dibayar

        // jasa 55.000 + part 28.000 - modal 20.000 = 63.000; komisi 20% x 55.000 = 11.000
        $x = $this->laporan('2027-02')['ringkasan'];
        $this->assertSame([63000, 11000, 15000, 200000, 37000], [$x['laba_kotor'], $x['komisi'], $x['operasional'], $x['belanja_stok'], $x['laba_bersih']]);
    }

    public function test_pengeluaran_bisa_diubah_dihapus_dan_hanya_oleh_admin(): void
    {
        $h = $this->sebagai($this->admin);
        $isi = ['tanggal' => now()->toDateString(), 'kategori' => 'Gaji', 'jumlah' => 500000];
        $id = $this->postJson('/api/admin/pengeluaran', $isi, $h)->assertCreated()->json('data.id');
        $this->postJson('/api/admin/pengeluaran', ['tanggal' => now()->addDay()->toDateString()] + $isi, $h)->assertUnprocessable();
        $this->postJson('/api/admin/pengeluaran', ['jumlah' => 0] + $isi, $h)->assertUnprocessable();
        $this->postJson('/api/admin/pengeluaran', $isi, $this->sebagai($this->budi))->assertForbidden();

        $this->putJson("/api/admin/pengeluaran/$id", ['jumlah' => 600000] + $isi, $h)->assertOk();
        $this->getJson('/api/admin/pengeluaran', $h)->assertJsonPath('total', 600000);
        $this->deleteJson("/api/admin/pengeluaran/$id", [], $h)->assertOk();
        $this->getJson('/api/admin/pengeluaran', $h)->assertJsonCount(0, 'data');
    }

    public function test_barang_masuk_bisa_sekaligus_dicatat_sebagai_belanja(): void
    {
        $h = $this->sebagai($this->admin);
        $alamat = "/api/admin/sukucadang/{$this->busi->id}/stok";
        $this->postJson($alamat, ['jumlah' => 3], $h)->assertOk();
        $this->assertDatabaseCount('pengeluarans', 0);
        $this->postJson($alamat, ['jumlah' => 5, 'catat_belanja' => true], $h)->assertOk();
        $this->assertDatabaseHas('pengeluarans', ['kategori' => 'Belanja Stok', 'jumlah' => 100000]);
    }

    public function test_komisi_tidak_terlihat_pelanggan(): void
    {
        $this->mekanik->update(['komisi_persen' => 20]);
        $id = $this->servisDibayar('2027-02-02', '2027-02-02');
        $this->assertStringNotContainsString('komisi', $this->getJson("/api/booking/$id", $this->sebagai($this->budi))->getContent());
        $this->getJson('/api/admin/mekanik', $this->sebagai($this->admin))->assertJsonPath('data.0.komisi_persen', 20);
    }

    public function test_logo_dan_qris_bisa_diganti(): void
    {
        Storage::fake('local');
        $kirim = fn (string $jenis, $file, array $h) => $this->post("/api/admin/gambar/$jenis", ['gambar' => $file], $h + ['Accept' => 'application/json']);
        $h = $this->sebagai($this->admin);

        $this->getJson('/api/pengaturan')->assertJsonPath('data.logo_url', null);
        $url = $kirim('logo', UploadedFile::fake()->image('logo.png', 200, 200), $h)->assertOk()->json('data.logo_url');
        $this->get($url)->assertOk()->assertHeader('content-type', 'image/png');
        $baru = $kirim('logo', UploadedFile::fake()->image('baru.png', 200, 200), $h)->json('data.logo_url');
        $this->assertNotSame($url, $baru);
        $this->assertCount(1, Storage::disk('local')->files('bengkel')); // gambar lama dihapus

        $kirim('qris', UploadedFile::fake()->create('x.svg', 5, 'image/svg+xml'), $h)->assertUnprocessable();
        $kirim('logo', UploadedFile::fake()->image('a.png'), $this->sebagai($this->budi))->assertForbidden();
        $this->deleteJson('/api/admin/gambar/logo', [], $h)->assertOk()->assertJsonPath('data.logo_url', null);
        $this->getJson('/api/gambar/logo')->assertNotFound();
    }

    public function test_pemeriksaan_sebelum_online_menolak_password_bawaan(): void
    {
        $this->artisan('bengkel:periksa-online')->assertSuccessful();
        $this->admin->update(['password' => 'password']);
        $this->artisan('bengkel:periksa-online')->expectsOutputToContain('admin@tes.com')->assertFailed();
    }
}
