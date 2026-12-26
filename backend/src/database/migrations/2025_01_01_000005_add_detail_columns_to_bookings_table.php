<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('waktu_dikerjakan')->nullable();
            $table->timestamp('waktu_selesai')->nullable();
            $table->timestamp('waktu_diambil')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('ulasan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['waktu_dikerjakan', 'waktu_selesai', 'waktu_diambil', 'rating', 'ulasan']);
        });
    }
};
