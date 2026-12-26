<?php

namespace App\Http\Middleware;

use App\Models\TokenAkses;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Cek header "Authorization: Bearer <token>".
 * Token disimpan di tabel token_akses dalam bentuk hash SHA-256 dan berlaku 7 hari.
 * Satu akun boleh punya beberapa token (misalnya laptop dan HP).
 */
class TokenAuth
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['message' => 'Token tidak ditemukan. Silakan login.'], 401);
        }

        $akses = TokenAkses::with('user')->where('token', hash('sha256', $token))->first();

        if (! $akses || ! $akses->user) {
            return response()->json(['message' => 'Sesi habis atau token tidak valid. Silakan login ulang.'], 401);
        }

        if (now()->greaterThan($akses->kedaluwarsa_at)) {
            $akses->delete();

            return response()->json(['message' => 'Sesi berakhir. Silakan masuk lagi.'], 401);
        }

        // catat pemakaian terakhir paling sering 1x per menit (hemat tulis database)
        if (! $akses->dipakai_at || $akses->dipakai_at->lt(now()->subMinute())) {
            $akses->forceFill(['dipakai_at' => now()])->saveQuietly();
        }

        $user = $akses->user;
        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);
        $request->attributes->set('token_akses_id', $akses->id);

        return $next($request);
    }
}
