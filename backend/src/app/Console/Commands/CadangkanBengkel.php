<?php

namespace App\Console\Commands;

use App\Support\Cadangan;
use Illuminate\Console\Command;
use Throwable;

class CadangkanBengkel extends Command
{
    protected $signature = 'bengkel:cadangkan {--harian : Hanya sekali sehari, dipakai saat aplikasi dijalankan}';

    protected $description = 'Membuat cadangan database dan foto servis.';

    public function handle(): int
    {
        try {
            $file = $this->option('harian') ? Cadangan::harian() : Cadangan::buat();
            $this->line($file ? 'Cadangan dibuat: '.$file : 'Cadangan hari ini sudah ada.');
        } catch (Throwable $e) {
            $this->error('Cadangan gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
