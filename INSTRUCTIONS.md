# Small Door Veterinary Take-Home Challenge: Appointment Waitlist

## Overview

At Small Door, appointments with popular providers fill up fast. We want a **waitlist** so patients can register interest in a taken slot and get notified when it opens up.

Design and build this feature end-to-end: data model, API, UI, and the logic that ties them together.

**Target effort: ~4 hours.** We care more about your reasoning than polish. If you run out of time, say what you'd do next in `NOTES.md`.

## Stack

Pick whatever you're most productive with — any backend, any datastore, any web UI. Include commands to install and run in `README.md`. No containers required. Justify non-trivial dependencies in `NOTES.md`.

## Domain

Use whatever shape fits your implementation; the vocabulary below is what we'll use when discussing the challenge.

- **Patient** — a customer who books appointments.
- **CareProvider** — a vet or vet tech.
- **AppointmentSlot** — a 30-minute window on a provider's schedule. Open or filled. **All slots in this exercise fall on a single day (2026-04-23).**
- **Appointment** — a booked visit. Ties a Patient, a CareProvider, and a Slot. May have notes.

```
Patient 1──* Appointment *──1 AppointmentSlot
CareProvider 1──* AppointmentSlot 1──0..1 Appointment
```

Fixtures are in `seed.json`: 5 patients, 3 providers, 16 slots, 4 bookings. Slot 7 (Dr. Rivera, 15:00) is booked — a good default for exercising the waitlist.

## Feature Requirements

As a patient, I should be able to:

1. **Join a waitlist** for a taken slot and see where I stand.
2. **Be offered the slot** when it opens up, with a reasonable, bounded window to act before it passes to the next person.
3. **Claim or decline** — claiming books the slot; declining (or ignoring too long) advances the offer.
4. **Leave the waitlist** at any time.

Make decisions and document them in `NOTES.md`.

## UI Scope

The simplest web page that demonstrates the state machine. No routing, no auth, no styling beyond legibility, no framework required.

The page must:

1. Read the current patient from `?patient_id=N` (seeded IDs 1–5).
2. Show the patient's waitlist entries — slot info, state (`position #N`, `offered`, `expired`, `claimed`), remaining time when an offer is active, and state-appropriate actions (`Leave`, `Claim`, `Decline`).
3. Provide a form or a slot view to join a waitlist with a `slot_id` input.

Appointment cancellation doesn't need UI — expose it as an API endpoint and document the curl command in `README.md` so we can trigger the offer flow.

## Testing

Optional. If you skip tests, use `NOTES.md` to describe how you'd verify the state machine — what you'd write, not just "I'd test it."

## What We're Evaluating

- **Data modeling** — how you represent the waitlist, offers, and transitions.
- **API design** — clear resources, sensible status codes, predictable errors.
- **State clarity** — the UI makes it obvious what state the user is in. Styling isn't scored.
- **Reasoning** — `NOTES.md` explaining choices, tradeoffs, and what you'd build next.

## Deliverables

- Working code with a `README.md` (install command, run command, how to cancel an appointment).
- `NOTES.md` covering key decisions, tradeoffs, and what's next.

## Out of Scope

- Real payments or notifications (logged-to-console is fine).
- Auth beyond `?patient_id=N`.
- Styled UI, routing, login screens.
- Deployment, rate limiting, i18n.

## Submission

Git repo link or zip archive.
