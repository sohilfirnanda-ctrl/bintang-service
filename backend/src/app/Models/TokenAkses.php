<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Token login satu perangkat. Yang disimpan hanya hash SHA-256-nya. */
class TokenAkses extends Model
{
    public const MASA_BERLAKU_HARI = 7;

    protected $table = 'token_akses';

    protected $fillable = ['user_id', 'token', 'kedaluwarsa_at', 'dipakai_at'];

    protected $casts = ['kedaluwarsa_at' => 'datetime', 'dipakai_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
