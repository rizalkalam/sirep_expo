<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /** Bawaannya pembayaran tunai yang lengkap. */
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory()->sudahDiambil(),
            'metode' => PaymentMethod::Tunai,
            'nominal' => fn (array $attributes) => Submission::findOrFail($attributes['submission_id'])->nominal_disetujui,
            'nota_asli_diterima' => true,
            'dibayar_pada' => now(),
            'dibayar_oleh' => User::factory(),
            'pengambil_nama' => fake()->name(),
            'pengambil_nim' => fake()->numerify('0#########'),
            'bukti_path' => 'bukti/'.fake()->uuid().'.jpg',
        ];
    }

    public function transfer(): static
    {
        return $this->state([
            'submission_id' => Submission::factory()->sudahDitransfer(),
            'metode' => PaymentMethod::Transfer,
            'pengambil_nama' => null,
            'pengambil_nim' => null,
        ]);
    }
}
