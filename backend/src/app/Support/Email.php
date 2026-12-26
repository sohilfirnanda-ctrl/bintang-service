<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Budi@Gmail.com dan budi@gmail.com dianggap email yang sama. */
class Email
{
    public static function rapikan(string $email): string
    {
        return strtolower(trim($email));
    }

    /** Dipanggil sebelum validasi supaya pemeriksaan "email sudah dipakai" tidak terkecoh huruf besar. */
    public static function rapikanPermintaan(Request $request): void
    {
        if (is_string($request->email)) {
            $request->merge(['email' => self::rapikan($request->email)]);
        }
    }
}
