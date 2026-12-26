<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ResetPassword;

/** Admin melihat permintaan reset password untuk dikirim lewat WhatsApp. */
class ResetPasswordController extends Controller
{
    public function index()
    {
        $data = ResetPassword::berlaku()->with('user:id,name,email,no_hp')->latest()->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'kode' => $r->kode,
                'kedaluwarsa_at' => $r->kedaluwarsa_at->format('Y-m-d H:i'),
                'dibuat' => $r->created_at->format('Y-m-d H:i'),
                'user' => $r->user,
            ]);

        return response()->json(['data' => $data]);
    }
}
