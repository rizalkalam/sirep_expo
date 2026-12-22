<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            // Hanya ada satu baris, selalu dengan id 1.
            $table->unsignedTinyInteger('id')->default(1)->primary();
            $table->unsignedInteger('plafon')->default(0);
            $table->string('metode_bayar', 20)->default('tunai');
            $table->unsignedInteger('kas_awal')->default(0);
            $table->date('batas_pengajuan')->nullable();
            $table->text('jadwal_pengambilan')->nullable();
            $table->string('tempat_pengambilan')->nullable();
            $table->date('batas_pengambilan')->nullable();
            $table->date('batas_sanggahan')->nullable();
            $table->string('kontak')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
