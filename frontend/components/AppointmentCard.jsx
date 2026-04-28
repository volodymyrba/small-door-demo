import { formatSlotTime } from '../lib/format';

/**
 * One row in "My Appointments". Shows the booked slot and offers a Cancel
 * button — cancelling triggers the waitlist offer flow on the backend, which
 * lets the demo loop be exercised entirely from the page.
 */
export default function AppointmentCard({ appointment, onCancel, busy }) {
  const slot = appointment.slot;
  const provider = slot?.care_provider?.name || 'Unknown provider';

  return (
    <div className="card bg-base-100 shadow-sm border border-base-300">
      <div className="card-body p-5">
        <div className="flex items-start justify-between gap-3">
          <div>
            <h3 className="card-title text-base">{provider}</h3>
            <p className="text-sm text-base-content/70">
              {formatSlotTime(slot?.starts_at)}
            </p>
            {appointment.notes && (
              <p className="text-xs text-base-content/60 mt-1 italic">
                {appointment.notes}
              </p>
            )}
          </div>
          <span className="badge badge-success">Booked</span>
        </div>

        <div className="card-actions justify-end mt-3">
          <button
            className="btn btn-outline btn-error btn-sm"
            onClick={() => onCancel(appointment)}
            disabled={busy}
          >
            Cancel
          </button>
        </div>
      </div>
    </div>
  );
}
