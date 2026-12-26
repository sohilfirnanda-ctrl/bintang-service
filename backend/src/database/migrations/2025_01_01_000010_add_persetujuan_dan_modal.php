<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suku_cadangs', function (Blueprint $table) {
            $table->unsignedInteger('harga_modal')->default(0);
        });

        Schema::table('booking_suku_cadang', function (Blueprint $table) {
            // Harga modal disalin saat part dipakai, supaya laba lama tidak berubah saat harga beli naik
            $table->unsignedInteger('harga_modal')->default(0);
            // menunggu | disetujui | ditolak
            $table->string('status', 10)->default('menunggu');
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diputuskan_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('booking_suku_cadang', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diputuskan_oleh');
            $table->dropColumn(['harga_modal', 'status', 'diputuskan_at']);
        });
        Schema::table('suku_cadangs', fn (Blueprint $table) => $table->dropColumn('harga_modal'));
    }
};
