// Participant page: gets an address for the workshop link and keeps it.
import { startCountdown, stopCountdown } from './countdown.js';
import { showList, showTrouble, startInbox, stopInbox } from './inbox.js';
import { restoreLogin, showLogin, showMailOnly } from './login-card.js';
import { setUpMailWindow } from './mail-window.js';
import { accessHeaders, ask, byId, copy, readJson, session, setEnd, setHelp, setPill } from './page.js';
import { dropOutdated, forget, recall, remember } from './storage.js';

const RETRY_MS = 12000;
let retry = null;
let attempt = null;

// Never two attempts at the same time: each could get its own address.
function tryLater(action) {
  cancelRetry();
  retry = { action, timer: setTimeout(tryNow, RETRY_MS) };
}

function cancelRetry() {
  clearTimeout(retry?.timer);
  retry = null;
}

// A hidden page waits; it goes on as soon as it is visible again.
function tryNow() {
  if (!retry || document.hidden) return;
  const { action } = retry;
  cancelRetry();
  action();
}

const REFUSALS = {
  workshop_inactive: ['Workshop nicht aktiv', 'Dieser Workshop ist gerade nicht aktiv. Sobald deine Trainerin oder '
    + 'dein Trainer ihn startet, erscheint deine Adresse hier automatisch.'],
  invalid_token: ['Ungültiger Link', 'Dein Workshop-Link ist nicht (mehr) gültig. Bitte einen aktuellen Link von '
    + 'deiner Trainerin oder deinem Trainer holen.'],
  missing_token: ['Kein Zugang', 'Kein gültiger Workshop-Link. Bitte öffne den Link, den du von deiner Trainerin '
    + 'oder deinem Trainer bekommen hast.'],
  quota_reached: ['Limit erreicht', 'Das Tageskontingent für diesen Workshop ist erreicht. Bitte morgen wieder '
    + 'versuchen oder Trainer:in kontaktieren.'],
  bot_limit_reached: ['Limit erreicht', 'Dieser Workshop hat heute die maximale Anzahl Adress-Anfragen erreicht. '
    + 'Bitte morgen wieder versuchen.'],
};

function useAddress(address, answer) {
  session.address = address;
  setEnd(answer);
  byId('copy').disabled = false;
  byId('address').value = address;
  showList([]);
  startCountdown();
  startInbox(onEnded);
}

function showRefusal(code) {
  const [label, text] = REFUSALS[code];
  setPill(label, 'is-danger');
  setHelp(text);
  byId('copy').disabled = true;
  if (code === 'invalid_token') forgetLink();
  if (code === 'workshop_inactive') tryLater(waitForStart);
}

// Another window may have opened a newer link in the meantime.
function forgetLink() {
  if (recall('token') === session.token) forget('token');
}

// Wakes up by itself as soon as the workshop starts.
const waitForStart = () => requestAddress(true);

// The same number until an answer arrives, even after a reload: when only the answer got
// lost, the server recognises the request and does not create a second address.
function attemptNumber() {
  const known = recall('attempt') || attempt;
  const bytes = window.crypto.getRandomValues(new Uint8Array(16));
  attempt = known || [...bytes].map((byte) => byte.toString(16).padStart(2, '0')).join('');
  remember('attempt', attempt);
  return attempt;
}

async function requestAddress(isWaiting = false) {
  try {
    const response = await ask('/api/address', {
      method: 'POST',
      headers: { 'x-trainer-token': session.token, 'x-attempt': attemptNumber() },
    });
    const data = await readJson(response);
    if (REFUSALS[data.error]) {
      showRefusal(data.error);
      return;
    }
    if (!response.ok || !data.address) throw new Error('no answer');
    attempt = null;
    forget('attempt');
    remember('address', data.address);
    showLogin(data);
    useAddress(data.address, data);
  } catch {
    if (!isWaiting) setHelp('Deine Adresse konnte noch nicht geladen werden. Es wird automatisch weiter versucht.');
    tryLater(isWaiting ? waitForStart : requestAddress);
  }
}

// 'active', 'gone' or, after a network or server problem, 'unclear'
async function askStatus(address) {
  try {
    const response = await ask('/api/address/status', { headers: accessHeaders(address) });
    const data = await readJson(response);
    if (response.ok && data.active === true) return ['active', data];
    const isGone = response.ok ? data.active === false : response.status === 404 && data.error === 'unknown';
    return [isGone ? 'gone' : 'unclear', data];
  } catch {
    return ['unclear', {}];
  }
}

// A new address is only fetched when the server clearly says that the old one is over.
async function resumeAddress(address) {
  const [state, answer] = await askStatus(address);
  if (state === 'gone') {
    if (recall('address') === address) {
      forget('address');
      showMailOnly();
    }
    await requestAddress();
    return;
  }
  restoreLogin();
  if (state === 'active') {
    useAddress(address, answer);
    return;
  }
  byId('address').value = address;
  showTrouble();
  tryLater(() => resumeAddress(address));
}

function onEnded(reason) {
  stopInbox();
  stopCountdown();
  // Another window may have got a newer address in the meantime.
  if (recall('address') === session.address) forget('address', 'google', 'google-status');
  Object.assign(session, { address: null, endsAt: null });
  if (reason === 'reset') {
    // Workshop stopped: no further access, back to the start page.
    forgetLink();
    location.href = '/';
    return;
  }
  byId('reset-title').textContent = 'Adresse abgelaufen';
  byId('reset-text').textContent = 'Diese Adresse ist nicht mehr gültig. Hol dir mit einem Klick eine neue.';
  byId('step-main').hidden = true;
  byId('reset-notice').hidden = false;
  focusRestart();
}

// The place where the keyboard was is gone. A mail that is still open keeps the focus until it is closed.
function focusRestart() {
  if (!byId('reset-notice').hidden && !byId('detail').open) byId('reset-reload').focus();
}

async function restart() {
  byId('reset-notice').hidden = true;
  byId('step-main').hidden = false;
  setHelp('Neue Adresse wird geladen …');
  const newer = recall('address'); // another window was faster
  await (newer ? resumeAddress(newer) : requestAddress());
}

function readToken() {
  const fromLink = (new URL(location.href).searchParams.get('t') || '').trim().toLowerCase();
  if (!fromLink) return recall('token');
  remember('token', fromLink);
  history.replaceState({}, '', location.pathname); // keeps the link out of the history
  return fromLink;
}

function setUpButtons() {
  const onClick = (id, action) => byId(id).addEventListener('click', action);
  onClick('copy', () => copy(byId('address').value, 'Adresse in die Zwischenablage kopiert.'));
  onClick('google-login-copy', () => copy(byId('google-login').value, 'E-Mail kopiert.'));
  onClick('google-pass-copy', () => copy(byId('google-pass').value, 'Passwort kopiert.'));
  onClick('reset-reload', restart);
  setUpMailWindow();
  byId('detail').addEventListener('close', focusRestart);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) stopInbox();
    else if (session.address) startInbox(onEnded);
    else tryNow();
  });
}

async function start() {
  dropOutdated();
  setUpButtons();
  session.token = readToken();
  if (!session.token) {
    setPill('Kein aktiver Workshop', 'is-danger');
    setHelp('Du brauchst einen aktuellen Workshop-Link, um eine Adresse zu erzeugen. '
      + 'Bitte frage deine Trainerin oder deinen Trainer.');
    byId('address').placeholder = 'Kein aktiver Workshop-Link';
    byId('copy').disabled = true;
    return;
  }
  byId('workshop-pill').hidden = false;
  const address = recall('address');
  await (address ? resumeAddress(address) : requestAddress());
}

start();
