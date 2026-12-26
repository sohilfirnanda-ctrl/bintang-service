<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Mekanik;
use App\Models\Pengaturan;
use App\Models\SukuCadang;
use App\Support\JadwalBengkel;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    private function kapasitas(): int
    {
        return max(1, (int) Pengaturan::ambil('kapasitas_per_jam'));
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $query = Booking::untuk($user)->with(Booking::RELASI)->orderByDesc('tanggal')->orderByDesc('jam');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->tanggal);
        }
        if ($request->filled('bayar')) {
            $query->where('status_bayar', $request->bayar);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function show(Request $request, Booking $booking)
    {
        $this->pastikanAkses($request, $booking);

        return response()->json(['data' => $booking->load(Booking::RELASI)]);
    }

    /**
     * Memeriksa jadwal untuk booking baru maupun ubah jadwal.
     * Mengembalikan pesan kesalahan, atau null jika jadwal bisa dipakai.
     */
    private function masalahJadwal(string $tanggal, string $jam, int $motorId, ?int $kecuali = null): ?string
    {
        $tgl = Carbon::parse($tanggal);
        if ($alasan = JadwalBengkel::alasanTutup($tgl)) {
            return $alasan.' Pilih tanggal lain.';
        }
        if ($tgl->copy()->setTimeFromTimeString($jam)->isPast()) {
            return "Jam $jam hari ini sudah lewat. Pilih jam lain.";
        }

        $lain = Booking::whereDate('tanggal', $tanggal)->when($kecuali, fn ($q) => $q->where('id', '!=', $kecuali));
        if ((clone $lain)->where('motor_id', $motorId)->whereIn('status', ['menunggu', 'dikerjakan'])->exists()) {
            return 'Motor ini sudah punya booking aktif di tanggal tersebut.';
        }
        if ((clone $lain)->where('jam', $jam)->where('status', '!=', 'dibatalkan')->count() >= $this->kapasitas()) {
            return "Slot jam $jam sudah penuh. Pilih jam lain.";
        }

        return null;
    }

    private function aturanJadwal(): array
    {
        return [
            'tanggal' => 'required|date_format:Y-m-d|after_or_equal:today|before_or_equal:'.now()->addDays(JadwalBengkel::MAKS_HARI)->toDateString(),
            'jam' => ['required', Rule::in(JadwalBengkel::SLOT)],
        ];
    }

    private const PESAN_JADWAL = [
        'tanggal.after_or_equal' => 'Tanggal booking tidak boleh di masa lalu.',
        'tanggal.before_or_equal' => 'Booking paling jauh '.JadwalBengkel::MAKS_HARI.' hari ke depan.',
    ];

    /** Ketersediaan slot untuk tanggal tertentu. */
    public function slot(Request $request)
    {
        $request->validate(['tanggal' => 'required|date_format:Y-m-d']);
        $kapasitas = $this->kapasitas();
        $tanggal = Carbon::parse($request->tanggal);
        $tutup = JadwalBengkel::alasanTutup($tanggal);

        $terisi = Booking::whereDate('tanggal', $request->tanggal)
            ->where('status', '!=', 'dibatalkan')
            ->select('jam', DB::raw('count(*) as jumlah'))
            ->groupBy('jam')
            ->pluck('jumlah', 'jam');

        $data = collect(JadwalBengkel::SLOT)->map(fn ($jam) => [
            'jam' => $jam,
            'terisi' => (int) ($terisi[$jam] ?? 0),
            'sisa' => $tutup ? 0 : max(0, $kapasitas - (int) ($terisi[$jam] ?? 0)),
        ]);

        return response()->json([
            'data' => $data,
            'kapasitas' => $kapasitas,
            'tutup' => $tutup,
            'buka_berikutnya' => JadwalBengkel::bukaBerikutnya($tanggal),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'motor_id' => ['required', Rule::exists('motors', 'id')->where('user_id', $user->id)->whereNull('deleted_at')],
            ...$this->aturanJadwal(),
            'keluhan' => 'nullable|string|max:500',
            'kilometer' => 'nullable|integer|min:0|max:9999999',
            'layanan_ids' => 'required|array|min:1',
            'layanan_ids.*' => ['integer', 'distinct', Rule::exists('layanans', 'id')->where('aktif', true)],
        ], [
            'motor_id.exists' => 'Motor tidak ditemukan.',
            ...self::PESAN_JADWAL,
            'layanan_ids.required' => 'Pilih minimal satu layanan.',
            'layanan_ids.*.exists' => 'Ada layanan yang sudah tidak tersedia. Muat ulang katalog.',
        ]);

        // Jadwal dicek di dalam transaksi supaya cek dan simpan menjadi satu kesatuan
        $masalah = null;
        $booking = DB::transaction(function () use ($data, $user, &$masalah) {
            if ($masalah = $this->masalahJadwal($data['tanggal'], $data['jam'], (int) $data['motor_id'])) {
                return null;
            }

            return Booking::buat($user->id, $data);
        });

        if (! $booking) {
            return response()->json(['message' => $masalah], 422);
        }

        return response()->json(['message' => 'Booking berhasil dibuat.', 'data' => $booking->load(Booking::RELASI)], 201);
    }

    /** Pelanggan (atau admin) mengubah jadwal selama servis belum dimulai. */
    public function ubahJadwal(Request $request, Booking $booking)
    {
        $user = $request->user();
        abort_if(! $user->isAdmin() && (int) $booking->user_id !== (int) $user->id, 403, 'Akses ditolak.');
        $data = $request->validate($this->aturanJadwal(), self::PESAN_JADWAL);

        if ($booking->status !== 'menunggu') {
            return response()->json(['message' => 'Jadwal hanya bisa diubah sebelum servis dimulai.'], 422);
        }

        $masalah = DB::transaction(function () use ($data, $booking) {
            $masalah = $this->masalahJadwal($data['tanggal'], $data['jam'], (int) $booking->motor_id, $booking->id);
            if (! $masalah) {
                $booking->update($data);
            }

            return $masalah;
        });
        if ($masalah) {
            return response()->json(['message' => $masalah], 422);
        }

        return response()->json(['message' => 'Jadwal berhasil diubah.', 'data' => $booking->load(Booking::RELASI)]);
    }

    /**
     * Keputusan atas suku cadang tambahan. Pelanggan boleh menyetujui atau menolak.
     * Admin/mekanik hanya boleh mencatat persetujuan yang diberikan pelanggan secara langsung.
     */
    public function persetujuan(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'setuju' => 'required|boolean',
            'pivot_ids' => 'nullable|array',
            'pivot_ids.*' => 'integer',
        ]);
        $user = $request->user();
        if ((int) $booking->user_id !== (int) $user->id) {
            $this->pastikanPengerja($request, $booking);
            abort_unless($data['setuju'], 403, 'Hanya pelanggan yang bisa menolak. Hapus suku cadang jika batal dipakai.');
        }
        if ($booking->terkunci()) {
            return response()->json(['message' => 'Booking ini sudah lunas atau ditutup.'], 422);
        }

        $jumlah = DB::transaction(function () use ($data, $booking, $user) {
            $baris = DB::table('booking_suku_cadang')->where('booking_id', $booking->id)->where('status', 'menunggu')
                ->when($data['pivot_ids'] ?? null, fn ($q, $ids) => $q->whereIn('id', $ids))->get();
            foreach ($baris as $b) {
                DB::table('booking_suku_cadang')->where('id', $b->id)->update([
                    'status' => $data['setuju'] ? 'disetujui' : 'ditolak',
                    'diputuskan_oleh' => $user->id,
                    'diputuskan_at' => now(),
                ]);
                if (! $data['setuju']) {
                    SukuCadang::findOrFail($b->suku_cadang_id)->ubahStok($b->jumlah, 'kembali', $booking->id);
                }
            }
            if ($baris->isNotEmpty()) {
                $booking->hitungUlangTotal();
            }

            return $baris->count();
        });
        if (! $jumlah) {
            return response()->json(['message' => 'Tidak ada suku cadang yang menunggu persetujuan.'], 422);
        }

        return response()->json([
            'message' => $data['setuju'] ? 'Suku cadang disetujui.' : 'Suku cadang ditolak dan tidak akan dipasang.',
            'data' => $booking->load(Booking::RELASI),
        ]);
    }

    /** Pelanggan membatalkan booking yang masih menunggu. */
    public function batal(Request $request, Booking $booking)
    {
        $user = $request->user();
        abort_if(! $user->isAdmin() && (int) $booking->user_id !== (int) $user->id, 403, 'Akses ditolak.');

        if ($booking->status !== 'menunggu') {
            return response()->json(['message' => 'Booking yang sudah diproses tidak bisa dibatalkan.'], 422);
        }

        $booking->batalkan();

        return response()->json(['message' => 'Booking dibatalkan.', 'data' => $booking->load(Booking::RELASI)]);
    }

    /**
     * Admin mengubah status servis, mekanik, catatan, dan potongan harga.
     * Mekanik hanya boleh mengambil tugas, menulis catatan, dan menandai selesai.
     */
    public function ubahStatus(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Booking::STATUS)],
            'catatan_mekanik' => 'nullable|string|max:1000',
            'mekanik_id' => 'nullable|integer|exists:mekaniks,id',
            'potongan' => 'nullable|integer|min:0',
        ]);

        $user = $request->user();
        if ($user->isMekanik()) {
            $this->pastikanAkses($request, $booking);
            abort_unless(in_array($data['status'], ['dikerjakan', 'selesai']), 403, 'Hanya admin yang bisa melakukan ini.');
            unset($data['potongan']);
            $data['mekanik_id'] = $user->mekanik->id;
        }

        $masalah = $this->masalahAlur($booking, $data['status'])
            ?? $this->masalahPotongan($booking, $data['potongan'] ?? null);
        if ($masalah) {
            return response()->json(['message' => $masalah], 422);
        }
        if ($data['status'] === 'dibatalkan' && $booking->status !== 'dibatalkan') {
            $booking->batalkan();

            return response()->json(['message' => 'Booking dibatalkan.', 'data' => $booking->load(Booking::RELASI)]);
        }
        if ($masalah = $this->masalahMekanik($booking, $data['status'], $data['mekanik_id'] ?? null)) {
            return response()->json(['message' => $masalah], 422);
        }

        $this->terapkanStatus($booking, $data);

        return response()->json([
            'message' => 'Status diubah menjadi '.$booking->status.'.',
            'data' => $booking->load(Booking::RELASI),
        ]);
    }

    /** Apakah status boleh berpindah? Status yang sama berarti hanya menyimpan catatan, mekanik, atau potongan. */
    private function masalahAlur(Booking $booking, string $ke): ?string
    {
        if ($ke === $booking->status) {
            return null;
        }
        if (! in_array($ke, Booking::ALUR[$booking->status])) {
            return "Status tidak bisa diubah dari {$booking->status} ke $ke.";
        }

        return match (true) {
            $ke === 'dikerjakan' && $booking->status_bayar === 'lunas' => 'Booking sudah lunas, tidak bisa dikerjakan ulang. Buat booking baru.',
            $ke === 'selesai' && $booking->total_menunggu > 0 => 'Masih ada suku cadang yang menunggu persetujuan pelanggan.',
            $ke === 'diambil' && $booking->status_bayar !== 'lunas' => 'Motor belum bisa diambil: pembayaran belum lunas.',
            default => null,
        };
    }

    private function masalahPotongan(Booking $booking, ?int $potongan): ?string
    {
        if ($potongan === null || $potongan === $booking->potongan) {
            return null;
        }
        if ($booking->terkunci()) {
            return 'Potongan tidak bisa diubah setelah lunas atau ditutup.';
        }

        return $potongan > $booking->total_jasa + $booking->total_part ? 'Potongan tidak boleh melebihi total biaya.' : null;
    }

    private function masalahMekanik(Booking $booking, string $ke, ?int $mekanik): ?string
    {
        if (! ($mekanik ?? $booking->mekanik_id)) {
            return in_array($ke, ['dikerjakan', 'selesai', 'diambil']) ? 'Pilih mekanik yang mengerjakan terlebih dahulu.' : null;
        }
        if ($mekanik === null || $mekanik === $booking->mekanik_id) {
            return null;
        }
        if ($booking->terkunci()) { // komisi sudah dihitung untuk mekanik yang lama
            return 'Mekanik tidak bisa diganti setelah lunas atau ditutup.';
        }

        return Mekanik::whereKey($mekanik)->where('aktif', true)->exists() ? null : 'Mekanik ini sudah tidak aktif.';
    }

    /** Menyimpan status beserta jamnya, lalu memperbarui data motor saat servis selesai. */
    private function terapkanStatus(Booking $booking, array $data): void
    {
        $berubah = $data['status'] !== $booking->status;
        $booking->fill(array_intersect_key($data, array_flip(['status', 'catatan_mekanik'])));
        $booking->mekanik_id = $data['mekanik_id'] ?? $booking->mekanik_id;
        $booking->potongan = $data['potongan'] ?? $booking->potongan;

        if ($berubah && $booking->status === 'dikerjakan') {
            $booking->waktu_selesai = null; // dikerjakan ulang
        }
        $kolom = 'waktu_'.$booking->status;
        if ($berubah && in_array($booking->status, ['dikerjakan', 'selesai', 'diambil']) && ! $booking->$kolom) {
            $booking->$kolom = now();
        }
        $booking->hitungUlangTotal();

        if ($berubah && $booking->status === 'selesai') {
            $motor = $booking->motor;
            $motor->kilometer_terakhir = max((int) $motor->kilometer_terakhir, (int) $booking->kilometer);
            $motor->diingatkan_at = null; // hitungan pengingat dimulai lagi dari awal
            $motor->save();
        }
    }

    /**
     * Admin atau mekanik menambahkan satu atau beberapa suku cadang sekaligus (stok berkurang otomatis).
     * Jika satu barang saja stoknya kurang, tidak ada yang ditambahkan.
     */
    public function tambahPart(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'items' => 'required_without:suku_cadang_id|array|min:1|max:30',
            'items.*.suku_cadang_id' => 'required|integer|distinct|exists:suku_cadangs,id',
            'items.*.jumlah' => 'required|integer|min:1|max:100',
            'suku_cadang_id' => 'required_without:items|integer|exists:suku_cadangs,id',
            'jumlah' => 'required_with:suku_cadang_id|integer|min:1|max:100',
        ], ['items.required_without' => 'Pilih minimal satu suku cadang.']);
        $this->pastikanPengerja($request, $booking);

        if ($booking->terkunci()) {
            return response()->json(['message' => 'Booking ini sudah ditutup, suku cadang tidak bisa diubah.'], 422);
        }

        $jumlah = collect($data['items'] ?? [$data])->mapWithKeys(fn ($x) => [(int) $x['suku_cadang_id'] => (int) $x['jumlah']]);

        return DB::transaction(function () use ($jumlah, $booking) {
            $parts = SukuCadang::lockForUpdate()->findMany($jumlah->keys());
            foreach ($parts as $part) {
                if ($part->stok < $jumlah[$part->id]) {
                    return response()->json(['message' => "Stok {$part->nama} tidak cukup (sisa {$part->stok} {$part->satuan})."], 422);
                }
            }

            foreach ($parts as $part) {
                $part->ubahStok(-$jumlah[$part->id], 'pakai', $booking->id);
                $booking->sukuCadangs()->attach($part->id, [
                    'jumlah' => $jumlah[$part->id],
                    'harga' => $part->harga,
                    'harga_modal' => $part->harga_modal,
                    'status' => 'menunggu', // masuk total setelah disetujui pelanggan
                ]);
            }
            $booking->hitungUlangTotal();
            $nama = $parts->count() === 1 ? $parts->first()->nama : $parts->count().' suku cadang';

            return response()->json(['message' => "$nama ditambahkan, menunggu persetujuan pelanggan.", 'data' => $booking->load(Booking::RELASI)]);
        });
    }

    /** Admin atau mekanik menghapus suku cadang dari booking (stok dikembalikan). */
    public function hapusPart(Request $request, Booking $booking, int $pivotId)
    {
        $this->pastikanPengerja($request, $booking);

        if ($booking->terkunci()) {
            return response()->json(['message' => 'Booking ini sudah ditutup, suku cadang tidak bisa diubah.'], 422);
        }

        return DB::transaction(function () use ($booking, $pivotId) {
            $baris = DB::table('booking_suku_cadang')->where('id', $pivotId)->where('booking_id', $booking->id)->where('status', '!=', 'ditolak')->first();
            abort_if(! $baris, 404, 'Suku cadang tidak ditemukan di booking ini.');
            SukuCadang::findOrFail($baris->suku_cadang_id)->ubahStok($baris->jumlah, 'kembali', $booking->id);
            DB::table('booking_suku_cadang')->where('id', $pivotId)->delete();
            $booking->hitungUlangTotal();

            return response()->json(['message' => 'Suku cadang dihapus, stok dikembalikan.', 'data' => $booking->load(Booking::RELASI)]);
        });
    }

    /** Admin menerima pembayaran. */
    public function bayar(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'metode' => ['required', Rule::in(Booking::METODE_BAYAR)],
            'nominal' => 'nullable|integer|min:0',
        ]);

        if (! in_array($booking->status, ['selesai', 'diambil'])) {
            return response()->json(['message' => 'Pembayaran diterima setelah servis selesai.'], 422);
        }
        if ($booking->status_bayar === 'lunas') {
            return response()->json(['message' => 'Booking ini sudah lunas.'], 422);
        }

        $booking->hitungUlangTotal();
        if ($booking->total_menunggu > 0) {
            return response()->json(['message' => 'Masih ada suku cadang yang menunggu persetujuan pelanggan.'], 422);
        }
        $nominal = $data['metode'] === 'tunai' ? (int) ($data['nominal'] ?? 0) : $booking->total_biaya;
        if ($nominal < $booking->total_biaya) {
            return response()->json(['message' => 'Uang yang diterima kurang dari total tagihan.'], 422);
        }

        $booking->update([
            'status_bayar' => 'lunas',
            'metode_bayar' => $data['metode'],
            'nominal_bayar' => $nominal,
            'dibayar_at' => now(),
            'komisi' => (int) round($booking->total_jasa * ($booking->mekanik->komisi_persen ?? 0) / 100),
        ]);

        return response()->json([
            'message' => 'Pembayaran diterima.'.($nominal > $booking->total_biaya ? ' Kembalian Rp '.number_format($nominal - $booking->total_biaya, 0, ',', '.') : ''),
            'data' => $booking->load(Booking::RELASI),
        ]);
    }

    /** Pelanggan memberi rating & ulasan setelah servis selesai. */
    public function ulasan(Request $request, Booking $booking)
    {
        abort_if((int) $booking->user_id !== (int) $request->user()->id, 403, 'Akses ditolak.');

        if (! in_array($booking->status, ['selesai', 'diambil'])) {
            return response()->json(['message' => 'Ulasan bisa diberikan setelah servis selesai.'], 422);
        }

        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'ulasan' => 'nullable|string|max:500',
        ], ['rating.required' => 'Pilih jumlah bintang terlebih dahulu.']);

        $booking->update($data);

        return response()->json(['message' => 'Terima kasih atas ulasannya!', 'data' => $booking->load(Booking::RELASI)]);
    }

    private function pastikanAkses(Request $request, Booking $booking): void
    {
        $user = $request->user();
        abort_unless(Booking::untuk($user)->whereKey($booking->id)->exists(), 403, 'Akses ditolak.');
    }

    /** Suku cadang hanya boleh diubah admin atau mekanik yang mengerjakan. */
    private function pastikanPengerja(Request $request, Booking $booking): void
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $booking->dikerjakanOleh($user), 403, 'Booking ini bukan tugas Anda.');
    }
}
