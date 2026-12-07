<?php

namespace Database\Factories;

use App\Models\Guru;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guru>
 */
class GuruFactory extends Factory
{
    protected $model = Guru::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'peran' => 'Guru',
            'foto' => null,
            'urutan' => fake()->numberBetween(1, 50),
            'tampil' => true,
        ];
    }

    public function disembunyikan(): static
    {
        return $this->state(['tampil' => false]);
    }
}
