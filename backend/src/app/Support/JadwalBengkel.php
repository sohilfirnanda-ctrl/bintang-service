<?php

namespace App\Support;

use App\Models\Pengaturan;
use Illuminate\Support\Carbon;

/** Aturan waktu bengkel: hari buka, tanggal libur, slot booking, dan perkiraan selesai. */
class JadwalBengkel
{
    /** Slot booking. Jam 12 tidak ada karena istirahat. */
    public const SLOT = ['08:00', '09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'];

    /** Jam kerja dalam sehari. */
    private const JAM_KERJA = [['08:00', '12:00'], ['13:00', '17:00']];

    /** Booking paling jauh sekian hari ke depan. */
    public const MAKS_HARI = 30;

    private const HARI = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    /** Alasan bengkel tutup pada tanggal itu, atau null jika buka. */
    public static function alasanTutup(Carbon $tanggal): ?string
    {
        $atur = once(fn () => Pengaturan::semua());

        if (in_array($tanggal->toDateString(), self::daftar($atur['tanggal_libur']), true)) {
            return 'Bengkel libur pada tanggal ini.';
        }
        if (! in_array((string) $tanggal->dayOfWeekIso, self::daftar($atur['hari_buka']), true)) {
            return 'Bengkel tutup setiap hari '.self::HARI[$tanggal->dayOfWeekIso].'.';
        }

        return null;
    }

    /** Hari buka terdekat setelah tanggal itu (dalam batas booking), atau null. */
    public static function bukaBerikutnya(Carbon $tanggal): ?string
    {
        $batas = now()->addDays(self::MAKS_HARI);
        for ($t = $tanggal->copy()->addDay(); $t->lte($batas); $t->addDay()) {
            if (! self::alasanTutup($t)) {
                return $t->toDateString();
            }
        }

        return null;
    }

    /**
     * Menambah lama pengerjaan dengan melewati jam istirahat, malam, dan hari libur.
     * Jika servis dimulai di luar jam kerja (lembur), waktunya dihitung langsung.
     */
    public static function perkiraanSelesai(Carbon $mulai, int $menit): Carbon
    {
        $t = $mulai->copy();
        if (self::alasanTutup($t) || $t->gte($t->copy()->setTimeFromTimeString('17:00'))) {
            return $t->addMinutes($menit);
        }

        for ($hari = 0; $hari < 60; $hari++) {
            if (! self::alasanTutup($t)) {
                foreach (self::JAM_KERJA as [$buka, $tutup]) {
                    $awal = $t->copy()->setTimeFromTimeString($buka)->max($t);
                    $akhir = $t->copy()->setTimeFromTimeString($tutup);
                    $tersedia = $awal->lt($akhir) ? (int) floor($awal->diffInMinutes($akhir)) : 0;
                    if ($tersedia > 0 && $menit <= $tersedia) {
                        return $awal->addMinutes($menit);
                    }
                    $menit -= $tersedia;
                }
            }
            $t->addDay()->startOfDay();
        }

        return $t;
    }

    /** Contoh: "Senin–Sabtu" atau "Senin, Rabu, Jumat". */
    public static function labelHari(string $hariBuka): string
    {
        $hari = array_map('intval', self::daftar($hariBuka));
        sort($hari);
        if (count($hari) === 7) {
            return 'Setiap hari';
        }
        $berurutan = count($hari) >= 3 && end($hari) - $hari[0] === count($hari) - 1;

        return $berurutan
            ? self::HARI[$hari[0]].'–'.self::HARI[end($hari)]
            : implode(', ', array_map(fn ($h) => self::HARI[$h], $hari));
    }

    private static function daftar(?string $nilai): array
    {
        return array_values(array_filter(explode(',', (string) $nilai), fn ($v) => $v !== ''));
    }
}
