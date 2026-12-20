// Window that shows a single mail.
import { byId, formatTime } from './page.js';

// The mail is loaded as its own document with its own strict policy. Using
// "srcdoc" instead would apply the policy of this page and remove its styles.
function mailFrame(url) {
  const frame = document.createElement('iframe');
  frame.title = 'Inhalt der Mail';
  frame.sandbox = 'allow-popups allow-popups-to-escape-sandbox';
  frame.referrerPolicy = 'no-referrer';
  frame.src = url; // a ticket that is only valid for a minute
  return frame;
}

function plainText(text) {
  const block = document.createElement('pre');
  block.textContent = text || '(kein Inhalt)';
  return block;
}

export function showMail(mail) {
  byId('detail-subject').textContent = mail.subject || '(kein Betreff)';
  byId('detail-meta').textContent = `Von: ${mail.from_addr || '(unbekannt)'} · ${formatTime(mail.received_at)}`;
  byId('detail-body').replaceChildren(mail.frame ? mailFrame(mail.frame) : plainText(mail.text_body));
  byId('detail').showModal();
}

export function setUpMailWindow() {
  const dialog = byId('detail');
  byId('detail-close').addEventListener('click', () => dialog.close());
  // It closes only with its button, not with the Escape key.
  dialog.addEventListener('cancel', (event) => event.preventDefault());
}
