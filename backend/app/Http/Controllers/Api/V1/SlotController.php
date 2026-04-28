<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SlotResource;
use App\Models\AppointmentSlot;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SlotController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $slots = AppointmentSlot::query()
            ->with(['careProvider', 'appointment'])
            ->withCount(['waitlistEntries' => fn ($q) =>
                $q->whereIn('status', ['waiting', 'offered'])
            ])
            ->orderBy('starts_at')
            ->get();

        return SlotResource::collection($slots);
    }

    public function show(AppointmentSlot $slot): SlotResource
    {
        $slot->load(['careProvider', 'appointment'])
            ->loadCount(['waitlistEntries' => fn ($q) =>
                $q->whereIn('status', ['waiting', 'offered'])
            ]);

        return SlotResource::make($slot);
    }
}
