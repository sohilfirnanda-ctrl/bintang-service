<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ResetPassword;
use App\Models\TokenAkses;
use App\Models\User;
use App\Support\Email;
use App\Support\NomorHp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        Email::rapikanPermintaan($request);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:users,email',
            'no_hp' => ['required', 'string', 'max:20', NomorHp::aturan()],
            'password' => 'required|string|min:6',
        ], [
            'email.unique' => 'Email sudah terdaftar.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        $user = User::create($data + ['role' => 'pelanggan']);

        return response()->json([
            'message' => 'Registrasi berhasil.',
            'token' => $this->buatToken($user),
            'user' => $user,
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::dariEmail($data['email']);

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email atau password salah.'], 401);
        }

        if ($user->isMekanik() && ! $user->mekanik?->aktif) {
            return response()->json(['message' => 'Akun mekanik ini sudah dinonaktifkan. Hubungi admin bengkel.'], 403);
        }

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $this->buatToken($user),
            'user' => $user,
        ]);
    }

    /**
     * Langkah 1 lupa password: pelanggan mengisi email + nomor HP.
     * Jika cocok, dibuat kode 6 angka yang dikirim admin bengkel lewat WhatsApp.
     * Jawaban selalu sama agar orang lain tidak bisa menebak email terdaftar.
     */
    public function mintaReset(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'no_hp' => 'required|string']);

        $user = User::dariEmail($data['email']);

        if ($user && NomorHp::rapikan($user->no_hp) !== '' && NomorHp::rapikan($user->no_hp) === NomorHp::rapikan($data['no_hp'])) {
            ResetPassword::where('user_id', $user->id)->whereNull('dipakai_at')->delete();
            ResetPassword::create([
                'user_id' => $user->id,
                'kode' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
                'kedaluwarsa_at' => now()->addMinutes(ResetPassword::MASA_BERLAKU_MENIT),
            ]);
        }

        return response()->json([
            'message' => 'Permintaan terkirim. Jika data cocok, admin bengkel akan mengirim kode 6 angka ke WhatsApp Anda.',
        ]);
    }

    /** Langkah 2: pelanggan memasukkan kode dari admin dan password baru. */
    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'kode' => 'required|digits:6',
            'password' => 'required|string|min:6',
        ], ['kode.digits' => 'Kode harus 6 angka.', 'password.min' => 'Password baru minimal 6 karakter.']);

        $user = User::dariEmail($data['email']);
        $reset = $user ? ResetPassword::berlaku()->where('user_id', $user->id)->latest()->first() : null;

        if (! $reset) {
            return response()->json(['message' => 'Kode tidak valid atau sudah kedaluwarsa. Minta kode baru.'], 422);
        }
        if (! hash_equals($reset->kode, $data['kode'])) {
            $reset->increment('salah');

            return response()->json(['message' => 'Kode salah. Sisa percobaan: '.max(0, ResetPassword::MAKS_SALAH - $reset->salah).'.'], 422);
        }

        $user->password = $data['password'];
        $user->save();
        $user->tokens()->delete(); // keluarkan semua perangkat
        $reset->update(['dipakai_at' => now()]);

        return response()->json(['message' => 'Password berhasil diganti. Silakan masuk dengan password baru.']);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $request->user()]);
    }

    public function updateProfil(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'no_hp' => [$user->isAdmin() ? 'nullable' : 'required', 'string', 'max:20', NomorHp::aturan()],
            'password' => 'nullable|string|min:6',
        ]);

        $gantiPassword = ! empty($data['password']);
        if (! $gantiPassword) {
            unset($data['password']);
        }

        $user->update($data);
        $user->mekanik?->update(['nama' => $user->name, 'no_hp' => $user->no_hp]);
        if ($gantiPassword) {
            // perangkat lain wajib login ulang
            TokenAkses::where('user_id', $user->id)->where('id', '!=', $request->attributes->get('token_akses_id'))->delete();
        }

        return response()->json(['message' => 'Profil diperbarui.', 'user' => $user->fresh()]);
    }

    public function logout(Request $request)
    {
        // hanya perangkat ini yang dikeluarkan
        TokenAkses::where('id', $request->attributes->get('token_akses_id'))->delete();

        return response()->json(['message' => 'Logout berhasil.']);
    }

    private function buatToken(User $user): string
    {
        $plain = Str::random(60);
        TokenAkses::create([
            'user_id' => $user->id,
            'token' => hash('sha256', $plain),
            'kedaluwarsa_at' => now()->addDays(TokenAkses::MASA_BERLAKU_HARI),
        ]);
        // bersihkan token yang sudah kedaluwarsa
        TokenAkses::where('user_id', $user->id)->where('kedaluwarsa_at', '<', now())->delete();

        return $plain;
    }
}
