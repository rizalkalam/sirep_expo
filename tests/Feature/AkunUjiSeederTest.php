<?php

namespace Tests\Feature;

use App\Enums\PaymentMethodOption;
use App\Enums\UserRole;
use App\Models\Group;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\AkunUjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkunUjiSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_hanya_satu_admin_dengan_pengaturan_siap_dipakai(): void
    {
        $this->seed(AkunUjiSeeder::class);

        $this->assertSame(UserRole::Admin, User::sole()->role);
        $this->assertSame(0, Group::count());
        $this->assertSame(75000, Setting::current()->plafon);
        $this->assertSame(PaymentMethodOption::Keduanya, Setting::current()->metode_bayar);
    }
}
