# Small Door Waitlist - Decisions & Tradeoffs

## Stack

### Backend: Laravel 13 + MariaDB

Laravel 13 is the current major release. PHP is my strongest language at the moment, and 
Laravel brings a ready boilerplate for API and tests;

MariaDB was already installed locally and Laravel ships a dedicated
`mariadb` connection driver, so no extra adapter work was needed.
In production I'd use MySQL or consider PostgreSQL for `LISTEN/NOTIFY` (which would replace
the SSE polling loop with a true push) and richer JSON operators. But for
the data shape here MariaDB is sufficient.

### Frontend: Next.js Pages Router + DaisyUI

The UI is a single page that reads `?patient_id=N`. In production I would use App Router - it was
designed for nested route trees with Server Components - none of which
apply here. Pages Router gives the same React primitives with much less
ceremony: one `pages/index.js`, no `"use client"` boundaries, no
server-component/client-component dance.

DaisyUI on top of Tailwind is enough to make the screen legible without
hand-styling - exactly the spec's "no styling beyond legibility" intent.

### Real-time: SSE, not WebSockets

The only push direction is server → browser ("the slot you're watching
just changed; refetch"). SSE is purpose-built for that. WebSockets and
Laravel Reverb add bidirectional connections and an extra moving part
(Reverb server, optionally Redis) for no real benefit at this scope.

The SSE controller emits `sync` (initial state pull) and `slot.updated`
(version bumped) events on a 1-second poll loop. Each connection caps at
60 seconds - the browser's `EventSource` reconnects automatically.

### Offer expiry: lazy, not queued

When an offer is extended, `offer_expires_at` is stamped on the entry.
Expiry is checked **on read** - every `GET /waitlist-entries` call walks
the patient's entries and advances any whose deadline passed. This keeps
the demo dependency-free (no Redis, no Horizon, no worker process).

Production trade-off: the queue would fire at the exact expiry moment;
lazy expiry only advances when *someone* hits the API. A real deployment
would dispatch `OfferExpiryJob::dispatch($entry)->delay($entry->offer_expires_at)`
via Laravel Queues + a worker.

### State machine: explicit methods, no package

Six states (`waiting`, `offered`, `claimed`, `declined`, `expired`, `left`)
and ~5 transitions. Explicit methods on `WaitlistService` (`join`,
`offerNext`, `claim`, `decline`, `leave`, `advanceIfExpired`) are more
readable than a generic state-machine package and unit-testable in
isolation. A package like `spatie/laravel-model-states` would earn its
keep if states or guards grew.

### Concurrency: row locks inside transactions

Every transition in `WaitlistService` runs inside `DB::transaction()` and
takes `lockForUpdate()` on the rows it mutates. This guards against:
- Two patients claiming the same offer simultaneously
- A `decline` and an `offerNext` racing on the same slot
- Position skew when two `join`s arrive at once

In production the service belongs behind a queue if traffic justifies it,
but the locking is correct as-is for direct calls.

### Why 5-minute offer window

`OFFER_WINDOW_MINUTES=5` makes the full expiry → roll-over loop
observable in a single demo session. Production default would be 30
minutes (matching slot duration) and ideally configurable per store.

---

## What I'd build next

1. **Real notifications** - email (Mailgun/SES) or SMS (Twilio) when a
   patient is offered a slot, instead of `Log::info`.
2. **Auth** - Sanctum token auth in place of `?patient_id=N`, and maybe 2FA for better security.
3. **Multi-day and multislot scheduling** - current model assumes one day
   (2026-04-23); production needs recurring availability, provider
   calendars, and time-zone handling. Also currently we assume 1 slot = 1 vet, 
   usually multiple doctors can use the same slot for different patients.
4. **Position compaction** - positions are assigned at join time and not
   re-numbered when entries exit. A background resequence (or
   `ROW_NUMBER()` over `position`) would keep them tidy.
5. **Reverb + Redis pub/sub for SSE fan-out** - once the API runs on
   multiple workers, slot version bumps need to reach every SSE
   subscriber regardless of which worker holds the connection.
6. **Front-end testing, with Cypress or Playwright** - a way to test all the UI are in place and work as expected.
7. **Slot hotness and quee number** - Some indicators to show how hot is the slot the user wants to join at waitlist. And a number    indicator to show how close you are in a queee for selected slot (people might cancel and patient would move up in a quee, or even reconsider joining if it is highly overbooked - very little chance to get the slot if there is 20 people in front of you)
8. **Fix page flickering** - I noticed a page flickering sometimes. It would be better to get rid of it for production, but I am out of time for this demo app.