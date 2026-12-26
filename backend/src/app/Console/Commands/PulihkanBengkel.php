<?php

namespace App\Console\Commands;

use App\Support\Cadangan;
use Illuminate\Console\Command;
use Throwable;

class PulihkanBengkel extends Command
{
    protected $signature = 'bengkel:pulihkan {file : Lokasi file cadangan .zip}';

    protected $description = 'Mengganti semua data dengan isi file cadangan.';

    public function handle(): int
    {
        try {
            $pengaman = Cadangan::pulihkan($this->argument('file'));
        } catch (Throwable $e) {
            $this->error('Gagal memulihkan: '.$e->getMessage());

            return self::FAILURE;
        }
        $this->info('Data berhasil dipulihkan. Data sebelumnya disimpan di: '.$pengaman);

        return self::SUCCESS;
    }
}
