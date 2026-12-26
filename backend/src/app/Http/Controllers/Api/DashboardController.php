<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Mekanik;
use App\Models\ResetPassword;
use App\Models\SukuCadang;
use App\Models\User;
use App\Support\PengingatServis;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const TUNTAS = ['selesai', 'diambil'];

    public function index()
    {
        $hariIni = now()->toDateString();

        $perStatus = Booking::whereDate('tanggal', $hariIni)
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        // Uang yang diterima 7 hari terakhir, menurut tanggal pembayaran
        $grafik = [];
        for ($i = 6; $i >= 0; $i--) {
            $tgl = now()->subDays($i)->toDateString();
            $q = Booking::whereDate('dibayar_at', $tgl)->where('status_bayar', 'lunas');
            $grafik[] = [
                'tanggal' => $tgl,
                'pendapatan' => (int) (clone $q)->sum('total_biaya'),
                'jumlah' => (int) (clone $q)->count(),
            ];
        }

        // Layanan paling sering dipesan
        $terlaris = DB::table('booking_layanan')
            ->join('bookings', 'bookings.id', '=', 'booking_layanan.booking_id')
            ->join('layanans', 'layanans.id', '=', 'booking_layanan.layanan_id')
            ->where('bookings.status', '!=', 'dibatalkan')
            ->groupBy('layanans.id', 'layanans.nama')
            ->select('layanans.nama', DB::raw('count(*) as jumlah'))
            ->orderByDesc('jumlah')
            ->limit(5)
            ->get()
            ->map(fn ($r) => ['nama' => $r->nama, 'jumlah' => (int) $r->jumlah]);

        $ulasan = Booking::whereNotNull('rating');

        return response()->json([
            'data' => [
                'tanggal' => $hariIni,
                'booking_hari_ini' => (int) $perStatus->sum(),
                'menunggu' => (int) ($perStatus['menunggu'] ?? 0),
                'dikerjakan' => (int) ($perStatus['dikerjakan'] ?? 0),
                'selesai' => (int) (($perStatus['selesai'] ?? 0) + ($perStatus['diambil'] ?? 0)),
                'pendapatan_hari_ini' => (int) Booking::whereDate('dibayar_at', $hariIni)->where('status_bayar', 'lunas')->sum('total_biaya'),
                'pendapatan_bulan_ini' => (int) Booking::whereYear('dibayar_at', now()->year)
                    ->whereMonth('dibayar_at', now()->month)->where('status_bayar', 'lunas')->sum('total_biaya'),
                'reset_menunggu' => ResetPassword::berlaku()->count(),
                'belum_dibayar' => Booking::whereIn('status', self::TUNTAS)->where('status_bayar', '!=', 'lunas')->count(),
                'tagihan_belum_dibayar' => (int) Booking::whereIn('status', self::TUNTAS)->where('status_bayar', '!=', 'lunas')->sum('total_biaya'),
                'perlu_diingatkan' => PengingatServis::daftar()->whereNull('diingatkan_at')->count(),
                'jumlah_stok_menipis' => SukuCadang::whereColumn('stok', '<=', 'stok_minimum')->count(),
                'stok_menipis' => SukuCadang::whereColumn('stok', '<=', 'stok_minimum')->orderBy('stok')->limit(5)->get(['id', 'nama', 'stok', 'stok_minimum', 'satuan']),
                'mekanik' => Mekanik::where('aktif', true)->orderBy('nama')
                    ->withCount(['bookings as servis_hari_ini' => fn ($q) => $q->whereDate('tanggal', $hariIni)->where('status', '!=', 'dibatalkan'),
                        'bookings as sedang_dikerjakan' => fn ($q) => $q->where('status', 'dikerjakan')])
                    ->get(['id', 'nama', 'spesialis']),
                'total_pelanggan' => User::where('role', 'pelanggan')->count(),
                'grafik' => $grafik,
                'layanan_terlaris' => $terlaris,
                'rating_rata' => round((float) (clone $ulasan)->avg('rating'), 1),
                'jumlah_ulasan' => (clone $ulasan)->count(),
                'ulasan_terbaru' => (clone $ulasan)->with('user:id,name')->latest('updated_at')->limit(3)->get()
                    ->map(fn ($b) => ['nama' => $b->user->name ?? '-', 'rating' => $b->rating, 'ulasan' => $b->ulasan]),
            ],
        ]);
    }
}
