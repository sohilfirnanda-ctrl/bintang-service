<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class PeriksaOnline extends Command
{
    protected $signature = 'bengkel:periksa-online';

    protected $description = 'Memastikan akun petugas aman sebelum aplikasi dibuka ke internet.';

    public function handle(): int
    {
        $lemah = User::whereIn('role', ['admin', 'mekanik'])->get()->filter(fn ($u) => Hash::check('password', $u->password));
        if ($lemah->isEmpty()) {
            $this->info('Akun petugas aman.');

            return self::SUCCESS;
        }
        $this->error('Belum boleh online. Akun ini masih memakai password bawaan:');
        $lemah->each(fn ($u) => $this->line('  - '.$u->email));
        $this->line('Ganti password admin di menu Lainnya > Profil Saya, dan password mekanik di menu Lainnya > Mekanik.');

        return self::FAILURE;
    }
}
