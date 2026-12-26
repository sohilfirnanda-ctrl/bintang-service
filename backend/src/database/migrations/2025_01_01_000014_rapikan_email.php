<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Email disimpan dengan huruf kecil supaya Budi@Gmail.com dan budi@gmail.com dianggap akun yang sama. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('users')->whereNotNull('email')->get(['id', 'email']) as $u) {
            $baru = strtolower(trim($u->email));
            if ($baru !== $u->email && ! DB::table('users')->where('email', $baru)->exists()) {
                DB::table('users')->where('id', $u->id)->update(['email' => $baru]);
            }
        }
    }

    public function down(): void
    {
        // tidak perlu dikembalikan
    }
};
