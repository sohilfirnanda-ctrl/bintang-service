<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FotoController;
use App\Http\Controllers\Api\GambarController;
use App\Http\Controllers\Api\LaporanController;
use App\Http\Controllers\Api\PengeluaranController;
use App\Http\Controllers\Api\LayananController;
use App\Http\Controllers\Api\MekanikController;
use App\Http\Controllers\Api\CadanganController;
use App\Http\Controllers\Api\PelangganController;
use App\Http\Controllers\Api\PengaturanController;
use App\Http\Controllers\Api\PengingatController;
use App\Http\Controllers\Api\ServisLangsungController;
use App\Http\Controllers\Api\ResetPasswordController;
use App\Http\Controllers\Api\VersiController;
use App\Http\Controllers\Api\SukuCadangController;
use App\Http\Controllers\Api\MotorController;
use App\Support\GambarBengkel;
use Illuminate\Support\Facades\Route;

// Cek server hidup: http://localhost:8000/api/ping
Route::get('/ping', fn () => response()->json(['message' => 'Bintang Service API aktif']));

// Dibatasi: maksimal 6 percobaan per menit per alamat (mencegah tebak password)
Route::middleware('throttle:6,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/lupa-password', [AuthController::class, 'mintaReset']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});
Route::get('/pengaturan', [PengaturanController::class, 'show']);

// File foto: alamatnya bertanda tangan dan hanya berlaku sementara
Route::get('/foto/{foto}', [FotoController::class, 'lihat'])->middleware('signed:relative')->name('foto.lihat');

Route::get('/gambar/{jenis}', [GambarController::class, 'lihat'])->whereIn('jenis', GambarBengkel::JENIS);

Route::middleware('auth.token')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/versi', VersiController::class);
    Route::put('/profil', [AuthController::class, 'updateProfil']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/layanan', [LayananController::class, 'index']);

    Route::get('/motor', [MotorController::class, 'index']);
    Route::post('/motor', [MotorController::class, 'store']);
    Route::put('/motor/{motor}', [MotorController::class, 'update']);
    Route::delete('/motor/{motor}', [MotorController::class, 'destroy']);

    Route::get('/slot', [BookingController::class, 'slot']);
    Route::get('/booking', [BookingController::class, 'index']);
    Route::post('/booking', [BookingController::class, 'store']);
    Route::get('/booking/{booking}', [BookingController::class, 'show']);
    Route::put('/booking/{booking}/jadwal', [BookingController::class, 'ubahJadwal']);
    Route::post('/booking/{booking}/persetujuan', [BookingController::class, 'persetujuan']);
    Route::post('/booking/{booking}/batal', [BookingController::class, 'batal']);
    Route::post('/booking/{booking}/ulasan', [BookingController::class, 'ulasan']);

    Route::post('/booking/{booking}/foto', [FotoController::class, 'store']);
    Route::delete('/foto/{foto}', [FotoController::class, 'destroy']);

    // Khusus mekanik: mengambil tugas dan mengerjakannya
    Route::middleware('mekanik')->prefix('mekanik')->group(function () {
        Route::put('/booking/{booking}/status', [BookingController::class, 'ubahStatus']);
        Route::post('/booking/{booking}/sukucadang', [BookingController::class, 'tambahPart']);
        Route::delete('/booking/{booking}/sukucadang/{pivotId}', [BookingController::class, 'hapusPart'])->whereNumber('pivotId');
        Route::get('/sukucadang', [SukuCadangController::class, 'index']);
        Route::get('/komisi', [MekanikController::class, 'komisiSaya']);
    });

    // Khusus admin bengkel
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::put('/booking/{booking}/status', [BookingController::class, 'ubahStatus']);
        Route::post('/layanan', [LayananController::class, 'store']);
        Route::put('/layanan/{layanan}', [LayananController::class, 'update']);
        Route::delete('/layanan/{layanan}', [LayananController::class, 'destroy']);

        Route::post('/booking/{booking}/sukucadang', [BookingController::class, 'tambahPart']);
        Route::delete('/booking/{booking}/sukucadang/{pivotId}', [BookingController::class, 'hapusPart'])->whereNumber('pivotId');
        Route::post('/booking/{booking}/bayar', [BookingController::class, 'bayar']);

        Route::get('/mekanik', [MekanikController::class, 'index']);
        Route::post('/mekanik', [MekanikController::class, 'store']);
        Route::put('/mekanik/{mekanik}', [MekanikController::class, 'update']);
        Route::delete('/mekanik/{mekanik}', [MekanikController::class, 'destroy']);

        Route::get('/sukucadang', [SukuCadangController::class, 'index']);
        Route::post('/sukucadang', [SukuCadangController::class, 'store']);
        Route::put('/sukucadang/{sukuCadang}', [SukuCadangController::class, 'update']);
        Route::get('/sukucadang/{sukuCadang}/mutasi', [SukuCadangController::class, 'mutasi']);
        Route::post('/sukucadang/{sukuCadang}/stok', [SukuCadangController::class, 'tambahStok']);
        Route::delete('/sukucadang/{sukuCadang}', [SukuCadangController::class, 'destroy']);

        Route::post('/servis-langsung', [ServisLangsungController::class, 'store']);
        Route::get('/pelanggan', [PelangganController::class, 'index']);
        Route::get('/pelanggan/{pelanggan}', [PelangganController::class, 'show']);
        Route::put('/pelanggan/{pelanggan}', [PelangganController::class, 'update']);
        Route::get('/pengingat', [PengingatController::class, 'index']);
        Route::post('/pengingat/{motor}', [PengingatController::class, 'tandai']);
        Route::get('/cadangan', CadanganController::class);

        Route::get('/laporan', [LaporanController::class, 'index']);
        Route::apiResource('/pengeluaran', PengeluaranController::class)->except('show')->parameters(['pengeluaran' => 'pengeluaran']);
        Route::post('/gambar/{jenis}', [GambarController::class, 'store'])->whereIn('jenis', GambarBengkel::JENIS);
        Route::delete('/gambar/{jenis}', [GambarController::class, 'destroy'])->whereIn('jenis', GambarBengkel::JENIS);
        Route::put('/pengaturan', [PengaturanController::class, 'update']);
        Route::get('/reset-password', [ResetPasswordController::class, 'index']);
    });
});
