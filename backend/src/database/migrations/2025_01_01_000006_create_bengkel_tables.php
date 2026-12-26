<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mekaniks', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('no_hp', 20)->nullable();
            $table->string('spesialis', 100)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('suku_cadangs', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 120);
            $table->string('satuan', 20)->default('pcs');
            $table->unsignedInteger('harga');
            $table->integer('stok')->default(0);
            $table->unsignedInteger('stok_minimum')->default(3);
            $table->timestamps();
        });

        Schema::create('booking_suku_cadang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('suku_cadang_id')->constrained('suku_cadangs')->cascadeOnDelete();
            $table->unsignedInteger('jumlah');
            $table->unsignedInteger('harga');
            $table->timestamps();
        });

        Schema::create('pengaturans', function (Blueprint $table) {
            $table->string('kunci', 50)->primary();
            $table->text('nilai')->nullable();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('mekanik_id')->nullable()->index();
            $table->unsignedInteger('potongan')->default(0);
            $table->string('status_bayar', 10)->default('belum');
            $table->string('metode_bayar', 20)->nullable();
            $table->unsignedInteger('nominal_bayar')->nullable();
            $table->timestamp('dibayar_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['mekanik_id', 'potongan', 'status_bayar', 'metode_bayar', 'nominal_bayar', 'dibayar_at']);
        });
        Schema::dropIfExists('pengaturans');
        Schema::dropIfExists('booking_suku_cadang');
        Schema::dropIfExists('suku_cadangs');
        Schema::dropIfExists('mekaniks');
    }
};
