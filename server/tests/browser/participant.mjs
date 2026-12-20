// Steps of the participant page that need more than a look: keyboard, interruptions, privacy.
import assert from 'node:assert/strict';
import { createServer } from 'node:net';
import { click, hasText } from './tools.mjs';

const TROUBLE = 'Die Verbindung ist gerade gestört.';
const asLastEntry = (text) => `document.querySelector('#messages li:last-child').innerText.includes('${text}')`;
// The page asks again at once when it becomes visible; saves waiting for the next round.
const askNow = "document.dispatchEvent(new Event('visibilitychange'))";

// Counts everybody who contacts this computer, like the sender of a nosy mail would.
export async function listen() {
  const seen = { count: 0 };
  const server = createServer((socket) => { seen.count += 1; socket.on('error', () => {}); socket.destroy(); });
  await new Promise((resolve) => { server.listen(0, '127.0.0.1', resolve); });
  return { seen, url: `http://127.0.0.1:${server.address().port}/`, close: () => server.close() };
}

const pause = () => new Promise((resolve) => { setTimeout(resolve, 700); });

const nosyParts = (url) => [
  `<LINK rel=preconnect href="${url}">`,
  `<select><link rel=preconnect href="${url}"></select>`,
  `<iframe src="${url}"></iframe>`,
  `<iframe srcdoc="<link rel=preconnect href=${url}>"></iframe>`,
  `<div><template shadowrootmode=open><link rel=preconnect href="${url}"></template></div>`,
  `<noscript><link rel=preconnect href="${url}"></noscript>`,
];

export const nosyMail = (url) => '<style>#m{font-weight:700}</style>'
  + '<p id="m" style="color:rgb(1,2,3)">Grüße, Code 4711</p>'
  + `<script>document.title="böse"</script><img src="${url}" alt="">${nosyParts(url).join('')}`;

// The mail must not contact its sender. Every part is shown once without our cleaning
// as well: only when that is noticed does the silence before prove anything.
export async function openingStaysSecret({ page, site, stage }, spy, visitor) {
  const path = await page.run('document.querySelector("#detail iframe").getAttribute("src")');
  await visitor.open(site + path);
  await pause();
  assert.equal(spy.seen.count, 0, 'The mail told its sender that it was opened');
  const answer = await fetch(site + path);
  const policy = answer.headers.get('content-security-policy');
  stage.write('control.csp', policy);
  stage.write('control.html', await answer.text());
  await visitor.open(`${site}/control`);
  assert.deepEqual(await visitor.run(`(({ color, fontWeight }) => [color, fontWeight])(
    getComputedStyle(document.getElementById('m')))`), ['rgb(1, 2, 3)', '700'], 'The mail lost its look');
  for (const part of nosyParts(spy.url)) {
    const before = spy.seen.count;
    stage.write('control.html', `<!doctype html>${part}`);
    await visitor.open(`${site}/control`);
    await pause();
    assert.ok(spy.seen.count > before, `The listener is deaf for: ${part}`);
  }
}

// What can be seen and copied is exactly what the server has issued.
export async function credentials({ page, address }) {
  const { login, password } = JSON.parse(await page.run("localStorage.getItem('malzimail.google')"));
  assert.equal(login, address);
  assert.notEqual(password, login);
  assert.equal(await page.run('document.getElementById("google-pass").value'), password);
  await page.run('window.copied = []; navigator.clipboard.writeText = async (text) => { copied.push(text); }; true');
  for (const id of ['google-login-copy', 'google-pass-copy']) await page.run(click(`#${id}`));
  assert.deepEqual(await page.run('copied'), [login, password]);
}

// Strangers write subjects and texts. Outside of the closed frame they are never read as HTML.
export async function htmlStaysText({ page, stage }) {
  const [subject, text] = ['<b>Betreff</b>', '<b>Text</b>'];
  stage.plainMail(4, await page.run(shown), subject, text);
  await page.until('document.querySelector("#messages button")', 30);
  assert.equal(await page.run('document.querySelector(".msg-subject").textContent'), subject);
  await page.run(click('#messages button'));
  await page.until('document.getElementById("detail").open');
  assert.equal(await page.run('document.getElementById("detail-subject").textContent'), subject);
  assert.equal(await page.run('document.querySelector("#detail-body pre").textContent.trim()'), text);
  await page.run(click('#detail-close'));
}

// Screen readers read every change of these texts aloud.
const watchNews = `window.news = []; for (const id of ['inbox-status', 'inbox-news']) {
  new MutationObserver(() => news.push(document.getElementById(id).textContent))
    .observe(document.getElementById(id), { childList: true, characterData: true, subtree: true });
}`;

const news = ['address-help', 'google-msg', 'inbox-status', 'inbox-news', 'toast'];

export async function keyboardAndMouse({ page, stage, address }) {
  assert.deepEqual(await page.run(`${JSON.stringify(news)}
    .filter((id) => document.getElementById(id).getAttribute('role') !== 'status')`), [], 'Changes are not read aloud');
  await page.run(watchNews);
  for (let i = 0; i < 2; i += 1) await page.run(askNow);
  await pause();
  assert.deepEqual(await page.run('news'), [], 'The same texts are read aloud again and again');
  await page.run("document.querySelector('#messages button').focus()");
  stage.mail(2, address, 'Zweite', '<p>2</p>');
  await page.until('document.querySelectorAll("#messages li").length === 2', 30);
  assert.ok(await page.run(`${asLastEntry('Willkommen')}
    && document.activeElement === document.querySelector('#messages li:last-child button')`), 'The focus was lost');
  assert.deepEqual(await page.run('news'), ['Neue Mail: Zweite']);
  await page.key('Enter', 13);
  await page.until('document.getElementById("detail").open');
  assert.equal(await page.run('document.getElementById("detail").getAttribute("aria-labelledby")'), 'detail-subject');
  assert.match(await page.run('document.getElementById("detail-subject").textContent'), /Willkommen/);
  await page.run(click('#detail-close'));
  // The page asks for new mails between pressing and releasing the mouse button.
  await page.mouse('mousePressed', '#messages li:last-child');
  await page.run(askNow);
  await pause();
  await page.mouse('mouseReleased', '#messages li:last-child');
  await page.until('document.getElementById("detail").open');
  await page.run(click('#detail-close'));
}

const created = (stage) => stage.requests().filter((line) => line.startsWith('POST /api/address')).length;

export async function interruptions({ page, site, stage, address }) {
  stage.write('fault', '^GET /api/');
  for (let i = 0; i < 2; i += 1) await page.run(askNow);
  await pause();
  assert.equal(await page.run(hasText(TROUBLE)), false, 'Two lost answers are no reason to worry anybody');
  await page.run(askNow);
  await page.until(hasText(TROUBLE));
  stage.remove('fault');
  await page.run(askNow);
  await page.until(hasText('Aktualisiert sich laufend'));
  // Reloading during a fault must not cost the address.
  const before = created(stage);
  stage.write('fault', '^GET /api/');
  await page.open(`${site}/`);
  await page.until(hasText(TROUBLE));
  const login = 'document.getElementById("google-login").value';
  assert.equal(await page.run(login), address);
  stage.remove('fault');
  await page.until(hasText('Läuft ab in 47:'), 30);
  assert.deepEqual([await page.run(login), created(stage)], [address, before]);
}

// A connection that neither answers nor breaks off counts as a fault, too.
export async function hangingConnection({ page, site }) {
  await page.run(`window.fetch = (path, { signal }) => new Promise((resolve, reject) => {
    signal?.addEventListener('abort', () => reject(signal.reason));
  });
  const timeout = AbortSignal.timeout.bind(AbortSignal);
  AbortSignal.timeout = (time) => { window.patience = time; return timeout(100); }; true`);
  for (let i = 0; i < 3; i += 1) await page.run(askNow);
  await page.until(hasText(TROUBLE), 3);
  assert.ok(await page.run('patience > 15000'), 'The server may take 15 seconds to empty the mailbox');
  await page.open(`${site}/`);
  await page.until(hasText('Aktualisiert sich laufend'));
}

const accounts = `fetch('/admin?fragment=google-count').then((answer) => answer.json()).then(({ active }) => active)`;

// Neither a refused nor a lost first answer needs a click, and nobody gets two accounts.
export async function firstAnswerMissing({ page, stage }, link, admin) {
  const before = await admin.run(accounts);
  const trouble = hasText('Deine Adresse konnte noch nicht geladen werden. Es wird automatisch weiter versucht.');
  stage.write('fault', '^POST /api/address');
  await page.open(link);
  await page.until(trouble);
  stage.write('lost', '^POST /api/address');
  stage.remove('fault');
  await page.run(askNow);
  await admin.until(`${accounts}.then((active) => active > ${before})`);
  await pause();
  assert.ok(await page.run(trouble));
  stage.remove('lost');
  await page.until(hasText('Läuft ab in 47:59'), 30);
  assert.equal(await admin.run(accounts), before + 1, 'The lost answer cost a second account');
}

const shown = 'document.getElementById("address").value';

async function expire(page) {
  await page.run(`window.realFetch = fetch;
    window.fetch = async () => new Response('{"error":"expired"}', { status: 410 }); ${askNow}`);
  await page.until('!document.getElementById("reset-notice").hidden');
}

// Both windows show "expired": the second click takes the address that the first one has got.
async function expiryInTwoWindows({ page, stage }) {
  const newer = await page.run(shown);
  const before = created(stage);
  await expire(page);
  await page.run(`window.fetch = realFetch; document.getElementById('address').value = '';
    localStorage.setItem('malzimail.address', ${JSON.stringify(newer)}); ${click('#reset-reload')}`);
  await page.until(`${shown} !== ''`);
  assert.deepEqual([await page.run(shown), created(stage)], [newer, before], 'A second account was created');
}

// The address ends while a mail is open: the mail stays, then the button has the keyboard.
export async function expiry({ page, stage }, look) {
  const address = await page.run('document.getElementById("google-login").value');
  stage.mail(3, address, 'Dritte', '<p>3</p>');
  await page.until('document.querySelector("#messages button")', 30);
  await page.run(click('#messages button'));
  await page.until('document.getElementById("detail").open');
  await expire(page);
  assert.ok(await page.run('document.getElementById("detail").open'), 'The mail was taken away');
  await page.run(click('#detail-close'));
  await page.until('document.activeElement.id === "reset-reload"');
  await look(page, '14-abgelaufen');
  await page.run(`window.fetch = realFetch; ${click('#reset-reload')}`);
  await page.until(`document.getElementById("google-login").value.includes("@")
    && document.getElementById("google-login").value !== ${JSON.stringify(address)}`);
  await expiryInTwoWindows({ page, stage });
}

const remembered = "['address', 'google', 'token'].map((name) => localStorage.getItem('malzimail.' + name))";

// Two windows share one memory. Whoever ends may only clear away what is its own.
export async function useOtherWindow(page) {
  await page.run(`for (const name of ['address', 'google', 'token']) {
    localStorage.setItem('malzimail.' + name, 'newer');
  }`);
}

export async function memoryAfterStop(guest, other) {
  assert.deepEqual(await guest.run(remembered), ['newer', 'newer', 'newer'], 'The other window lost its address');
  assert.deepEqual(await other.run(remembered), [null, null, null], 'The ended address is still remembered');
}

// Without a Google login the reason stays on the page after a reload.
export async function missingLogin({ page, site, stage }, link) {
  const reason = 'Der Google-Login lässt sich gerade nicht erstellen.';
  stage.write('google-down', '1');
  await page.open(link);
  await page.until(hasText(reason), 30);
  stage.remove('google-down');
  await page.open(`${site}/`);
  await page.until(hasText('Läuft ab in'));
  assert.ok(await page.run(hasText(reason)), 'The reason is gone after a reload');
}

// The remembered address is over, but another window has got a newer one while this page was asking.
async function newerAddressStays(page, link) {
  await page.prepare(`localStorage.setItem('malzimail.address', 'ended');
    window.fetch = async (path) => {
      if (path !== '/api/address/status') return new Response('{"error":"quota_reached"}', { status: 429 });
      localStorage.setItem('malzimail.address', 'newer');
      return new Response('{"error":"unknown"}', { status: 404 });
    };`);
  for (let i = 0; i < 2; i += 1) await page.open(link); // the first visit only prepares the memory
  await page.until(hasText('Limit erreicht'));
  assert.equal(await page.run("localStorage.getItem('malzimail.address')"), 'newer');
}

// Without memory the page itself has to know that it is still the same attempt.
async function attemptWithoutMemory(page, link) {
  await page.prepare(`window.sent = [];
    for (const name of ['getItem', 'setItem', 'removeItem']) {
      Storage.prototype[name] = () => { throw new Error('forbidden'); };
    }
    window.fetch = async (path, { headers }) => { sent.push(headers['x-attempt']); throw new Error('lost'); };`);
  await page.open(link);
  await page.until('sent.length === 1');
  await page.until(hasText('Es wird automatisch weiter versucht.'));
  await page.run(askNow);
  await page.until('sent.length === 2');
  assert.ok(await page.run('/^[0-9a-f]{32}$/.test(sent[0]) && sent[0] === sent[1]'), 'Same attempt, other number');
}

export async function memory({ chrome }, link) {
  await newerAddressStays(await chrome.newPage(), link);
  await attemptWithoutMemory(await chrome.newPage(), link);
}

// Web servers log every URL. Only the link that opens the page may contain the workshop.
export function urlsNameNobody({ stage, address }, link) {
  const token = new URL(link).searchParams.get('t');
  const telling = stage.requests().filter((line) => !line.startsWith('GET /?t=')
    && (line.includes(address.split('@')[0]) || line.includes(token)));
  assert.deepEqual(telling, []);
}
