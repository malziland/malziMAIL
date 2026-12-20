// One card with two faces: "Mit Google anmelden" (login and password) or, when
// there is no Google login, "Deine Mail-Adresse". It is the same address.
import { byId, setHelp } from './page.js';
import { forget, recall, remember } from './storage.js';

const MAIL_HELP = 'Das ist deine persönliche temporäre Mail-Adresse für die nächsten Stunden.';
const GOOGLE_HELP = 'Für Gemini, NotebookLM oder „Mit Google anmelden“. Gib bei Google diese zwei Dinge ein – '
  + 'der Posteingang zeigt eingehende Mails (z. B. Bestätigungen) automatisch an:';
const ASK_TRAINER = ' Deine Mail-Adresse oben funktioniert – bitte sag deiner Trainerin oder deinem Trainer Bescheid.';
const NOTICES = {
  limit: 'Gerade sind alle Google-Logins vergeben (Konto-Limit erreicht).' + ASK_TRAINER,
  error: 'Der Google-Login lässt sich gerade nicht erstellen.' + ASK_TRAINER,
};

function showFace(isGoogle) {
  byId('main-title').textContent = isGoogle ? 'Mit Google anmelden' : 'Deine Mail-Adresse';
  byId('google-block').hidden = !isGoogle;
  byId('mail-block').hidden = isGoogle;
  setHelp(isGoogle ? GOOGLE_HELP : MAIL_HELP);
}

function showGoogle({ login, password }) {
  byId('google-login').value = login;
  byId('google-pass').value = password;
  byId('google-msg').hidden = true;
  showFace(true);
}

// status: undefined | 'limit' | 'error' tells why a Google login is missing. It is
// remembered, so that the reason is still there after a reload.
export function showMailOnly(status) {
  const notice = NOTICES[status] || '';
  byId('google-msg').textContent = notice;
  byId('google-msg').hidden = !notice;
  byId('google-login').value = '';
  byId('google-pass').value = '';
  showFace(false);
  forget('google', 'google-status');
  if (notice) remember('google-status', status);
}

// issued: answer of POST /api/address
export function showLogin(issued) {
  if (!issued.google) {
    showMailOnly(issued.google_status);
    return;
  }
  showGoogle(issued.google);
  forget('google-status');
  remember('google', JSON.stringify(issued.google));
}

export function restoreLogin() {
  try {
    const google = JSON.parse(recall('google'));
    if (google && google.login && google.password) {
      showGoogle(google);
      return;
    }
  } catch { /* nothing usable remembered */ }
  showMailOnly(recall('google-status'));
}
