// Steps of the admin area that need more than a look: windows and login by keyboard.
import assert from 'node:assert/strict';
import { click, hasText } from './tools.mjs';

const isInside = (id) => `document.getElementById('${id}').contains(document.activeElement)`;

const hasName = (id) => `(() => { const box = document.getElementById('${id}');
  const title = document.getElementById(box.getAttribute('aria-labelledby'))?.textContent;
  return Boolean((title || box.getAttribute('aria-label') || '').trim()); })()`;

// The keyboard goes into the window, stays there and returns to the button that opened it.
export async function windowByKeyboard(page, id) {
  const opener = `[data-target=${id}]`;
  const isOpen = `document.getElementById('${id}').matches('[open]')`;
  await page.run(`document.querySelector('${opener}').focus()`);
  await page.key('Enter', 13);
  await page.until(isOpen);
  assert.ok(await page.run(hasName(id)), `Screen readers have no name for ${id}`);
  assert.ok(await page.run(isInside(id)), `The keyboard stays outside of ${id}`);
  await page.run(`document.querySelector('.brand').focus()`);
  assert.ok(await page.run(isInside(id)), `The page behind ${id} can still be used`);
  for (let i = 0; i < 4; i += 1) {
    await page.key('Tab', 9);
    assert.ok(await page.run(`${isInside(id)} || document.activeElement === document.body`), `Tab leaves ${id}`);
  }
  await page.key('Escape', 27);
  await page.until(`!${isOpen}`);
  assert.ok(await page.run(`document.activeElement === document.querySelector('${opener}')`), 'The focus was lost');
}

// Nobody should wonder whether stopping has worked, however often Escape is pressed.
export async function stoppingStaysVisible(page) {
  await page.run(`window.realFetch = fetch;
    window.fetch = () => new Promise((resolve, reject) => { window.giveUp = reject; }); true`);
  await page.run(click('#stopModal [data-action=stop]'));
  for (let i = 0; i < 3; i += 1) await page.key('Escape', 27);
  assert.ok(await page.run('document.getElementById("stopModal").open'), 'The window closed while stopping');
  // Some browsers take the keyboard away from a button that gets hidden.
  await page.run('document.activeElement.blur(); window.fetch = realFetch; giveUp(new Error("offline")); true');
  await page.until(hasText('Das hat nicht geklappt.'));
  assert.ok(
    await page.run("document.activeElement.matches('#stopActions button')"),
    'The keyboard is not at the buttons after a failure',
  );
}

export async function logInAgain(page, look) {
  await page.run(click('[action="/admin/logout"] button'));
  await page.until(hasText('30 Tage angemeldet'));
  await look(page, '13-anmelden');
  await page.run(`document.getElementById('password').value = 'falsch'; ${click('main form button')}`);
  await page.until(hasText('Falsches Passwort.'));
  await look(page, '13-falsch');
}
