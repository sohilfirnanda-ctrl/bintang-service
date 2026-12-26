<?php

namespace Tests\Feature;

use App\Models\SukuCadang;
use App\Support\PengingatServis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Data contoh */
class DataContohTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_contoh_lengkap_dan_akun_demo_bisa_masuk(): void
    {
        Storage::fake('local'); // foto milik aplikasi asli tidak ikut terhapus
        $this->seed();
        $this->assertDatabaseCount('layanans', 36);
        $this->assertDatabaseCount('suku_cadangs', 124);
        $this->assertSame(9, SukuCadang::distinct()->count('kategori'));
        $this->assertDatabaseCount('mekaniks', 3);

        // ada contoh motor yang waktunya servis: karena hari dan karena kilometer
        $this->assertEqualsCanonicalizing(['hari', 'hari', 'km'], PengingatServis::daftar()->pluck('karena')->all());

        // catatan terakhir di riwayat harus sama dengan stok sekarang
        foreach (SukuCadang::all() as $p) {
            $this->assertSame($p->stok, $p->mutasi()->latest('id')->value('stok_akhir'));
        }

        foreach (['admin@bintang.com', 'rahmat@bintang.com', 'budi@gmail.com'] as $email) {
            $this->postJson('/api/login', ['email' => $email, 'password' => 'password'])->assertOk();
        }
    }
}
