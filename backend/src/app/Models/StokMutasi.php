<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/** Satu baris riwayat perubahan stok suku cadang. */
class StokMutasi extends Model
{
    protected $table = 'stok_mutasis';

    protected $fillable = ['suku_cadang_id', 'user_id', 'booking_id', 'jenis', 'jumlah', 'stok_akhir'];

    protected $casts = ['jumlah' => 'integer', 'stok_akhir' => 'integer'];

    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
}
