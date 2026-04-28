<?php

declare(strict_types=1);

use App\Exceptions\InvalidWaitlistTransition;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\Patient;
use App\Models\WaitlistEntry;
use App\Services\WaitlistService;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->service = app(WaitlistService::class);
});

it('joins a slot waitlist at the next position', function () {
    $slot = AppointmentSlot::factory()->create();
    [$alice, $bob] = Patient::factory()->count(2)->create();

    $first  = $this->service->join($slot, $alice);
    $second = $this->service->join($slot, $bob);

    expect($first->position)->toBe(1)
        ->and($first->status)->toBe(WaitlistEntry::STATUS_WAITING)
        ->and($second->position)->toBe(2)
        ->and($second->status)->toBe(WaitlistEntry::STATUS_WAITING);
});

it('rejects duplicate active entries for the same patient and slot', function () {
    $slot    = AppointmentSlot::factory()->create();
    $patient = Patient::factory()->create();

    $this->service->join($slot, $patient);

    $this->service->join($slot, $patient);
})->throws(InvalidWaitlistTransition::class);

it('offerNext picks the position-1 waiting entry and sets the offer window', function () {
    $slot = AppointmentSlot::factory()->create();
    [$alice, $bob] = Patient::factory()->count(2)->create();

    $this->service->join($slot, $alice);
    $this->service->join($slot, $bob);

    $offered = $this->service->offerNext($slot);

    expect($offered)->not->toBeNull()
        ->and($offered->patient_id)->toBe($alice->id)
        ->and($offered->status)->toBe(WaitlistEntry::STATUS_OFFERED)
        ->and($offered->offered_at)->not->toBeNull()
        ->and($offered->offer_expires_at)->not->toBeNull();
});

it('offerNext is a no-op when the slot is already booked', function () {
    $slot    = AppointmentSlot::factory()->create();
    $patient = Patient::factory()->create();
    Appointment::factory()->create(['slot_id' => $slot->id, 'patient_id' => $patient->id]);

    $waiter = Patient::factory()->create();
    $this->service->join($slot, $waiter);

    expect($this->service->offerNext($slot))->toBeNull();
});

it('advanceIfExpired marks expired offers and offers the next waiter', function () {
    $slot = AppointmentSlot::factory()->create();
    [$alice, $bob] = Patient::factory()->count(2)->create();

    $aliceEntry = $this->service->join($slot, $alice);
    $bobEntry   = $this->service->join($slot, $bob);

    $offered = $this->service->offerNext($slot);
    expect($offered->id)->toBe($aliceEntry->id);

    // Force expiry by rewinding offer_expires_at into the past.
    $offered->forceFill(['offer_expires_at' => CarbonImmutable::now()->subMinute()])->save();

    $checked = $this->service->advanceIfExpired($offered->fresh());

    expect($checked->status)->toBe(WaitlistEntry::STATUS_EXPIRED)
        ->and($bobEntry->fresh()->status)->toBe(WaitlistEntry::STATUS_OFFERED);
});

it('claim creates an appointment, marks claimed, and clears other waiters', function () {
    $slot = AppointmentSlot::factory()->create();
    [$alice, $bob] = Patient::factory()->count(2)->create();

    $aliceEntry = $this->service->join($slot, $alice);
    $bobEntry   = $this->service->join($slot, $bob);

    $this->service->offerNext($slot);

    $appointment = $this->service->claim($aliceEntry->fresh());

    expect($appointment)->toBeInstanceOf(Appointment::class)
        ->and($appointment->slot_id)->toBe($slot->id)
        ->and($appointment->patient_id)->toBe($alice->id)
        ->and($aliceEntry->fresh()->status)->toBe(WaitlistEntry::STATUS_CLAIMED)
        ->and($bobEntry->fresh()->status)->toBe(WaitlistEntry::STATUS_LEFT);
});

it('claim refuses when entry is not in offered state', function () {
    $slot    = AppointmentSlot::factory()->create();
    $patient = Patient::factory()->create();

    $entry = $this->service->join($slot, $patient);

    $this->service->claim($entry);
})->throws(InvalidWaitlistTransition::class);

it('decline marks declined and offers the slot to the next waiter', function () {
    $slot = AppointmentSlot::factory()->create();
    [$alice, $bob] = Patient::factory()->count(2)->create();

    $aliceEntry = $this->service->join($slot, $alice);
    $bobEntry   = $this->service->join($slot, $bob);
    $this->service->offerNext($slot);

    $this->service->decline($aliceEntry->fresh());

    expect($aliceEntry->fresh()->status)->toBe(WaitlistEntry::STATUS_DECLINED)
        ->and($bobEntry->fresh()->status)->toBe(WaitlistEntry::STATUS_OFFERED);
});

it('leave triggers offerNext only when the entry was offered', function () {
    $slot = AppointmentSlot::factory()->create();
    [$alice, $bob, $carol] = Patient::factory()->count(3)->create();

    $aliceEntry = $this->service->join($slot, $alice);
    $bobEntry   = $this->service->join($slot, $bob);
    $carolEntry = $this->service->join($slot, $carol);

    // Carol leaves while still in `waiting` — no advance.
    $this->service->leave($carolEntry->fresh());
    expect($aliceEntry->fresh()->status)->toBe(WaitlistEntry::STATUS_WAITING);

    // Alice gets offered, then leaves — advances to Bob.
    $this->service->offerNext($slot);
    $this->service->leave($aliceEntry->fresh());

    expect($aliceEntry->fresh()->status)->toBe(WaitlistEntry::STATUS_LEFT)
        ->and($bobEntry->fresh()->status)->toBe(WaitlistEntry::STATUS_OFFERED);
});

it('cancelAppointment deletes booking and offers slot to next waiter', function () {
    $slot   = AppointmentSlot::factory()->create();
    $booker = Patient::factory()->create();
    $waiter = Patient::factory()->create();

    $appointment = Appointment::factory()->create([
        'slot_id'    => $slot->id,
        'patient_id' => $booker->id,
    ]);
    $waitEntry = $this->service->join($slot, $waiter);

    $this->service->cancelAppointment($appointment);

    expect(Appointment::find($appointment->id))->toBeNull()
        ->and($waitEntry->fresh()->status)->toBe(WaitlistEntry::STATUS_OFFERED);
});
