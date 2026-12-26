<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingFoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class FotoController extends Controller
{
    /** Pelanggan mengirim foto keluhan, admin/mekanik mengirim foto hasil servis. */
    public function store(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(BookingFoto::JENIS)],
            'foto' => 'required|file|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'foto.uploaded' => 'Foto gagal diunggah. Coba foto yang ukurannya lebih kecil.',
            'foto.image' => 'File harus berupa foto.',
            'foto.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $user = $request->user();
        if ($data['jenis'] === 'keluhan') {
            abort_if((int) $booking->user_id !== (int) $user->id, 403, 'Foto keluhan hanya bisa dikirim pemilik booking.');
            $boleh = ['menunggu', 'dikerjakan'];
        } else {
            abort_unless($user->isAdmin() || $booking->dikerjakanOleh($user), 403, 'Foto hasil servis hanya bisa dikirim bengkel.');
            $boleh = ['dikerjakan', 'selesai'];
        }
        if (! in_array($booking->status, $boleh)) {
            return response()->json(['message' => 'Foto tidak bisa ditambahkan pada status ini.'], 422);
        }
        if ($booking->fotos()->where('jenis', $data['jenis'])->count() >= BookingFoto::MAKS_PER_JENIS) {
            return response()->json(['message' => 'Maksimal '.BookingFoto::MAKS_PER_JENIS.' foto.'], 422);
        }

        $booking->fotos()->create([
            'user_id' => $user->id,
            'jenis' => $data['jenis'],
            'path' => $request->file('foto')->store('foto-servis', 'local'),
        ]);

        return response()->json(['message' => 'Foto ditambahkan.', 'data' => $booking->fresh(Booking::RELASI)], 201);
    }

    /** Foto hanya bisa dihapus pengirimnya atau admin, selama booking belum ditutup. */
    public function destroy(Request $request, BookingFoto $foto)
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || (int) $foto->user_id === (int) $user->id, 403, 'Akses ditolak.');

        $booking = $foto->booking;
        if (in_array($booking->status, ['diambil', 'dibatalkan'])) {
            return response()->json(['message' => 'Booking sudah ditutup, foto tidak bisa dihapus.'], 422);
        }
        Storage::disk('local')->delete($foto->path);
        $foto->delete();

        return response()->json(['message' => 'Foto dihapus.', 'data' => $booking->fresh(Booking::RELASI)]);
    }

    /** Menampilkan file foto (alamatnya bertanda tangan, lihat BookingFoto::getUrlAttribute). */
    public function lihat(BookingFoto $foto)
    {
        abort_unless(Storage::disk('local')->exists($foto->path), 404, 'Foto tidak ditemukan.');

        return Storage::disk('local')->response($foto->path, null, [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
