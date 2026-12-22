<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'aksi' => 'submit_claim',
            'status_baru' => 'diajukan',
        ];
    }
}
