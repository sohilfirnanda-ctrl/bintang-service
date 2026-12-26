<?php

namespace Tests\Feature;

use App\Models\Booking;
use Illuminate\Support\Carbon;
use Tests\BengkelTestCase;

/** Booking pelanggan */
class BookingTest extends BengkelTestCase
{
    public function test_booking_berhasil_dengan_total_sesuai_layanan(): void
    {
        $this->postJson('/api/booking', $this->dataBooking(), $this->sebagai($this->budi))
            ->assertCreated()
            ->assertJsonPath('data.status', 'menunggu')
            ->assertJsonPath('data.total_biaya', 55000);
    }

    public function test_tanggal_lampau_ditolak(): void
    {
        $this->postJson('/api/booking', $this->dataBooking(['tanggal' => now()->subDay()->toDateString()]), $this->sebagai($this->budi))
            ->assertUnprocessable()->assertJsonValidationErrors('tanggal');
    }

    public function test_jam_yang_sudah_lewat_hari_ini_ditolak(): void
    {
        Carbon::setTestNow(now()->setTime(13, 30));
        $h = $this->sebagai($this->budi);
        $hariIni = now()->toDateString();

        $this->postJson('/api/booking', $this->dataBooking(['tanggal' => $hariIni, 'jam' => '09:00']), $h)->assertUnprocessable();
        $this->postJson('/api/booking', $this->dataBooking(['tanggal' => $hariIni, 'jam' => '15:00']), $h)->assertCreated();
    }

    public function test_slot_penuh_ditolak(): void
    {
        $this->aturKapasitas(1);
        $this->buatBooking();
        $motorRina = $this->rina->motors()->create(['plat_nomor' => 'BL 1 R', 'merek' => 'Honda', 'tipe' => 'Beat']);

        $this->postJson('/api/booking', $this->dataBooking(['motor_id' => $motorRina->id]), $this->sebagai($this->rina))
            ->assertUnprocessable()->assertJsonPath('message', 'Slot jam 09:00 sudah penuh. Pilih jam lain.');
    }

    public function test_motor_yang_sama_tidak_bisa_booking_dua_kali_di_hari_yang_sama(): void
    {
        $this->buatBooking();
        $this->postJson('/api/booking', $this->dataBooking(['jam' => '14:00']), $this->sebagai($this->budi))->assertUnprocessable();
    }

    public function test_tidak_bisa_booking_dengan_motor_orang_lain(): void
    {
        $this->postJson('/api/booking', $this->dataBooking(), $this->sebagai($this->rina))
            ->assertUnprocessable()->assertJsonValidationErrors('motor_id');
    }

    public function test_layanan_nonaktif_tidak_bisa_dipesan(): void
    {
        $this->oli->update(['aktif' => false]);
        $this->postJson('/api/booking', $this->dataBooking(), $this->sebagai($this->budi))->assertUnprocessable();
    }

    public function test_harga_booking_lama_tidak_ikut_berubah(): void
    {
        $id = $this->buatBooking();
        $this->oli->update(['harga' => 99000]);

        $this->getJson("/api/booking/$id", $this->sebagai($this->budi))->assertJsonPath('data.total_biaya', 55000);
    }

    public function test_hanya_booking_menunggu_yang_bisa_dibatalkan_pelanggan(): void
    {
        $id = $this->buatBooking();
        Booking::find($id)->update(['status' => 'dikerjakan']);
        $this->postJson("/api/booking/$id/batal", [], $this->sebagai($this->budi))->assertUnprocessable();
    }

    public function test_menghapus_motor_tidak_menghapus_riwayat_servis(): void
    {
        $id = $this->buatBooking();
        $h = $this->sebagai($this->budi);
        $this->deleteJson('/api/motor/'.$this->motorBudi->id, [], $h)->assertUnprocessable(); // masih ada booking aktif

        Booking::find($id)->update(['status' => 'diambil']);
        $this->deleteJson('/api/motor/'.$this->motorBudi->id, [], $h)->assertOk();
        $this->getJson('/api/motor', $h)->assertJsonCount(0, 'data');
        $this->getJson("/api/booking/$id", $h)->assertOk()->assertJsonPath('data.motor.plat_nomor', 'BL 1234 AB');
    }

    public function test_penanda_versi_berubah_saat_status_berubah(): void
    {
        $id = $this->buatBooking();
        $h = $this->sebagai($this->budi);
        $lama = $this->getJson('/api/versi', $h)->json('versi');
        $this->assertSame($lama, $this->getJson('/api/versi', $h)->json('versi'));

        $this->ubahStatus($id, 'dikerjakan', $this->sebagai($this->admin), ['mekanik_id' => $this->mekanik->id])->assertOk();
        $this->assertNotSame($lama, $this->getJson('/api/versi', $h)->json('versi'));
    }
}
