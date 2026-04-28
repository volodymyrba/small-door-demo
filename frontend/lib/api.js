const API_BASE =
  process.env.NEXT_PUBLIC_API_BASE || 'http://localhost:3000';

async function request(path, options = {}) {
  const res = await fetch(`${API_BASE}${path}`, {
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      ...(options.headers || {}),
    },
    ...options,
  });

  let body = null;
  try {
    body = res.status === 204 ? null : await res.json();
  } catch (_) {
    body = null;
  }

  if (!res.ok) {
    const message = body?.message || `Request failed (${res.status})`;
    const err = new Error(message);
    err.status = res.status;
    err.body = body;
    console.error('[DEBUG] api error', {
      path,
      method: options.method || 'GET',
      status: res.status,
      message,
      ts: new Date().toISOString(),
    });
    throw err;
  }

  return body;
}

export const api = {
  base: API_BASE,
  fetchSlots: () => request('/api/v1/slots'),
  fetchWaitlistEntries: (patientId) =>
    request(`/api/v1/waitlist-entries?patient_id=${patientId}`),
  fetchAppointments: (patientId) =>
    request(`/api/v1/appointments?patient_id=${patientId}`),
  joinWaitlist: ({ slotId, patientId }) =>
    request('/api/v1/waitlist-entries', {
      method: 'POST',
      body: JSON.stringify({ slot_id: slotId, patient_id: patientId }),
    }),
  leaveWaitlist: (entryId) =>
    request(`/api/v1/waitlist-entries/${entryId}`, { method: 'DELETE' }),
  claim: (entryId) =>
    request(`/api/v1/waitlist-entries/${entryId}/claim`, { method: 'POST' }),
  decline: (entryId) =>
    request(`/api/v1/waitlist-entries/${entryId}/decline`, { method: 'POST' }),
  cancelAppointment: (appointmentId) =>
    request(`/api/v1/appointments/${appointmentId}`, { method: 'DELETE' }),
};

export const PATIENTS = [
  { id: 1, name: 'Alex Morgan' },
  { id: 2, name: 'Priya Shah' },
  { id: 3, name: 'Jordan Lee' },
  { id: 4, name: 'Sam Jones' },
  { id: 5, name: 'Taylor Kim' },
];
