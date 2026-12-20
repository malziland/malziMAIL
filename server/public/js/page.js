// Small helpers for the elements that several parts of the participant page use.
export const byId = (id) => document.getElementById(id);

// What the page currently works with. endsAt is a moment of the page clock (performance.now()).
export const session = { address: null, endsAt: null, token: null };

// The remaining time comes from the server: the clock of the device may be wrong.
export const setEnd = ({ expires_at: expiresAt, now }) => {
  session.endsAt = performance.now() + expiresAt - now;
};

// Address and workshop link travel in headers, because servers write every URL into a log.
export const accessHeaders = (address) => ({ 'x-mail-address': address, 'x-trainer-token': session.token });

// Longer than the server may take to empty the mailbox (15 s). A connection that hangs fails then.
const ANSWER_MS = 20000;
export const ask = (path, options) => fetch(path, { ...options, signal: AbortSignal.timeout?.(ANSWER_MS) });

// Screen readers read these texts aloud whenever they are set, so only real changes count.
export function setText(id, text) {
  if (byId(id).textContent !== text) byId(id).textContent = text;
}

export const setHelp = (text) => setText('address-help', text);

// level: '' | 'is-warn' | 'is-danger'
export function setPill(text, level) {
  const pill = byId('expires-info');
  pill.textContent = text;
  pill.classList.remove('is-warn', 'is-danger');
  if (level) pill.classList.add(level);
}

let toastTimer = null;
export function toast(text) {
  const box = byId('toast');
  box.textContent = text;
  box.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => box.classList.remove('show'), 2400);
}

export async function copy(text, message) {
  if (!text) return;
  try {
    await navigator.clipboard.writeText(text);
    toast(message);
  } catch {
    toast('Kopieren fehlgeschlagen – bitte manuell markieren.');
  }
}

export async function readJson(response) {
  try { return await response.json(); } catch { return {}; }
}

export function formatTime(timestamp) {
  if (!timestamp) return '';
  const date = new Date(timestamp);
  const time = { hour: '2-digit', minute: '2-digit' };
  return date.toDateString() === new Date().toDateString()
    ? date.toLocaleTimeString('de-AT', time)
    : date.toLocaleString('de-AT', { day: '2-digit', month: '2-digit', ...time });
}
