<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereIn('role', ['verifikator', 'bendahara', 'pencatat'])->update(['role' => 'panitia']);

        // Nullable hanya untuk baris lama. Kelompok tanpa perwakilan tidak bisa mengajukan.
        Schema::table('groups', function (Blueprint $table) {
            $table->string('perwakilan_nama')->nullable()->after('nama');
            $table->string('perwakilan_nim', 30)->nullable()->after('perwakilan_nama');
        });

        Schema::table('submissions', function (Blueprint $table) {
            // Kosong jika nota memang tidak bernomor.
            $table->string('nomor_nota', 100)->nullable()->after('percetakan')->index();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->boolean('nota_asli_diterima')->default(false)->after('nominal');
        });
    }

    /** Peran lama tidak bisa dikembalikan. */
    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('nota_asli_diterima'));
        Schema::table('submissions', fn (Blueprint $table) => $table->dropColumn('nomor_nota'));
        Schema::table('groups', fn (Blueprint $table) => $table->dropColumn(['perwakilan_nama', 'perwakilan_nim']));
    }
};
