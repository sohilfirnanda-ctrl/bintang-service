<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Motor;
use App\Models\Pengaturan;
use Illuminate\Support\Collection;

/**
 * Menentukan motor yang sudah waktunya servis.
 * Patokannya jarak hari sejak servis terakhir ATAU perkiraan kilometer yang ditempuh sejak itu.
 */
class PengingatServis
{
    /** Motor yang waktunya servis, paling terlambat lebih dulu. */
    public static function daftar(): Collection
    {
        $atur = Pengaturan::semua();
        $batasHari = max(1, (int) $atur['interval_hari']);
        $batasKm = max(1, (int) $atur['interval_km']);

        $servis = Booking::whereIn('status', ['selesai', 'diambil'])
            ->orderByDesc('tanggal')->get(['motor_id', 'tanggal', 'kilometer'])->groupBy('motor_id');
        $sedangBooking = Booking::whereIn('status', ['menunggu', 'dikerjakan'])->pluck('motor_id')->flip();

        return Motor::with('user:id,name,no_hp')->whereIn('id', $servis->keys())->get()
            ->reject(fn ($m) => $sedangBooking->has($m->id))
            ->map(function ($m) use ($servis, $batasHari, $batasKm) {
                $riwayat = $servis[$m->id];
                $hari = (int) $riwayat[0]->tanggal->diffInDays(now()->startOfDay());
                $km = self::perkiraanKm($riwayat, $hari);

                return [
                    'motor' => $m->only(['id', 'plat_nomor', 'merek', 'tipe', 'kilometer_terakhir']),
                    'pelanggan' => $m->user?->only(['id', 'name', 'no_hp']),
                    'servis_terakhir' => $riwayat[0]->tanggal->toDateString(),
                    'hari' => $hari,
                    'perkiraan_km' => $km,
                    'karena' => $hari >= $batasHari ? 'hari' : ($km !== null && $km >= $batasKm ? 'km' : null),
                    'diingatkan_at' => $m->diingatkan_at?->format('Y-m-d H:i'),
                    'nilai' => max($hari / $batasHari, ($km ?? 0) / $batasKm),
                ];
            })
            ->whereNotNull('karena')->sortByDesc('nilai')->values()
            ->map(fn ($x) => collect($x)->except('nilai')->all());
    }

    /**
     * Rata-rata km per hari dari servis pertama sampai terakhir, dikali lama sejak servis terakhir.
     * Null jika datanya belum cukup (butuh minimal dua servis dengan jarak 14 hari).
     */
    private static function perkiraanKm(Collection $riwayat, int $hari): ?int
    {
        $isi = $riwayat->whereNotNull('kilometer')->values();
        if ($isi->count() < 2) {
            return null;
        }
        $jarakHari = $isi->last()->tanggal->diffInDays($isi->first()->tanggal);
        $jarakKm = $isi->first()->kilometer - $isi->last()->kilometer;

        return $jarakHari >= 14 && $jarakKm > 0 ? (int) round($jarakKm / $jarakHari * $hari) : null;
    }
}
