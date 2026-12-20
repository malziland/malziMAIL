// Inbox: asks for new mails every few seconds and shows the list.
import { showRemaining } from './countdown.js';
import { showMail } from './mail-window.js';
import { accessHeaders, ask, byId, formatTime, readJson, session, setEnd, setText, toast } from './page.js';

const POLL_MS = 5000;
const FAILURES_UNTIL_NOTICE = 3;
let timer = null;
let failures = 0;
let onEnded = () => {};

const askOwn = (path) => ask(path, { headers: accessHeaders(session.address) });

// handler gets 'reset' (workshop stopped) or 'expired'.
export function startInbox(handler) {
  onEnded = handler;
  stopInbox();
  if (document.hidden) return;
  timer = setInterval(refresh, POLL_MS);
  refresh();
}

export function stopInbox() {
  clearInterval(timer);
  timer = null;
}

async function ended(response) {
  const reason = (await readJson(response)).error;
  stopInbox();
  onEnded(reason);
}

export function showTrouble() {
  setText('inbox-status', 'Die Verbindung ist gerade gestört. Es wird automatisch weiter versucht.');
}

async function refresh() {
  const asked = session.address;
  if (!asked) return;
  try {
    const response = await askOwn('/api/messages');
    if (session.address !== asked) return; // meanwhile another address
    if (response.status === 410) {
      await ended(response);
      return;
    }
    if (!response.ok) throw new Error('refused');
    const data = await response.json();
    failures = 0;
    showList(data.messages);
    setEnd(data);
    showRemaining();
  } catch {
    // One lost answer is normal, the next round tries again. Several are worth a notice.
    failures += 1;
    if (failures >= FAILURES_UNTIL_NOTICE) showTrouble();
  }
}

function textPart(className, text) {
  const part = document.createElement('span');
  part.className = className;
  part.textContent = text;
  return part;
}

// A real button, so that it can be reached and opened with the keyboard as well.
function listEntry(mail) {
  const main = document.createElement('span');
  main.append(
    textPart('msg-from', mail.from_addr || '(unbekannt)'),
    textPart('msg-subject', mail.subject || '(kein Betreff)'),
  );
  const button = document.createElement('button');
  button.type = 'button';
  button.className = 'msg';
  button.append(main, textPart('msg-time', formatTime(mail.received_at)));
  button.addEventListener('click', () => open(mail.id));
  const entry = document.createElement('li');
  entry.dataset.id = mail.id;
  entry.append(button);
  return entry;
}

// For screen readers only: every mail is read aloud once, when it arrives.
function announce(added) {
  if (!added.length) return;
  setText('inbox-news', added.length === 1
    ? `Neue Mail: ${added[0].subject || '(kein Betreff)'}`
    : `${added.length} neue Mails`);
}

// Entries that are already there stay untouched: rebuilding them would take away the
// keyboard focus and swallow a click that is just happening.
export function showList(mails) {
  setText('inbox-status', mails.length
    ? 'Aktualisiert sich laufend – neue Mails erscheinen automatisch hier.'
    : 'Noch keine Nachrichten. Sobald eine Mail eintrifft, siehst du sie hier.');
  const list = byId('messages');
  list.hidden = !mails.length;
  const shown = new Map([...list.children].map((entry) => [entry.dataset.id, entry]));
  announce(mails.filter((mail) => !shown.has(String(mail.id))));
  const wanted = mails.map((mail) => shown.get(String(mail.id)) || listEntry(mail));
  for (const entry of shown.values()) {
    if (!wanted.includes(entry)) entry.remove();
  }
  wanted.forEach((entry, index) => {
    if (list.children[index] !== entry) list.insertBefore(entry, list.children[index] || null);
  });
}

async function open(id) {
  try {
    const response = await askOwn(`/api/message/${id}`);
    if (response.status === 410) {
      await ended(response);
    } else if (response.ok) {
      showMail(await response.json());
    } else {
      toast('Nachricht konnte nicht geladen werden.');
    }
  } catch {
    toast('Fehler beim Laden.');
  }
}
