<?php

namespace App\Models;

use App\Support\Email;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['name', 'email', 'no_hp', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Email selalu disimpan dengan huruf kecil. */
    protected function email(): Attribute
    {
        return Attribute::set(fn (?string $v) => $v === null ? null : Email::rapikan($v));
    }

    /** Mencari akun tanpa membedakan huruf besar dan kecil. */
    public static function dariEmail(string $email): ?self
    {
        return self::whereRaw('lower(email) = ?', [Email::rapikan($email)])->first();
    }

    public function motors()
    {
        return $this->hasMany(Motor::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function tokens()
    {
        return $this->hasMany(TokenAkses::class);
    }

    public function mekanik()
    {
        return $this->hasOne(Mekanik::class);
    }

    public function isMekanik(): bool
    {
        return $this->role === 'mekanik';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
