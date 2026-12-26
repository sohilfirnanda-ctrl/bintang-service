<?php

namespace App\Models;

use App\Support\JadwalBengkel;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Booking extends Model
{
    public const STATUS = ['menunggu', 'dikerjakan', 'selesai', 'diambil', 'dibatalkan'];

    public const METODE_BAYAR = ['tunai', 'transfer', 'qris'];

    /** Alur status yang diperbolehkan. Status akhir (diambil, dibatalkan) tidak bisa diubah lagi. */
    public const ALUR = [
        'menunggu' => ['dikerjakan', 'dibatalkan'],
        'dikerjakan' => ['selesai', 'dibatalkan'],
        'selesai' => ['dikerjakan', 'diambil'],
        'diambil' => [],
        'dibatalkan' => [],
    ];

    /** Relasi yang selalu ikut dikirim ke aplikasi. */
    public const RELASI = ['motor', 'layanans', 'sukuCadangs', 'partDitolak', 'mekanik', 'user:id,name,no_hp', 'fotos'];

    protected $fillable = [
        'kode', 'user_id', 'motor_id', 'mekanik_id', 'tanggal', 'jam', 'keluhan',
        'kilometer', 'status', 'catatan_mekanik', 'total_biaya', 'potongan',
        'waktu_dikerjakan', 'waktu_selesai', 'waktu_diambil', 'rating', 'ulasan',
        'sumber', 'status_bayar', 'metode_bayar', 'nominal_bayar', 'dibayar_at', 'komisi',
    ];

    protected $hidden = ['komisi'];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'kilometer' => 'integer',
        'total_biaya' => 'integer',
        'potongan' => 'integer',
        'nominal_bayar' => 'integer',
        'rating' => 'integer',
        'mekanik_id' => 'integer',
        'revisi' => 'integer',
        'komisi' => 'integer',
        'waktu_dikerjakan' => 'datetime:Y-m-d H:i',
        'waktu_selesai' => 'datetime:Y-m-d H:i',
        'waktu_diambil' => 'datetime:Y-m-d H:i',
        'dibayar_at' => 'datetime:Y-m-d H:i',
        'created_at' => 'datetime:Y-m-d H:i',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    protected $appends = ['total_jasa', 'total_part', 'total_menunggu', 'perkiraan_selesai'];

    /** Setiap penyimpanan menaikkan revisi. Lebih teliti dari updated_at yang hanya sampai detik. */
    protected static function booted(): void
    {
        static::saving(fn (Booking $b) => $b->revisi = (int) $b->revisi + 1);
    }

    /** Kirim jam apa adanya (WIB), jangan diubah ke UTC. */
    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function motor()
    {
        return $this->belongsTo(Motor::class)->withTrashed(); // termasuk motor yang sudah diarsipkan
    }

    public function mekanik()
    {
        return $this->belongsTo(Mekanik::class);
    }

    public function fotos()
    {
        return $this->hasMany(BookingFoto::class)->orderBy('id');
    }

    /** Booking yang boleh dilihat pengguna: admin semua, mekanik tugasnya + antrean, pelanggan miliknya. */
    public function scopeUntuk($query, User $user)
    {
        if ($user->isAdmin()) {
            return $query;
        }
        if ($user->isMekanik()) {
            return $query->where(fn ($q) => $q->where('mekanik_id', $user->mekanik?->id ?? 0)
                ->orWhere(fn ($q) => $q->where('status', 'menunggu')->whereNull('mekanik_id')->whereDate('tanggal', '<=', now()->toDateString())));
        }

        return $query->where('user_id', $user->id);
    }

    public function dikerjakanOleh(User $user): bool
    {
        return $user->isMekanik() && $this->mekanik_id !== null && $this->mekanik_id === $user->mekanik?->id;
    }

    public function layanans()
    {
        return $this->belongsToMany(Layanan::class, 'booking_layanan')->withPivot('harga');
    }

    public function sukuCadangs()
    {
        return $this->belongsToMany(SukuCadang::class, 'booking_suku_cadang')
            ->withPivot('id', 'jumlah', 'harga', 'status', 'diputuskan_oleh')->withTimestamps()
            ->wherePivot('status', '!=', 'ditolak');
    }

    /** Suku cadang yang ditolak pelanggan. Disimpan sebagai catatan, tidak masuk biaya. */
    public function partDitolak()
    {
        return $this->belongsToMany(SukuCadang::class, 'booking_suku_cadang')
            ->withPivot('id', 'jumlah', 'harga')->wherePivot('status', 'ditolak');
    }

    public function getTotalJasaAttribute(): int
    {
        return (int) $this->layanans->sum(fn ($l) => $l->pivot->harga);
    }

    public function getTotalPartAttribute(): int
    {
        return $this->jumlahPart('disetujui');
    }

    /** Biaya suku cadang yang belum disetujui pelanggan (belum masuk total). */
    public function getTotalMenungguAttribute(): int
    {
        return $this->jumlahPart('menunggu');
    }

    private function jumlahPart(string $status): int
    {
        return (int) $this->sukuCadangs->filter(fn ($s) => $s->pivot->status === $status)
            ->sum(fn ($s) => $s->pivot->jumlah * $s->pivot->harga);
    }

    /** Dihitung dari jam mulai + estimasi layanan. Sebelum dikerjakan memakai jam booking. */
    public function getPerkiraanSelesaiAttribute(): ?string
    {
        if (! in_array($this->status, ['menunggu', 'dikerjakan'])) {
            return null;
        }
        $mulai = $this->waktu_dikerjakan ?? $this->tanggal->copy()->setTimeFromTimeString($this->jam);

        return JadwalBengkel::perkiraanSelesai($mulai, (int) $this->layanans->sum('estimasi_menit'))->format('Y-m-d H:i');
    }

    /** Sudah lunas atau ditutup: biaya, suku cadang, dan mekaniknya tidak boleh berubah lagi. */
    public function terkunci(): bool
    {
        return $this->status_bayar === 'lunas' || in_array($this->status, ['diambil', 'dibatalkan']);
    }

    /** total = jasa + suku cadang yang disetujui - potongan. Potongan tidak pernah melebihi biayanya. */
    public function hitungUlangTotal(): void
    {
        $this->load(['layanans', 'sukuCadangs']);
        $biaya = $this->total_jasa + $this->total_part;
        $this->potongan = min((int) $this->potongan, $biaya);
        $this->total_biaya = $biaya - $this->potongan;
        $this->save();
    }

    /** Menyimpan booking baru beserta layanannya. Harga layanan disalin supaya nota lama tidak berubah. */
    public static function buat(int $userId, array $data): self
    {
        $booking = self::create([
            'kode' => self::buatKode(),
            'user_id' => $userId,
            'motor_id' => $data['motor_id'],
            'tanggal' => $data['tanggal'],
            'jam' => $data['jam'],
            'keluhan' => $data['keluhan'] ?? null,
            'kilometer' => $data['kilometer'] ?? null,
            'status' => 'menunggu',
            'sumber' => $data['sumber'] ?? 'aplikasi',
        ]);
        foreach (Layanan::whereIn('id', $data['layanan_ids'])->get() as $l) {
            $booking->layanans()->attach($l->id, ['harga' => $l->harga]);
        }
        $booking->hitungUlangTotal();

        return $booking;
    }

    /** Batalkan booking: suku cadang yang sempat dicatat dikembalikan ke stok. */
    public function batalkan(): void
    {
        DB::transaction(function () {
            foreach ($this->sukuCadangs()->get() as $part) {
                $part->ubahStok($part->pivot->jumlah, 'kembali', $this->id);
            }
            $this->sukuCadangs()->detach();
            $this->status = 'dibatalkan';
            $this->hitungUlangTotal();
        });
    }

    public static function buatKode(): string
    {
        do {
            $kode = 'BS-'.now()->format('ymd').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
        } while (self::where('kode', $kode)->exists());

        return $kode;
    }
}
