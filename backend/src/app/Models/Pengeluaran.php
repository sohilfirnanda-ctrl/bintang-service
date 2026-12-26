<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengeluaran extends Model
{
    /** Belanja stok dicatat terpisah: modal part baru mengurangi laba saat part terpakai, jadi tidak dihitung dua kali. */
    public const BELANJA_STOK = 'Belanja Stok';

    public const KATEGORI = ['Gaji', 'Sewa', 'Listrik & Air', 'Internet & Pulsa', 'Peralatan', self::BELANJA_STOK, 'Lainnya'];

    protected $table = 'pengeluarans';

    protected $fillable = ['tanggal', 'kategori', 'jumlah', 'keterangan', 'user_id'];

    protected $casts = ['tanggal' => 'date:Y-m-d', 'jumlah' => 'integer'];
}
