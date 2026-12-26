<?php

namespace App\Support;

use Closure;

/** Menyamakan penulisan nomor HP: +62 812-3456, 62812 3456, dan 08123456 dianggap sama. */
class NomorHp
{
    public static function rapikan(?string $nomor): string
    {
        return preg_replace('/^62/', '0', preg_replace('/\D/', '', (string) $nomor));
    }

    /** Aturan validasi: 9 sampai 15 angka, boleh memakai +, spasi, titik, strip, dan kurung. */
    public static function aturan(): Closure
    {
        return function (string $kolom, mixed $nilai, Closure $gagal) {
            $angka = strlen(self::rapikan((string) $nilai));
            if (! preg_match('/^[\d\s+().-]+$/', (string) $nilai) || $angka < 9 || $angka > 15) {
                $gagal('Nomor HP harus 9 sampai 15 angka.');
            }
        };
    }
}
