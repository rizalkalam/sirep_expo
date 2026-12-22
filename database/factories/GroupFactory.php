<?php

namespace Database\Factories;

use App\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Group>
 */
class GroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama' => 'Kelompok '.fake()->unique()->numberBetween(100, 99999),
            'token' => Str::random(40),
        ];
    }
}
