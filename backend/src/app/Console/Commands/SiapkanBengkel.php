<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class SiapkanBengkel extends Command
{
    protected $signature = 'bengkel:siapkan';

    protected $description = 'Menyiapkan database. Data yang sudah ada tidak dihapus.';

    public function handle(): int
    {
        $adaData = Schema::hasTable('users') && User::exists();
        $this->call('migrate', ['--force' => true]);

        if ($adaData) {
            $this->info('Data yang sudah ada tetap dipertahankan.');
        } else {
            $this->call('db:seed', ['--force' => true]);
            $this->info('Data contoh sudah diisi.');
        }

        return self::SUCCESS;
    }
}
