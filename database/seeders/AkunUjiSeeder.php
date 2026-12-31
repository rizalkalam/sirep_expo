<?php

namespace Database\Seeders;

use App\Enums\PaymentMethodOption;
use App\Enums\UserRole;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Satu akun untuk mencoba dari database kosong. Berperan admin supaya bisa menambah
 * kelompok, serta menyetujui lalu membayar sendiri. Hanya untuk laptop, kata sandinya "password".
 */
class AkunUjiSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Akun uji hanya boleh dibuat di lingkungan lokal.');
        }

        User::query()->firstOrCreate(
            ['email' => 'admin@contoh.test'],
            ['name' => 'Panitia Uji', 'password' => 'password', 'role' => UserRole::Admin],
        );

        // Pengaturan dasar supaya pengajuan langsung bisa disetujui. Kontak diisi sendiri dari panel.
        if (! Semester::query()->exists()) {
            Semester::current()->update(['plafon' => 75000, 'metode_bayar' => PaymentMethodOption::Keduanya]);
        }
    }
}
