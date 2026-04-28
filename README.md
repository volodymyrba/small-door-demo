# Small Door — Appointment Waitlist

A take-home implementation of a veterinary appointment waitlist with offers,
expiry, and real-time updates.

- **Backend** — Laravel 13 (PHP 8.4) + MariaDB
- **Frontend** — Next.js 15 (Pages Router) + React 19 + DaisyUI/Tailwind
- **Real-time** — Server-Sent Events with a 10-second polling fallback
- **Tests** — Pest (19 tests, 48 assertions, all green)

## Prerequisites

- PHP 8.4 with `pdo_mysql` (`php8.4-mysql`)
- MariaDB or MySQL running locally
- Composer 2.x
- Node.js 18.18+ and npm (Next 15 minimum)

## One-time setup

```bash
# 1. Create the databases and a project user
sudo mysql -e "CREATE DATABASE IF NOT EXISTS smalldoor; \
               CREATE DATABASE IF NOT EXISTS smalldoor_test; \
               CREATE USER IF NOT EXISTS 'smalldoor'@'localhost' IDENTIFIED BY 'smalldoor'; \
               GRANT ALL ON smalldoor.* TO 'smalldoor'@'localhost'; \
               GRANT ALL ON smalldoor_test.* TO 'smalldoor'@'localhost'; \
               FLUSH PRIVILEGES;"

# 2. Backend
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed

# 3. Frontend
cd ../frontend
npm install
```

## Run

Open two terminals.

**Backend** (port 3000):
```bash
cd backend
PHP_CLI_SERVER_WORKERS=4 php artisan serve --port=3000 --no-reload
```

The `PHP_CLI_SERVER_WORKERS=4` and `--no-reload` flags let the dev server
handle concurrent requests (SSE long-poll + API calls at the same time).

**Frontend** (port 3001):
```bash
cd frontend
npm run dev
```

Then visit:
- `http://localhost:3001/?patient_id=1` — waitlist UI as patient #1
- `http://localhost:3001/` — picks a patient first

Valid patient IDs are **1–5**. Open multiple tabs with different IDs to
simulate multiple patients on the same waitlist.

## Demoing the offer flow

Slot 7 (Dr. Rivera, 15:00) is the seeded "popular" slot, booked by patient #3.

```bash
# 1. As patient #1, join slot 7's waitlist:
curl -X POST http://localhost:3000/api/v1/waitlist-entries \
     -H "Content-Type: application/json" \
     -d '{"slot_id":7,"patient_id":1}'

# 2. Cancel patient #3's appointment (id 2) — triggers offer to patient #1:
curl -X DELETE http://localhost:3000/api/v1/appointments/2

# Or browser-friendly alias:
#   http://localhost:3000/cancel?appointment_id=2

# 3. Patient #1 sees the offer in the UI with a 5-minute countdown.
#    Claim:
curl -X POST http://localhost:3000/api/v1/waitlist-entries/1/claim
#    Decline (advances to next waiter):
curl -X POST http://localhost:3000/api/v1/waitlist-entries/1/decline
#    Leave at any time:
curl -X DELETE http://localhost:3000/api/v1/waitlist-entries/1
```

The 5-minute offer window is configurable via `OFFER_WINDOW_MINUTES` in
`backend/.env`.

## Tests

```bash
cd backend
vendor/bin/pest
```

Tests run against the dedicated `smalldoor_test` database; `RefreshDatabase`
truncates between tests.

## API surface

| Method | Path                                          | Purpose                              |
|--------|-----------------------------------------------|--------------------------------------|
| GET    | `/api/v1/slots`                               | List slots + booking state           |
| GET    | `/api/v1/slots/{slot}`                        | One slot                             |
| GET    | `/api/v1/slots/{slot}/sse`                    | SSE stream of slot updates           |
| GET    | `/api/v1/waitlist-entries?patient_id=N`       | Patient's entries (lazy expiry)      |
| POST   | `/api/v1/waitlist-entries`                    | Join `{slot_id, patient_id}`         |
| DELETE | `/api/v1/waitlist-entries/{entry}`            | Leave waitlist                       |
| POST   | `/api/v1/waitlist-entries/{entry}/claim`      | Claim an offered slot                |
| POST   | `/api/v1/waitlist-entries/{entry}/decline`    | Decline an offered slot              |
| GET    | `/api/v1/appointments?patient_id=N`           | Patient's bookings                   |
| DELETE | `/api/v1/appointments/{appointment}`          | Cancel → offer to waitlist           |
| GET    | `/cancel?appointment_id=N`                    | Browser-friendly cancel alias        |

## Where to read more

- `STRUCTURE.md` — file-by-file walkthrough of every custom file in the project
- `NOTES.md` — design decisions, tradeoffs, what I'd build next
- `INSTRUCTIONS.md` — the original challenge brief
