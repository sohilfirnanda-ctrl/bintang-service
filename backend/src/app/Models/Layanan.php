<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Layanan extends Model
{
    protected $table = 'layanans';

    protected $fillable = ['nama', 'kategori', 'deskripsi', 'harga', 'estimasi_menit', 'aktif'];

    protected $casts = [
        'harga' => 'integer',
        'estimasi_menit' => 'integer',
        'aktif' => 'boolean',
    ];
}
