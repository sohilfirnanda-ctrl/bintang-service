<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suku_cadangs', function (Blueprint $table) {
            $table->string('kategori', 40)->default('Lainnya')->index();
            $table->string('cocok', 100)->nullable(); // motor yang cocok
        });
    }

    public function down(): void
    {
        Schema::table('suku_cadangs', fn (Blueprint $table) => $table->dropColumn(['kategori', 'cocok']));
    }
};
