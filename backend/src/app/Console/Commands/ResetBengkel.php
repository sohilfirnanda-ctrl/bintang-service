<?php

namespace App\Console\Commands;

use App\Support\Cadangan;
use Database\Seeders\MulaiBaruSeeder;
use Illuminate\Console\Command;

class ResetBengkel extends Command
{
    protected $signature = 'bengkel:reset {isi : contoh atau kosong} {--nama=} {--email=} {--password=}';

    protected $description = 'Mengosongkan data: kembali ke data contoh, atau mulai baru untuk bengkel sungguhan.';

    public function handle(): int
    {
        $kosong = $this->argument('isi') === 'kosong';
        if ($kosong) {
            $akun = [
                'nama' => $this->option('nama') ?: $this->ask('Nama bengkel', 'Bintang Service'),
                'email' => $this->option('email') ?: $this->ask('Email admin (untuk masuk)'),
                'password' => $this->option('password') ?: $this->ask('Password admin (minimal 8 karakter)'),
            ];
            if (! filter_var($akun['email'], FILTER_VALIDATE_EMAIL)) {
                $this->error('Email tidak valid. Data tidak diubah.');

                return self::FAILURE;
            }
            if (strlen((string) $akun['password']) < 8 || $akun['password'] === 'password') {
                $this->error('Password minimal 8 karakter dan bukan kata "password". Data tidak diubah.');

                return self::FAILURE;
            }
            config(['bengkel.akun_awal' => $akun]);
        }

        $this->info('Data lama dicadangkan di: '.Cadangan::buat('sebelum-reset'));
        $this->call('migrate:fresh', ['--force' => true]);
        $this->call('db:seed', ['--force' => true] + ($kosong ? ['--class' => MulaiBaruSeeder::class] : []));
        $this->info($kosong ? 'Siap dipakai. Masuk dengan '.$akun['email'].'.' : 'Data contoh sudah dikembalikan.');

        return self::SUCCESS;
    }
}
