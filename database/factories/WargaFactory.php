<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class WargaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'nik' => fake()->unique()->numerify('################'),
            'alamat' => fake()->address(),
            'rt' => '001',
            'rw' => '002',
            'no_hp' => fake()->numerify('08##########'),
        ];
    }
}