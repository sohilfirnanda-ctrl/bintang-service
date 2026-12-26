<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Motor extends Model
{
    use SoftDeletes; // dihapus = diarsipkan, riwayat servis tetap ada

    protected $fillable = ['user_id', 'plat_nomor', 'merek', 'tipe', 'tahun', 'kilometer_terakhir'];

    protected $hidden = ['diingatkan_at']; // hanya dipakai admin di halaman pengingat

    protected $casts = [
        'tahun' => 'integer',
        'kilometer_terakhir' => 'integer',
        'diingatkan_at' => 'datetime:Y-m-d H:i',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }
}
