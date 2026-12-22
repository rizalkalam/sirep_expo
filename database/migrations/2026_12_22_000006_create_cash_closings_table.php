<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_closings', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            // Bertanda karena kas seharusnya bisa minus jika kas awal keliru.
            $table->integer('kas_seharusnya');
            $table->unsignedInteger('kas_dihitung');
            $table->unsignedInteger('tanda_terima_seharusnya');
            $table->unsignedInteger('tanda_terima_dihitung');
            $table->text('catatan')->nullable();
            $table->foreignId('ditutup_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_closings');
    }
};
