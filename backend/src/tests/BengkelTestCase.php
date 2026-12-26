<?php

namespace Tests;

use App\Models\Layanan;
use App\Models\Mekanik;
use App\Models\Motor;
use App\Models\Pengaturan;
use App\Models\SukuCadang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

/** Data dasar dan fungsi bantu untuk semua pengujian. Memakai database sementara di memori. */
abstract class BengkelTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $budi;

    protected User $rina;

    protected Motor $motorBudi;

    protected Layanan $oli;

    protected Mekanik $mekanik;

    protected SukuCadang $busi;

    protected function setUp(): void
    {
        parent::setUp();

        // Buka setiap hari, supaya hasil uji tidak bergantung pada hari pengujian
        Pengaturan::create(['kunci' => 'hari_buka', 'nilai' => '1,2,3,4,5,6,7']);

        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@tes.com', 'no_hp' => '0811', 'role' => 'admin', 'password' => 'rahasia']);
        $this->budi = User::create(['name' => 'Budi', 'email' => 'budi@tes.com', 'no_hp' => '081277778888', 'role' => 'pelanggan', 'password' => 'rahasia']);
        $this->rina = User::create(['name' => 'Rina', 'email' => 'rina@tes.com', 'no_hp' => '085261234567', 'role' => 'pelanggan', 'password' => 'rahasia']);
        $this->motorBudi = $this->budi->motors()->create(['plat_nomor' => 'BL 1234 AB', 'merek' => 'Honda', 'tipe' => 'Vario', 'kilometer_terakhir' => 1000]);
        $this->oli = Layanan::create(['nama' => 'Ganti Oli', 'kategori' => 'Perawatan Rutin', 'harga' => 55000, 'estimasi_menit' => 20, 'aktif' => true]);
        $this->mekanik = Mekanik::create(['nama' => 'Rahmat', 'aktif' => true]);
        $this->busi = SukuCadang::create(['kode' => 'BUSI', 'nama' => 'Busi', 'satuan' => 'pcs', 'harga' => 28000, 'harga_modal' => 20000, 'stok' => 5, 'stok_minimum' => 2]);
    }

    /** Header login untuk pengguna tertentu (token asli lewat endpoint login). */
    protected function sebagai(User $user): array
    {
        $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'rahasia'])->json('token');

        return ['Authorization' => 'Bearer '.$token];
    }

    protected function dataBooking(array $ubah = []): array
    {
        return $ubah + [
            'motor_id' => $this->motorBudi->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam' => '09:00',
            'kilometer' => 2500,
            'layanan_ids' => [$this->oli->id],
        ];
    }

    /** Buat booking milik Budi, lalu kembalikan id-nya. */
    protected function buatBooking(array $ubah = []): int
    {
        return $this->postJson('/api/booking', $this->dataBooking($ubah), $this->sebagai($this->budi))
            ->assertCreated()->json('data.id');
    }

    protected function ubahStatus(int $id, string $status, array $h, array $tambahan = [])
    {
        return $this->putJson("/api/admin/booking/$id/status", ['status' => $status] + $tambahan, $h);
    }

    protected function setujui(int $id, User $oleh, bool $setuju = true)
    {
        return $this->postJson("/api/booking/$id/persetujuan", ['setuju' => $setuju], $this->sebagai($oleh));
    }

    protected function aturKapasitas(int $jumlah): void
    {
        Pengaturan::updateOrCreate(['kunci' => 'kapasitas_per_jam'], ['nilai' => (string) $jumlah]);
    }
}
