<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mekanik extends Model
{
    protected $table = 'mekaniks';

    protected $fillable = ['nama', 'no_hp', 'spesialis', 'aktif', 'user_id', 'komisi_persen'];

    protected $hidden = ['komisi_persen']; // hanya untuk admin (makeVisible di MekanikController)

    protected $casts = ['aktif' => 'boolean', 'user_id' => 'integer', 'komisi_persen' => 'integer'];

    /** Akun login mekanik (boleh kosong). */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }
}
