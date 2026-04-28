import { useMemo, useState } from 'react';
import { formatSlotTime } from '../lib/format';

/**
 * Form for a patient to join the waitlist for a booked slot. Filters the
 * incoming slot list to just booked ones; calls onSubmit({ slotId }) on submit.
 */
export default function JoinWaitlistForm({ slots, onSubmit, busy }) {
  const bookedSlots = useMemo(
    () => (slots || []).filter((s) => s.is_booked),
    [slots]
  );
  const [slotId, setSlotId] = useState('');

  const submit = async (e) => {
    e.preventDefault();
    if (!slotId) return;
    await onSubmit({ slotId: Number(slotId) });
    setSlotId('');
  };

  return (
    <form onSubmit={submit} className="card bg-base-100 shadow-sm border border-base-300">
      <div className="card-body p-5">
        <h3 className="card-title text-base">Join a Waitlist</h3>
        <p className="text-sm text-base-content/70 mb-2">
          Pick a currently booked slot to wait for.
        </p>

        <select
          value={slotId}
          onChange={(e) => setSlotId(e.target.value)}
          className="select select-bordered w-full"
          disabled={busy}
        >
          <option value="">— Select a booked slot —</option>
          {bookedSlots.map((s) => (
            <option key={s.id} value={s.id}>
              #{s.id} · {s.care_provider?.name} · {formatSlotTime(s.starts_at)}
            </option>
          ))}
        </select>

        <div className="card-actions justify-end mt-3">
          <button
            type="submit"
            className="btn btn-primary btn-sm"
            disabled={!slotId || busy}
          >
            Join waitlist
          </button>
        </div>
      </div>
    </form>
  );
}
