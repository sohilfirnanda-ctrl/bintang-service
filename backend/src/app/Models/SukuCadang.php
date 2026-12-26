<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SukuCadang extends Model
{
    protected $table = 'suku_cadangs';

    protected $fillable = ['kode', 'nama', 'kategori', 'cocok', 'satuan', 'harga', 'harga_modal', 'stok', 'stok_minimum'];

    protected $casts = [
        'harga' => 'integer',
        'harga_modal' => 'integer',
        'stok' => 'integer',
        'stok_minimum' => 'integer',
    ];

    protected $appends = ['menipis'];

    /** Harga modal hanya untuk admin (ditampilkan lewat makeVisible di controller admin). */
    protected $hidden = ['harga_modal'];

    public function getMenipisAttribute(): bool
    {
        return $this->stok <= $this->stok_minimum;
    }

    public function mutasi()
    {
        return $this->hasMany(StokMutasi::class);
    }

    /** Satu-satunya jalan mengubah stok, supaya setiap perubahan selalu tercatat di riwayat. */
    public function ubahStok(int $jumlah, string $jenis, ?int $bookingId = null): void
    {
        DB::transaction(function () use ($jumlah, $jenis, $bookingId) {
            $this->increment('stok', $jumlah);
            $this->refresh();
            $this->mutasi()->create([
                'user_id' => Auth::id(),
                'booking_id' => $bookingId,
                'jenis' => $jenis,
                'jumlah' => $jumlah,
                'stok_akhir' => $this->stok,
            ]);
        });
    }
}
