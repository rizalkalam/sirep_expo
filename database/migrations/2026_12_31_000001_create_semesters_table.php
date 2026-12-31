<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan menjadi milik semester. Semua data yang sudah ada masuk ke semester pertama,
 * Ganjil 2026/2027, yang tetap memakai nomor bukti RB-001.
 */
return new class extends Migration
{
    private const SETTINGS = [
        'plafon', 'metode_bayar', 'kas_awal', 'batas_pengajuan', 'jadwal_pengambilan', 'tempat_pengambilan',
        'batas_pengambilan', 'batas_sanggahan', 'kontak', 'created_at', 'updated_at',
    ];

    public function up(): void
    {
        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            // Tahun akademik ditambah 1 (ganjil) atau 2 (genap). Contoh: 20262 berarti Genap 2026/2027.
            $table->unsignedInteger('kode')->unique();
            $table->string('awalan_bukti', 12)->unique();
            $table->dateTime('berakhir_pada')->nullable();
            // Bernilai 1 atau kosong, sehingga database menolak dua semester aktif.
            $table->unsignedTinyInteger('aktif')->nullable()->storedAs('IF(berakhir_pada IS NULL, 1, NULL)')->unique();
            $this->settingColumns($table);
        });

        $setting = DB::table('settings')->first();

        if ($setting !== null || DB::table('groups')->exists() || DB::table('cash_closings')->exists()) {
            DB::table('semesters')->insert([
                'kode' => 20261,
                'awalan_bukti' => 'RB-',
                ...($setting === null ? ['created_at' => now(), 'updated_at' => now()] : array_intersect_key((array) $setting, array_flip(self::SETTINGS))),
            ]);
        }

        $semesterId = DB::table('semesters')->value('id');

        foreach (['groups', 'cash_closings'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->foreignId('semester_id')->nullable()->after('id')->constrained()->restrictOnDelete());
            DB::table($name)->update(['semester_id' => $semesterId]);
            Schema::table($name, fn (Blueprint $table) => $table->foreignId('semester_id')->nullable(false)->change());
        }

        Schema::table('groups', function (Blueprint $table) {
            $table->unique(['semester_id', 'mata_kuliah', 'kelas', 'nama']);
            $table->dropUnique(['mata_kuliah', 'kelas', 'nama']);
        });

        Schema::table('cash_closings', function (Blueprint $table) {
            $table->unique(['semester_id', 'tanggal']);
            $table->dropUnique(['tanggal']);
        });

        Schema::drop('settings');
    }

    /** Hanya bisa dibatalkan selama semuanya masih dalam satu semester. */
    public function down(): void
    {
        if (DB::table('semesters')->count() > 1) {
            throw new RuntimeException('Sudah ada lebih dari satu semester, jadi migrasi ini tidak bisa dibatalkan. Pulihkan dari cadangan.');
        }

        Schema::create('settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->default(1)->primary();
            $this->settingColumns($table);
        });

        if ($semester = DB::table('semesters')->first()) {
            DB::table('settings')->insert(['id' => 1, ...array_intersect_key((array) $semester, array_flip(self::SETTINGS))]);
        }

        // Foreign key dilepas lebih dulu karena memakai index unik yang akan dihapus.
        Schema::table('groups', function (Blueprint $table) {
            $table->dropForeign(['semester_id']);
            $table->unique(['mata_kuliah', 'kelas', 'nama']);
            $table->dropUnique(['semester_id', 'mata_kuliah', 'kelas', 'nama']);
            $table->dropColumn('semester_id');
        });

        Schema::table('cash_closings', function (Blueprint $table) {
            $table->dropForeign(['semester_id']);
            $table->unique('tanggal');
            $table->dropUnique(['semester_id', 'tanggal']);
            $table->dropColumn('semester_id');
        });

        Schema::drop('semesters');
    }

    private function settingColumns(Blueprint $table): void
    {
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
    }
};
