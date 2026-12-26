<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Akun login untuk mekanik (opsional, dibuat oleh admin)
        Schema::table('mekaniks', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->unique();
        });

        // Nomor revisi naik setiap booking berubah (dipakai untuk status real-time)
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('revisi')->default(0);
        });

        // Foto kerusakan dari pelanggan dan foto hasil servis dari bengkel
        Schema::create('booking_fotos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('jenis', 10); // keluhan | hasil
            $table->string('path');
            $table->timestamps();
        });

        // Riwayat setiap perubahan stok
        Schema::create('stok_mutasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('suku_cadang_id')->constrained('suku_cadangs')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->string('jenis', 15); // awal | masuk | pakai | kembali | koreksi
            $table->integer('jumlah');   // positif = bertambah, negatif = berkurang
            $table->integer('stok_akhir');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_mutasis');
        Schema::dropIfExists('booking_fotos');
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('revisi'));
        Schema::table('mekaniks', fn (Blueprint $table) => $table->dropColumn('user_id'));
    }
};
