<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\SlotUpdated;
use App\Exceptions\InvalidWaitlistTransition;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\Patient;
use App\Models\WaitlistEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Owns every WaitlistEntry state transition. Controllers call into this service —
 * they never mutate `status`, `position`, or offer timestamps directly.
 *
 * Why a service: the rules (queue ordering, lazy expiry, auto-advance on cancel/decline)
 * are non-trivial and must be testable in isolation, independent of HTTP concerns.
 */
class WaitlistService
{
    public function __construct(
        private readonly int $offerWindowMinutes,
    ) {}

    /**
     * Add a patient to the back of a slot's waitlist.
     *
     * Throws if the patient already has an active entry for this slot.
     */
    public function join(AppointmentSlot $slot, Patient $patient): WaitlistEntry
    {
        return DB::transaction(function () use ($slot, $patient): WaitlistEntry {
            $existing = WaitlistEntry::query()
                ->where('slot_id', $slot->id)
                ->where('patient_id', $patient->id)
                ->whereIn('status', WaitlistEntry::ACTIVE_STATUSES)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                throw new InvalidWaitlistTransition(
                    'Patient already has an active waitlist entry for this slot.'
                );
            }

            $nextPosition = (int) WaitlistEntry::query()
                ->where('slot_id', $slot->id)
                ->whereIn('status', WaitlistEntry::ACTIVE_STATUSES)
                ->lockForUpdate()
                ->max('position') + 1;

            $entry = WaitlistEntry::create([
                'slot_id'    => $slot->id,
                'patient_id' => $patient->id,
                'status'     => WaitlistEntry::STATUS_WAITING,
                'position'   => $nextPosition,
            ]);

            $this->broadcastSlot($slot);
            return $entry->fresh();
        });
    }

    /**
     * Find the position-#1 waiting entry for a slot and move it to `offered`.
     * Skips slots that are still booked. Idempotent if no waiting entries exist
     * or someone is already in `offered`.
     */
    public function offerNext(AppointmentSlot $slot): ?WaitlistEntry
    {
        return DB::transaction(function () use ($slot): ?WaitlistEntry {
            // If the slot is booked we have nothing to offer.
            if ($slot->fresh()->isBooked()) {
                return null;
            }

            // Don't double-offer if someone already holds an active offer.
            $alreadyOffered = WaitlistEntry::query()
                ->where('slot_id', $slot->id)
                ->where('status', WaitlistEntry::STATUS_OFFERED)
                ->lockForUpdate()
                ->exists();

            if ($alreadyOffered) {
                return null;
            }

            $next = WaitlistEntry::query()
                ->where('slot_id', $slot->id)
                ->where('status', WaitlistEntry::STATUS_WAITING)
                ->orderBy('position')
                ->lockForUpdate()
                ->first();

            if ($next === null) {
                return null;
            }

            $now = CarbonImmutable::now();
            $next->update([
                'status'           => WaitlistEntry::STATUS_OFFERED,
                'offered_at'       => $now,
                'offer_expires_at' => $now->addMinutes($this->offerWindowMinutes),
            ]);

            Log::info('[waitlist] offer extended', [
                'entry_id'  => $next->id,
                'slot_id'   => $slot->id,
                'patient_id' => $next->patient_id,
                'expires_at' => $next->offer_expires_at?->toIso8601String(),
            ]);

            $this->broadcastSlot($slot);
            return $next->fresh();
        });
    }

    /**
     * Lazy expiry: if the entry is `offered` and the deadline has passed, mark
     * it `expired` and offer the slot to the next waiting patient. Called on
     * every read to avoid needing a queue worker for the demo.
     */
    public function advanceIfExpired(WaitlistEntry $entry): WaitlistEntry
    {
        if (! $entry->isOfferExpired()) {
            return $entry;
        }

        return DB::transaction(function () use ($entry): WaitlistEntry {
            $entry->refresh();

            if (! $entry->isOfferExpired()) {
                return $entry;
            }

            $entry->update([
                'status'       => WaitlistEntry::STATUS_EXPIRED,
                'responded_at' => CarbonImmutable::now(),
            ]);

            Log::info('[waitlist] offer expired', ['entry_id' => $entry->id]);

            $this->offerNext($entry->slot);
            return $entry->fresh();
        });
    }

    /**
     * Patient accepts the offered slot: create the Appointment, mark `claimed`,
     * and cancel any other active entries for the same slot.
     */
    public function claim(WaitlistEntry $entry): Appointment
    {
        return DB::transaction(function () use ($entry): Appointment {
            $entry->refresh();

            if ($entry->status !== WaitlistEntry::STATUS_OFFERED) {
                throw new InvalidWaitlistTransition(
                    "Cannot claim entry in state `{$entry->status}` — only `offered` entries can be claimed."
                );
            }

            if ($entry->isOfferExpired()) {
                $this->advanceIfExpired($entry);
                throw new InvalidWaitlistTransition('Offer has expired.');
            }

            // Race guard: another patient may have just claimed the slot.
            if ($entry->slot->isBooked()) {
                throw new InvalidWaitlistTransition('Slot is no longer available.');
            }

            $appointment = Appointment::create([
                'slot_id'    => $entry->slot_id,
                'patient_id' => $entry->patient_id,
                'notes'      => 'Claimed via waitlist',
            ]);

            $entry->update([
                'status'       => WaitlistEntry::STATUS_CLAIMED,
                'responded_at' => CarbonImmutable::now(),
            ]);

            // Anyone else still waiting on this slot is out of luck — close them.
            WaitlistEntry::query()
                ->where('slot_id', $entry->slot_id)
                ->where('id', '!=', $entry->id)
                ->whereIn('status', WaitlistEntry::ACTIVE_STATUSES)
                ->update([
                    'status'       => WaitlistEntry::STATUS_LEFT,
                    'responded_at' => CarbonImmutable::now(),
                ]);

            Log::info('[waitlist] claimed', [
                'entry_id'       => $entry->id,
                'appointment_id' => $appointment->id,
            ]);

            $this->broadcastSlot($entry->slot);
            return $appointment;
        });
    }

    /**
     * Patient declines the offer: mark `declined`, advance the queue.
     */
    public function decline(WaitlistEntry $entry): WaitlistEntry
    {
        return DB::transaction(function () use ($entry): WaitlistEntry {
            $entry->refresh();

            if ($entry->status !== WaitlistEntry::STATUS_OFFERED) {
                throw new InvalidWaitlistTransition(
                    "Cannot decline entry in state `{$entry->status}` — only `offered` entries can be declined."
                );
            }

            $entry->update([
                'status'       => WaitlistEntry::STATUS_DECLINED,
                'responded_at' => CarbonImmutable::now(),
            ]);

            Log::info('[waitlist] declined', ['entry_id' => $entry->id]);

            $this->offerNext($entry->slot);
            return $entry->fresh();
        });
    }

    /**
     * Patient leaves the waitlist. If they were holding an active offer, advance
     * the queue so the next waiter gets a chance.
     */
    public function leave(WaitlistEntry $entry): WaitlistEntry
    {
        return DB::transaction(function () use ($entry): WaitlistEntry {
            $entry->refresh();

            if (! $entry->isActive()) {
                throw new InvalidWaitlistTransition(
                    "Cannot leave entry in terminal state `{$entry->status}`."
                );
            }

            $wasOffered = $entry->status === WaitlistEntry::STATUS_OFFERED;

            $entry->update([
                'status'       => WaitlistEntry::STATUS_LEFT,
                'responded_at' => CarbonImmutable::now(),
            ]);

            Log::info('[waitlist] left', [
                'entry_id'    => $entry->id,
                'was_offered' => $wasOffered,
            ]);

            if ($wasOffered) {
                $this->offerNext($entry->slot);
            }

            return $entry->fresh();
        });
    }

    /**
     * Cancel an appointment and offer the slot to the next waiter.
     */
    public function cancelAppointment(Appointment $appointment): void
    {
        DB::transaction(function () use ($appointment): void {
            $slot = $appointment->slot;
            $appointment->delete();

            Log::info('[waitlist] appointment cancelled', [
                'appointment_id' => $appointment->id,
                'slot_id'        => $slot->id,
            ]);

            $this->offerNext($slot);
        });
    }

    private function broadcastSlot(AppointmentSlot $slot): void
    {
        event(new SlotUpdated($slot->id));
    }
}
