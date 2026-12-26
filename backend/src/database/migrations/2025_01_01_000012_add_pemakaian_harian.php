<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pelanggan yang datang langsung boleh tidak punya akun login
        Schema::table('users', fn (Blueprint $table) => $table->string('email')->nullable()->change());

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('sumber', 10)->default('aplikasi'); // aplikasi | langsung
        });

        Schema::table('motors', function (Blueprint $table) {
            $table->timestamp('diingatkan_at')->nullable(); // terakhir dikirimi pengingat servis
        });
    }

    public function down(): void
    {
        Schema::table('motors', fn (Blueprint $table) => $table->dropColumn('diingatkan_at'));
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('sumber'));
    }
};
