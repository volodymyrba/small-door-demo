import { useEffect, useState } from 'react';

/**
 * Live mm:ss countdown to a target ISO timestamp. Re-renders every second.
 * Returns "Expired" when the target is reached so parent can refetch state.
 */
export default function CountdownTimer({ deadline, onExpire }) {
  const [remaining, setRemaining] = useState(() => msUntil(deadline));

  useEffect(() => {
    setRemaining(msUntil(deadline));
    const id = setInterval(() => {
      const ms = msUntil(deadline);
      setRemaining(ms);
      if (ms <= 0) {
        clearInterval(id);
        if (onExpire) onExpire();
      }
    }, 1000);
    return () => clearInterval(id);
  }, [deadline, onExpire]);

  if (!deadline) return null;
  if (remaining <= 0) {
    return <span className="font-mono text-error">Expired</span>;
  }
  return <span className="font-mono">{formatMs(remaining)}</span>;
}

function msUntil(deadline) {
  if (!deadline) return 0;
  return Math.max(0, new Date(deadline).getTime() - Date.now());
}

function formatMs(ms) {
  const total = Math.floor(ms / 1000);
  const min = Math.floor(total / 60);
  const sec = total % 60;
  return `${String(min).padStart(2, '0')}:${String(sec).padStart(2, '0')}`;
}
