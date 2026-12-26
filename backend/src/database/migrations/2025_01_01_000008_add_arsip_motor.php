<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Motor yang dihapus pelanggan hanya diarsipkan, supaya riwayat servis dan laporan tetap utuh. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('motors', fn (Blueprint $table) => $table->softDeletes());
    }

    public function down(): void
    {
        Schema::table('motors', fn (Blueprint $table) => $table->dropSoftDeletes());
    }
};
