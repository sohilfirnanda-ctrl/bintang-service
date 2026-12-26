<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Layanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LayananController extends Controller
{
    // Pelanggan hanya melihat layanan aktif, admin melihat semua
    public function index(Request $request)
    {
        $query = Layanan::orderBy('id');

        if (! $request->user()->isAdmin()) {
            $query->where('aktif', true);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request)
    {
        $layanan = Layanan::create($this->validasi($request));

        return response()->json(['message' => 'Layanan ditambahkan.', 'data' => $layanan], 201);
    }

    public function update(Request $request, Layanan $layanan)
    {
        $layanan->update($this->validasi($request));

        return response()->json(['message' => 'Layanan diperbarui.', 'data' => $layanan]);
    }

    public function destroy(Layanan $layanan)
    {
        if (DB::table('booking_layanan')->where('layanan_id', $layanan->id)->exists()) {
            $layanan->update(['aktif' => false]);

            return response()->json(['message' => 'Layanan punya riwayat servis, jadi dinonaktifkan (tidak dihapus).']);
        }
        $layanan->delete();

        return response()->json(['message' => 'Layanan dihapus.']);
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => 'required|string|max:100',
            'kategori' => 'nullable|string|max:50',
            'deskripsi' => 'nullable|string|max:1000',
            'harga' => 'required|integer|min:0|max:1000000000',
            'estimasi_menit' => 'required|integer|min:5|max:2880',
            'aktif' => 'boolean',
        ]);
    }
}
