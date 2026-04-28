<?php

declare(strict_types=1);

use App\Models\Appointment;
use App\Services\WaitlistService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Browser-friendly cancel alias — INSTRUCTIONS.md asks for a single curl/URL
// to trigger the offer flow without ceremony.
Route::get('/cancel', function (Request $request, WaitlistService $service) {
    $request->validate(['appointment_id' => ['required', 'integer']]);

    $appointment = Appointment::findOrFail($request->integer('appointment_id'));
    $slotId = $appointment->slot_id;
    $service->cancelAppointment($appointment);

    return response()->json([
        'message' => "Appointment {$appointment->id} cancelled. Slot {$slotId} offered to next waitlist entry (if any).",
    ]);
});

Route::get('/', fn () => response()->json([
    'name'    => config('app.name'),
    'docs'    => '/api/v1/slots',
    'health'  => '/up',
]));
