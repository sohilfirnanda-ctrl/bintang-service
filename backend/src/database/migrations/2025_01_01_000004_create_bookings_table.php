<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('motor_id')->constrained()->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('jam', 5);
            $table->text('keluhan')->nullable();
            $table->unsignedInteger('kilometer')->nullable();
            $table->enum('status', ['menunggu', 'dikerjakan', 'selesai', 'diambil', 'dibatalkan'])->default('menunggu');
            $table->text('catatan_mekanik')->nullable();
            $table->unsignedInteger('total_biaya')->default(0);
            $table->timestamps();
        });

        Schema::create('booking_layanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('layanan_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('harga');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_layanan');
        Schema::dropIfExists('bookings');
    }
};
