<?php

use Illuminate\Support\Facades\Route;

// Halaman utama langsung membuka aplikasi web Bintang Service
Route::get('/', fn () => redirect('/app/index.html'));
