<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Pengeluaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class LaporanController extends Controller
{
    /**
     * Laporan bulanan: ?bulan=2026-12
     * Uang (pendapatan, modal, komisi, laba) dihitung menurut TANGGAL BAYAR.
     * Pekerjaan (jumlah servis, layanan, suku cadang, rating) dihitung menurut TANGGAL SERVIS.
     */
    public function index(Request $request)
    {
        $request->validate(['bulan' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);
        $awal = Carbon::createFromFormat('Y-m-d', ($request->bulan ?: now()->format('Y-m')).'-01')->startOfDay();
        $akhir = $awal->copy()->endOfMonth();

        $relasi = ['layanans', 'sukuCadangs', 'mekanik', 'motor', 'user:id,name'];
        $semua = Booking::with($relasi)->whereDate('tanggal', '>=', $awal)->whereDate('tanggal', '<=', $akhir)
            ->orderBy('tanggal')->orderBy('jam')->get();
        $tuntas = $semua->whereIn('status', ['selesai', 'diambil']);
        $lunas = Booking::with($relasi)->where('status_bayar', 'lunas')->whereBetween('dibayar_at', [$awal, $akhir])->orderBy('dibayar_at')->get();
        $belum = $tuntas->where('status_bayar', '!=', 'lunas');

        // Modal suku cadang dari servis yang dibayar bulan ini, per booking
        $modal = DB::table('booking_suku_cadang')->whereIn('booking_id', $lunas->pluck('id'))->where('status', 'disetujui')
            ->groupBy('booking_id')->selectRaw('booking_id, sum(jumlah * harga_modal) as modal')->pluck('modal', 'booking_id');
        $modalLunas = (int) $lunas->sum(fn ($b) => $modal[$b->id] ?? 0);

        $komisi = (int) $lunas->sum('komisi');
        $keluar = Pengeluaran::whereDate('tanggal', '>=', $awal)->whereDate('tanggal', '<=', $akhir)
            ->groupBy('kategori')->selectRaw('kategori, sum(jumlah) as total')->orderByDesc('total')->pluck('total', 'kategori')->map(fn ($t) => (int) $t);
        $operasional = $keluar->except(Pengeluaran::BELANJA_STOK);
        $labaKotor = (int) $lunas->sum('total_biaya') - $modalLunas;

        $perHari = [];
        for ($d = $awal->copy(); $d->lte($akhir); $d->addDay()) {
            $hari = $lunas->filter(fn ($b) => $b->dibayar_at->toDateString() === $d->toDateString());
            $perHari[] = ['tanggal' => $d->toDateString(), 'pendapatan' => (int) $hari->sum('total_biaya'), 'jumlah' => $hari->count()];
        }

        $layanan = [];
        foreach ($tuntas as $b) {
            foreach ($b->layanans as $l) {
                $layanan[$l->nama] ??= ['nama' => $l->nama, 'jumlah' => 0, 'pendapatan' => 0];
                $layanan[$l->nama]['jumlah']++;
                $layanan[$l->nama]['pendapatan'] += $l->pivot->harga;
            }
        }
        $part = [];
        foreach ($tuntas as $b) {
            foreach ($b->sukuCadangs->where('pivot.status', 'disetujui') as $s) {
                $part[$s->nama] ??= ['nama' => $s->nama, 'jumlah' => 0, 'pendapatan' => 0];
                $part[$s->nama]['jumlah'] += $s->pivot->jumlah;
                $part[$s->nama]['pendapatan'] += $s->pivot->jumlah * $s->pivot->harga;
            }
        }
        // Dikelompokkan menurut id karena nama bisa kembar. Yang dibayar bulan ini ikut walau servisnya bulan lalu.
        $mekanik = $tuntas->concat($lunas)->unique('id')->groupBy(fn ($b) => (int) $b->mekanik_id)
            ->map(fn ($g, $id) => ['nama' => $g->first()->mekanik->nama ?? 'Belum ditentukan',
                'jumlah' => $tuntas->where('mekanik_id', $id ?: null)->count(),
                'pendapatan' => (int) $tuntas->where('mekanik_id', $id ?: null)->sum('total_jasa'),
                'komisi' => (int) $lunas->where('mekanik_id', $id ?: null)->sum('komisi')])
            ->sortByDesc('jumlah')->values();
        $metode = collect(Booking::METODE_BAYAR)->map(fn ($m) => [
            'metode' => $m,
            'jumlah' => $lunas->where('metode_bayar', $m)->count(),
            'total' => (int) $lunas->where('metode_bayar', $m)->sum('total_biaya'),
        ]);

        return response()->json(['data' => [
            'bulan' => $awal->format('Y-m'),
            'ringkasan' => [
                'jumlah_booking' => $semua->count(),
                'servis_selesai' => $tuntas->count(),
                'dibatalkan' => $semua->where('status', 'dibatalkan')->count(),
                'pendapatan_jasa' => (int) $lunas->sum('total_jasa'),
                'pendapatan_part' => (int) $lunas->sum('total_part'),
                'potongan' => (int) $lunas->sum('potongan'),
                'pendapatan_total' => (int) $lunas->sum('total_biaya'),
                'modal_part' => $modalLunas,
                'laba_kotor' => $labaKotor,
                'komisi' => $komisi,
                'operasional' => (int) $operasional->sum(),
                'belanja_stok' => (int) ($keluar[Pengeluaran::BELANJA_STOK] ?? 0),
                'laba_bersih' => $labaKotor - $komisi - (int) $operasional->sum(),
                'belum_dibayar' => (int) $belum->sum('total_biaya'),
                'rating_rata' => round((float) $tuntas->whereNotNull('rating')->avg('rating'), 1),
            ],
            'per_hari' => $perHari,
            'pengeluaran' => $operasional->map(fn ($total, $kategori) => ['kategori' => $kategori, 'total' => $total])->values(),
            'layanan' => collect($layanan)->sortByDesc('jumlah')->values(),
            'suku_cadang' => collect($part)->sortByDesc('pendapatan')->values(),
            'mekanik' => $mekanik,
            'metode_bayar' => $metode,
            // yang dibayar bulan ini, ditambah servis bulan ini yang belum dibayar
            'transaksi' => $lunas->concat($belum)->values()->map(fn ($b) => [
                'kode' => $b->kode,
                'tanggal' => $b->tanggal->toDateString(),
                'tanggal_bayar' => $b->dibayar_at?->toDateString(),
                'pelanggan' => $b->user->name ?? '-',
                'motor' => trim(($b->motor->merek ?? '').' '.($b->motor->tipe ?? '')).' • '.($b->motor->plat_nomor ?? ''),
                'mekanik' => $b->mekanik->nama ?? '-',
                'jasa' => $b->total_jasa,
                'part' => $b->total_part,
                'potongan' => (int) $b->potongan,
                'total' => (int) $b->total_biaya,
                'modal' => (int) ($modal[$b->id] ?? 0),
                'komisi' => $b->komisi,
                'laba' => (int) $b->total_biaya - (int) ($modal[$b->id] ?? 0) - $b->komisi,
                'status_bayar' => $b->status_bayar,
                'metode_bayar' => $b->metode_bayar,
            ]),
        ]]);
    }
}
