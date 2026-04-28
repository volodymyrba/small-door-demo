import CountdownTimer from './CountdownTimer';
import { formatSlotTime, statusBadgeClass, statusLabel } from '../lib/format';

/**
 * One row in the patient's "My Waitlist" list. Renders status, slot details,
 * a live countdown when offered, and the actions valid for the current state.
 */
export default function WaitlistCard({ entry, onClaim, onDecline, onLeave, onExpire, busy }) {
  const slot = entry.slot;
  const provider = slot?.care_provider?.name || 'Unknown provider';
  const isOffered = entry.status === 'offered';
  const isWaiting = entry.status === 'waiting';
  const isTerminal = ['claimed', 'declined', 'expired', 'left'].includes(entry.status);

  return (
    <div className="card bg-base-100 shadow-sm border border-base-300">
      <div className="card-body p-5">
        <div className="flex items-start justify-between gap-3">
          <div>
            <h3 className="card-title text-base">{provider}</h3>
            <p className="text-sm text-base-content/70">
              {formatSlotTime(slot?.starts_at)}
            </p>
          </div>
          <span className={`badge ${statusBadgeClass(entry.status)}`}>
            {statusLabel(entry.status, entry.position)}
          </span>
        </div>

        {isOffered && entry.offer_expires_at && (
          <div className="alert alert-warning mt-3 py-2">
            <span>Time left to claim:&nbsp;
              <CountdownTimer deadline={entry.offer_expires_at} onExpire={onExpire} />
            </span>
          </div>
        )}

        <div className="card-actions justify-end mt-3">
          {isOffered && (
            <>
              <button
                className="btn btn-success btn-sm"
                onClick={() => onClaim(entry)}
                disabled={busy}
              >
                Claim
              </button>
              <button
                className="btn btn-outline btn-sm"
                onClick={() => onDecline(entry)}
                disabled={busy}
              >
                Decline
              </button>
            </>
          )}
          {(isOffered || isWaiting) && (
            <button
              className="btn btn-ghost btn-sm"
              onClick={() => onLeave(entry)}
              disabled={busy}
            >
              Leave
            </button>
          )}
          {isTerminal && (
            <span className="text-xs text-base-content/50">No actions</span>
          )}
        </div>
      </div>
    </div>
  );
}
