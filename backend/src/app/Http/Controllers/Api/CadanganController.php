<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Cadangan;
use RuntimeException;

/** Mengunduh cadangan seluruh data (database + foto). */
class CadanganController extends Controller
{
    public function __invoke()
    {
        try {
            $file = Cadangan::buat();
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->download($file)->deleteFileAfterSend();
    }
}
