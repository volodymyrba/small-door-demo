<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AppointmentSlot;
use App\Models\CareProvider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppointmentSlot>
 */
class AppointmentSlotFactory extends Factory
{
    protected $model = AppointmentSlot::class;

    public function definition(): array
    {
        $start = fake()->dateTimeBetween('+1 day', '+1 week');
        $end   = (clone $start)->modify('+30 minutes');

        return [
            'care_provider_id' => CareProvider::factory(),
            'starts_at'        => $start,
            'ends_at'          => $end,
        ];
    }
}
