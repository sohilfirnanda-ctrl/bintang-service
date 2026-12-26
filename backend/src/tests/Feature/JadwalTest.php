<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Support\JadwalBengkel;
use Illuminate\Support\Carbon;
use Tests\BengkelTestCase;

/** Hari buka, ubah jadwal, dan perkiraan selesai */
class JadwalTest extends BengkelTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-02-01 07:00')); // Senin
        Pengaturan::where('kunci', 'hari_buka')->update(['nilai' => '1,2,3,4,5,6']);
    }

    public function test_booking_di_hari_tutup_dan_tanggal_libur_ditolak(): void
    {
        $h = $this->sebagai($this->budi);
        $atur = ['nama_bengkel' => 'Bintang', 'no_wa' => '081200001111', 'jam_operasional' => '08.00–17.00', 'kapasitas_per_jam' => 2,
            'hari_buka' => [1, 2, 3, 4, 5, 6], 'tanggal_libur' => ['2027-02-06']];
        $this->putJson('/api/admin/pengaturan', $atur, $this->sebagai($this->admin))->assertOk()
            ->assertJsonPath('data.jadwal_buka', 'Senin–Sabtu, 08.00–17.00');

        $this->postJson('/api/booking', $this->dataBooking(['tanggal' => '2027-02-07']), $h)
            ->assertUnprocessable()->assertJsonPath('message', 'Bengkel tutup setiap hari Minggu. Pilih tanggal lain.');
        $this->postJson('/api/booking', $this->dataBooking(['tanggal' => '2027-02-06']), $h)
            ->assertUnprocessable()->assertJsonPath('message', 'Bengkel libur pada tanggal ini. Pilih tanggal lain.');
        $this->getJson('/api/slot?tanggal=2027-02-06', $h)
            ->assertJsonPath('data.0.sisa', 0)->assertJsonPath('buka_berikutnya', '2027-02-08');
        $this->postJson('/api/booking', $this->dataBooking(['tanggal' => '2027-02-08']), $h)->assertCreated();
    }

    public function test_booking_terlalu_jauh_ditolak(): void
    {
        $this->postJson('/api/booking', $this->dataBooking(['tanggal' => '2027-03-20']), $this->sebagai($this->budi))
            ->assertUnprocessable()->assertJsonValidationErrors('tanggal');
    }

    public function test_pelanggan_mengubah_jadwal_sebelum_servis_dimulai(): void
    {
        $this->aturKapasitas(1);
        $id = $this->buatBooking(['tanggal' => '2027-02-02']);
        $h = $this->sebagai($this->budi);
        $ubah = fn (string $tgl, string $jam, array $h) => $this->putJson("/api/booking/$id/jadwal", ['tanggal' => $tgl, 'jam' => $jam], $h);

        $motorRina = $this->rina->motors()->create(['plat_nomor' => 'BL 1 R', 'merek' => 'Honda', 'tipe' => 'Beat']);
        $this->postJson('/api/booking', $this->dataBooking(['motor_id' => $motorRina->id, 'tanggal' => '2027-02-03']), $this->sebagai($this->rina))->assertCreated();

        $ubah('2027-02-03', '09:00', $h)->assertUnprocessable(); // penuh
        $ubah('2027-02-07', '09:00', $h)->assertUnprocessable(); // Minggu
        $ubah('2027-02-03', '10:00', $this->sebagai($this->rina))->assertForbidden();
        $ubah('2027-02-02', '10:00', $h)->assertOk()->assertJsonPath('data.jam', '10:00'); // hari yang sama, jam lain
        $ubah('2027-02-03', '10:00', $h)->assertOk()->assertJsonPath('data.tanggal', '2027-02-03');

        $this->ubahStatus($id, 'dikerjakan', $this->sebagai($this->admin), ['mekanik_id' => $this->mekanik->id])->assertOk();
        $ubah('2027-02-04', '10:00', $h)->assertUnprocessable();
    }

    public function test_perkiraan_selesai_melewati_istirahat_malam_dan_hari_tutup(): void
    {
        $hitung = fn (string $mulai, int $menit) => JadwalBengkel::perkiraanSelesai(Carbon::parse($mulai), $menit)->format('Y-m-d H:i');

        $this->assertSame('2027-02-01 09:30', $hitung('2027-02-01 09:00', 30));
        $this->assertSame('2027-02-01 12:00', $hitung('2027-02-01 11:00', 60));
        $this->assertSame('2027-02-01 13:30', $hitung('2027-02-01 11:30', 60)); // istirahat
        $this->assertSame('2027-02-02 08:30', $hitung('2027-02-01 16:30', 60)); // dilanjutkan besok
        $this->assertSame('2027-02-08 09:00', $hitung('2027-02-06 16:00', 120)); // Sabtu ke Senin
        $this->assertSame('2027-02-01 20:00', $hitung('2027-02-01 19:00', 60)); // lembur
    }

    public function test_perkiraan_selesai_tampil_di_booking(): void
    {
        $id = $this->buatBooking(['tanggal' => '2027-02-02']);
        $h = $this->sebagai($this->admin);
        $this->getJson("/api/booking/$id", $h)->assertJsonPath('data.perkiraan_selesai', '2027-02-02 09:20');

        $this->travelTo(Carbon::parse('2027-02-02 10:00'));
        $this->ubahStatus($id, 'dikerjakan', $h, ['mekanik_id' => $this->mekanik->id])->assertJsonPath('data.perkiraan_selesai', '2027-02-02 10:20');
        $this->ubahStatus($id, 'selesai', $h)->assertJsonPath('data.perkiraan_selesai', null);
    }
}
