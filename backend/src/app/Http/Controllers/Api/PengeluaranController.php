<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pengeluaran;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class PengeluaranController extends Controller
{
    /** ?bulan=2026-12 */
    public function index(Request $request)
    {
        $request->validate(['bulan' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);
        $awal = Carbon::parse(($request->bulan ?: now()->format('Y-m')).'-01');
        $data = Pengeluaran::whereDate('tanggal', '>=', $awal)->whereDate('tanggal', '<=', $awal->copy()->endOfMonth())
            ->orderByDesc('tanggal')->orderByDesc('id')->get();

        return response()->json(['data' => $data, 'total' => (int) $data->sum('jumlah'), 'kategori' => Pengeluaran::KATEGORI]);
    }

    public function store(Request $request)
    {
        $p = Pengeluaran::create($this->validasi($request) + ['user_id' => $request->user()->id]);

        return response()->json(['message' => 'Pengeluaran dicatat.', 'data' => $p], 201);
    }

    public function update(Request $request, Pengeluaran $pengeluaran)
    {
        $pengeluaran->update($this->validasi($request));

        return response()->json(['message' => 'Pengeluaran diperbarui.', 'data' => $pengeluaran]);
    }

    public function destroy(Pengeluaran $pengeluaran)
    {
        $pengeluaran->delete();

        return response()->json(['message' => 'Pengeluaran dihapus.']);
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:today',
            'kategori' => ['required', Rule::in(Pengeluaran::KATEGORI)],
            'jumlah' => 'required|integer|min:1|max:1000000000',
            'keterangan' => 'nullable|string|max:200',
        ], [
            'tanggal.before_or_equal' => 'Tanggal pengeluaran tidak boleh di masa depan.',
            'jumlah.min' => 'Jumlah pengeluaran wajib diisi.',
        ]);
    }
}
