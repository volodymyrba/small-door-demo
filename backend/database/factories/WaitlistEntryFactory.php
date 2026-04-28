<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AppointmentSlot;
use App\Models\Patient;
use App\Models\WaitlistEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WaitlistEntry>
 */
class WaitlistEntryFactory extends Factory
{
    protected $model = WaitlistEntry::class;

    public function definition(): array
    {
        return [
            'slot_id'    => AppointmentSlot::factory(),
            'patient_id' => Patient::factory(),
            'status'     => WaitlistEntry::STATUS_WAITING,
            'position'   => 1,
        ];
    }
}
