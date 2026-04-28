<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\CareProvider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CareProvider>
 */
class CareProviderFactory extends Factory
{
    protected $model = CareProvider::class;

    public function definition(): array
    {
        return [
            'name' => 'Dr. ' . fake()->name(),
            'role' => fake()->randomElement(['veterinarian', 'vet_tech']),
        ];
    }
}
