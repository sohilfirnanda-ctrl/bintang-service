<?php

namespace Tests\Feature;

use Tests\BengkelTestCase;

/** Persetujuan biaya suku cadang dan harga modal */
class PersetujuanTest extends BengkelTestCase
{
    private function dikerjakanDenganPart(int $jumlah = 2): array
    {
        $id = $this->buatBooking();
        $h = $this->sebagai($this->admin);
        $this->ubahStatus($id, 'dikerjakan', $h, ['mekanik_id' => $this->mekanik->id])->assertOk();
        $this->postJson("/api/admin/booking/$id/sukucadang", ['suku_cadang_id' => $this->busi->id, 'jumlah' => $jumlah], $h)->assertOk();

        return [$id, $h];
    }

    public function test_part_ditolak_tidak_menambah_biaya_dan_stok_kembali(): void
    {
        [$id, $h] = $this->dikerjakanDenganPart();
        $this->assertSame(3, $this->busi->fresh()->stok);

        $this->setujui($id, $this->budi, false)->assertOk()
            ->assertJsonPath('data.total_biaya', 55000)
            ->assertJsonCount(0, 'data.suku_cadangs')->assertJsonCount(1, 'data.part_ditolak');
        $this->assertSame(5, $this->busi->fresh()->stok);

        // stok tidak kembali dua kali saat dibatalkan
        $this->ubahStatus($id, 'dibatalkan', $h)->assertOk();
        $this->assertSame(5, $this->busi->fresh()->stok);
    }

    public function test_pelanggan_bisa_memutuskan_per_barang(): void
    {
        [$id, $h] = $this->dikerjakanDenganPart(1);
        $isi = $this->postJson("/api/admin/booking/$id/sukucadang", ['suku_cadang_id' => $this->busi->id, 'jumlah' => 2], $h)->json('data.suku_cadangs');

        $this->postJson("/api/booking/$id/persetujuan", ['setuju' => true, 'pivot_ids' => [$isi[0]['pivot']['id']]], $this->sebagai($this->budi))
            ->assertOk()->assertJsonPath('data.total_biaya', 83000)->assertJsonPath('data.total_menunggu', 56000);
    }

    public function test_hanya_pelanggan_yang_bisa_menolak(): void
    {
        [$id] = $this->dikerjakanDenganPart();
        $this->setujui($id, $this->rina)->assertForbidden();
        $this->setujui($id, $this->admin, false)->assertForbidden();
        $this->setujui($id, $this->admin)->assertOk()->assertJsonPath('data.suku_cadangs.0.pivot.diputuskan_oleh', $this->admin->id);
        $this->setujui($id, $this->budi)->assertUnprocessable(); // sudah diputuskan
    }

    public function test_harga_modal_hanya_terlihat_admin(): void
    {
        [$id, $h] = $this->dikerjakanDenganPart();
        $this->getJson('/api/admin/sukucadang', $h)->assertJsonPath('data.0.harga_modal', 20000);
        $this->assertStringNotContainsString('modal', $this->getJson("/api/booking/$id", $this->sebagai($this->budi))->getContent());
    }
}
