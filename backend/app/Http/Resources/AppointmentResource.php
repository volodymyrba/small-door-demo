<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Appointment
 */
class AppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'notes'      => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'slot'       => SlotResource::make($this->whenLoaded('slot')),
            'patient'    => PatientResource::make($this->whenLoaded('patient')),
        ];
    }
}
