<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;

/** Membuat dan memulihkan cadangan (database, foto servis, logo, dan QRIS) dalam satu file ZIP. */
class Cadangan
{
    private const FOLDER = ['foto-servis', 'bengkel']; // gambar yang ikut dicadangkan

    private const SIMPAN = 14; // jumlah cadangan otomatis yang disimpan

    public static function folder(): string
    {
        $folder = storage_path('app/private/cadangan');
        File::ensureDirectoryExists($folder);

        return $folder;
    }

    /** Membuat cadangan dan mengembalikan lokasi filenya. */
    public static function buat(string $awalan = 'manual'): string
    {
        self::pastikanSqlite();
        $file = self::folder()."/bintang-service_{$awalan}_".now()->format('Y-m-d_His').'.zip';
        $salinan = self::folder().'/'.uniqid('db_').'.sqlite';

        try {
            // VACUUM INTO menyalin database secara utuh walau aplikasi sedang dipakai
            DB::statement('VACUUM INTO ?', [$salinan]);

            $zip = new ZipArchive;
            if ($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('File cadangan tidak bisa dibuat.');
            }
            $zip->addFile($salinan, 'database.sqlite');
            foreach (self::FOLDER as $folder) {
                foreach (File::glob(self::folderGambar($folder).'/*') as $gambar) {
                    $zip->addFile($gambar, $folder.'/'.basename($gambar));
                }
            }
            if (! $zip->close()) {
                throw new RuntimeException('File cadangan gagal disimpan. Periksa sisa ruang penyimpanan.');
            }
        } finally {
            File::delete($salinan);
        }

        return $file;
    }

    /** Cadangan harian: dibuat sekali sehari, yang lama dibersihkan. */
    public static function harian(): ?string
    {
        if (File::glob(self::folder().'/bintang-service_otomatis_'.now()->format('Y-m-d').'_*.zip')) {
            return null;
        }
        $file = self::buat('otomatis');
        $lama = collect(File::glob(self::folder().'/bintang-service_otomatis_*.zip'))->sort()->reverse()->slice(self::SIMPAN);
        File::delete($lama->all());

        return $file;
    }

    /** Mengganti semua data dengan isi cadangan. Data sekarang dicadangkan lebih dulu. */
    public static function pulihkan(string $file): string
    {
        self::pastikanSqlite();
        $zip = new ZipArchive;
        if (! is_file($file) || $zip->open($file) !== true) {
            throw new RuntimeException('File cadangan tidak bisa dibuka.');
        }
        $sementara = self::folder().'/'.uniqid('pulih_').'.sqlite';

        try {
            $isi = $zip->getFromName('database.sqlite');
            if ($isi === false || ! str_starts_with($isi, "SQLite format 3\0")) {
                throw new RuntimeException('Ini bukan file cadangan Bintang Service.');
            }
            File::put($sementara, $isi);
            $cek = new \PDO('sqlite:'.$sementara);
            $rusak = $cek->query('PRAGMA integrity_check')->fetchColumn() !== 'ok'
                || ! $cek->query("select 1 from sqlite_master where name = 'bookings'")->fetchColumn();
            $cek = null;
            if ($rusak) {
                throw new RuntimeException('Isi file cadangan rusak atau tidak lengkap.');
            }

            $pengaman = self::buat('sebelum-pulih');
            DB::purge();
            $tujuan = config('database.connections.sqlite.database');
            if (! @copy($sementara, $tujuan)) {
                throw new RuntimeException('Database sedang dipakai. Tutup jendela 2-JALANKAN-APLIKASI lalu ulangi.');
            }

            foreach (self::FOLDER as $folder) {
                File::cleanDirectory(self::folderGambar($folder));
            }
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $nama = $zip->getNameIndex($i);
                if (preg_match('#^(foto-servis|bengkel)/([\w-]+\.(jpg|jpeg|png|webp))$#i', $nama, $m)) { // hanya gambar, tanpa subfolder
                    File::put(self::folderGambar($m[1]).'/'.$m[2], $zip->getFromIndex($i));
                }
            }
        } finally {
            $zip->close();
            File::delete($sementara);
        }
        Artisan::call('migrate', ['--force' => true]); // cadangan dari versi lama ikut diperbarui

        return $pengaman;
    }

    private static function folderGambar(string $nama): string
    {
        $folder = storage_path('app/private/'.$nama);
        File::ensureDirectoryExists($folder);

        return $folder;
    }

    private static function pastikanSqlite(): void
    {
        if (config('database.default') !== 'sqlite') {
            throw new RuntimeException('Cadangan otomatis hanya untuk SQLite. Untuk MySQL gunakan mysqldump.');
        }
    }
}
