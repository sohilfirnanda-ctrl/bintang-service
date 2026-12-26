<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\BengkelTestCase;

/** Servis langsung, buku pelanggan, dan pengingat servis */
class PelangganTest extends BengkelTestCase
{
    private function langsung(array $isi, array $h)
    {
        return $this->postJson('/api/admin/servis-langsung', $isi + ['layanan_ids' => [$this->oli->id]], $h);
    }

    public function test_pelanggan_baru_yang_datang_langsung_dicatat(): void
    {
        $h = $this->sebagai($this->admin);
        $isi = ['nama' => 'Pak Umar', 'no_hp' => '0813-1111-2222', 'plat_nomor' => 'bl 9999 xx', 'merek' => 'Honda', 'tipe' => 'Supra', 'kilometer' => 40000];

        $this->langsung($isi, $h)->assertCreated()
            ->assertJsonPath('data.sumber', 'langsung')->assertJsonPath('data.user.name', 'Pak Umar')->assertJsonPath('data.motor.plat_nomor', 'BL 9999 XX');
        $this->langsung($isi, $h)->assertUnprocessable(); // sudah di antrean hari ini
        $this->langsung([], $h)->assertUnprocessable();
        $this->langsung($isi, $this->sebagai($this->budi))->assertForbidden();
    }

    public function test_nomor_hp_yang_sama_tidak_membuat_pelanggan_ganda(): void
    {
        $jumlah = User::count();
        $this->langsung(['nama' => 'Budi S', 'no_hp' => '+62 812 7777 8888', 'plat_nomor' => 'BL1234AB', 'merek' => 'Honda', 'tipe' => 'Vario'], $this->sebagai($this->admin))
            ->assertCreated()->assertJsonPath('data.motor.id', $this->motorBudi->id)->assertJsonPath('data.user.id', $this->budi->id);
        $this->assertSame($jumlah, User::count());
    }

    public function test_servis_langsung_tidak_mengurangi_kuota_booking(): void
    {
        $this->travelTo(now()->setTime(8, 30));
        $this->langsung(['motor_id' => $this->motorBudi->id], $this->sebagai($this->admin))->assertCreated();
        $this->getJson('/api/slot?tanggal='.now()->toDateString(), $this->sebagai($this->budi))->assertJsonPath('data.1.terisi', 0);
    }

    public function test_admin_mencari_pelanggan_dan_membuatkan_akun(): void
    {
        $h = $this->sebagai($this->admin);
        foreach (['bud', 'bl1234', '62812777'] as $cari) {
            $this->getJson('/api/admin/pelanggan?q='.$cari, $h)->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->budi->id);
        }

        $id = $this->langsung(['nama' => 'Umar', 'no_hp' => '081311112222', 'plat_nomor' => 'BL 9 X', 'merek' => 'Honda', 'tipe' => 'Supra'], $h)->json('data.user.id');
        $ubah = fn (array $isi) => $this->putJson("/api/admin/pelanggan/$id", $isi + ['name' => 'Umar', 'no_hp' => '081311112222'], $h);
        $ubah(['email' => 'budi@tes.com', 'password' => 'rahasia'])->assertUnprocessable();
        $ubah(['email' => 'umar@tes.com'])->assertUnprocessable();
        $ubah(['email' => 'umar@tes.com', 'password' => 'rahasia'])->assertOk();
        $this->getJson('/api/booking', $this->sebagai(User::find($id)))->assertJsonCount(1, 'data'); // riwayat lama ikut tampil

        $this->getJson("/api/admin/pelanggan/$id", $h)->assertJsonCount(1, 'data.riwayat');
        $this->getJson('/api/admin/pelanggan/'.$this->admin->id, $h)->assertNotFound();
    }

    private function servisLama(string $tanggal, int $km): void
    {
        Booking::create(['kode' => uniqid(), 'user_id' => $this->budi->id, 'motor_id' => $this->motorBudi->id, 'tanggal' => $tanggal, 'jam' => '09:00', 'kilometer' => $km, 'status' => 'diambil']);
    }

    public function test_pengingat_servis_berdasarkan_hari_dan_kilometer(): void
    {
        $this->travelTo(Carbon::parse('2027-03-01 10:00'));
        $daftar = fn () => $this->getJson('/api/admin/pengingat', $this->sebagai($this->admin))->assertOk()->json('data');

        $this->servisLama('2027-01-01', 10000);
        $this->servisLama('2027-01-31', 13000); // 100 km per hari
        $hasil = $daftar(); // baru 29 hari, tetapi sudah sekitar 2.900 km
        $this->assertSame(['km', 29, 2900], [$hasil[0]['karena'], $hasil[0]['hari'], $hasil[0]['perkiraan_km']]);

        $this->travelTo(Carbon::parse('2027-04-05 10:00'));
        $this->assertSame('hari', $daftar()[0]['karena']);

        $this->postJson('/api/admin/pengingat/'.$this->motorBudi->id, [], $this->sebagai($this->admin))->assertOk();
        $this->assertSame('2027-04-05 10:00', $daftar()[0]['diingatkan_at']);

        $this->buatBooking(['tanggal' => '2027-04-06']); // sudah booking, tidak perlu diingatkan
        $this->assertSame([], $daftar());
    }
}
