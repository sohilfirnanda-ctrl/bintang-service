<?php

namespace App\Support;

use App\Models\Pengaturan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Logo bengkel dan gambar QRIS. Nama filenya disimpan di tabel pengaturan. */
class GambarBengkel
{
    public const JENIS = ['logo', 'qris'];

    private const FOLDER = 'bengkel';

    public static function simpan(string $jenis, UploadedFile $file): void
    {
        $lama = self::lokasi($jenis);
        $baru = $file->store(self::FOLDER, 'local');
        Pengaturan::updateOrCreate(['kunci' => "gambar_$jenis"], ['nilai' => basename($baru)]);
        if ($lama) {
            Storage::disk('local')->delete($lama);
        }
    }

    public static function hapus(string $jenis): void
    {
        if ($lama = self::lokasi($jenis)) {
            Storage::disk('local')->delete($lama);
        }
        Pengaturan::where('kunci', "gambar_$jenis")->delete();
    }

    public static function lokasi(string $jenis): ?string
    {
        $nama = Pengaturan::where('kunci', "gambar_$jenis")->value('nilai');
        $lokasi = $nama ? self::FOLDER.'/'.basename($nama) : null;

        return $lokasi && Storage::disk('local')->exists($lokasi) ? $lokasi : null;
    }

    /** Alamat gambar, atau null jika belum ada. Nama file ikut di alamat supaya gambar baru langsung tampil. */
    public static function url(string $jenis, ?string $nama): ?string
    {
        return $nama ? "/api/gambar/$jenis?v=".substr(md5($nama), 0, 8) : null;
    }
}
