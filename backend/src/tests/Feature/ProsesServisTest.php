<?php

namespace Tests\Feature;

use Tests\BengkelTestCase;

/** Proses servis, stok, dan pembayaran oleh admin */
class ProsesServisTest extends BengkelTestCase
{
    private function mulai(): array
    {
        $id = $this->buatBooking();
        $h = $this->sebagai($this->admin);
        $this->ubahStatus($id, 'dikerjakan', $h, ['mekanik_id' => $this->mekanik->id])->assertOk();

        return [$id, $h];
    }

    public function test_alur_lengkap_dari_booking_sampai_motor_diambil(): void
    {
        [$id, $h] = $this->mulai();
        $this->postJson("/api/admin/booking/$id/sukucadang", ['suku_cadang_id' => $this->busi->id, 'jumlah' => 2], $h)
            ->assertOk()->assertJsonPath('data.total_biaya', 55000)->assertJsonPath('data.total_menunggu', 56000);
        $this->ubahStatus($id, 'selesai', $h)->assertUnprocessable(); // part belum disetujui
        $this->setujui($id, $this->budi)->assertOk()->assertJsonPath('data.total_biaya', 111000);
        $this->ubahStatus($id, 'dikerjakan', $h, ['potongan' => 11000])->assertJsonPath('data.total_biaya', 100000);
        $this->ubahStatus($id, 'selesai', $h)->assertOk();
        $this->ubahStatus($id, 'diambil', $h)->assertUnprocessable(); // belum lunas

        $this->postJson("/api/admin/booking/$id/bayar", ['metode' => 'tunai', 'nominal' => 90000], $h)->assertUnprocessable();
        $this->postJson("/api/admin/booking/$id/bayar", ['metode' => 'tunai', 'nominal' => 150000], $h)
            ->assertOk()->assertJsonPath('message', 'Pembayaran diterima. Kembalian Rp 50.000');
        $this->ubahStatus($id, 'diambil', $h)->assertOk();

        $this->assertSame(3, $this->busi->fresh()->stok);
        $this->assertSame(2500, $this->motorBudi->fresh()->kilometer_terakhir);
        $this->getJson('/api/admin/laporan?bulan='.now()->addDay()->format('Y-m'), $h)
            ->assertJsonPath('data.ringkasan.pendapatan_total', 100000)
            ->assertJsonPath('data.ringkasan.potongan', 11000)
            ->assertJsonPath('data.ringkasan.modal_part', 40000)
            ->assertJsonPath('data.ringkasan.laba_kotor', 60000);
    }

    public function test_servis_tidak_bisa_dimulai_tanpa_mekanik(): void
    {
        $id = $this->buatBooking();
        $this->ubahStatus($id, 'dikerjakan', $this->sebagai($this->admin))->assertUnprocessable();
    }

    public function test_status_tidak_bisa_melompat_atau_mundur_sembarangan(): void
    {
        $id = $this->buatBooking();
        $h = $this->sebagai($this->admin);
        $m = ['mekanik_id' => $this->mekanik->id];

        $this->ubahStatus($id, 'selesai', $h, $m)->assertUnprocessable();
        $this->ubahStatus($id, 'dibatalkan', $h)->assertOk();
        $this->ubahStatus($id, 'dikerjakan', $h, $m)->assertUnprocessable();
    }

    public function test_stok_tidak_cukup_ditolak(): void
    {
        [$id, $h] = $this->mulai();
        $this->postJson("/api/admin/booking/$id/sukucadang", ['suku_cadang_id' => $this->busi->id, 'jumlah' => 6], $h)->assertUnprocessable();
        $this->assertSame(5, $this->busi->fresh()->stok);
    }

    public function test_stok_kembali_saat_part_dihapus_atau_booking_dibatalkan(): void
    {
        [$id, $h] = $this->mulai();
        $part = ['suku_cadang_id' => $this->busi->id, 'jumlah' => 2];

        $pivot = $this->postJson("/api/admin/booking/$id/sukucadang", $part, $h)->json('data.suku_cadangs.0.pivot.id');
        $this->deleteJson("/api/admin/booking/$id/sukucadang/$pivot", [], $h)->assertOk();
        $this->assertSame(5, $this->busi->fresh()->stok);

        $this->postJson("/api/admin/booking/$id/sukucadang", $part, $h)->assertOk();
        $this->ubahStatus($id, 'dibatalkan', $h)->assertOk();
        $this->assertSame(5, $this->busi->fresh()->stok);
    }

    public function test_setelah_lunas_part_dan_potongan_terkunci(): void
    {
        [$id, $h] = $this->mulai();
        $this->ubahStatus($id, 'selesai', $h)->assertOk();
        $this->postJson("/api/admin/booking/$id/bayar", ['metode' => 'qris'], $h)->assertOk();

        $this->postJson("/api/admin/booking/$id/bayar", ['metode' => 'qris'], $h)->assertUnprocessable();
        $this->postJson("/api/admin/booking/$id/sukucadang", ['suku_cadang_id' => $this->busi->id, 'jumlah' => 1], $h)->assertUnprocessable();
        $this->ubahStatus($id, 'selesai', $h, ['potongan' => 5000])->assertUnprocessable();
        $this->ubahStatus($id, 'dibatalkan', $h)->assertUnprocessable();
    }

    public function test_potongan_tidak_boleh_melebihi_total(): void
    {
        [$id, $h] = $this->mulai();
        $this->ubahStatus($id, 'dikerjakan', $h, ['potongan' => 60000])->assertUnprocessable();
    }

    public function test_layanan_dan_part_yang_punya_riwayat_tidak_terhapus(): void
    {
        [$id, $h] = $this->mulai();
        $this->postJson("/api/admin/booking/$id/sukucadang", ['suku_cadang_id' => $this->busi->id, 'jumlah' => 1], $h)->assertOk();
        $this->setujui($id, $this->budi)->assertOk();

        $this->deleteJson('/api/admin/layanan/'.$this->oli->id, [], $h)->assertOk();
        $this->assertFalse((bool) $this->oli->fresh()->aktif);
        $this->deleteJson('/api/admin/sukucadang/'.$this->busi->id, [], $h)->assertUnprocessable();
        $this->getJson("/api/booking/$id", $h)->assertJsonPath('data.total_biaya', 83000);
    }

    public function test_ulasan_hanya_setelah_servis_selesai(): void
    {
        [$id, $h] = $this->mulai();
        $budi = $this->sebagai($this->budi);
        $this->postJson("/api/booking/$id/ulasan", ['rating' => 5], $budi)->assertUnprocessable();
        $this->ubahStatus($id, 'selesai', $h)->assertOk();
        $this->postJson("/api/booking/$id/ulasan", ['rating' => 5], $budi)->assertOk();
    }
}
