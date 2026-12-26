<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

/** Foto kerusakan (dari pelanggan) atau foto hasil servis (dari bengkel). */
class BookingFoto extends Model
{
    public const JENIS = ['keluhan', 'hasil'];

    public const MAKS_PER_JENIS = 5;

    protected $table = 'booking_fotos';

    protected $fillable = ['booking_id', 'user_id', 'jenis', 'path'];

    protected $casts = ['user_id' => 'integer'];

    protected $hidden = ['path'];

    protected $appends = ['url'];

    /** Foto baru atau terhapus ikut menaikkan revisi booking, supaya aplikasi lain langsung diperbarui. */
    protected static function booted(): void
    {
        $naikkan = fn (BookingFoto $foto) => $foto->booking()->increment('revisi');
        static::created($naikkan);
        static::deleted($naikkan);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Alamat foto bertanda tangan, berlaku 1 sampai 2 jam. File disimpan di folder privat,
     * jadi foto tidak bisa dibuka hanya dengan menebak nomornya.
     */
    public function getUrlAttribute(): string
    {
        return URL::temporarySignedRoute('foto.lihat', now()->startOfHour()->addHours(2), ['foto' => $this->id], absolute: false);
    }
}
