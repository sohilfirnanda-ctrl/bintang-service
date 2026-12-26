<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pengeluaran;
use App\Models\SukuCadang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SukuCadangController extends Controller
{
    public function index()
    {
        return response()->json(['data' => $this->sesuaiPeran(SukuCadang::orderBy('nama')->get())]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $s = DB::transaction(function () use ($data) {
            $s = SukuCadang::create(['stok' => 0] + $data);
            if ($data['stok'] > 0) {
                $s->ubahStok($data['stok'], 'awal');
            }

            return $s;
        });

        return response()->json(['message' => 'Suku cadang ditambahkan.', 'data' => $this->sesuaiPeran($s)], 201);
    }

    public function update(Request $request, SukuCadang $sukuCadang)
    {
        $data = $this->validasi($request, $sukuCadang->id);
        DB::transaction(function () use ($data, $sukuCadang) {
            $selisih = $data['stok'] - $sukuCadang->stok;
            unset($data['stok']);
            $sukuCadang->update($data);
            if ($selisih !== 0) {
                $sukuCadang->ubahStok($selisih, 'koreksi');
            }
        });

        return response()->json(['message' => 'Suku cadang diperbarui.', 'data' => $this->sesuaiPeran($sukuCadang)]);
    }

    /** Tambah stok (barang masuk). */
    public function tambahStok(Request $request, SukuCadang $sukuCadang)
    {
        $data = $request->validate(['jumlah' => 'required|integer|min:1|max:10000', 'catat_belanja' => 'boolean']);
        DB::transaction(function () use ($data, $sukuCadang, $request) {
            $sukuCadang->ubahStok($data['jumlah'], 'masuk');
            if (! empty($data['catat_belanja']) && $sukuCadang->harga_modal > 0) {
                Pengeluaran::create([
                    'tanggal' => now()->toDateString(), 'kategori' => Pengeluaran::BELANJA_STOK, 'jumlah' => $data['jumlah'] * $sukuCadang->harga_modal,
                    'keterangan' => "{$data['jumlah']} {$sukuCadang->satuan} {$sukuCadang->nama}", 'user_id' => $request->user()->id,
                ]);
            }
        });

        return response()->json(['message' => "Stok {$sukuCadang->nama} bertambah {$data['jumlah']}.", 'data' => $this->sesuaiPeran($sukuCadang->fresh())]);
    }

    /** 50 perubahan stok terakhir: kapan, berapa, oleh siapa, untuk booking mana. */
    public function mutasi(SukuCadang $sukuCadang)
    {
        return response()->json([
            'data' => $sukuCadang->mutasi()->with(['user:id,name', 'booking:id,kode'])->latest('id')->limit(50)->get()
                ->map(fn ($m) => [
                    'id' => $m->id,
                    'jenis' => $m->jenis,
                    'jumlah' => $m->jumlah,
                    'stok_akhir' => $m->stok_akhir,
                    'waktu' => $m->created_at->format('Y-m-d H:i'),
                    'oleh' => $m->user?->name,
                    'kode_booking' => $m->booking?->kode,
                ]),
        ]);
    }

    public function destroy(SukuCadang $sukuCadang)
    {
        if (DB::table('booking_suku_cadang')->where('suku_cadang_id', $sukuCadang->id)->exists()
            || $sukuCadang->mutasi()->whereNotNull('booking_id')->exists()) {
            return response()->json(['message' => 'Suku cadang ini tercatat di riwayat servis, jadi tidak bisa dihapus.'], 422);
        }
        $sukuCadang->delete();

        return response()->json(['message' => 'Suku cadang dihapus.']);
    }

    /** Harga modal hanya dikirim ke admin, tidak ke mekanik. */
    private function sesuaiPeran($data)
    {
        return request()->user()->isAdmin() ? $data->makeVisible('harga_modal') : $data;
    }

    private function validasi(Request $request, ?int $id = null): array
    {
        if (is_string($request->kode)) {
            $request->merge(['kode' => strtoupper(trim($request->kode))]);
        }
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('suku_cadangs', 'kode')->ignore($id)],
            'nama' => 'required|string|max:120',
            'kategori' => 'nullable|string|max:40',
            'cocok' => 'nullable|string|max:100',
            'satuan' => 'required|string|max:20',
            'harga' => 'required|integer|min:0|max:1000000000',
            'harga_modal' => 'nullable|integer|min:0|max:1000000000',
            'stok' => 'required|integer|min:0|max:1000000',
            'stok_minimum' => 'required|integer|min:0|max:1000000',
        ], ['kode.unique' => 'Kode suku cadang sudah dipakai.']);
        if (array_key_exists('kategori', $data)) {
            $data['kategori'] = $data['kategori'] ?: 'Lainnya';
        }
        if (array_key_exists('harga_modal', $data)) {
            $data['harga_modal'] = (int) $data['harga_modal'];
        }

        return $data;
    }
}
