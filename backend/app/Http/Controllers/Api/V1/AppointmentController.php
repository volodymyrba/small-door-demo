<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Services\WaitlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AppointmentController extends Controller
{
    public function __construct(private readonly WaitlistService $service)
    {
    }

    /**
     * GET /api/v1/appointments?patient_id=N
     *
     * Lists a patient's confirmed appointments — used by the UI to show "My
     * Appointments" with a Cancel button so the offer flow is testable end
     * to end without leaving the page.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
        ]);

        $appointments = Appointment::query()
            ->where('patient_id', $request->integer('patient_id'))
            ->with(['slot.careProvider'])
            ->orderByDesc('created_at')
            ->get();

        return AppointmentResource::collection($appointments);
    }

    /**
     * DELETE /api/v1/appointments/{appointment}
     *
     * Cancels the booking and offers the slot to the next patient on the waitlist.
     */
    public function destroy(Appointment $appointment): JsonResponse
    {
        $this->service->cancelAppointment($appointment);
        return response()->json(['message' => 'Appointment cancelled.']);
    }
}
