<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Support\GambarBengkel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Logo dan QRIS bengkel. Bisa dilihat tanpa login karena logo tampil di halaman masuk. */
class GambarController extends Controller
{
    public function lihat(string $jenis)
    {
        $lokasi = GambarBengkel::lokasi($jenis);
        abort_unless($lokasi !== null, 404, 'Gambar belum ada.');

        return Storage::disk('local')->response($lokasi, null, ['Cache-Control' => 'public, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function store(Request $request, string $jenis)
    {
        $request->validate(['gambar' => 'required|file|image|mimes:jpg,jpeg,png,webp|max:2048'], [
            'gambar.uploaded' => 'Gambar gagal diunggah. Coba yang ukurannya lebih kecil.',
            'gambar.*' => 'Gambar harus JPG, PNG, atau WEBP, maksimal 2 MB.',
        ]);
        GambarBengkel::simpan($jenis, $request->file('gambar'));

        return response()->json(['message' => 'Gambar disimpan.', 'data' => Pengaturan::semua()]);
    }

    public function destroy(string $jenis)
    {
        GambarBengkel::hapus($jenis);

        return response()->json(['message' => 'Gambar dihapus.', 'data' => Pengaturan::semua()]);
    }
}
