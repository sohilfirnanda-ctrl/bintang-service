<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResetPassword extends Model
{
    public const MASA_BERLAKU_MENIT = 30;

    public const MAKS_SALAH = 5;

    protected $fillable = ['user_id', 'kode', 'kedaluwarsa_at', 'dipakai_at', 'salah'];

    protected $casts = [
        'kedaluwarsa_at' => 'datetime:Y-m-d H:i',
        'dipakai_at' => 'datetime:Y-m-d H:i',
        'created_at' => 'datetime:Y-m-d H:i',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Kode yang masih bisa dipakai. */
    public function scopeBerlaku($q)
    {
        return $q->whereNull('dipakai_at')->where('kedaluwarsa_at', '>', now())->where('salah', '<', self::MAKS_SALAH);
    }
}
