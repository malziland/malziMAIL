// "Läuft ab in 47:59:59", updated every second.
import { session, setPill } from './page.js';

let timer = null;

export function startCountdown() {
  stopCountdown();
  showRemaining();
  timer = setInterval(showRemaining, 1000);
}

export function stopCountdown() {
  clearInterval(timer);
  timer = null;
}

export function showRemaining() {
  if (session.endsAt === null) return;
  const seconds = Math.floor((session.endsAt - performance.now()) / 1000);
  if (seconds < 0) {
    setPill('Adresse ist abgelaufen', 'is-danger');
    return;
  }
  const hours = Math.floor(seconds / 3600);
  const parts = [hours, Math.floor((seconds % 3600) / 60), seconds % 60];
  const clock = parts.map((part) => String(part).padStart(2, '0')).join(':');
  setPill('Läuft ab in ' + clock, hours < 1 ? 'is-warn' : '');
}
