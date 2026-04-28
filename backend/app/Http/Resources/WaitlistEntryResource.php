<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\WaitlistEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WaitlistEntry
 */
class WaitlistEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'status'            => $this->status,
            'position'          => $this->position,
            'offered_at'        => $this->offered_at?->toIso8601String(),
            'offer_expires_at'  => $this->offer_expires_at?->toIso8601String(),
            'responded_at'      => $this->responded_at?->toIso8601String(),
            'created_at'        => $this->created_at?->toIso8601String(),
            'slot'              => SlotResource::make($this->whenLoaded('slot')),
            'patient'           => PatientResource::make($this->whenLoaded('patient')),
        ];
    }
}
