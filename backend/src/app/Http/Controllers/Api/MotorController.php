<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Motor;
use App\Models\User;
use App\Support\PlatNomor;
use Illuminate\Http\Request;

class MotorController extends Controller
{
    public function index(Request $request)
    {
        $motors = $request->user()->motors()->latest()->get();

        return response()->json(['data' => $motors]);
    }

    public function store(Request $request)
    {
        $motor = $request->user()->motors()->create($this->validasi($request, $request->user()));

        return response()->json(['message' => 'Motor ditambahkan.', 'data' => $motor], 201);
    }

    public function update(Request $request, Motor $motor)
    {
        $this->pastikanPemilik($request, $motor);
        $motor->update($this->validasi($request, $request->user(), $motor));

        return response()->json(['message' => 'Data motor diperbarui.', 'data' => $motor]);
    }

    public function destroy(Request $request, Motor $motor)
    {
        $this->pastikanPemilik($request, $motor);

        if ($motor->bookings()->whereIn('status', ['menunggu', 'dikerjakan'])->exists()) {
            return response()->json(['message' => 'Motor masih punya booking yang aktif.'], 422);
        }

        $motor->delete();

        return response()->json(['message' => 'Motor dihapus.']);
    }

    private function validasi(Request $request, User $pemilik, ?Motor $motor = null): array
    {
        $data = $request->validate([
            'plat_nomor' => ['required', 'string', 'max:15', PlatNomor::ATURAN, function ($kolom, $nilai, $gagal) use ($pemilik, $motor) {
                $ganda = $pemilik->motors()->whereKeyNot($motor?->id ?? 0)->pluck('plat_nomor')->contains(fn ($p) => PlatNomor::sama($p, (string) $nilai));
                if ($ganda) {
                    $gagal('Motor dengan plat ini sudah terdaftar.');
                }
            }],
            'merek' => 'required|string|max:50',
            'tipe' => 'required|string|max:50',
            'tahun' => 'nullable|integer|min:1980|max:'.(date('Y') + 1),
            'kilometer_terakhir' => 'nullable|integer|min:0|max:9999999',
        ], ['plat_nomor.regex' => PlatNomor::PESAN]);

        $data['plat_nomor'] = PlatNomor::rapikan($data['plat_nomor']);
        $data['kilometer_terakhir'] = $data['kilometer_terakhir'] ?? 0;

        return $data;
    }

    private function pastikanPemilik(Request $request, Motor $motor): void
    {
        abort_if((int) $motor->user_id !== (int) $request->user()->id, 403, 'Ini bukan motor Anda.');
    }
}
