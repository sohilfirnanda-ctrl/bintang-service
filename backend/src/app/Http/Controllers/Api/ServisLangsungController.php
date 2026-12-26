<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Motor;
use App\Models\User;
use App\Support\NomorHp;
use App\Support\PlatNomor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Admin mencatat pelanggan yang datang langsung ke bengkel tanpa booking. */
class ServisLangsungController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'motor_id' => ['nullable', Rule::exists('motors', 'id')->whereNull('deleted_at')],
            'user_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'pelanggan')],
            'nama' => 'required_without_all:motor_id,user_id|nullable|string|max:100',
            'no_hp' => ['required_without_all:motor_id,user_id', 'nullable', 'string', 'max:20', NomorHp::aturan()],
            'plat_nomor' => ['required_without:motor_id', 'nullable', 'string', 'max:15', PlatNomor::ATURAN],
            'merek' => 'required_without:motor_id|nullable|string|max:50',
            'tipe' => 'required_without:motor_id|nullable|string|max:50',
            'kilometer' => 'nullable|integer|min:0|max:9999999',
            'keluhan' => 'nullable|string|max:500',
            'layanan_ids' => 'required|array|min:1',
            'layanan_ids.*' => ['integer', 'distinct', Rule::exists('layanans', 'id')->where('aktif', true)],
        ], [
            'nama.required_without_all' => 'Nama pelanggan wajib diisi.',
            'no_hp.required_without_all' => 'Nomor HP wajib diisi.',
            'plat_nomor.regex' => PlatNomor::PESAN,
            'required_without' => 'Plat nomor, merek, dan tipe motor wajib diisi.',
            'layanan_ids.required' => 'Pilih minimal satu layanan.',
        ]);

        [$booking, $masalah] = DB::transaction(function () use ($data) {
            $motor = $this->motor($data);
            if ($motor->bookings()->whereIn('status', ['menunggu', 'dikerjakan'])->whereDate('tanggal', now()->toDateString())->exists()) {
                return [null, 'Motor ini sudah ada di antrean hari ini.'];
            }

            return [Booking::buat($motor->user_id, [
                'motor_id' => $motor->id,
                'tanggal' => now()->toDateString(),
                'jam' => now()->format('H:i'),
                'sumber' => 'langsung',
            ] + $data), null];
        });

        return $masalah
            ? response()->json(['message' => $masalah], 422)
            : response()->json(['message' => 'Servis dicatat.', 'data' => $booking->load(Booking::RELASI)], 201);
    }

    /** Memakai motor/pelanggan yang sudah ada jika cocok, supaya data tidak ganda. */
    private function motor(array $data): Motor
    {
        if (! empty($data['motor_id'])) {
            return Motor::findOrFail($data['motor_id']);
        }

        $hp = NomorHp::rapikan($data['no_hp'] ?? '');
        $pemilik = ! empty($data['user_id'])
            ? User::findOrFail($data['user_id'])
            : User::where('role', 'pelanggan')->whereNotNull('no_hp')->get()->first(fn ($u) => NomorHp::rapikan($u->no_hp) === $hp);

        // Tanpa email berarti belum punya akun login. Admin bisa membuatkannya di halaman Pelanggan.
        $pemilik ??= User::create(['name' => $data['nama'], 'no_hp' => $hp, 'email' => null, 'role' => 'pelanggan', 'password' => Str::random(40)]);

        return $pemilik->motors()->get()->first(fn ($m) => PlatNomor::sama($m->plat_nomor, $data['plat_nomor']))
            ?? $pemilik->motors()->create(['plat_nomor' => PlatNomor::rapikan($data['plat_nomor']), 'merek' => $data['merek'], 'tipe' => $data['tipe'], 'kilometer_terakhir' => $data['kilometer'] ?? 0]);
    }
}
