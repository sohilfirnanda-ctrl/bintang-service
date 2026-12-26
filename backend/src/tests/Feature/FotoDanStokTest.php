<?php

namespace Tests\Feature;

use App\Models\SukuCadang;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\BengkelTestCase;

/** Foto servis dan riwayat stok */
class FotoDanStokTest extends BengkelTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function kirimFoto(int $id, string $jenis, array $h, ?UploadedFile $file = null)
    {
        return $this->post("/api/booking/$id/foto", ['jenis' => $jenis, 'foto' => $file ?? UploadedFile::fake()->image('motor.jpg', 600, 400)],
            $h + ['Accept' => 'application/json']);
    }

    public function test_pelanggan_mengirim_foto_keluhan_dan_bisa_menampilkannya(): void
    {
        $id = $this->buatBooking();
        $foto = $this->kirimFoto($id, 'keluhan', $this->sebagai($this->budi))->assertCreated()->json('data.fotos.0');

        $this->assertArrayNotHasKey('path', $foto);
        $this->get($foto['url'])->assertOk()->assertHeader('content-type', 'image/jpeg');
        $this->getJson('/api/foto/'.$foto['id'])->assertForbidden(); // tanpa tanda tangan
    }

    public function test_foto_dibatasi_jenis_file_jumlah_dan_pemiliknya(): void
    {
        $id = $this->buatBooking();
        $h = $this->sebagai($this->budi);

        $this->kirimFoto($id, 'keluhan', $h, UploadedFile::fake()->create('virus.php', 10, 'text/x-php'))->assertUnprocessable();
        $this->kirimFoto($id, 'keluhan', $this->sebagai($this->rina))->assertForbidden();
        $this->kirimFoto($id, 'hasil', $h)->assertForbidden();
        for ($i = 0; $i < 5; $i++) {
            $this->kirimFoto($id, 'keluhan', $h)->assertCreated();
        }
        $this->kirimFoto($id, 'keluhan', $h)->assertUnprocessable();
    }

    public function test_foto_hasil_servis_dan_penghapusannya(): void
    {
        $id = $this->buatBooking();
        $h = $this->sebagai($this->admin);
        $this->kirimFoto($id, 'hasil', $h)->assertUnprocessable(); // belum dikerjakan
        $this->ubahStatus($id, 'dikerjakan', $h, ['mekanik_id' => $this->mekanik->id])->assertOk();
        $foto = $this->kirimFoto($id, 'hasil', $h)->assertCreated()->json('data.fotos.0.id');

        $this->deleteJson("/api/foto/$foto", [], $this->sebagai($this->budi))->assertForbidden();
        $this->deleteJson("/api/foto/$foto", [], $h)->assertOk()->assertJsonCount(0, 'data.fotos');
        $this->assertSame([], Storage::disk('local')->allFiles('foto-servis'));
    }

    public function test_perubahan_di_detik_yang_sama_tetap_terdeteksi(): void
    {
        $this->travelTo(now()->startOfSecond()); // waktu dibekukan
        $id = $this->buatBooking();
        $admin = $this->sebagai($this->admin);
        $budi = $this->sebagai($this->budi);
        $versi = fn () => $this->getJson('/api/versi', $budi)->json('versi');

        $terlihat = [$versi()];
        $this->ubahStatus($id, 'dikerjakan', $admin, ['mekanik_id' => $this->mekanik->id])->assertOk();
        $terlihat[] = $versi();
        $this->ubahStatus($id, 'dikerjakan', $admin, ['catatan_mekanik' => 'Dicek'])->assertOk();
        $terlihat[] = $versi();
        $this->kirimFoto($id, 'hasil', $admin)->assertCreated();
        $terlihat[] = $versi();

        $this->assertCount(4, array_unique($terlihat));
        $this->assertSame($versi(), $versi()); // tanpa perubahan, penanda tetap
    }

    public function test_setiap_perubahan_stok_tercatat(): void
    {
        $h = $this->sebagai($this->admin);
        $id = $this->buatBooking();
        $this->postJson("/api/admin/sukucadang/{$this->busi->id}/stok", ['jumlah' => 10], $h)->assertOk();
        $this->ubahStatus($id, 'dikerjakan', $h, ['mekanik_id' => $this->mekanik->id])->assertOk();
        $this->postJson("/api/admin/booking/$id/sukucadang", ['suku_cadang_id' => $this->busi->id, 'jumlah' => 2], $h)->assertOk();
        $this->ubahStatus($id, 'dibatalkan', $h)->assertOk();
        $this->putJson("/api/admin/sukucadang/{$this->busi->id}", ['kode' => 'BUSI', 'nama' => 'Busi', 'satuan' => 'pcs', 'harga' => 28000, 'stok' => 12, 'stok_minimum' => 2], $h)->assertOk();

        $riwayat = $this->getJson("/api/admin/sukucadang/{$this->busi->id}/mutasi", $h)->json('data');
        $this->assertSame(['koreksi', 'kembali', 'pakai', 'masuk'], array_column($riwayat, 'jenis'));
        $this->assertSame([-3, 2, -2, 10], array_column($riwayat, 'jumlah'));
        $this->assertSame([12, 15, 13, 15], array_column($riwayat, 'stok_akhir'));
        $this->assertSame('Admin', $riwayat[0]['oleh']);
        $this->assertStringStartsWith('BS-', $riwayat[2]['kode_booking']);
    }

    public function test_beberapa_suku_cadang_ditambahkan_sekaligus(): void
    {
        $id = $this->buatBooking();
        $h = $this->sebagai($this->admin);
        $this->ubahStatus($id, 'dikerjakan', $h, ['mekanik_id' => $this->mekanik->id])->assertOk();
        $oli = SukuCadang::create(['kode' => 'OLI', 'nama' => 'Oli', 'satuan' => 'botol', 'harga' => 50000, 'stok' => 1]);
        $kirim = fn (int $busi, int $botol) => $this->postJson("/api/admin/booking/$id/sukucadang", ['items' => [
            ['suku_cadang_id' => $this->busi->id, 'jumlah' => $busi], ['suku_cadang_id' => $oli->id, 'jumlah' => $botol],
        ]], $h);

        // stok oli kurang: busi juga tidak boleh berkurang
        $kirim(2, 3)->assertUnprocessable();
        $this->assertSame(5, $this->busi->fresh()->stok);

        $kirim(2, 1)->assertOk()->assertJsonCount(2, 'data.suku_cadangs')->assertJsonPath('data.total_menunggu', 106000);
        $this->assertSame(3, $this->busi->fresh()->stok);
        $this->postJson("/api/admin/booking/$id/sukucadang", [], $h)->assertUnprocessable();
    }
}
