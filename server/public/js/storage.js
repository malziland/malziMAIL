// Values the participant page remembers in this browser. Private windows may
// forbid access, so every call has to survive an exception.
const PREFIX = 'malzimail.';

// Raise it when a remembered address can no longer be valid after a release.
const APP_VERSION = '2026-12-php';

export function recall(name) {
  try { return localStorage.getItem(PREFIX + name); } catch { return null; }
}

export function remember(name, value) {
  try { localStorage.setItem(PREFIX + name, value); } catch { /* works without memory */ }
}

export function forget(...names) {
  for (const name of names) {
    try { localStorage.removeItem(PREFIX + name); } catch { /* works without memory */ }
  }
}

export function dropOutdated() {
  if (recall('appver') === APP_VERSION) return;
  forget('address', 'google', 'google-status');
  remember('appver', APP_VERSION);
}
