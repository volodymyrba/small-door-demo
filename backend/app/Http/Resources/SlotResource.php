<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AppointmentSlot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AppointmentSlot
 */
class SlotResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'starts_at'     => $this->starts_at?->toIso8601String(),
            'ends_at'       => $this->ends_at?->toIso8601String(),
            'care_provider' => CareProviderResource::make($this->whenLoaded('careProvider')),
            'is_booked'     => $this->relationLoaded('appointment')
                ? $this->appointment !== null
                : $this->isBooked(),
            'appointment_id' => $this->relationLoaded('appointment') && $this->appointment
                ? $this->appointment->id
                : null,
            'waitlist_count' => $this->whenCounted('waitlistEntries'),
        ];
    }
}
