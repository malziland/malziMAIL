// Helpers for the steps of the browser test.
import assert from 'node:assert/strict';
import { existsSync, readFileSync, renameSync, unlinkSync, writeFileSync } from 'node:fs';

export const hasText = (text) => `document.body.innerText.includes(${JSON.stringify(text)})`;
export const click = (selector) => `document.querySelector(${JSON.stringify(selector)}).click()`;

const axe = readFileSync(new URL('../../../node_modules/axe-core/axe.min.js', import.meta.url), 'utf8');

// Colours fade, and a fade can start another one. On a busy computer that takes longer than a
// few frames, so wait until nothing moves any more instead of guessing a time.
const calm = `(async () => {
  do {
    await new Promise(requestAnimationFrame);
    await Promise.allSettled(document.getAnimations().map((animation) => animation.finished));
  } while (document.getAnimations().some((animation) => animation.playState !== 'finished'));
  return true;
})()`;

// Accessibility rules incl. colour contrast, in the dark and the light look.
async function accessible(page, name) {
  const before = page.problems.length;
  await page.run(`${axe};true`);
  for (const theme of ['dark', 'light']) {
    await page.run(`document.documentElement.dataset.theme = '${theme}'; ${calm}`);
    const found = await page.run(`axe.run(document, { iframes: false }).then(({ violations }) => violations
      .map(({ id, nodes }) => id + ': ' + nodes.map(({ target }) => target.join(' ')).join(', ')))`);
    assert.deepEqual(found, [], `${name} (${theme}) is hard to use for some people`);
  }
  page.problems.length = before; // axe tries inline styles itself, which our policy blocks
}

// What the test does to the server by way of files, see server.php.
export function backstage(storage) {
  const write = (name, text) => {
    writeFileSync(`${storage}/${name}.new`, text);
    renameSync(`${storage}/${name}.new`, `${storage}/${name}`); // never half written
  };
  const letter = (type) => (uid, address, subject, text) => write(`mails/${uid}.eml`, [`To: ${address}`,
    'From: Lernplattform <hallo@lernplattform.example>', `Subject: ${subject}`,
    `Content-Type: text/${type}; charset=utf-8`, '', text].join('\r\n'));
  return {
    write,
    remove: (name) => { if (existsSync(`${storage}/${name}`)) unlinkSync(`${storage}/${name}`); },
    mail: letter('html'),
    plainMail: letter('plain'),
    requests: () => readFileSync(`${storage}/requests.txt`, 'utf8').trim().split('\n'),
  };
}

// Wide, narrow and phone picture; nothing may stick out sideways.
export const lookInto = (folder) => async (page, name) => {
  await accessible(page, name);
  for (const width of [1280, 820, 375]) {
    await page.size(width);
    const overflow = await page.run('document.documentElement.scrollWidth - document.documentElement.clientWidth');
    assert.equal(overflow, 0, `${name} is too wide at ${width}px`);
    await page.picture(`${folder}/${name}-${width}.png`);
  }
  await page.size(820);
};
