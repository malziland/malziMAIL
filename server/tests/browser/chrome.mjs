// Minimal Chrome DevTools client, so that the browser test needs no packages.
import { spawn } from 'node:child_process';
import { writeFileSync } from 'node:fs';

const BINARY = process.env.CHROME || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';

export async function launch(profile) {
  const child = spawn(BINARY, ['--headless=new', '--remote-debugging-port=0', '--hide-scrollbars', '--no-first-run',
    `--user-data-dir=${profile}`, 'about:blank'], { stdio: ['ignore', 'ignore', 'pipe'] });
  const url = await new Promise((resolve, reject) => {
    let text = '';
    child.stderr.on('data', (data) => {
      text += data;
      const match = text.match(/ws:\/\/\S+/);
      if (match) resolve(match[0]);
    });
    child.on('exit', () => reject(new Error('Chrome did not start: ' + text)));
  });
  const socket = new WebSocket(url);
  await new Promise((resolve) => { socket.onopen = resolve; });
  const waiting = new Map();
  const pages = new Map();
  let counter = 0;
  socket.onmessage = ({ data }) => {
    const message = JSON.parse(data);
    if (!message.id) {
      pages.get(message.sessionId)?.(message);
      return;
    }
    const { resolve, reject } = waiting.get(message.id);
    waiting.delete(message.id);
    if (message.error) reject(new Error(message.error.message));
    else resolve(message.result);
  };
  const send = (method, params = {}, sessionId = undefined) => new Promise((resolve, reject) => {
    counter += 1;
    waiting.set(counter, { resolve, reject });
    socket.send(JSON.stringify({ id: counter, method, params, sessionId }));
  });
  return { newPage: (context) => openPage(send, pages, context), close: () => { socket.close(); child.kill(); } };
}

// A real key press or mouse button, unlike element.click().
const hands = (call, run) => ({
  key: async (key, code) => {
    const event = { key, code: key, windowsVirtualKeyCode: code, ...key === 'Enter' ? { text: '\r' } : {} };
    await call('Input.dispatchKeyEvent', { type: 'keyDown', ...event });
    await call('Input.dispatchKeyEvent', { type: 'keyUp', ...event });
  },
  mouse: async (type, selector) => {
    const point = await run(`(() => { const box = document.querySelector(${JSON.stringify(selector)})
      .getBoundingClientRect(); return { x: box.x + box.width / 2, y: box.y + box.height / 2 }; })()`);
    await call('Input.dispatchMouseEvent', { type, ...point, button: 'left', clickCount: 1 });
  },
});

// What goes wrong in a page. Refused requests are shown when a step fails, so that the reason is known.
function notes() {
  const problems = [];
  const refused = [];
  const listener = ({ method, params }) => {
    if (method === 'Network.responseReceived' && params.response.status >= 400) {
      refused.push(`${new Date().toISOString()} ${params.response.status} ${params.response.url}`);
    }
    if (method === 'Network.loadingFailed') refused.push(`${new Date().toISOString()} ${params.errorText}`);
    if (method === 'Runtime.exceptionThrown') problems.push(params.exceptionDetails.exception?.description);
    if (method === 'Log.entryAdded' && params.entry.source !== 'network') problems.push(params.entry.text);
  };
  return { problems, refused, listener };
}

// Every page gets its own private context, like a separate device. Private windows do not
// connect in advance, so checks for that need a page in the normal profile ('profile').
async function openPage(send, pages, context = 'private') {
  const { browserContextId } = context === 'private' ? await send('Target.createBrowserContext') : {};
  const { targetId } = await send('Target.createTarget', { url: 'about:blank', browserContextId });
  const { sessionId } = await send('Target.attachToTarget', { targetId, flatten: true });
  const { problems, refused, listener } = notes();
  pages.set(sessionId, listener);
  const call = (method, params) => send(method, params, sessionId);
  const domains = ['Runtime', 'Log', 'Page', 'Network'].map((name) => call(`${name}.enable`));
  await Promise.all([...domains,
    // Every page counts as the one in front; Chrome would hide some, and hidden pages pause.
    call('Emulation.setFocusEmulationEnabled', { enabled: true }),
    // Without animations, so that no check or picture catches a half-finished change.
    call('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] })]);
  const run = async (expression) => {
    const { result, exceptionDetails } = await call('Runtime.evaluate',
      { expression, awaitPromise: true, returnByValue: true });
    if (exceptionDetails) throw new Error(exceptionDetails.exception?.description || exceptionDetails.text);
    return result.value;
  };
  const until = async (expression, seconds = 15) => {
    const end = Date.now() + seconds * 1000;
    while (Date.now() < end) {
      if (await run(expression).catch(() => false)) return;
      await new Promise((resolve) => { setTimeout(resolve, 50); });
    }
    throw new Error(
      `Not reached: ${expression}\n${await run('document.body.innerText')}\nRefused:\n${refused.join('\n')}`,
    );
  };
  return {
    problems, run, until,
    // Runs in every document before its own code.
    prepare: (source) => call('Page.addScriptToEvaluateOnNewDocument', { source }),
    ...hands(call, run),
    open: async (url) => { await call('Page.navigate', { url }); await until('document.readyState === "complete"'); },
    size: (width) => call('Emulation.setDeviceMetricsOverride',
      { width, height: 900, deviceScaleFactor: 1, mobile: width < 600 }),
    picture: async (file) => {
      await run('document.fonts.ready.then(() => true)');
      const { data } = await call('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true });
      writeFileSync(file, Buffer.from(data, 'base64'));
    },
  };
}
