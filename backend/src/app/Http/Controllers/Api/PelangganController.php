<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Support\Email;
use App\Support\NomorHp;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Buku pelanggan untuk admin. */
class PelangganController extends Controller
{
    /** ?q= mencari nama, nomor HP, atau plat motor. */
    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:60']);
        $q = trim((string) $request->q);
        $hp = preg_match('/^[\d\s+().-]+$/', $q) ? NomorHp::rapikan($q) : ''; // hanya jika yang diketik memang angka

        $data = User::where('role', 'pelanggan')
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w
                ->where('name', 'like', "%$q%")
                ->when(strlen($hp) >= 4, fn ($w) => $w->orWhere('no_hp', 'like', "%$hp%"))
                ->orWhereHas('motors', fn ($m) => $m->whereRaw("replace(plat_nomor, ' ', '') like ?", ['%'.str_replace(' ', '', strtoupper($q)).'%']))))
            ->with('motors:id,user_id,plat_nomor,merek,tipe,kilometer_terakhir')
            ->withCount(['bookings as jumlah_servis' => fn ($b) => $b->whereIn('status', ['selesai', 'diambil'])])
            ->withSum(['bookings as total_belanja' => fn ($b) => $b->where('status_bayar', 'lunas')], 'total_biaya')
            ->withMax(['bookings as servis_terakhir' => fn ($b) => $b->whereIn('status', ['selesai', 'diambil'])], 'tanggal')
            ->orderBy('name')->limit(200)->get()->map(fn ($u) => $this->ringkas($u));

        return response()->json(['data' => $data]);
    }

    public function show(User $pelanggan)
    {
        $this->pastikanPelanggan($pelanggan);
        $pelanggan->load('motors')->loadCount(['bookings as jumlah_servis' => fn ($b) => $b->whereIn('status', ['selesai', 'diambil'])])
            ->loadSum(['bookings as total_belanja' => fn ($b) => $b->where('status_bayar', 'lunas')], 'total_biaya')
            ->loadMax(['bookings as servis_terakhir' => fn ($b) => $b->whereIn('status', ['selesai', 'diambil'])], 'tanggal');

        return response()->json(['data' => $this->ringkas($pelanggan) + [
            'riwayat' => Booking::where('user_id', $pelanggan->id)->with(Booking::RELASI)->orderByDesc('tanggal')->orderByDesc('jam')->limit(50)->get(),
        ]]);
    }

    /** Mengubah data pelanggan, sekaligus membuatkan akun login jika email dan password diisi. */
    public function update(Request $request, User $pelanggan)
    {
        $this->pastikanPelanggan($pelanggan);
        Email::rapikanPermintaan($request);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'no_hp' => ['required', 'string', 'max:20', NomorHp::aturan()],
            'email' => [Rule::requiredIf($pelanggan->email !== null), 'nullable', 'required_with:password', 'email', 'max:100', Rule::unique('users', 'email')->ignore($pelanggan->id)],
            'password' => [Rule::requiredIf($pelanggan->email === null && $request->filled('email')), 'nullable', 'string', 'min:6'],
        ], [
            'email.unique' => 'Email sudah dipakai akun lain.',
            'email.required_with' => 'Isi email untuk akun login.',
            'email.required' => 'Email tidak boleh dikosongkan.',
            'password.required' => 'Isi password untuk akun login baru.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        $gantiPassword = ! empty($data['password']);
        if (! $gantiPassword) {
            unset($data['password']);
        }
        $pelanggan->update($data);
        if ($gantiPassword) {
            $pelanggan->tokens()->delete();
        }

        return response()->json(['message' => 'Data pelanggan disimpan.']);
    }

    private function ringkas(User $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'no_hp' => $u->no_hp,
            'email' => $u->email,
            'jumlah_servis' => (int) $u->jumlah_servis,
            'total_belanja' => (int) $u->total_belanja,
            'servis_terakhir' => $u->servis_terakhir ? substr($u->servis_terakhir, 0, 10) : null,
            'motors' => $u->motors,
        ];
    }

    private function pastikanPelanggan(User $u): void
    {
        abort_if($u->role !== 'pelanggan', 404, 'Pelanggan tidak ditemukan.');
    }
}
