<?php

declare(strict_types=1);

use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\Patient;
use App\Models\WaitlistEntry;

it('GET /api/v1/slots returns all slots with booked status', function () {
    $bookedSlot   = AppointmentSlot::factory()->create();
    $unbookedSlot = AppointmentSlot::factory()->create();
    Appointment::factory()->create(['slot_id' => $bookedSlot->id]);

    $response = $this->getJson('/api/v1/slots');

    $response->assertOk();
    $payload = collect($response->json('data'))->keyBy('id');
    expect($payload[$bookedSlot->id]['is_booked'])->toBeTrue()
        ->and($payload[$unbookedSlot->id]['is_booked'])->toBeFalse();
});

it('POST /api/v1/waitlist-entries joins successfully', function () {
    $slot    = AppointmentSlot::factory()->create();
    $patient = Patient::factory()->create();
    Appointment::factory()->create(['slot_id' => $slot->id]); // make it booked

    $response = $this->postJson('/api/v1/waitlist-entries', [
        'slot_id'    => $slot->id,
        'patient_id' => $patient->id,
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.status', WaitlistEntry::STATUS_WAITING)
        ->assertJsonPath('data.position', 1);
});

it('POST /api/v1/waitlist-entries rejects duplicate entries with 409', function () {
    $slot    = AppointmentSlot::factory()->create();
    $patient = Patient::factory()->create();

    $this->postJson('/api/v1/waitlist-entries', [
        'slot_id'    => $slot->id,
        'patient_id' => $patient->id,
    ])->assertCreated();

    $this->postJson('/api/v1/waitlist-entries', [
        'slot_id'    => $slot->id,
        'patient_id' => $patient->id,
    ])->assertStatus(409);
});

it('POST /api/v1/waitlist-entries validates inputs', function () {
    $this->postJson('/api/v1/waitlist-entries', [
        'slot_id'    => 99999,
        'patient_id' => 99999,
    ])->assertStatus(422);
});

it('DELETE /api/v1/appointments cancels and offers slot to waitlist #1', function () {
    $slot        = AppointmentSlot::factory()->create();
    $booker      = Patient::factory()->create();
    $waiter      = Patient::factory()->create();
    $appointment = Appointment::factory()->create([
        'slot_id'    => $slot->id,
        'patient_id' => $booker->id,
    ]);
    $waitEntry = WaitlistEntry::factory()->create([
        'slot_id'    => $slot->id,
        'patient_id' => $waiter->id,
        'position'   => 1,
    ]);

    $this->deleteJson("/api/v1/appointments/{$appointment->id}")->assertOk();

    expect($waitEntry->fresh()->status)->toBe(WaitlistEntry::STATUS_OFFERED);
});

it('POST /waitlist-entries/{id}/claim works in offered state', function () {
    $slot   = AppointmentSlot::factory()->create();
    $waiter = Patient::factory()->create();
    $entry  = WaitlistEntry::factory()->create([
        'slot_id'          => $slot->id,
        'patient_id'       => $waiter->id,
        'status'           => WaitlistEntry::STATUS_OFFERED,
        'position'         => 1,
        'offered_at'       => now(),
        'offer_expires_at' => now()->addMinutes(5),
    ]);

    $this->postJson("/api/v1/waitlist-entries/{$entry->id}/claim")
        ->assertOk()
        ->assertJsonPath('data.status', WaitlistEntry::STATUS_CLAIMED)
        ->assertJsonPath('meta.appointment_id', fn ($id) => is_int($id));
});

it('POST /waitlist-entries/{id}/claim is rejected for non-offered states', function () {
    $entry = WaitlistEntry::factory()->create(['status' => WaitlistEntry::STATUS_WAITING]);

    $this->postJson("/api/v1/waitlist-entries/{$entry->id}/claim")
        ->assertStatus(409);
});

it('POST /waitlist-entries/{id}/decline advances queue', function () {
    $slot = AppointmentSlot::factory()->create();
    [$alice, $bob] = Patient::factory()->count(2)->create();

    $aliceEntry = WaitlistEntry::factory()->create([
        'slot_id'          => $slot->id,
        'patient_id'       => $alice->id,
        'status'           => WaitlistEntry::STATUS_OFFERED,
        'position'         => 1,
        'offered_at'       => now(),
        'offer_expires_at' => now()->addMinutes(5),
    ]);
    $bobEntry = WaitlistEntry::factory()->create([
        'slot_id'    => $slot->id,
        'patient_id' => $bob->id,
        'status'     => WaitlistEntry::STATUS_WAITING,
        'position'   => 2,
    ]);

    $this->postJson("/api/v1/waitlist-entries/{$aliceEntry->id}/decline")->assertOk();

    expect($aliceEntry->fresh()->status)->toBe(WaitlistEntry::STATUS_DECLINED)
        ->and($bobEntry->fresh()->status)->toBe(WaitlistEntry::STATUS_OFFERED);
});

it('GET /waitlist-entries lazily expires offers past their deadline', function () {
    $slot          = AppointmentSlot::factory()->create();
    [$alice, $bob] = Patient::factory()->count(2)->create();

    $aliceEntry = WaitlistEntry::factory()->create([
        'slot_id'          => $slot->id,
        'patient_id'       => $alice->id,
        'status'           => WaitlistEntry::STATUS_OFFERED,
        'position'         => 1,
        'offered_at'       => now()->subMinutes(10),
        'offer_expires_at' => now()->subMinutes(5),
    ]);
    $bobEntry = WaitlistEntry::factory()->create([
        'slot_id'    => $slot->id,
        'patient_id' => $bob->id,
        'status'     => WaitlistEntry::STATUS_WAITING,
        'position'   => 2,
    ]);

    $this->getJson("/api/v1/waitlist-entries?patient_id={$alice->id}")->assertOk();

    expect($aliceEntry->fresh()->status)->toBe(WaitlistEntry::STATUS_EXPIRED)
        ->and($bobEntry->fresh()->status)->toBe(WaitlistEntry::STATUS_OFFERED);
});
