<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Token login per perangkat (bisa login di laptop dan HP sekaligus), berlaku 7 hari
        Schema::create('token_akses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->timestamp('kedaluwarsa_at');
            $table->timestamp('dipakai_at')->nullable();
            $table->timestamps();
        });

        // Kode reset password (dikirim admin lewat WhatsApp)
        Schema::create('reset_passwords', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kode', 6);
            $table->timestamp('kedaluwarsa_at');
            $table->timestamp('dipakai_at')->nullable();
            $table->unsignedTinyInteger('salah')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reset_passwords');
        Schema::dropIfExists('token_akses');
    }
};
