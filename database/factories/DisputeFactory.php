<?php

namespace Database\Factories;

use App\Models\Dispute;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dispute>
 */
class DisputeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory()->ditolak(),
            'isi' => fake()->paragraph(),
        ];
    }
}
