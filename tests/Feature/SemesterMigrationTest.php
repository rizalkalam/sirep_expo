<?php

namespace Tests\Feature;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Server sudah berisi data, jadi migrasinya dicoba dari susunan database yang lama. */
class SemesterMigrationTest extends TestCase
{
    private const MIGRATION = 'database/migrations/2026_12_31_000001_create_semesters_table.php';

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh');
        $this->artisan('migrate:rollback', ['--path' => self::MIGRATION]);
        $this->assertTrue(Schema::hasTable('settings'));
    }

    protected function tearDown(): void
    {
        // Perubahan tabel tidak bisa dibatalkan transaksi, jadi pengujian berikutnya mulai dari database baru.
        $this->artisan('migrate:fresh');
        RefreshDatabaseState::$migrated = false;
        parent::tearDown();
    }

    public function test_data_lama_pindah_ke_satu_semester_tanpa_berubah(): void
    {
        $this->seedOldData();
        $tables = ['users', 'groups', 'submissions', 'payments', 'disputes', 'cash_closings', 'activity_logs'];
        $rows = fn (): array => collect($tables)->mapWithKeys(fn (string $table): array => [
            $table => DB::table($table)->orderBy('id')->get()->map(fn (object $row): array => collect((array) $row)->except('semester_id')->all())->all(),
        ])->all();
        $before = $rows();
        $oldSetting = (array) DB::table('settings')->first();

        $this->artisan('migrate')->assertSuccessful();

        $this->assertSame($before, $rows());
        $semester = (array) DB::table('semesters')->sole();
        $this->assertSame([20261, 'RB-', null], [$semester['kode'], $semester['awalan_bukti'], $semester['berakhir_pada']]);
        $this->assertSame(collect($oldSetting)->except('id')->all(), collect($semester)->only(array_keys($oldSetting))->except('id')->all());
        $this->assertSame([$semester['id']], DB::table('groups')->distinct()->pluck('semester_id')->all());
        $this->assertSame([$semester['id']], DB::table('cash_closings')->distinct()->pluck('semester_id')->all());
        $this->assertFalse(Schema::hasTable('settings'));

        // Dibatalkan, isinya kembali seperti semula.
        $this->artisan('migrate:rollback', ['--path' => self::MIGRATION])->assertSuccessful();
        $this->assertSame($before, $rows());
        $this->assertSame($oldSetting, (array) DB::table('settings')->sole());
    }

    public function test_kelompok_tanpa_pengaturan_tetap_punya_semester(): void
    {
        DB::table('groups')->insert(['nama' => 'Kelompok 1', 'token' => str_repeat('a', 40)]);

        $this->artisan('migrate')->assertSuccessful();

        $this->assertSame(DB::table('semesters')->sole()->id, DB::table('groups')->sole()->semester_id);
    }

    public function test_database_kosong_tidak_dibuatkan_semester(): void
    {
        $this->artisan('migrate')->assertSuccessful();

        $this->assertDatabaseCount('semesters', 0);
    }

    public function test_database_menolak_dua_semester_aktif(): void
    {
        $this->artisan('migrate');
        $row = fn (int $code, ?string $ended): array => ['kode' => $code, 'awalan_bukti' => "RB-{$code}-", 'berakhir_pada' => $ended];
        DB::table('semesters')->insert([$row(20251, '2026-01-01'), $row(20252, '2026-07-01'), $row(20261, null)]);

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('semesters')->insert($row(20262, null));
    }

    private function seedOldData(): void
    {
        $at = '2026-12-20 08:00:00';
        $times = ['created_at' => $at, 'updated_at' => $at];
        $user = DB::table('users')->insertGetId(['name' => 'Panitia', 'email' => 'p@contoh.test', 'password' => 'x', 'role' => 'admin', 'is_active' => 1, ...$times]);
        DB::table('settings')->insert([
            'id' => 1, 'plafon' => 80000, 'metode_bayar' => 'keduanya', 'kas_awal' => 5000000, 'batas_pengajuan' => '2027-01-10',
            'jadwal_pengambilan' => "Senin\nSelasa", 'tempat_pengambilan' => 'Sekretariat', 'batas_pengambilan' => '2027-01-20',
            'batas_sanggahan' => '2027-01-25', 'kontak' => '0812', ...$times,
        ]);

        foreach (['diajukan', 'ditolak', 'sudah_diambil'] as $index => $status) {
            $number = $index + 1;
            $group = DB::table('groups')->insertGetId([
                'mata_kuliah' => 'Basis Data', 'kelas' => 'A', 'angkatan' => 2024, 'nama' => "Kelompok {$number}",
                'perwakilan_nama' => 'Budi', 'perwakilan_nim' => "001{$number}", 'token' => str_pad((string) $number, 40, 'x'), ...$times,
            ]);
            $submission = DB::table('submissions')->insertGetId([
                'group_id' => $group, 'no_bukti' => "RB-00{$number}", 'judul_poster' => 'Poster', 'perwakilan_nama' => 'Budi', 'perwakilan_nim' => "001{$number}",
                'whatsapp' => '0812', 'tanggal_cetak' => '2026-12-19', 'percetakan' => 'Cetak', 'nominal_nota' => 85000,
                'nominal_disetujui' => $status === 'sudah_diambil' ? 75000 : null, 'status' => $status,
                'nota_path' => "nota/{$number}.jpg", 'nota_hash' => str_repeat((string) $number, 64), 'poster_path' => "poster/{$number}.jpg", 'setuju_aturan_pada' => $at, ...$times,
            ]);
            DB::table('activity_logs')->insert(['submission_id' => $submission, 'aksi' => 'submit_claim', 'status_baru' => 'diajukan', 'data' => '{"a": 1}', 'created_at' => $at]);
        }

        DB::table('payments')->insert(['submission_id' => $submission, 'metode' => 'tunai', 'nominal' => 75000, 'nota_asli_diterima' => 1, 'dibayar_pada' => $at, 'dibayar_oleh' => $user, 'bukti_path' => 'bukti/3.jpg', ...$times]);
        DB::table('disputes')->insert(['submission_id' => $submission, 'isi' => 'Kurang', ...$times]);

        foreach (['2026-12-20', '2026-12-21'] as $date) {
            DB::table('cash_closings')->insert(['tanggal' => $date, 'kas_seharusnya' => 4925000, 'kas_dihitung' => 4925000, 'tanda_terima_seharusnya' => 1, 'tanda_terima_dihitung' => 1, 'ditutup_oleh' => $user, ...$times]);
        }
    }
}
