<?php

namespace App\Models;

use App\Support\GambarBengkel;
use App\Support\JadwalBengkel;
use Illuminate\Database\Eloquent\Model;

/** Pengaturan bengkel sederhana (kunci => nilai). */
class Pengaturan extends Model
{
    protected $table = 'pengaturans';

    protected $primaryKey = 'kunci';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['kunci', 'nilai'];

    public const BAWAAN = [
        'nama_bengkel' => 'Bintang Service',
        'alamat' => 'Jl. T. Nyak Arief No. 14, Banda Aceh',
        'no_wa' => '081200000001',
        'jam_operasional' => '08.00–17.00',
        'hari_buka' => '1,2,3,4,5,6', // 1 = Senin ... 7 = Minggu
        'interval_hari' => '60',   // pengingat servis: sekian hari sejak servis terakhir
        'interval_km' => '2500',   // atau sekian km
        'tanggal_libur' => '',         // contoh: 2027-01-01,2027-03-20
        'kapasitas_per_jam' => '3',
    ];

    public static function semua(): array
    {
        $tersimpan = static::pluck('nilai', 'kunci')->all();

        $hasil = array_merge(self::BAWAAN, array_intersect_key($tersimpan, self::BAWAAN));
        $hasil['jadwal_buka'] = JadwalBengkel::labelHari((string) $hasil['hari_buka']).', '.$hasil['jam_operasional'];

        foreach (GambarBengkel::JENIS as $jenis) {
            $hasil[$jenis.'_url'] = GambarBengkel::url($jenis, $tersimpan["gambar_$jenis"] ?? null);
        }

        return $hasil;
    }

    public static function ambil(string $kunci): ?string
    {
        return static::semua()[$kunci] ?? null;
    }
}
