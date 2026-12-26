<?php

namespace App\Support;

/** Menyamakan penulisan plat nomor: "bl 1234  ab" menjadi "BL 1234 AB". */
class PlatNomor
{
    public const ATURAN = 'regex:/^[A-Za-z0-9 ]+$/';

    public const PESAN = 'Plat nomor hanya boleh berisi huruf dan angka.';

    public static function rapikan(string $plat): string
    {
        return strtoupper(preg_replace('/\s+/', ' ', trim($plat)));
    }

    /** BL1234AB dan BL 1234 AB dianggap plat yang sama. */
    public static function sama(string $a, string $b): bool
    {
        return str_replace(' ', '', self::rapikan($a)) === str_replace(' ', '', self::rapikan($b));
    }
}
