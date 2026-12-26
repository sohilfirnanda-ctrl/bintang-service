<?php

namespace Tests\Feature;

use App\Models\Mekanik;
use App\Models\User;
use Tests\BengkelTestCase;

/** Akun login mekanik */
class MekanikTest extends BengkelTestCase
{
    private function akun(Mekanik $mekanik, string $email): User
    {
        $akun = User::create(['name' => $mekanik->nama, 'email' => $email, 'no_hp' => '0813', 'role' => 'mekanik', 'password' => 'rahasia']);
        $mekanik->update(['user_id' => $akun->id]);

        return $akun;
    }

    private function tugas(int $id, string $status, array $h, array $tambahan = [])
    {
        return $this->putJson("/api/mekanik/booking/$id/status", ['status' => $status] + $tambahan, $h);
    }

    private function bookingHariIni(): int
    {
        $this->travelTo(now()->setTime(7, 0));

        return $this->buatBooking(['tanggal' => now()->toDateString()]);
    }

    public function test_admin_membuat_akun_dan_mekanik_bisa_masuk(): void
    {
        $h = $this->sebagai($this->admin);
        $data = ['nama' => 'Dedi', 'email' => 'dedi@tes.com', 'password' => 'rahasia', 'aktif' => true];
        $id = $this->postJson('/api/admin/mekanik', $data, $h)->assertCreated()->json('data.id');
        $this->postJson('/api/admin/mekanik', ['nama' => 'Lain', 'email' => 'budi@tes.com', 'password' => 'rahasia'], $h)->assertUnprocessable();

        $this->postJson('/api/login', ['email' => 'dedi@tes.com', 'password' => 'rahasia'])
            ->assertOk()->assertJsonPath('user.role', 'mekanik');

        // dinonaktifkan: tidak bisa masuk lagi
        $this->putJson("/api/admin/mekanik/$id", ['nama' => 'Dedi', 'aktif' => false], $h)->assertOk();
        $this->postJson('/api/login', ['email' => 'dedi@tes.com', 'password' => 'rahasia'])->assertForbidden();
    }

    public function test_mekanik_mengambil_tugas_dan_menyelesaikannya(): void
    {
        $id = $this->bookingHariIni();
        $h = $this->sebagai($this->akun($this->mekanik, 'rahmat@tes.com'));

        $this->getJson('/api/booking', $h)->assertJsonCount(1, 'data');
        $this->tugas($id, 'dikerjakan', $h)->assertOk()->assertJsonPath('data.mekanik.nama', 'Rahmat');
        $this->postJson("/api/mekanik/booking/$id/sukucadang", ['suku_cadang_id' => $this->busi->id, 'jumlah' => 1], $h)->assertOk();
        $this->setujui($id, $this->budi)->assertOk();
        $this->tugas($id, 'selesai', $h, ['catatan_mekanik' => 'Busi diganti'])->assertOk()->assertJsonPath('data.catatan_mekanik', 'Busi diganti');
    }

    public function test_tugas_mekanik_lain_tidak_bisa_diubah(): void
    {
        $id = $this->bookingHariIni();
        $h = $this->sebagai($this->akun($this->mekanik, 'rahmat@tes.com'));
        $lain = $this->sebagai($this->akun(Mekanik::create(['nama' => 'Agus', 'aktif' => true]), 'agus@tes.com'));

        $this->tugas($id, 'dikerjakan', $h)->assertOk();
        $this->tugas($id, 'selesai', $lain)->assertForbidden();
        $this->postJson("/api/mekanik/booking/$id/sukucadang", ['suku_cadang_id' => $this->busi->id, 'jumlah' => 1], $lain)->assertForbidden();
        $this->getJson("/api/booking/$id", $lain)->assertForbidden();
    }

    public function test_mekanik_tidak_bisa_membatalkan_memotong_harga_atau_membuka_admin(): void
    {
        $id = $this->bookingHariIni();
        $h = $this->sebagai($this->akun($this->mekanik, 'rahmat@tes.com'));

        $this->tugas($id, 'dibatalkan', $h)->assertForbidden();
        $this->postJson("/api/booking/$id/batal", [], $h)->assertForbidden();
        $this->tugas($id, 'dikerjakan', $h, ['potongan' => 5000])->assertJsonPath('data.potongan', 0);
        $this->getJson('/api/admin/laporan', $h)->assertForbidden();
        $this->putJson("/api/mekanik/booking/$id/status", ['status' => 'selesai'], $this->sebagai($this->budi))->assertForbidden();
    }

    public function test_booking_hari_lain_belum_tampil_di_antrean_mekanik(): void
    {
        $this->buatBooking(); // besok
        $this->getJson('/api/booking', $this->sebagai($this->akun($this->mekanik, 'rahmat@tes.com')))->assertJsonCount(0, 'data');
    }
}
