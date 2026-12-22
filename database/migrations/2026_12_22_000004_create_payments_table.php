<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->unique()->constrained()->restrictOnDelete();
            $table->string('metode', 20);
            $table->unsignedInteger('nominal');
            $table->dateTime('dibayar_pada');
            $table->foreignId('dibayar_oleh')->constrained('users')->restrictOnDelete();
            $table->string('pengambil_nama')->nullable();
            $table->string('pengambil_nim', 30)->nullable();
            $table->boolean('is_pengganti')->default(false);
            $table->string('bukti_path');
            $table->string('izin_path')->nullable();
            $table->text('alasan_telat')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
