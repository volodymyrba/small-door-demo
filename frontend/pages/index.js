import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useRouter } from 'next/router';
import Head from 'next/head';
import { api, PATIENTS } from '../lib/api';
import WaitlistCard from '../components/WaitlistCard';
import JoinWaitlistForm from '../components/JoinWaitlistForm';
import AppointmentCard from '../components/AppointmentCard';

const ACTIVE = ['waiting', 'offered'];
const POLL_INTERVAL_MS = 2000;

export default function HomePage() {
  // SSR has no access to the URL query string, so the very first render
  // must match the server's "Loading…" output. Once we mount on the client,
  // it's safe to read the query and render the real UI.
  const [mounted, setMounted] = useState(false);
  useEffect(() => { setMounted(true); }, []);

  const router = useRouter();
  const patientId = useMemo(() => {
    if (!mounted) return null;
    const raw = router.query.patient_id;
    const n = Number(Array.isArray(raw) ? raw[0] : raw);
    return Number.isFinite(n) && n > 0 ? n : null;
  }, [mounted, router.query.patient_id]);

  const patient = PATIENTS.find((p) => p.id === patientId);

  const [slots, setSlots] = useState([]);
  const [entries, setEntries] = useState([]);
  const [appointments, setAppointments] = useState([]);
  const [error, setError] = useState(null);
  // `busyMessage` doubles as the spinner flag and the visible label.
  // Only set during the network round-trip — the optimistic state change
  // already happened, so the UI is responsive even while it's spinning.
  const [busyMessage, setBusyMessage] = useState(null);

  const reloadingRef = useRef(false);
  const reload = useCallback(async () => {
    if (!patientId) return;
    if (reloadingRef.current) return; // collapse overlapping reloads
    reloadingRef.current = true;
    try {
      const [slotResp, entriesResp, apptResp] = await Promise.all([
        api.fetchSlots(),
        api.fetchWaitlistEntries(patientId),
        api.fetchAppointments(patientId),
      ]);
      setSlots(slotResp.data || []);
      setEntries(entriesResp.data || []);
      setAppointments(apptResp.data || []);
    } catch (e) {
      // Swallow — toast on action errors handles user-visible failures.
      console.warn('[DEBUG] reload failed', e?.message);
    } finally {
      reloadingRef.current = false;
    }
  }, [patientId]);

  // Initial load + 2s polling for cross-tab sync.
  // (SSE is implemented on the backend at /api/v1/slots/{slot}/sse but is
  // not consumed here: php's built-in dev server keeps a worker pinned per
  // SSE connection, which starves regular API calls. Polling is honest.)
  useEffect(() => {
    if (!mounted || !router.isReady) return;
    reload();
    const id = setInterval(reload, POLL_INTERVAL_MS);
    return () => clearInterval(id);
  }, [mounted, router.isReady, reload]);

  /**
   * Run a user action with optimistic UI:
   *   1. `optimistic()` mutates local state synchronously — buttons/sections
   *      flip to the post-action shape immediately. No "stuck" feeling.
   *   2. `fn()` fires the request; the busy banner shows for its duration.
   *   3. After the request resolves, schedule a background reload to pick
   *      up cross-effects (e.g. another waiter being auto-offered). The
   *      banner clears regardless of whether the reload finishes.
   *
   *   On error: show the message and reload to revert any optimistic state.
   */
  const run = (label, optimistic, fn) => async () => {
    if (busyMessage) return; // ignore double-clicks
    optimistic?.();
    setError(null);
    setBusyMessage(label);
    try {
      await fn();
      reload(); // fire-and-forget — does not gate the spinner
    } catch (e) {
      setError(e.message || 'Action failed');
      reload(); // pull authoritative state to revert the optimistic edit
    } finally {
      setBusyMessage(null);
    }
  };

  const handleJoin = (input) => run(
    'Joining waitlist…',
    () => {
      const slot = slots.find((s) => s.id === input.slotId);
      if (!slot) return;
      const tmpId = `tmp-${Date.now()}`;
      const position = entries.filter(
        (e) => e.slot?.id === input.slotId && ACTIVE.includes(e.status)
      ).length + 1;
      setEntries((prev) => [
        { id: tmpId, status: 'waiting', position, slot, _optimistic: true },
        ...prev,
      ]);
    },
    () => api.joinWaitlist({ slotId: input.slotId, patientId }),
  )();

  const handleClaim = (entry) => run(
    'Claiming offer…',
    () => {
      const slotId = entry.slot?.id;
      // The claimed entry flips to claimed; any other active entries on the
      // same slot are closed (matches what the service does server-side).
      setEntries((prev) => prev.map((e) => {
        if (e.id === entry.id) return { ...e, status: 'claimed', responded_at: new Date().toISOString() };
        if (e.slot?.id === slotId && ACTIVE.includes(e.status)) {
          return { ...e, status: 'left', responded_at: new Date().toISOString() };
        }
        return e;
      }));
      setAppointments((prev) => [
        {
          id: `tmp-${entry.id}`,
          slot: entry.slot,
          notes: 'Claimed via waitlist',
          created_at: new Date().toISOString(),
          _optimistic: true,
        },
        ...prev,
      ]);
    },
    () => api.claim(entry.id),
  )();

  const handleDecline = (entry) => run(
    'Declining offer…',
    () => setEntries((prev) => prev.map((e) =>
      e.id === entry.id
        ? { ...e, status: 'declined', responded_at: new Date().toISOString() }
        : e
    )),
    () => api.decline(entry.id),
  )();

  const handleLeave = (entry) => run(
    'Leaving waitlist…',
    () => setEntries((prev) => prev.map((e) =>
      e.id === entry.id
        ? { ...e, status: 'left', responded_at: new Date().toISOString() }
        : e
    )),
    () => api.leaveWaitlist(entry.id),
  )();

  const handleCancel = (appt) => run(
    'Cancelling appointment…',
    () => setAppointments((prev) => prev.filter((a) => a.id !== appt.id)),
    () => api.cancelAppointment(appt.id),
  )();

  if (!mounted) return <Shell />;
  if (!patientId) return <PatientPicker />;

  const busy = busyMessage !== null;

  return (
    <>
      <Head>
        <title>Small Door · Waitlist</title>
      </Head>
      <main className="max-w-3xl mx-auto p-6 space-y-6">
        <header className="flex items-center justify-between flex-wrap gap-3">
          <div>
            <h1 className="text-2xl font-semibold">Small Door · Waitlist</h1>
            <p className="text-sm text-base-content/70">
              Acting as <span className="font-medium">{patient?.name || `Patient #${patientId}`}</span>
              <span className="ml-2 text-xs text-base-content/50">
                (switch with <code>?patient_id=N</code>)
              </span>
            </p>
          </div>
          <div className="flex gap-2 flex-wrap">
            {PATIENTS.map((p) => (
              <a
                key={p.id}
                href={`/?patient_id=${p.id}`}
                className={`btn btn-xs ${p.id === patientId ? 'btn-primary' : 'btn-ghost'}`}
              >
                #{p.id}
              </a>
            ))}
          </div>
        </header>

        {busyMessage && (
          <div className="alert alert-info py-2">
            <span className="loading loading-spinner loading-sm" />
            <span>{busyMessage}</span>
          </div>
        )}

        {error && (
          <div className="alert alert-error">
            <span>{error}</span>
            <button className="btn btn-xs btn-ghost" onClick={() => setError(null)}>Dismiss</button>
          </div>
        )}

        <section>
          <h2 className="text-lg font-semibold mb-3">My Appointments</h2>
          {appointments.length === 0 ? (
            <div className="card bg-base-100 border border-base-300 p-6 text-center text-base-content/60">
              No booked appointments.
            </div>
          ) : (
            <div className="space-y-3">
              {appointments.map((a) => (
                <AppointmentCard
                  key={a.id}
                  appointment={a}
                  onCancel={handleCancel}
                  busy={busy}
                />
              ))}
            </div>
          )}
        </section>

        <section>
          <h2 className="text-lg font-semibold mb-3">My Waitlist</h2>
          {entries.length === 0 ? (
            <div className="card bg-base-100 border border-base-300 p-6 text-center text-base-content/60">
              No waitlist entries yet. Join one below.
            </div>
          ) : (
            <div className="space-y-3">
              {entries.map((e) => (
                <WaitlistCard
                  key={e.id}
                  entry={e}
                  onClaim={handleClaim}
                  onDecline={handleDecline}
                  onLeave={handleLeave}
                  onExpire={reload}
                  busy={busy}
                />
              ))}
            </div>
          )}
        </section>

        <section>
          <JoinWaitlistForm slots={slots} onSubmit={handleJoin} busy={busy} />
        </section>

        <footer className="text-xs text-base-content/50 pt-4 text-center">
          Cancel an appointment to trigger an offer:&nbsp;
          <code>{api.base}/cancel?appointment_id=N</code>
        </footer>
      </main>
    </>
  );
}

/**
 * Stable shell rendered on the server and during the first client render —
 * must be byte-identical between SSR and CSR to avoid hydration mismatch.
 */
function Shell() {
  return (
    <main className="max-w-3xl mx-auto p-6">
      <div className="card bg-base-100 border border-base-300 p-6 text-center text-base-content/60">
        Loading…
      </div>
    </main>
  );
}

function PatientPicker() {
  return (
    <main className="max-w-lg mx-auto p-6">
      <Head><title>Pick a patient · Small Door</title></Head>
      <div className="card bg-base-100 border border-base-300 p-6">
        <h1 className="text-xl font-semibold mb-2">Pick a patient</h1>
        <p className="text-sm text-base-content/70 mb-4">
          The page reads <code>?patient_id=N</code> from the URL. Choose one to start:
        </p>
        <ul className="space-y-2">
          {PATIENTS.map((p) => (
            <li key={p.id}>
              <a className="btn btn-outline btn-sm w-full justify-start" href={`/?patient_id=${p.id}`}>
                #{p.id} · {p.name}
              </a>
            </li>
          ))}
        </ul>
      </div>
    </main>
  );
}
