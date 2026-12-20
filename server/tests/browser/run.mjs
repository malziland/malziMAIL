// Plays the whole story in a real browser: setup, workshop, mail, stop.
// Usage: node tests/browser/run.mjs <empty work folder>   (needs the test MariaDB)
import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { generateKeyPairSync } from 'node:crypto';
import { mkdirSync, openSync, utimesSync } from 'node:fs';
import { createServer } from 'node:net';
import { launch } from './chrome.mjs';
import { logInAgain, stoppingStaysVisible, windowByKeyboard } from './admin.mjs';
import {
  credentials, expiry, firstAnswerMissing, hangingConnection, htmlStaysText, interruptions, keyboardAndMouse, listen,
  memory, memoryAfterStop, missingLogin, nosyMail, openingStaysSecret, urlsNameNobody, useOtherWindow,
} from './participant.mjs';
import { backstage, click, hasText, lookInto } from './tools.mjs';

const folder = process.argv[2];
const root = new URL('../../', import.meta.url).pathname;
const storage = `${folder}/storage`;
mkdirSync(`${storage}/mails`, { recursive: true });
utimesSync(`${root}public/index.php`, new Date(), new Date()); // opens the setup window

const port = await new Promise((resolve) => {
  const probe = createServer().listen(0, () => {
    const free = probe.address().port;
    probe.close(() => resolve(free));
  });
});
const site = `http://localhost:${port}`;
const stdio = ['ignore', 'ignore', openSync(`${folder}/server.txt`, 'w')];
const server = spawn('php', ['-S', `localhost:${port}`, '-t', `${root}public`, `${root}tests/browser/server.php`],
  { env: { ...process.env, MALZIMAIL_STORAGE: storage, PHP_CLI_SERVER_WORKERS: '4' }, stdio, detached: true });
const chrome = await launch(`${folder}/profile`);

const stage = backstage(storage);
const look = lookInto(folder);
const fill = (fields) => Object.entries(fields)
  .map(([id, value]) => `document.getElementById('${id}').value = ${JSON.stringify(value)};`).join('');

// The overview jumps to the section, stays next to the text and is folded on phones.
async function overview(page) {
  await page.size(1280);
  await page.open(`${site}/datenschutz`);
  await page.run(click('.legal-toc a[href="#abschnitt-7"]'));
  await page.until('scrollY > 500');
  const top = await page.run("document.querySelector('.legal-toc').getBoundingClientRect().top");
  assert.ok(top >= 0 && top < 100, `The overview scrolled away (${top}px)`);
  await page.size(375);
  await page.until("!document.querySelector('.legal-toc details').open");
}

async function submit(page, fields, expected) {
  await page.run(`${fill(fields)}${click('main form button[type=submit]')}`);
  await page.until(hasText(expected));
}

async function setUp(page) {
  await page.open(`${site}/`);
  await page.until(hasText('Schritt 1 von 4'));
  await look(page, '1-datenbank');
  const database = { host: process.env.TEST_DB_HOST || '127.0.0.1:33911', name: 'malzimail_demo', user: 'malzimail_test' };
  await submit(page, { ...database, password: 'falsch' }, 'Das hat noch nicht geklappt');
  await look(page, '1-fehler');
  await submit(page, { ...database, password: 'local-test-only' }, 'Schritt 2 von 4');
  await look(page, '2-postfach');
  await submit(page, { domain: 'workshop.example', imap: 'imap.workshop.example', user: '*@workshop.example', password: 'se"cret\\' },
    'Schritt 3 von 4');
  await look(page, '3-passwort');
  await submit(page, { password: 'langes passwort', password2: 'langes passwort' }, 'Schritt 4 von 4');
  await look(page, '4-google');
  const { privateKey } = generateKeyPairSync('rsa', { modulusLength: 2048 });
  const key = JSON.stringify({
    client_email: 'robot@workshop.example', private_key: privateKey.export({ type: 'pkcs8', format: 'pem' }),
  });
  // Through the file field, like a person would do it.
  await page.run(`(() => { const files = new DataTransfer();
    files.items.add(new File([${JSON.stringify(key)}], 'key.json'));
    const picker = document.getElementById('sa-file'); picker.files = files.files;
    picker.dispatchEvent(new Event('change')); })()`);
  await page.until(hasText('Datei geladen: key.json'));
  await submit(page, { subject: 'admin@workshop.example', google_domain: 'workshop.example' }, 'malziMAIL ist startklar');
  await look(page, '5-fertig');
}

async function workshop(admin) {
  await admin.open(`${site}/admin`);
  await look(admin, '7-admin');
  for (const name of ['mailbox', 'google', 'password']) {
    await admin.open(`${site}/admin/${name}`);
    await look(admin, `admin-${name}`);
  }
  await admin.open(`${site}/admin`);
  await admin.run(click('#startForm button'));
  await admin.until(hasText('Workshop läuft'));
  const link = await admin.run('document.querySelector(".link-input").value');
  await look(admin, '8-laeuft');
  await admin.run(click('[data-target=qrModal]'));
  await admin.until('document.querySelector(".qr-img").naturalWidth > 0');
  await look(admin, '8-qr');
  await admin.run(click('#qrModal [data-action=close-modal]'));
  for (const id of ['qrModal', 'stopModal']) await windowByKeyboard(admin, id);

  return link;
}

// The clock of this device is five hours wrong; the remaining time has to be right anyway.
const wrongClock = 'const real = Date.now; Date.now = () => real() + 5 * 3600 * 1000;';

async function participant(page, link) {
  await page.prepare(wrongClock);
  await page.open(link);
  await page.until('document.getElementById("google-login").value.endsWith("@workshop.example")');
  assert.equal(await page.run('location.search'), '', 'link token stays in the address bar');
  const address = await page.run('document.getElementById("google-login").value');
  await page.until(hasText('Läuft ab in 47:59'));
  const spy = await listen();
  stage.mail(1, address, 'Willkommen! Bitte bestätige deine Anmeldung', nosyMail(spy.url));
  await page.until('document.querySelectorAll("#messages li").length === 1', 30);
  await look(page, '9-teilnehmer');
  await page.run(click('#messages button'));
  await page.until('document.querySelector("#detail[open] iframe")');
  await look(page, '10-mail');
  const here = { page, site, stage, address };
  await openingStaysSecret(here, spy, await chrome.newPage('profile'));
  spy.close();
  await page.open(`${site}/`);
  await page.until(`document.getElementById("google-login").value === ${JSON.stringify(address)}`);
  await page.until('document.querySelectorAll("#messages li").length === 1', 30);
  await credentials(here);
  await keyboardAndMouse(here);
  await interruptions(here);
  await hangingConnection(here);
  urlsNameNobody(here, link);
}

async function stop(admin, guest, other) {
  await useOtherWindow(guest);
  await admin.run(click('[data-target=stopModal]'));
  await look(admin, '11-stopp');
  await stoppingStaysVisible(admin);
  stage.write('fault', '^POST /admin$');
  await admin.run(click('#stopModal [data-action=stop]'));
  await admin.until(hasText('Das hat nicht geklappt.'));
  stage.remove('fault');
  await admin.run(click('#stopModal [data-action=stop]'));
  await admin.until(hasText('Kein Workshop aktiv'));
  for (const page of [guest, other]) await page.until('!document.getElementById("step-main")', 30);
  await memoryAfterStop(guest, other);
  await look(guest, '12-startseite');
  await logInAgain(admin, look);
}

try {
  for (let tries = 0; ; tries += 1) {
    try { await fetch(`${site}/setup`); break; } catch (error) {
      if (tries > 100) throw error;
      await new Promise((resolve) => { setTimeout(resolve, 50); });
    }
  }
  const admin = await chrome.newPage();
  const guest = await chrome.newPage();
  await setUp(admin);
  const link = await workshop(admin);
  await participant(guest, link);
  await memory({ chrome }, link);
  await missingLogin({ page: await chrome.newPage(), site, stage }, link);
  const other = await chrome.newPage();
  await firstAnswerMissing({ page: other, stage }, link, admin);
  await expiry({ page: other, stage }, look);
  await htmlStaysText({ page: other, stage });
  await stop(admin, guest, other);
  for (const path of ['/impressum', '/datenschutz', '/nutzungsbedingungen']) {
    await guest.open(site + path);
    await look(guest, path.slice(1));
  }
  await overview(guest);
  // The picture inside the mail has to be blocked; everything else must be silent.
  const unexpected = [...admin.problems, ...guest.problems, ...other.problems].filter((text) => !/http:\/\/127\.0\.0\.1/.test(text));
  assert.deepEqual(unexpected, []);
  console.log('Browser test passed.');
} catch (error) {
  console.error(error);
  process.exitCode = 1;
} finally {
  chrome.close();
  process.kill(-server.pid); // the whole group, including the PHP workers
}
process.exit(); // a connection that closes slowly must not keep the finished test running
