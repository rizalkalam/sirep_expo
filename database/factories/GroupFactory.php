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
            'mata_kuliah' => fake()->randomElement(['Basis Data', 'Jaringan Komputer']),
            'kelas' => fake()->randomElement(['A', 'B']),
            'angkatan' => fake()->numberBetween(2024, 2026),
            'nama' => 'Kelompok '.fake()->unique()->numberBetween(100, 99999),
            'perwakilan_nama' => fake()->name(),
            'perwakilan_nim' => fake()->numerify('0#########'),
            'token' => Str::random(40),
        ];
    }
}
