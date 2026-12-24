import assert from 'node:assert/strict';
import { execFileSync, spawn, spawnSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { existsSync, mkdtempSync, readFileSync, realpathSync, rmSync, writeFileSync } from 'node:fs';
import { createServer } from 'node:net';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { setTimeout as sleep } from 'node:timers/promises';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));
const workspace = mkdtempSync(join(tmpdir(), 'acrored-check-'));
const php = process.env.PHP_CLI || 'php';
const windows = process.platform === 'win32';
const chrome = process.env.CHROME_BIN || (windows
  ? 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe' : 'google-chrome');
const childProcesses = [];

function start(executable, args, env = process.env) {
  const child = spawn(executable, args, { cwd: root, env, stdio: 'ignore', windowsHide: true });
  child.on('error', error => console.error(error.message));
  childProcesses.push(child);
  return child;
}

async function startSite(env) {
  const reservation = createServer();
  await new Promise(resolve => reservation.listen(0, '127.0.0.1', resolve));
  const address = `127.0.0.1:${reservation.address().port}`;
  await new Promise(resolve => reservation.close(resolve));
  const origin = `http://${address}`;
  start(php, ['-S', address, '-t', root, 'scripts/local-router.php'], env);
  await waitFor(async () => {
    try {
      const response = await fetch(origin + '/');
      await response.text();
      return response.ok;
    } catch { return false; }
  }, 'PHP');
  return origin;
}

async function waitFor(predicate, label) {
  for (let attempt = 0; attempt < 120; attempt++) {
    if (await predicate()) return;
    await sleep(100);
  }
  throw new Error(`Timed out waiting for ${label}`);
}

async function browserSession(profile) {
  const args = ['--headless=new', '--remote-debugging-port=0', '--disable-extensions', '--disable-background-networking',
    '--no-first-run', '--no-default-browser-check', `--user-data-dir=${profile}`, 'about:blank'];
  if (process.env.CI && !windows) args.unshift('--no-sandbox');
  start(chrome, args);
  const portFile = join(profile, 'DevToolsActivePort');
  await waitFor(() => existsSync(portFile), 'Chrome');
  const port = readFileSync(portFile, 'utf8').split(/\r?\n/)[0];
  const targets = await fetch(`http://127.0.0.1:${port}/json/list`).then(value => value.json());
  const socket = new WebSocket(targets.find(target => target.type === 'page').webSocketDebuggerUrl);
  await new Promise((resolve, reject) => {
    socket.addEventListener('open', resolve, { once: true });
    socket.addEventListener('error', reject, { once: true });
  });

  let sequence = 0;
  const pending = new Map();
  socket.addEventListener('message', ({ data }) => {
    const reply = JSON.parse(data);
    const accept = pending.get(reply.id);
    if (accept) {
      pending.delete(reply.id);
      accept(reply);
    }
  });
  function command(method, params = {}) {
    const id = ++sequence;
    return new Promise((resolve, reject) => {
      const timeout = setTimeout(() => {
        pending.delete(id);
        reject(new Error(`Chrome command timed out: ${method}`));
      }, 15000);
      pending.set(id, reply => {
        clearTimeout(timeout);
        if (reply.error) reject(new Error(reply.error.message));
        else resolve(reply.result);
      });
      socket.send(JSON.stringify({ id, method, params }));
    });
  }
  async function evaluate(expression) {
    const result = await command('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
    if (result.exceptionDetails) throw new Error(result.exceptionDetails.exception?.description || 'Browser evaluation failed');
    return result.result.value;
  }

  return { command, evaluate, close: () => socket.close() };
}

async function checkPages(origin) {
  const { command, evaluate, close } = await browserSession(join(workspace, 'chrome'));
  const ready = path => waitFor(() => evaluate(`location.pathname === ${JSON.stringify(path)} && document.readyState === 'complete' && document.querySelector('#nav-toggle')?.hidden === false`), path);
  const click = selector => evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
  try {
    await command('Network.enable');
    await command('Network.setBlockedURLs', { urls: ['https://*', '*.mp4', '*.pdf'] });
    await command('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
    await command('Page.navigate', { url: origin + '/cloud_computing.html' });
    await ready('/cloud_computing.html');
    assert.equal(await evaluate('document.documentElement.lang'), 'zh-Hant');
    assert.equal(await evaluate("getComputedStyle(document.querySelector('#site-nav')).display"), 'none');
    await click('#nav-toggle');
    await click('.site-nav-disclosure summary');
    assert.equal(await evaluate("document.querySelector('.site-nav-disclosure').open"), true);
    await click('.language-picker summary');
    assert.equal(await evaluate("document.querySelector('.language-picker').open"), true);
    assert.equal(await evaluate("document.querySelector('.site-nav-disclosure').open"), false);
    await click('main');
    assert.equal(await evaluate("document.querySelector('.language-picker').open"), false);
    await click('#nav-toggle');
    await click('.language-picker summary');
    await click('.language-picker a');
    await ready('/en/cloud_computing.html');
    assert.equal(await evaluate('document.documentElement.lang'), 'en');
    await click('main a[href="get_spec.html"]');
    await ready('/en/get_spec.html');
    assert.equal(await evaluate(`(async () => {
      const form = document.getElementById('specForm');
      form.elements.company.value = 'QA & Co';
      form.elements.email.value = 'qa@example.test';
      form.requestSubmit();
      if (form.querySelector('[data-choice-error]').hidden) return false;
      form.elements.specs[0].click();
      const { buildMailto } = await import('/assets/js/inquiry.js');
      const draft = new URL(buildMailto(form));
      return draft.searchParams.get('subject') === 'Technical specifications for QA & Co' &&
        draft.searchParams.get('body').includes('AcroFlex Host Cloud');
    })()`), true);

    await command('Page.navigate', { url: origin + '/backup.html' });
    await ready('/backup.html');
    assert.equal(await evaluate(`(async () => {
      const form = document.getElementById('contactForm');
      form.elements.company.value = '驗收公司';
      form.elements.contact.value = '驗收人';
      const { buildMailto } = await import('/assets/js/inquiry.js');
      const draft = new URL(buildMailto(form));
      return draft.searchParams.get('subject') === '驗收公司的資料保全需求' &&
        draft.searchParams.get('body').includes('聯絡人: 驗收人');
    })()`), true);
    await command('Emulation.setDeviceMetricsOverride', { width: 1280, height: 800, deviceScaleFactor: 1, mobile: false });
    assert.equal(await evaluate("getComputedStyle(document.querySelector('#site-nav')).display"), 'flex');
    console.log('Browser: responsive navigation, language pairs and localized inquiry drafts passed.');
  } finally {
    close();
  }
}

async function checkVisitAdmin(origin, requestHeaders, env) {
  for (const [path, status] of [
    ['/visit.php', 401], ['/visit_log_download.php?download=1', 401], ['/log/visit.json', 404],
    ['/data_collection.php?title=' + encodeURIComponent('驗收紀錄 & QA'), 200],
  ]) {
    const response = await fetch(origin + path);
    const body = await response.text();
    assert.equal(response.status, status, `${path}: ${body}`);
  }
  const fixture = join(workspace, 'legacy.json');
  writeFileSync(fixture, JSON.stringify([{ time: '2025-01-01 09:00:00', ip: '192.0.2.10', title: '舊紀錄' }]));
  const importFixture = () => execFileSync(php, ['scripts/import-visits.php', fixture], { cwd: root, env, encoding: 'utf8' });
  assert.match(importFixture(), /Imported 1 visits/);
  assert.match(importFixture(), /already been imported/);
  const secondOrigin = await startSite(env);
  const titles = Array.from({ length: 12 }, (_, index) => `Concurrent QA visit ${index + 1}`);
  await Promise.all(titles.map(async (title, index) => {
    const server = index % 2 === 0 ? origin : secondOrigin;
    const response = await fetch(server + '/data_collection.php?title=' + encodeURIComponent(title));
    await response.text();
    assert.equal(response.status, 200);
  }));

  const management = await fetch(origin + '/visit.php', { headers: requestHeaders });
  assert.equal(management.status, 200);
  const view = await management.text();
  const token = view.match(/name="csrf" value="([a-f0-9]+)"/)?.[1];
  const cookie = management.headers.get('set-cookie')?.split(';')[0];
  assert(token && cookie);
  assert.match(view, /驗收紀錄 &amp; QA/);
  assert.match(view, /舊紀錄/);
  const csv = await fetch(origin + '/visit_log_download.php?download=1', { headers: requestHeaders });
  assert.match(csv.headers.get('content-type'), /text\/csv/);
  const csvText = await csv.text();
  assert.match(csvText, /驗收紀錄 & QA/);
  for (const title of titles) assert(csvText.includes(`"${title}"`), title);
  const invalidClear = await fetch(origin + '/clear_logs.php', {
    method: 'POST', headers: { ...requestHeaders, cookie }, body: new URLSearchParams({ confirm: '1' }),
  });
  assert.equal(invalidClear.status, 403);
  await invalidClear.text();
  const clear = await fetch(origin + '/clear_logs.php', {
    method: 'POST', headers: { ...requestHeaders, cookie }, body: new URLSearchParams({ csrf: token, confirm: '1' }),
  });
  assert.equal(clear.status, 200);
  await clear.text();
  const empty = await fetch(origin + '/visit_log_download.php?download=1', { headers: requestHeaders });
  assert.equal((await empty.text()).trim().split(/\r?\n/).length, 1);

  for (const endpoint of ['ip_location.php', 'ipl.php']) {
    const lookup = await fetch(`${origin}/${endpoint}?ip=127.0.0.1`).then(value => value.json());
    assert.equal(lookup.country, '本地網路');
    const noKey = await fetch(`${origin}/${endpoint}?ip=8.8.8.8`).then(value => value.json());
    assert.equal(noKey.success, false);
    assert.match(noKey.error, /IP2LOCATION_API_KEY/);
  }
  console.log('PHP: access controls, private visit storage, repeat-safe import, CSV, clear and IP responses passed.');
}

try {
  const password = randomBytes(24).toString('hex');
  const hash = execFileSync(php, ['-r', 'if (!in_array("sqlite", PDO::getAvailableDrivers(), true)) { fwrite(STDERR, "pdo_sqlite is required.\n"); exit(1); } echo password_hash(trim(stream_get_contents(STDIN)), PASSWORD_DEFAULT);'], {
    input: password, encoding: 'utf8',
  });
  const env = { ...process.env, ACRORED_DATA_DIR: workspace, ACRORED_ADMIN_USER: 'qa', ACRORED_ADMIN_PASSWORD_HASH: hash, IP2LOCATION_API_KEY: '' };
  const authorization = 'Basic ' + Buffer.from(`qa:${password}`).toString('base64');
  const origin = await startSite(env);
  await checkVisitAdmin(origin, { authorization }, env);
  await checkPages(origin);
} finally {
  for (const child of childProcesses.reverse()) {
    if (!child.pid || child.exitCode !== null) continue;
    if (windows) spawnSync('taskkill', ['/PID', String(child.pid), '/T', '/F'], { stdio: 'ignore', windowsHide: true });
    else child.kill();
  }
  const resolved = realpathSync(workspace);
  if (dirname(resolved) === realpathSync(tmpdir())) {
    rmSync(resolved, { recursive: true, force: true, maxRetries: 5, retryDelay: 100 });
  }
}
