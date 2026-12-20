// Admin area and setup. Buttons carry data-action, so the pages need no inline code.
import { setUpKeyUpload } from './key-upload.js';

const STATUS_MS = 15000;
const byId = (id) => document.getElementById(id);
const setDisplay = (id, value) => { byId(id).style.display = value; };

async function stopWorkshop() {
  setDisplay('stopActions', 'none');
  setDisplay('stopSpinner', 'flex');
  try {
    const response = await fetch('/admin', { method: 'POST', body: new URLSearchParams({ action: 'stop' }) });
    const result = await response.json();
    if (!result.ok) throw new Error('refused');
    location.href = result.googleError || result.failed ? '/admin?flash=stop' : '/admin';
  } catch {
    setDisplay('stopSpinner', 'none');
    setDisplay('stopActions', 'flex');
    document.querySelector('#stopActions button').focus();
    document.querySelector('#stopModal .modal-text').textContent = 'Das hat nicht geklappt. Lade diese Seite neu: '
      + 'Dann siehst du, ob der Workshop noch läuft, und kannst ihn noch einmal stoppen.';
  }
}

async function copyField(button) {
  await navigator.clipboard.writeText(button.previousElementSibling.value);
  button.textContent = '✓ kopiert';
  setTimeout(() => { button.textContent = 'Kopieren'; }, 1500);
}

const ACTIONS = {
  'open-modal': (button) => byId(button.dataset.target).showModal(),
  'close-modal': (button) => byId(button.dataset.target).close(),
  copy: copyField,
  stop: stopWorkshop,
};

// Windows close with their buttons or the Escape key, not with a click beside them.
document.addEventListener('click', (event) => {
  const button = event.target.closest('[data-action]');
  if (button) ACTIONS[button.dataset.action]?.(button);
});

async function refreshStatus() {
  if (document.hidden) return;
  try {
    const response = await fetch('/admin?fragment=google-count', { headers: { accept: 'application/json' } });
    const status = await response.json();
    if (byId('g-active')) byId('g-active').textContent = status.active;
    if (byId('g-free')) byId('g-free').textContent = status.free;
    for (const [name, line] of Object.entries(status.sc)) {
      const [text, note] = byId('sc-' + name).children;
      text.className = 'gdot gdot--' + line.state;
      text.textContent = line.text;
      note.textContent = line.note;
    }
  } catch { /* logged out or offline, the next round tries again */ }
}

// While the workshop is being stopped the window stays: it shows that something is happening.
// Browsers close it on the second Escape whatever "cancel" says, so the key itself is stopped as well.
for (const name of ['cancel', 'keydown']) {
  document.addEventListener(name, (event) => {
    const isStopping = byId('stopSpinner')?.style.display === 'flex';
    if (isStopping && (name === 'cancel' || event.key === 'Escape')) event.preventDefault();
  }, true);
}

if (byId('sc-mail')) {
  setInterval(refreshStatus, STATUS_MS);
  document.addEventListener('visibilitychange', refreshStatus);
}

// A double click must not create two links.
byId('startForm')?.addEventListener('submit', (event) => {
  event.target.querySelector('button').disabled = true;
});

byId('setupPwForm')?.addEventListener('submit', (event) => {
  const isEqual = byId('password').value === byId('password2').value;
  setDisplay('pw-mismatch', isEqual ? 'none' : 'block');
  if (!isEqual) event.preventDefault();
});

// Show a message only once, not again after a reload.
if (location.search.includes('flash=')) history.replaceState({}, '', location.pathname);

setUpKeyUpload();
