<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Models\User;
use App\Support\Cadangan;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\TestCase;

/** Cadangan, pemulihan, dan perintah artisan. Memakai file database sementara, bukan data aplikasi. */
class CadanganTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('bengkel_');
        File::ensureDirectoryExists($this->folder.'/app/private');
        $this->app->useStoragePath($this->folder);
        touch($this->folder.'/uji.sqlite');
        config(['database.connections.sqlite.database' => $this->folder.'/uji.sqlite', 'filesystems.disks.local.root' => $this->folder.'/app/private']);
        DB::purge();
        Artisan::call('bengkel:siapkan');
    }

    protected function tearDown(): void
    {
        DB::purge();
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_data_dan_gambar_kembali_seperti_saat_dicadangkan(): void
    {
        File::ensureDirectoryExists($this->folder.'/app/private/bengkel');
        File::put($this->folder.'/app/private/bengkel/logo.png', 'gambar');
        $file = Cadangan::buat();

        User::where('email', 'budi@gmail.com')->update(['name' => 'Berubah']);
        File::delete($this->folder.'/app/private/bengkel/logo.png');
        $this->artisan('bengkel:pulihkan', ['file' => $file])->assertSuccessful();

        $this->assertNotSame('Berubah', User::where('email', 'budi@gmail.com')->value('name'));
        $this->assertFileExists($this->folder.'/app/private/bengkel/logo.png');
        $this->assertNotEmpty(File::glob(Cadangan::folder().'/*sebelum-pulih*'));
    }

    public function test_file_yang_bukan_cadangan_ditolak_dan_data_tidak_berubah(): void
    {
        $jumlah = User::count();
        $this->artisan('bengkel:pulihkan', ['file' => 'tidak-ada.zip'])->assertFailed();
        foreach (['bukan database', "SQLite format 3\0rusak"] as $isi) {
            $zip = new \ZipArchive;
            $zip->open($this->folder.'/palsu.zip', \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
            $zip->addFromString('database.sqlite', $isi);
            $zip->close();
            $this->artisan('bengkel:pulihkan', ['file' => $this->folder.'/palsu.zip'])->assertFailed();
        }
        $this->assertSame($jumlah, User::count());
    }

    public function test_cadangan_harian_sekali_sehari_dan_menyimpan_14_terakhir(): void
    {
        foreach (range(1, 16) as $i) {
            touch(Cadangan::folder().sprintf('/bintang-service_otomatis_2020-01-%02d_080000.zip', $i));
        }
        $this->artisan('bengkel:cadangkan', ['--harian' => true])->assertSuccessful();
        $this->assertCount(14, File::glob(Cadangan::folder().'/*otomatis*'));
        $this->assertNull(Cadangan::harian());
        $this->artisan('bengkel:cadangkan')->assertSuccessful();
    }

    public function test_admin_mengunduh_cadangan(): void
    {
        $token = $this->postJson('/api/login', ['email' => 'admin@bintang.com', 'password' => 'password'])->json('token');
        $this->get('/api/admin/cadangan', ['Authorization' => 'Bearer '.$token])->assertOk()->assertDownload();
    }

    public function test_cadangan_ditolak_jika_bukan_sqlite(): void
    {
        config(['database.default' => 'mysql']);
        $this->expectException(RuntimeException::class);
        Cadangan::buat();
    }

    public function test_reset_ke_data_kosong_dan_data_contoh(): void
    {
        $akun = ['isi' => 'kosong', '--nama' => 'Bengkel Uji', '--email' => 'pemilik@tes.com', '--password' => 'rahasia1'];
        $this->artisan('bengkel:reset', ['--email' => 'salah'] + $akun)->assertFailed();
        $this->artisan('bengkel:reset', ['--password' => 'rahasia'] + $akun)->assertFailed(); // 7 huruf
        $this->artisan('bengkel:reset', $akun)->assertSuccessful();
        $this->assertSame(['pemilik@tes.com'], User::pluck('email')->all());
        $this->assertSame('Bengkel Uji', Pengaturan::ambil('nama_bengkel'));
        $this->artisan('bengkel:reset', ['isi' => 'contoh'])->assertSuccessful();
        $this->assertTrue(User::where('email', 'budi@gmail.com')->exists());
        $this->artisan('bengkel:siapkan')->assertSuccessful(); // data yang sudah ada tidak ditimpa
    }
}
