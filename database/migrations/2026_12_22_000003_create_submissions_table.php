<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->unique()->constrained()->restrictOnDelete();
            $table->string('no_bukti', 20)->unique();
            $table->string('judul_poster');
            $table->string('perwakilan_nama');
            $table->string('perwakilan_nim', 30);
            $table->string('whatsapp', 20);
            $table->date('tanggal_cetak');
            $table->string('percetakan');
            $table->unsignedInteger('nominal_nota');
            $table->unsignedInteger('biaya_tidak_diganti')->default(0);
            $table->unsignedInteger('nominal_disetujui')->nullable();
            $table->string('status', 20)->default('diajukan')->index();
            $table->text('catatan')->nullable();
            $table->string('bank')->nullable();
            $table->text('no_rekening')->nullable();
            $table->string('pemilik_rekening')->nullable();
            $table->string('nota_path');
            $table->char('nota_hash', 64)->index();
            $table->string('poster_path');
            $table->dateTime('setuju_aturan_pada');
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->foreignId('processing_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('processing_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submissions');
    }
};
