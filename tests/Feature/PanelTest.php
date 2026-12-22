<?php

namespace Tests\Feature;

use App\Actions\UpdateSettings;
use App\Enums\UserRole;
use App\Exceptions\ActionNotAllowed;
use App\Filament\Pages\Pengaturan;
use App\Filament\Resources\Groups\Pages\ManageGroups;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Group;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use App\Support\GroupImport;
use App\Support\GroupLinksFile;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_hak_akses_sesuai_tabel_peran(): void
    {
        $submission = Submission::factory()->create();
        $all = ['admin', 'panitia'];

        $table = [
            'view' => $all,
            'viewBankAccount' => $all,
            'review' => $all,
            'pay' => $all,
            'closeCash' => $all,
            'communicate' => $all,
            'export' => $all,
            'voidPayment' => ['admin'],
            'payLate' => ['admin'],
        ];

        foreach (UserRole::cases() as $role) {
            $user = User::factory()->role($role)->create();
            $inactive = User::factory()->role($role)->inactive()->create();

            foreach ($table as $ability => $roles) {
                $this->assertSame(in_array($role->value, $roles, true), Gate::forUser($user)->allows($ability, $submission), "{$role->value} {$ability}");
                $this->assertFalse(Gate::forUser($inactive)->allows($ability, $submission));
            }

            foreach ([['update', Setting::class], ['viewAny', Group::class], ['viewAny', User::class]] as [$ability, $model]) {
                $this->assertSame($role === UserRole::Admin, Gate::forUser($user)->allows($ability, $model));
                $this->assertFalse(Gate::forUser($inactive)->allows($ability, $model));
            }
        }
    }

    public function test_halaman_admin_hanya_bisa_dibuka_admin(): void
    {
        foreach (UserRole::cases() as $role) {
            $this->actingAs(User::factory()->role($role)->create());
            $status = $role === UserRole::Admin ? 200 : 403;

            $this->get('/panitia')->assertOk();
            $this->get('/panitia/pengaturan')->assertStatus($status);
            $this->get('/panitia/kelompok')->assertStatus($status);
            $this->get('/panitia/akun')->assertStatus($status);
        }
    }

    public function test_akun_nonaktif_tidak_bisa_masuk_panel(): void
    {
        foreach (UserRole::cases() as $role) {
            $this->actingAs(User::factory()->role($role)->inactive()->create());

            $this->get('/panitia')->assertForbidden();
            $this->get('/panitia/kelompok')->assertForbidden();
        }
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/panitia/pengaturan')->assertRedirect('/panitia/login');
    }

    public function test_admin_menyimpan_pengaturan(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Pengaturan::class)
            ->fillForm(['plafon' => 80000, 'kas_awal' => 500000, 'metode_bayar' => 'transfer', 'kontak' => '0812'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([80000, 500000, 'transfer'], [
            Setting::current()->plafon, Setting::current()->kas_awal, Setting::current()->metode_bayar->value,
        ]);
    }

    public function test_plafon_terkunci_setelah_ada_persetujuan(): void
    {
        $admin = User::factory()->create();
        Setting::factory()->create();
        Submission::factory()->disetujui()->create();

        $this->actingAs($admin);
        Livewire::test(Pengaturan::class)
            ->assertFormFieldIsDisabled('plafon')
            ->fillForm(['kontak' => 'baru'])
            ->call('save');
        $this->assertSame([75000, 'baru'], [Setting::current()->plafon, Setting::current()->kontak]);

        $this->expectException(ActionNotAllowed::class);
        app(UpdateSettings::class)->handle($admin, ['plafon' => 90000]);
    }

    public function test_bukan_admin_tidak_bisa_mengubah_pengaturan_lewat_aksi(): void
    {
        $this->expectException(AuthorizationException::class);
        app(UpdateSettings::class)->handle(User::factory()->role(UserRole::Panitia)->create(), ['plafon' => 1]);
    }

    public function test_tempel_daftar_melewati_nama_yang_sudah_ada_dan_membuat_token(): void
    {
        Group::factory()->create(['nama' => 'Kelompok 1']);
        $text = "kelompok 1;Ani;01\n  Kelompok   2 ; Budi ;0123\n\nKelompok 2;Lain;02\r\nKelompok 3\tCitra\t0456\nKelompok 4;Dewi";

        $this->assertSame(
            [
                'new' => [
                    ['nama' => 'Kelompok 2', 'perwakilan_nama' => 'Budi', 'perwakilan_nim' => '0123'],
                    ['nama' => 'Kelompok 3', 'perwakilan_nama' => 'Citra', 'perwakilan_nim' => '0456'],
                ],
                'skipped' => ['kelompok 1', 'Kelompok 2'],
                'invalid' => ['Kelompok 4;Dewi'],
            ],
            GroupImport::preview($text),
        );

        $this->actingAs(User::factory()->create());
        Livewire::test(ManageGroups::class)->callAction('impor', ['daftar' => $text])->assertHasNoFormErrors();

        $this->assertSame(3, Group::count());
        $this->assertSame('0123', Group::where('nama', 'Kelompok 2')->sole()->perwakilan_nim);
        $this->assertSame([40, 40, 40], Group::all()->map(fn (Group $g) => strlen($g->token))->all());
    }

    public function test_ganti_tautan_membuat_tautan_lama_tidak_berlaku(): void
    {
        $group = Group::factory()->create();
        $old = $group->link();
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageGroups::class)->callAction(TestAction::make('gantiToken')->table($group));

        $this->assertNotSame($old, $group->fresh()->link());
    }

    public function test_kelompok_yang_sudah_mengajukan_tidak_bisa_dihapus_dari_panel(): void
    {
        $submitted = Submission::factory()->create()->group;
        $empty = Group::factory()->create();
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageGroups::class)
            ->assertActionHidden(TestAction::make('delete')->table($submitted))
            ->assertActionVisible(TestAction::make('delete')->table($empty));
    }

    public function test_perwakilan_terkunci_setelah_mengajukan_kecuali_perlu_revisi(): void
    {
        $locked = Submission::factory()->create()->group;
        $revision = Submission::factory()->perluRevisi()->create()->group;
        $this->actingAs(User::factory()->create());

        foreach ([$locked, $revision] as $group) {
            Livewire::test(ManageGroups::class)
                ->callAction(TestAction::make('edit')->table($group), ['nama' => $group->nama, 'perwakilan_nama' => 'Baru', 'perwakilan_nim' => '0999']);
        }

        $this->assertNotSame('0999', $locked->fresh()->perwakilan_nim);
        $this->assertSame('0999', $revision->fresh()->perwakilan_nim);
    }

    public function test_daftar_tautan_berisi_sel_teks(): void
    {
        $group = Group::factory()->create(['nama' => '=1+1']);
        $path = GroupLinksFile::create();
        $zip = new ZipArchive;
        $zip->open($path);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);

        $this->assertStringContainsString('t="inlineStr"><is><t>=1+1</t>', $sheet);
        $this->assertStringContainsString($group->link(), $sheet);
        $this->assertStringNotContainsString('<f>', $sheet);
    }

    public function test_admin_mengelola_akun_tanpa_bisa_mengunci_diri_sendiri(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(ManageUsers::class)
            ->callAction('create', ['name' => 'Sari', 'email' => 'sari@contoh.test', 'password' => 'rahasia123', 'role' => 'panitia'])
            ->assertHasNoFormErrors()
            ->callAction(TestAction::make('edit')->table($admin), ['role' => 'panitia', 'is_active' => false]);

        $sari = User::where('email', 'sari@contoh.test')->sole();
        $this->assertSame(UserRole::Panitia, $sari->role);
        $this->assertTrue(Hash::check('rahasia123', $sari->password));
        $this->assertSame([UserRole::Admin, true], [$admin->fresh()->role, $admin->fresh()->is_active]);

        Livewire::test(ManageUsers::class)->callAction(TestAction::make('edit')->table($sari), ['is_active' => false, 'password' => '']);
        $this->assertFalse($sari->fresh()->is_active);
        $this->assertTrue(Hash::check('rahasia123', $sari->fresh()->password));
    }

    public function test_perintah_membuat_admin(): void
    {
        $this->artisan('panitia:admin')
            ->expectsQuestion('Nama', 'Ketua')
            ->expectsQuestion('Email', 'ketua@contoh.test')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'rahasia123')
            ->assertSuccessful();

        $this->assertSame(UserRole::Admin, User::sole()->role);

        $this->artisan('panitia:admin')
            ->expectsQuestion('Nama', 'Lain')
            ->expectsQuestion('Email', 'lain@contoh.test')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'beda12345')
            ->assertFailed();

        $this->assertSame(1, User::count());
    }
}
