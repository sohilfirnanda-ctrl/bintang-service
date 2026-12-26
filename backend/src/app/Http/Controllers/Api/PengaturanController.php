<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Support\NomorHp;
use Illuminate\Http\Request;

class PengaturanController extends Controller
{
    /** Bisa dibaca tanpa login (untuk nama bengkel di halaman login). */
    public function show()
    {
        return response()->json(['data' => Pengaturan::semua()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'nama_bengkel' => 'required|string|max:60',
            'alamat' => 'nullable|string|max:200',
            'no_wa' => ['required', 'string', 'max:20', NomorHp::aturan()],
            'jam_operasional' => 'nullable|string|max:100',
            'kapasitas_per_jam' => 'required|integer|min:1|max:20',
            'interval_hari' => 'sometimes|integer|min:7|max:365',
            'interval_km' => 'sometimes|integer|min:500|max:20000',
            'hari_buka' => 'sometimes|array|min:1',
            'hari_buka.*' => 'integer|between:1,7|distinct',
            'tanggal_libur' => 'sometimes|array|max:60',
            'tanggal_libur.*' => 'date_format:Y-m-d|distinct',
        ], ['hari_buka.min' => 'Pilih minimal satu hari buka.']);

        foreach (['hari_buka', 'tanggal_libur'] as $kunci) {
            if (isset($data[$kunci])) {
                sort($data[$kunci]);
                $data[$kunci] = implode(',', $data[$kunci]);
            }
        }

        foreach ($data as $kunci => $nilai) {
            Pengaturan::updateOrCreate(['kunci' => $kunci], ['nilai' => (string) $nilai]);
        }

        return response()->json(['message' => 'Pengaturan bengkel disimpan.', 'data' => Pengaturan::semua()]);
    }
}
