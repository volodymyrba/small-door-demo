<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\InvalidWaitlistTransition;
use App\Http\Controllers\Controller;
use App\Http\Requests\JoinWaitlistRequest;
use App\Http\Resources\WaitlistEntryResource;
use App\Models\AppointmentSlot;
use App\Models\Patient;
use App\Models\WaitlistEntry;
use App\Services\WaitlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WaitlistEntryController extends Controller
{
    public function __construct(private readonly WaitlistService $service)
    {
    }

    /**
     * GET /api/v1/waitlist-entries?patient_id=N
     *
     * Walks the patient's active and recent entries, lazily expiring offers
     * whose deadline has passed before serializing.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
        ]);

        $entries = WaitlistEntry::query()
            ->where('patient_id', $request->integer('patient_id'))
            ->with(['slot.careProvider', 'slot.appointment'])
            ->orderByDesc('created_at')
            ->get();

        // Lazy expiry: re-check every entry whose offer may have lapsed.
        foreach ($entries as $entry) {
            $this->service->advanceIfExpired($entry);
        }

        // Re-fetch so updated statuses are reflected.
        $entries = WaitlistEntry::query()
            ->where('patient_id', $request->integer('patient_id'))
            ->with(['slot.careProvider', 'slot.appointment'])
            ->orderByDesc('created_at')
            ->get();

        return WaitlistEntryResource::collection($entries);
    }

    /**
     * POST /api/v1/waitlist-entries
     */
    public function store(JoinWaitlistRequest $request): JsonResponse
    {
        $slot    = AppointmentSlot::findOrFail($request->integer('slot_id'));
        $patient = Patient::findOrFail($request->integer('patient_id'));

        try {
            $entry = $this->service->join($slot, $patient);
        } catch (InvalidWaitlistTransition $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        $entry->load(['slot.careProvider', 'slot.appointment']);

        return WaitlistEntryResource::make($entry)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * DELETE /api/v1/waitlist-entries/{entry}
     */
    public function destroy(WaitlistEntry $entry): JsonResponse
    {
        try {
            $this->service->leave($entry);
        } catch (InvalidWaitlistTransition $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json(null, 204);
    }

    /**
     * POST /api/v1/waitlist-entries/{entry}/claim
     */
    public function claim(WaitlistEntry $entry): JsonResponse
    {
        try {
            $appointment = $this->service->claim($entry);
        } catch (InvalidWaitlistTransition $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        $entry->refresh()->load(['slot.careProvider', 'slot.appointment']);

        return response()->json([
            'data' => WaitlistEntryResource::make($entry),
            'meta' => ['appointment_id' => $appointment->id],
        ]);
    }

    /**
     * POST /api/v1/waitlist-entries/{entry}/decline
     */
    public function decline(WaitlistEntry $entry): JsonResponse
    {
        try {
            $this->service->decline($entry);
        } catch (InvalidWaitlistTransition $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        $entry->refresh()->load(['slot.careProvider', 'slot.appointment']);
        return WaitlistEntryResource::make($entry)->response();
    }
}
