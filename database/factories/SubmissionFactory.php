<?php

namespace Database\Factories;

use App\Enums\SubmissionStatus;
use App\Models\Group;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Submission>
 */
class SubmissionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'no_bukti' => 'RB-'.fake()->unique()->numberBetween(1000, 99999),
            'judul_poster' => fake()->sentence(4),
            'perwakilan_nama' => fn (array $attributes) => Group::findOrFail($attributes['group_id'])->perwakilan_nama,
            'perwakilan_nim' => fn (array $attributes) => Group::findOrFail($attributes['group_id'])->perwakilan_nim,
            'whatsapp' => fake()->numerify('0812########'),
            'tanggal_cetak' => today()->subDays(3),
            'percetakan' => 'Percetakan '.fake()->lastName(),
            'nomor_nota' => fake()->unique()->numerify('INV-######'),
            'nominal_nota' => 85000,
            'status' => SubmissionStatus::Diajukan,
            'nota_path' => 'nota/'.fake()->uuid().'.jpg',
            'nota_hash' => hash('sha256', fake()->uuid()),
            'poster_path' => 'poster/'.fake()->uuid().'.jpg',
            'setuju_aturan_pada' => now(),
        ];
    }

    public function perluRevisi(): static
    {
        return $this->state(['status' => SubmissionStatus::PerluRevisi, 'catatan' => 'Foto nota buram.']);
    }

    public function ditolak(): static
    {
        return $this->state(['status' => SubmissionStatus::Ditolak, 'catatan' => 'Nota bukan untuk cetak poster A1.']);
    }

    public function disetujui(int $nominal = 75000): static
    {
        return $this->state([
            'status' => SubmissionStatus::Disetujui,
            'nominal_disetujui' => $nominal,
            'approved_by' => User::factory(),
            'approved_at' => now(),
        ]);
    }

    public function sudahDiambil(int $nominal = 75000): static
    {
        return $this->disetujui($nominal)->state(['status' => SubmissionStatus::SudahDiambil]);
    }

    public function sudahDitransfer(int $nominal = 75000): static
    {
        return $this->disetujui($nominal)->denganRekening()->state(['status' => SubmissionStatus::SudahDitransfer]);
    }

    public function denganRekening(): static
    {
        return $this->state(fn (array $attributes) => [
            'bank' => 'BCA',
            'no_rekening' => fake()->numerify('00########'),
            'pemilik_rekening' => $attributes['perwakilan_nama'],
        ]);
    }
}
