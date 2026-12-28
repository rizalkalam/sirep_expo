<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            // Nullable hanya untuk baris lama. Nama cukup unik di dalam satu mata kuliah dan kelas.
            $table->string('mata_kuliah', 100)->nullable()->after('id');
            $table->string('kelas', 20)->nullable()->after('mata_kuliah');
            $table->dropUnique(['angkatan', 'nama']);
            $table->unique(['mata_kuliah', 'kelas', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->dropUnique(['mata_kuliah', 'kelas', 'nama']);
            $table->unique(['angkatan', 'nama']);
            $table->dropColumn(['mata_kuliah', 'kelas']);
        });
    }
};
