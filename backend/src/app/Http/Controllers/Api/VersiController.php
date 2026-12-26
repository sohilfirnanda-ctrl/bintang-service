<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\ResetPassword;
use Illuminate\Http\Request;

/**
 * Penanda perubahan data yang sangat ringan.
 * Aplikasi menanyakan ini setiap beberapa detik; data lengkap baru diambil
 * kalau penandanya berubah. Jadi server tidak terbebani walau sering dicek.
 */
class VersiController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $q = Booking::untuk($user);

        // Revisi naik di setiap perubahan. Jumlah tiap status ikut dihitung karena
        // daftar yang boleh dilihat mekanik bisa bertambah atau berkurang.
        $bagian = [
            (int) (clone $q)->sum('revisi'),
            (clone $q)->selectRaw('status, count(*) as n')->groupBy('status')->orderBy('status')->pluck('n', 'status')->toJson(),
        ];
        if ($user->isAdmin()) {
            $bagian[] = ResetPassword::berlaku()->count();
        }

        return response()->json(['versi' => substr(md5(implode('|', $bagian)), 0, 12)]);
    }
}
