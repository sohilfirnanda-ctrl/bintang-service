<?php

namespace Database\Seeders;

use App\Models\Layanan;
use App\Models\Pengaturan;
use App\Models\SukuCadang;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/** Isi awal untuk bengkel sungguhan: akun admin, katalog layanan, dan daftar suku cadang dengan stok 0. */
class MulaiBaruSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['foto-servis', 'bengkel'] as $folder) {
            Storage::disk('local')->deleteDirectory($folder); // gambar lama ikut dibersihkan
        }

        $akun = config('bengkel.akun_awal');
        User::create(['name' => 'Admin', 'email' => $akun['email'], 'password' => $akun['password'], 'role' => 'admin']);
        Pengaturan::create(['kunci' => 'nama_bengkel', 'nilai' => $akun['nama']]);
        Pengaturan::create(['kunci' => 'alamat', 'nilai' => '']);
        Pengaturan::create(['kunci' => 'no_wa', 'nilai' => '']);

        foreach (require database_path('data/layanan.php') as $kategori => $daftar) {
            foreach ($daftar as [$nama, $keterangan, $harga, $menit]) {
                Layanan::create(['nama' => $nama, 'kategori' => $kategori, 'deskripsi' => $keterangan, 'harga' => $harga, 'estimasi_menit' => $menit]);
            }
        }
        foreach (require database_path('data/suku_cadang.php') as $kategori => $daftar) {
            foreach ($daftar as [$kode, $nama, $cocok, $satuan, $harga, , $minimum]) {
                SukuCadang::create(['kategori' => $kategori, 'kode' => $kode, 'nama' => $nama, 'cocok' => $cocok, 'satuan' => $satuan,
                    'harga' => $harga, 'stok' => 0, 'stok_minimum' => $minimum]);
            }
        }
    }
}
