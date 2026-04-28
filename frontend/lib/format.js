export function formatSlotTime(iso) {
  if (!iso) return '';
  const d = new Date(iso);
  return d.toLocaleString('en-US', {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
  });
}

export function statusBadgeClass(status) {
  switch (status) {
    case 'waiting':  return 'badge-info';
    case 'offered':  return 'badge-warning';
    case 'claimed':  return 'badge-success';
    case 'declined': return 'badge-error';
    case 'expired':  return 'badge-error';
    case 'left':     return 'badge-ghost';
    default:         return 'badge-ghost';
  }
}

export function statusLabel(status, position) {
  if (status === 'waiting') return `Waiting · position #${position}`;
  if (status === 'offered') return 'Offered — claim now';
  return status[0].toUpperCase() + status.slice(1);
}
