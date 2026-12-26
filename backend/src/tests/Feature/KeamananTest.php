<?php

namespace Tests\Feature;

use App\Models\ResetPassword;
use App\Models\TokenAkses;
use App\Models\User;
use Tests\BengkelTestCase;

/** Akun dan keamanan */
class KeamananTest extends BengkelTestCase
{
    public function test_daftar_akun_baru_selalu_menjadi_pelanggan(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Coba', 'email' => 'coba@tes.com', 'no_hp' => '081200001111', 'password' => 'rahasia', 'role' => 'admin',
        ])->assertCreated();

        $this->assertSame('pelanggan', User::where('email', 'coba@tes.com')->value('role'));
    }

    public function test_password_salah_ditolak(): void
    {
        $this->postJson('/api/login', ['email' => 'budi@tes.com', 'password' => 'salah'])->assertUnauthorized();
    }

    public function test_password_dan_token_tidak_disimpan_dalam_bentuk_asli(): void
    {
        $token = $this->postJson('/api/login', ['email' => 'budi@tes.com', 'password' => 'rahasia'])->json('token');

        $this->assertNotSame('rahasia', $this->budi->fresh()->password);
        $this->assertDatabaseMissing('token_akses', ['token' => $token]);
        $this->assertDatabaseHas('token_akses', ['token' => hash('sha256', $token)]);
    }

    public function test_login_dibatasi_enam_percobaan_per_menit(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/login', ['email' => 'budi@tes.com', 'password' => 'salah'])->assertUnauthorized();
        }
        $this->postJson('/api/login', ['email' => 'budi@tes.com', 'password' => 'rahasia'])->assertTooManyRequests();
    }

    public function test_tanpa_login_api_ditolak(): void
    {
        $this->getJson('/api/booking')->assertUnauthorized();
    }

    public function test_token_kedaluwarsa_ditolak(): void
    {
        $h = $this->sebagai($this->budi);
        TokenAkses::query()->update(['kedaluwarsa_at' => now()->subMinute()]);
        $this->getJson('/api/me', $h)->assertUnauthorized();
    }

    public function test_logout_hanya_mengeluarkan_satu_perangkat(): void
    {
        $laptop = $this->sebagai($this->budi);
        $hp = $this->sebagai($this->budi);

        $this->postJson('/api/logout', [], $laptop)->assertOk();
        $this->getJson('/api/me', $laptop)->assertUnauthorized();
        $this->getJson('/api/me', $hp)->assertOk();
    }

    public function test_pelanggan_tidak_bisa_membuka_api_admin(): void
    {
        $h = $this->sebagai($this->budi);
        foreach (['dashboard', 'mekanik', 'sukucadang', 'laporan', 'reset-password'] as $alamat) {
            $this->getJson("/api/admin/$alamat", $h)->assertForbidden();
        }
    }

    public function test_pelanggan_tidak_bisa_melihat_data_orang_lain(): void
    {
        $id = $this->buatBooking();
        $h = $this->sebagai($this->rina);

        $this->getJson("/api/booking/$id", $h)->assertForbidden();
        $this->postJson("/api/booking/$id/batal", [], $h)->assertForbidden();
        $this->deleteJson('/api/motor/'.$this->motorBudi->id, [], $h)->assertForbidden();
        $this->getJson('/api/booking', $h)->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_reset_password_dengan_kode_dari_admin(): void
    {
        $lama = $this->sebagai($this->budi);
        // format +62 dianggap sama dengan 08
        $this->postJson('/api/lupa-password', ['email' => 'budi@tes.com', 'no_hp' => '+62 812-7777-8888'])->assertOk();
        $kode = $this->getJson('/api/admin/reset-password', $this->sebagai($this->admin))->json('data.0.kode');

        $ganti = ['email' => 'budi@tes.com', 'kode' => $kode, 'password' => 'baru123'];
        $this->postJson('/api/reset-password', $ganti)->assertOk();
        $this->getJson('/api/me', $lama)->assertUnauthorized();
        $this->postJson('/api/reset-password', $ganti)->assertUnprocessable(); // kode sekali pakai
        $this->postJson('/api/login', ['email' => 'budi@tes.com', 'password' => 'baru123'])->assertOk();
    }

    public function test_kode_reset_hangus_setelah_lima_kali_salah(): void
    {
        $kode = ResetPassword::create(['user_id' => $this->budi->id, 'kode' => '123456', 'kedaluwarsa_at' => now()->addMinutes(30)]);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/reset-password', ['email' => 'budi@tes.com', 'kode' => '000000', 'password' => 'baru123'])->assertUnprocessable();
        }
        $this->postJson('/api/reset-password', ['email' => 'budi@tes.com', 'kode' => $kode->kode, 'password' => 'baru123'])->assertUnprocessable();
    }

    public function test_lupa_password_tidak_membocorkan_email_terdaftar(): void
    {
        $ada = $this->postJson('/api/lupa-password', ['email' => 'budi@tes.com', 'no_hp' => '081200001111'])->json('message');
        $tidakAda = $this->postJson('/api/lupa-password', ['email' => 'entah@tes.com', 'no_hp' => '081200001111'])->json('message');

        $this->assertSame($ada, $tidakAda);
        $this->assertDatabaseCount('reset_passwords', 0);
    }
}
