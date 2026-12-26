<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Mekanik;
use App\Models\User;
use App\Support\Email;
use App\Support\NomorHp;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MekanikController extends Controller
{
    public function index()
    {
        $hariIni = now()->toDateString();
        $mekaniks = Mekanik::orderByDesc('aktif')->orderBy('nama')
            ->withCount([
                'bookings as servis_hari_ini' => fn ($q) => $q->whereDate('tanggal', $hariIni)->where('status', '!=', 'dibatalkan'),
                'bookings as sedang_dikerjakan' => fn ($q) => $q->where('status', 'dikerjakan'),
                'bookings as total_servis' => fn ($q) => $q->whereIn('status', ['selesai', 'diambil']),
            ])->with('user:id,email')->get()->makeVisible('komisi_persen');

        return response()->json(['data' => $mekaniks]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $m = DB::transaction(function () use ($data) {
            $m = Mekanik::create(Arr::except($data, ['email', 'password']));
            $this->simpanAkun($m, $data);

            return $m;
        });

        return response()->json(['message' => 'Mekanik ditambahkan.', 'data' => $m->load('user:id,email')], 201);
    }

    public function update(Request $request, Mekanik $mekanik)
    {
        $data = $this->validasi($request, $mekanik);
        DB::transaction(function () use ($data, $mekanik) {
            $mekanik->update(Arr::except($data, ['email', 'password']));
            $this->simpanAkun($mekanik, $data);
            if (! $mekanik->aktif) {
                $mekanik->user?->tokens()->delete(); // mekanik nonaktif langsung dikeluarkan
            }
        });

        return response()->json(['message' => 'Data mekanik diperbarui.', 'data' => $mekanik->load('user:id,email')]);
    }

    public function destroy(Mekanik $mekanik)
    {
        if ($mekanik->bookings()->exists()) {
            $mekanik->update(['aktif' => false]);
            $mekanik->user?->tokens()->delete();

            return response()->json(['message' => 'Mekanik punya riwayat servis, jadi dinonaktifkan (tidak dihapus).']);
        }

        DB::transaction(function () use ($mekanik) {
            $akun = $mekanik->user;
            $mekanik->delete();
            $akun?->delete();
        });

        return response()->json(['message' => 'Mekanik dihapus.']);
    }

    /** Komisi mekanik yang sedang login untuk bulan ini. */
    public function komisiSaya(Request $request)
    {
        $m = $request->user()->mekanik;
        $q = $m->bookings()->where('status_bayar', 'lunas')->whereBetween('dibayar_at', [now()->startOfMonth(), now()->endOfMonth()]);

        return response()->json(['data' => ['persen' => $m->komisi_persen, 'total' => (int) (clone $q)->sum('komisi'), 'servis' => $q->count()]]);
    }

    /** Membuat atau memperbarui akun login mekanik jika email diisi. */
    private function simpanAkun(Mekanik $mekanik, array $data): void
    {
        if (empty($data['email'])) {
            return;
        }
        $isi = ['name' => $mekanik->nama, 'no_hp' => $mekanik->no_hp, 'email' => $data['email']];
        if (! empty($data['password'])) {
            $isi['password'] = $data['password'];
        }

        if ($mekanik->user) {
            $mekanik->user->update($isi);
            if (isset($isi['password'])) {
                $mekanik->user->tokens()->delete();
            }
        } else {
            $akun = User::create($isi + ['role' => 'mekanik']);
            $mekanik->update(['user_id' => $akun->id]);
            $mekanik->unsetRelation('user');
        }
    }

    private function validasi(Request $request, ?Mekanik $mekanik = null): array
    {
        Email::rapikanPermintaan($request);

        return $request->validate([
            'nama' => 'required|string|max:100',
            'no_hp' => ['nullable', 'string', 'max:20', NomorHp::aturan()],
            'spesialis' => 'nullable|string|max:100',
            'aktif' => 'boolean',
            'komisi_persen' => 'sometimes|integer|min:0|max:100',
            'email' => ['nullable', 'required_with:password', 'email', 'max:100', Rule::unique('users', 'email')->ignore($mekanik?->user_id)],
            'password' => [Rule::requiredIf($request->filled('email') && ! $mekanik?->user_id), 'nullable', 'string', 'min:6'],
        ], [
            'email.unique' => 'Email sudah dipakai akun lain.',
            'email.required_with' => 'Isi email untuk akun login mekanik.',
            'password.required' => 'Isi password untuk akun login baru.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);
    }
}
