<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Motor;
use App\Support\PengingatServis;

class PengingatController extends Controller
{
    public function index()
    {
        return response()->json(['data' => PengingatServis::daftar()]);
    }

    /** Mencatat bahwa pengingat sudah dikirim, supaya pelanggan tidak dikirimi berkali-kali. */
    public function tandai(Motor $motor)
    {
        $motor->forceFill(['diingatkan_at' => now()])->save();

        return response()->json(['message' => 'Dicatat sudah diingatkan.']);
    }
}
