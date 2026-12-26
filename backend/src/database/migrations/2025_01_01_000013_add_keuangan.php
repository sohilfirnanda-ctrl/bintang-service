<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengeluarans', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('kategori', 30);
            $table->unsignedInteger('jumlah');
            $table->string('keterangan', 200)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('mekaniks', function (Blueprint $table) {
            $table->unsignedTinyInteger('komisi_persen')->default(0); // persen dari biaya jasa
        });

        Schema::table('bookings', function (Blueprint $table) {
            // Disalin saat pembayaran, supaya komisi lama tidak berubah ketika persennya diganti
            $table->unsignedInteger('komisi')->default(0);
            $table->index('dibayar_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['dibayar_at']);
            $table->dropColumn('komisi');
        });
        Schema::table('mekaniks', fn (Blueprint $table) => $table->dropColumn('komisi_persen'));
        Schema::dropIfExists('pengeluarans');
    }
};
