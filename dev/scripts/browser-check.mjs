import assert from 'node:assert/strict';
import { execFileSync, spawn, spawnSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { cpSync, existsSync, mkdirSync, mkdtempSync, readdirSync, readFileSync, realpathSync, rmSync, statSync, writeFileSync } from 'node:fs';
import { createServer } from 'node:net';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { setTimeout as sleep } from 'node:timers/promises';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));
const release = process.argv.includes('--release') ? fileURLToPath(new URL('../../release/public_html', import.meta.url)) : null;
const workspace = mkdtempSync(join(tmpdir(), 'acrored-check-'));
const site = release ? join(workspace, 'public_html') : root;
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
  start(php, ['-S', address, '-t', site, 'scripts/local-router.php'], env);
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

async function checkPages(origin, testPassword) {
  const { command, evaluate, close } = await browserSession(join(workspace, 'chrome'));
  const ready = path => waitFor(() => evaluate(`location.pathname === ${JSON.stringify(path)} && document.readyState === 'complete' && document.querySelector('#nav-toggle')?.hidden === false`), path);
  const click = selector => evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
  const checkBrand = label => waitFor(() => evaluate(`(() => {
    const header = document.querySelector('.site-header');
    const brand = header.querySelector('.site-brand');
    const logo = brand.querySelector('img');
    return logo.complete && logo.naturalWidth === 136 && logo.naturalHeight === 48 &&
      new URL(logo.src).pathname === '/pic/acrored-wordmark.svg' &&
      logo.alt === '瑞紅科技 AcroRed Technologies, Inc.' && !logo.translate &&
      brand.classList.contains('notranslate') && brand.getAttribute('href') === 'index.html' &&
      header.querySelector('nav').translate && header.scrollWidth === header.clientWidth;
  })()`), label);
  try {
    await command('Network.enable');
    await command('Network.setBlockedURLs', { urls: ['https://*', '*.mp4', '*.pdf'] });
    await command('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
    await command('Page.navigate', { url: origin + '/seeking_distributors.html' });
    await ready('/seeking_distributors.html');
    await waitFor(() => evaluate("Array.from(document.querySelectorAll('.partner-benefits img')).every(img => img.naturalWidth > 0 && img.currentSrc.endsWith('.svg') && getComputedStyle(img.parentElement).borderWidth === '0px' && getComputedStyle(img.parentElement).backgroundImage === 'none')"), 'partner benefit icons');
    await click('.partner-intro a');
    assert.equal(await evaluate("location.hash"), '#distributorForm');
    assert.equal(await evaluate("document.querySelectorAll('.partner-benefits img').length"), 5);
    assert.equal(await evaluate("document.querySelectorAll('#distributorForm :required').length"), 8);
    assert.equal(await evaluate("document.querySelectorAll('#distributorForm [name=requirements]').length"), 8);
    await click('[name=requirements]');
    await click('[name=requirements][value=NAS儲存器]');
    assert.equal(await evaluate("document.querySelectorAll('#distributorForm :checked').length"), 2);
    await command('Page.navigate', { url: origin + '/cloud_computing.html' });
    await ready('/cloud_computing.html');
    const checkCloudCards = (count = 3) => waitFor(() => evaluate(`[...document.querySelectorAll('.cloud-card img')].filter(img => {
      const style = getComputedStyle(img.parentElement);
      return img.currentSrc.endsWith('.svg') && img.naturalWidth > 0 &&
        style.backgroundColor === 'rgba(0, 0, 0, 0)' && style.backgroundImage === 'none' &&
        parseFloat(style.borderTopWidth) === 0 && style.boxShadow === 'none';
    }).length === ${count}`), 'transparent cloud product icons');
    await checkCloudCards();
    const checkAcroFlex = text => {
      for (const term of ['AcroFlex', 'AcroServer', 'Hypervisor', 'AcroSAN', 'SDN', 'AcroCube', 'AcroBK', 'AcroPFP', 'UPS']) {
        assert.ok(text.includes(term), 'Missing AcroFlex product term: ' + term);
      }
    };
    for (const [id, feature] of [['smart-desktop-cloud', 'AcroIDV'], ['desktop-cloud', 'AcroVDI']]) {
      const intro = await evaluate("document.getElementById('" + id + "').innerText");
      assert.ok(intro.includes(feature) && intro.includes('AcroServer') && intro.includes('選購'));
    }
    checkAcroFlex(await evaluate("document.querySelector('#host-cloud .cloud-intro').innerText"));
    checkAcroFlex(await evaluate("fetch('/pic/acroflex_vm.svg').then(r => r.text()).then(svg => Array.from(new DOMParser().parseFromString(svg, 'image/svg+xml').querySelectorAll('text'), t => t.textContent).join(' '))"));
    assert.deepEqual(await evaluate("Array.from(document.querySelectorAll('.cloud-card'), a => document.querySelector(a.hash).querySelectorAll('.step-number').length)"), [9, 5, 5]);
    assert.equal(await evaluate("document.querySelector('#cloud-media video').hasAttribute('src')"), false);
    for (const [type, title] of [['vm', '主機雲'], ['idv', '智慧桌面雲'], ['vdi', '桌面雲']]) {
      const src = 'pic/acroflex_' + type + '.svg';
      if (type === 'vdi') {
        const counts = await evaluate(`fetch('/pic/acroflex_vdi.svg').then(r => r.text()).then(svg => {
          const diagram = new DOMParser().parseFromString(svg, 'image/svg+xml');
          return ['#cloud-vm', '#af-hybrid'].map(icon =>
            diagram.querySelectorAll('use[href="' + icon + '"]').length);
        })`);
        assert.deepEqual(counts, [3, 2]);
      }
      await click('.cloud-preview[href="' + src + '"]');
      assert.equal(await evaluate("document.querySelector('#cloud-media[open] img').alt"), title + '架構圖');
      await waitFor(() => evaluate("document.querySelector('#cloud-media img').naturalWidth === 1440 && document.querySelector('#cloud-media img').currentSrc === location.origin + '/" + src + "'"), type + ' diagram loaded');
      await click('#cloud-media button');
    }
    const movies = await evaluate(`Array.from(document.querySelectorAll('.cloud-preview[href$=".mp4"]'), a => a.getAttribute('href'))`);
    assert.equal(movies.length, 6);
    for (const movie of movies) {
      await click(`.cloud-preview[href="${movie}"]`);
      assert.equal(await evaluate("document.querySelector('#cloud-media[open] video').src"), origin + '/' + movie);
      await click('#cloud-media button');
      await waitFor(() => evaluate("!document.querySelector('#cloud-media video').hasAttribute('src')"), 'cloud video released');
    }
    assert.equal(await evaluate('document.documentElement.lang'), 'zh-Hant');
    await checkBrand('mobile bilingual wordmark');
    assert.equal(await evaluate("getComputedStyle(document.querySelector('#site-nav')).display"), 'none');
    await click('#nav-toggle');
    await click('.site-nav-disclosure summary');
    assert.equal(await evaluate("document.querySelector('.site-nav-disclosure').open"), true);
    assert.equal(await evaluate("document.querySelector('#site-nav a[hreflang=en]')"), null);
    await click('.language-picker summary');
    assert.equal(await evaluate("document.querySelector('.site-nav-disclosure').open"), false);
    assert.equal(await evaluate("document.querySelector('.language-picker').open"), true);
    await click('main');
    assert.equal(await evaluate("document.querySelector('.language-picker').open"), false);
    await evaluate("location.hash = 'host-cloud'");
    await waitFor(() => evaluate("document.querySelector('.language-picker a').hash === '#host-cloud'"), 'switch keeps section');
    await click('#nav-toggle');
    await click('.language-picker summary');
    await click('.language-picker a[lang=zh-Hans]');
    await ready('/zh-hans/cloud_computing.html');
    assert.equal(await evaluate('location.hash'), '#host-cloud');
    await checkBrand('simplified Chinese mobile header');
    await checkCloudCards();
    await click('main a[href="get_spec.html"]');
    await ready('/zh-hans/get_spec.html');
    assert.equal(await evaluate(`(async () => {
      const form = document.getElementById('specForm');
      form.elements.company.value = 'QA';
      form.elements.specs[0].click();
      const { buildMailto } = await import('/assets/js/inquiry.js');
      const draft = new URL(buildMailto(form));
      return draft.searchParams.get('subject') === 'QA索取技术资料' &&
        draft.searchParams.get('body').includes('需要的技术资料');
    })()`), true);
    await click('#nav-toggle');
    await click('.language-picker summary');
    await click('.language-picker a[lang=zh-Hant]');
    await ready('/get_spec.html');
    await command('Page.navigate', { url: origin + '/en/cloud_computing.html' });
    await ready('/en/cloud_computing.html');
    assert.equal(await evaluate("document.querySelector('#site-nav a[lang=zh-Hant]').pathname"), '/cloud_computing.html');
    assert.equal(await evaluate('document.documentElement.lang'), 'en');
    await checkBrand('English mobile bilingual wordmark');
    const checkProductSections = async (path, sections) => {
      await command('Page.navigate', { url: origin + path });
      await ready(path);
      await checkCloudCards(path === '/client.html' ? 4 : sections.length);
      for (const [id, count] of sections) {
        await click(`.cloud-card[href="#${id}"]`);
        assert.equal(await evaluate('location.hash'), '#' + id);
        assert.equal(await evaluate(`document.querySelectorAll('#${id} .step-number').length`), count);
        await click('#' + id + ' .cloud-preview');
        await waitFor(() => evaluate(`document.querySelector('#cloud-media[open] img')?.naturalWidth > 0 &&
          document.querySelector('#cloud-media img').src === document.querySelector('#${id} .cloud-preview').href`), id);
        assert.equal(await evaluate("document.querySelector('#cloud-media img').naturalWidth"), 1440);
        assert.equal(await evaluate("document.querySelector('#cloud-media img').src.endsWith('.svg')"), true);
        assert.equal(await evaluate("getComputedStyle(document.querySelector('#cloud-media')).borderWidth"), '0px');
        await click('#cloud-media button');
        assert.equal(await evaluate("document.querySelector('#cloud-media').open"), false);
      }
    };
    await checkProductSections('/cloud_storage.html', [['iscsi', 3], ['nas', 4], ['airgap', 7]]);
    const hostCloudBlocks = await evaluate(`Promise.all(['nas_storage', 'shelter_storage', 'bk_struct', 'sec_solution'].map(async name => {
      const response = await fetch('/pic/' + name + '.svg');
      const svg = new DOMParser().parseFromString(await response.text(), 'image/svg+xml');
      return Array.from(svg.querySelectorAll('#acroflex-host-cloud text'), label => label.textContent).join('\\n');
    }))`);
    checkAcroFlex(hostCloudBlocks[0]);
    for (const block of hostCloudBlocks.slice(1)) assert.equal(block, hostCloudBlocks[0]);
    await checkProductSections('/edge_computing.html', [
      ['smart-office-workstation', 4], ['smart-graphics-workstation', 4], ['smart-industrial-workstation', 4]
    ]);
    const workstationLabels = await evaluate(`Promise.all([1, 2, 3].map(async n => {
      const response = await fetch('/pic/idv_type' + n + '.svg');
      const svg = new DOMParser().parseFromString(await response.text(), 'image/svg+xml');
      return Array.from(svg.querySelectorAll('text'), node => node.textContent);
    }))`);
    for (const [i, labels] of workstationLabels.entries()) {
      assert.ok(labels.some(label => label.includes('文書處理')));
      assert.ok(labels.includes('本地快取（Cache）'));
      assert.ok(labels.includes(i === 2 ? '標配' : '選購'));
      assert.ok(labels.includes(['3D 繪圖卡、控制卡', '3D 繪圖卡', '控制卡'][i]));
      assert.ok(labels.includes(i === 0 ? '不需要' : '必備'));
    }
    assert.ok(workstationLabels[2].some(label => /網路.*機房.*離線作業/.test(label)));
    await checkProductSections('/client.html', [
      ['office-thin-client', 3], ['professional-thin-client', 4], ['industrial-thin-client', 2]
    ]);
    const cloudDesktops = await evaluate(`Promise.all(['arm_tc', 'tc_pro', 'tc_indu'].map(async name => {
      const response = await fetch('/pic/' + name + '.svg');
      const svg = new DOMParser().parseFromString(await response.text(), 'image/svg+xml');
      return svg.querySelectorAll('#cloud-desktops use[href="#virtual-desktop"]').length === 3 &&
        svg.getElementById('cloud-desktops').textContent.includes('虛擬桌面在雲端執行') &&
        [...svg.querySelectorAll('text')].some(label => label.textContent.includes('AcroTC'));
    }))`);
    assert.deepEqual(cloudDesktops, [true, true, true]);
    await click('.cloud-card[href="#acroviewer"]');
    assert.equal(await evaluate('location.hash'), '#acroviewer');
    assert.equal(await evaluate("document.querySelectorAll('#acroviewer .step-number').length"), 4);
    assert.equal(await evaluate("document.querySelector('#cloud-media video').hasAttribute('src')"), false);
    await click('#acroviewer .cloud-preview[href$=".svg"]');
    await waitFor(() => evaluate(`document.querySelector('#cloud-media[open] img')?.naturalWidth === 1440 &&
      document.querySelector('#cloud-media img').src.endsWith('/pic/acroviewer.svg')`), 'AcroViewer diagram');
    assert.equal(await evaluate(`['#acroviewer .cloud-preview[href$=".svg"]', '#cloud-media'].every(selector => {
      const style = getComputedStyle(document.querySelector(selector));
      return style.backgroundColor === 'rgba(0, 0, 0, 0)' && style.borderWidth === '0px';
    })`), true);
    await click('#cloud-media button');
    await click('#acroviewer .cloud-preview[href$=".mp4"]');
    assert.equal(await evaluate("document.querySelector('#cloud-media video').poster"), origin + '/pic/acroviewer.png');
    assert.equal(await evaluate("document.querySelector('#cloud-media[open] video').src"), origin + '/pic/acroviewer.mp4');
    await click('#cloud-media button');
    await waitFor(() => evaluate("!document.querySelector('#cloud-media video').hasAttribute('src')"), 'AcroViewer video released');
    await command('Page.navigate', { url: origin + '/en/cloud_computing.html' });
    await ready('/en/cloud_computing.html');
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

    await command('Page.navigate', { url: origin + '/get_spec.html' });
    await ready('/get_spec.html');
    await waitFor(() => evaluate("Array.from(document.querySelectorAll('.spec-options img')).filter(i => i.naturalWidth > 0 && i.currentSrc.endsWith('.svg')).length === 8"), 'technical data icons');
    await click('.spec-options img');
    assert.equal(await evaluate("document.querySelector('.spec-options input').checked"), true);
    await click('.spec-options span');
    assert.equal(await evaluate("document.querySelector('.spec-options input').checked"), false);
    assert.equal(await evaluate(`(async () => {
      const form = document.getElementById('specForm');
      const error = form.querySelector('[data-choice-error]');
      if (form.checkValidity() || form.elements.specs.length !== 8) return false;
      form.elements.company.value = 'QA & Co';
      form.elements.email.value = 'qa@example.test';
      form.elements.message.value = '測試 & 確認';
      form.requestSubmit();
      if (error.hidden || document.activeElement !== form.elements.specs[0]) return false;
      for (const i of [0, 2, 7, 0]) form.elements.specs[i].labels[0].click();
      const { buildMailto } = await import('/assets/js/inquiry.js');
      const draft = new URL(buildMailto(form));
      const body = draft.searchParams.get('body');
      return error.hidden && draft.pathname === 'sales@acrored.com' &&
        draft.searchParams.get('subject') === 'QA & Co索取技術資料' &&
        body.includes('測試 & 確認') && Array.from(form.elements.specs).every(input =>
          body.includes('- ' + input.value) === input.checked);
    })()`), true);

    await command('Page.navigate', { url: origin + '/backup.html' });
    await ready('/backup.html');
    await checkCloudCards(2);
    assert.deepEqual(await evaluate("Array.from(document.querySelectorAll('.cloud-card'), a => document.querySelector(a.hash).querySelectorAll('.step-number').length)"), [3, 5]);
    for (const clip of ['bk_struct', 'snapshot', 'acrobk']) {
      const diagram = 'pic/' + clip + '.svg';
      await click('.cloud-preview[href="' + diagram + '"]');
      await waitFor(() => evaluate("document.querySelector('#cloud-media[open] img')?.naturalWidth === 1440 && document.querySelector('#cloud-media img').currentSrc === location.origin + '/" + diagram + "'"), diagram);
      assert.equal(await evaluate("getComputedStyle(document.querySelector('#cloud-media')).borderWidth"), '0px');
      await click('#cloud-media button');
      assert.equal(await evaluate("document.querySelector('#cloud-media video').hasAttribute('src')"), false);
      await click(`.cloud-preview[href="pic/${clip}.mp4"]`);
      assert.equal(await evaluate("document.querySelector('#cloud-media[open] video').src"), origin + '/pic/' + clip + '.mp4');
      await click('#cloud-media button');
      await waitFor(() => evaluate("!document.querySelector('#cloud-media video').hasAttribute('src')"), 'backup video released');
    }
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
    await checkBrand('desktop bilingual wordmark');
    await click('.language-picker summary');
    assert.equal(await evaluate("document.querySelector('.language-picker').open"), true);
    await evaluate("document.querySelector('.language-picker summary').focus()");
    await command('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Escape' });
    assert.equal(await evaluate("document.querySelector('.language-picker').open"), false);

    const checkCardMotion = async (count, reduced = false) => {
      const animations = await evaluate(`Array.from(document.querySelectorAll('.product-card-icon, .animate-float'),
        icon => getComputedStyle(icon).animationName)`);
      assert.deepEqual(animations, Array(count).fill(reduced ? 'none' : 'card-icon-float'));
    };
    const architectureState = () => evaluate(`(() => {
      const diagram = document.querySelector('[data-architecture]');
      return [Number(diagram.dataset.computeHosts), Number(diagram.dataset.storageHosts)];
    })()`);
    const visibleHosts = () => evaluate(`['hybrid', 'compute', 'storage'].map(kind =>
      [...document.querySelectorAll('.architecture-host-' + kind + ' .architecture-host-icon')]
        .filter(icon => getComputedStyle(icon).visibility === 'visible').length)`);
    const action = name => click(`[data-architecture-action="${name}"]`);
    await command('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'no-preference' }] });
    await checkCardMotion(2);
    for (const prefix of ['/', '/zh-hans/']) {
      await command('Page.navigate', { url: origin + prefix + 'index.html' });
      await ready(prefix + 'index.html');
      if (await evaluate("matchMedia('(width < 64rem)').matches")) await click('#nav-toggle');
      const menu = '.site-nav-disclosure:has(a[href="vmware.html"])';
      await click(menu + ' summary');
      assert.equal(await evaluate(`document.querySelector('${menu}').open`), true);
      assert.deepEqual(
        await evaluate(`Array.from(document.querySelectorAll('${menu} a'), a => a.getAttribute('href'))`),
        ['info_security.html', 'vmware.html', 'recovery.html', 'legacy.html']
      );
      await click(menu + ' a[href="vmware.html"]');
      await ready(prefix + 'vmware.html');
      assert.equal(await evaluate("document.querySelectorAll('.faq details').length"), 8);
      const phase = () => evaluate("document.querySelector('.wizard').dataset.phase");
      const countVMs = () => evaluate("document.querySelectorAll('[data-vm]:not([hidden])').length");
      assert.equal(await evaluate("document.querySelector('#migrate').disabled"), true);
      await click('[data-move=physical]');
      await click('#migrate');
      assert.equal(await phase(), 'moving');
      await click('#restart');
      assert.equal(await phase(), 'start');
      let migrated = 0;
      for (const source of ['vmware', 'hyperv', 'physical']) {
        await click('[data-move=' + source + ']');
        assert.equal(await phase(), 'ready');
        assert.equal(await countVMs(), migrated);
        await click('#migrate');
        await waitFor(async () => await phase() === 'creating', 'VM conversion');
        assert.equal(await countVMs(), migrated);
        await waitFor(async () => await phase() === 'done', 'VM created');
        assert.equal(await countVMs(), ++migrated);
        assert.equal(await evaluate("document.querySelector('[data-move=" + source + "]').disabled"), true);
        assert.equal(await evaluate("document.querySelector('[data-vm=" + source + "]').hidden"), false);
        assert.equal(await evaluate("document.documentElement.scrollWidth <= innerWidth"), true);
      }
      await click('#restart');
      assert.equal(await countVMs(), 0);
      await action('compute');
      await action('storage');
      assert.equal(await evaluate("document.querySelector('[data-architecture]').dataset.storageHosts"), '2');
      await action('reset');
      assert.equal(await evaluate("document.documentElement.scrollWidth <= innerWidth"), true);
      if (await evaluate("matchMedia('(width < 64rem)').matches")) await click('#nav-toggle');
      await click(menu + ' summary');
      await click(menu + ' a[href="recovery.html"]');
      await ready(prefix + 'recovery.html');
      assert.equal(await evaluate("document.querySelector('.site-nav a[aria-current=page]').getAttribute('href')"), 'recovery.html');
      for (const step of ['backup', 'snapshot', 'attack', 'restore', 'initial', 'attack', 'initial']) {
        await click(`button[data-step="${step}"]`);
        if (step === 'restore') {
          assert.equal(await evaluate("document.querySelector('#demo').dataset.stage"), 'transfer');
          assert.equal(await evaluate("document.querySelector('.locked').offsetWidth > 0 && !document.querySelector('.running').offsetWidth && document.querySelector('.recovered').hidden"), true);
          assert.equal(await evaluate("document.querySelector('.transfer u').getAnimations()[0].finished.then(() => true)"), true);
          await sleep(100);
        }
        assert.equal(await evaluate("document.querySelector('#demo').dataset.stage"), step);
        assert.equal(await evaluate("document.querySelector('[data-copy]:not([hidden])').dataset.copy"), step);
        assert.equal(await evaluate("getComputedStyle(document.querySelector('.locked')).display !== 'none'"), step === 'attack');
        assert.equal(await evaluate("document.querySelectorAll('.origin .running, .origin .available, .verified').length"), 4);
        assert.equal(await evaluate("Array.from(document.querySelectorAll('.origin .running, .origin .available, .verified')).filter(el => el.offsetWidth > 0).length"), step === 'restore' ? 4 : 0);
        if (step === 'snapshot') await click('input[value="08:00"]');
        if (step === 'restore') assert.equal(await evaluate("document.querySelector('.recovered output').textContent"), '08:00');
        if (step === 'initial') assert.equal(await evaluate("document.querySelector('#demo input:checked').value"), '12:00');
        assert.equal(await evaluate("document.documentElement.scrollWidth <= innerWidth"), true);
      }
      assert.equal(await evaluate("document.querySelectorAll('.products a').length"), 4);
      assert.equal(await evaluate("document.querySelectorAll('.faq details').length"), 8);
      assert.equal(await evaluate("document.documentElement.scrollWidth <= innerWidth"), true);
      if (await evaluate("matchMedia('(width < 64rem)').matches")) await click('#nav-toggle');
      await click(menu + ' summary');
      await click(menu + ' a[href="legacy.html"]');
      await ready(prefix + 'legacy.html');
      assert.equal(await evaluate("document.querySelector('.site-nav a[aria-current=page]').getAttribute('href')"), 'legacy.html');
      for (const step of ['aging', 'p2v', 'replace', 'offline', 'initial', 'offline', 'initial']) {
        await click(`button[data-step="${step}"]`);
        assert.equal(await evaluate("document.querySelector('#demo').dataset.stage"), step);
        assert.equal(await evaluate("document.querySelector('[data-copy]:not([hidden])').dataset.copy"), step);
        if (step === 'p2v' || step === 'replace') {
          assert.ok(await evaluate(`(() => {
            const upload = document.querySelector('#demo').dataset.stage === 'p2v';
            const rect = selector => document.querySelector('#diagram ' + selector).getBoundingClientRect();
            const cloud = rect('.cloud');
            const unit = rect(upload ? '.old' : '.fresh');
            const wire = rect(upload ? '.upload' : '.network');
            const x = upload ? wire.left + 1 : wire.right - 1;
            return x > cloud.left + 16 && x < cloud.right - 16 &&
              x > unit.left + 18 && x < unit.right - 18 &&
              Math.abs(wire.top - cloud.bottom) < 1 && Math.abs(wire.bottom - unit.top) < 1;
          })()`), step + ' must connect the cloud to the workstation');
        }
        assert.equal(await evaluate("getComputedStyle(document.querySelector('.new-label')).display !== 'none'"), ['replace', 'offline'].includes(step));
        assert.equal(await evaluate("getComputedStyle(document.querySelector('.network .broken')).display !== 'none'"), step === 'offline');
        assert.equal(await evaluate("document.documentElement.scrollWidth <= innerWidth"), true);
      }
      assert.equal(await evaluate("document.querySelectorAll('.products a').length"), 4);
      assert.equal(await evaluate("document.querySelectorAll('.faq details').length"), 8);
      assert.equal(await evaluate("document.documentElement.scrollWidth <= innerWidth"), true);
    }
    await command('Page.navigate', { url: origin + '/info_security.html' });
    await ready('/info_security.html');
    assert.deepEqual(await evaluate(`Array.from(document.querySelectorAll(
      'main h1, main .cloud-preview[href$=".svg"], #components, #security-perspectives + section h2'
    ), el => el.getAttribute('href') || el.id || el.tagName)`),
      ['H1', 'pic/sec_solution.svg', 'components', 'pic/sec_5_view.svg', 'H2']);
    for (const width of [390, 1280]) {
      await command('Emulation.setDeviceMetricsOverride', { width, height: 800, deviceScaleFactor: 1, mobile: width < 600 });
      assert(await evaluate(`Array.from(document.querySelectorAll('.security-diagram img')).every(img =>
        img.clientWidth >= innerWidth - 52 && img.clientWidth <= innerWidth &&
        img.clientHeight >= img.clientWidth * .53 - 1)`), 'full-width security diagrams at ' + width);
    }
    await checkCloudCards(4);
    await checkCardMotion(4);
    assert.deepEqual(await evaluate("Array.from(document.querySelectorAll('#components ul'), list => list.children.length)"), [1, 3, 2, 5]);
    for (const clip of ['sec_solution', 'sec_5_view']) {
      const diagram = 'pic/' + clip + '.svg';
      await click('.cloud-preview[href="' + diagram + '"]');
      await waitFor(() => evaluate("document.querySelector('#cloud-media[open] img')?.naturalWidth === 1440 && document.querySelector('#cloud-media img').currentSrc === location.origin + '/" + diagram + "'"), diagram);
      assert.equal(await evaluate("getComputedStyle(document.querySelector('#cloud-media')).borderWidth"), '0px');
      await click('#cloud-media button');
      assert.equal(await evaluate("document.querySelector('#cloud-media video').hasAttribute('src')"), false);
      await click(`.cloud-preview[href="pic/${clip}.mp4"]`);
      assert.equal(await evaluate("document.querySelector('#cloud-media[open] video').src"), origin + '/pic/' + clip + '.mp4');
      await click('#cloud-media button');
      await waitFor(() => evaluate("!document.querySelector('#cloud-media video').hasAttribute('src')"), 'security video released');
    }
    for (const path of ['/pic/sec_5_view.svg', '/zh-hans/pic/sec_5_view.svg', '/pic/sec_solution.svg', '/zh-hans/pic/sec_solution.svg']) {
      const backup = path.endsWith('sec_solution.svg');
      const marker = backup ? 'offsite-backup' : 'recovery-focus';
      const count = backup ? 4 : 3;
      await command('Page.navigate', { url: origin + path });
      await waitFor(() => evaluate(`location.pathname === '${path}' && !!document.getElementById('${marker}')`), path);
      for (const value of ['no-preference', 'reduce']) {
        await command('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value }] });
        await waitFor(() => evaluate(`document.getAnimations().length === ${value === 'reduce' ? 0 : count}`), path + ' ' + value);
        if (value === 'no-preference') {
          assert.deepEqual(await evaluate('document.getAnimations().map(a => a.effect.getTiming().duration)'), Array(count).fill(3000));
        }
        const label = await evaluate(`document.getElementById('${marker}').textContent`);
        assert.match(label, backup ? /AcroRR/ : /主力方案/);
      }
    }
    await command('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'no-preference' }] });
    console.log('Browser: backup, recovery and reduced motion verified for both Chinese diagrams.');
    await command('Page.navigate', { url: origin + '/about_acrored.html' });
    await ready('/about_acrored.html');
    await checkCardMotion(12);
    assert.equal(await evaluate("document.querySelectorAll('.about-values .feature-card img.product-card-icon').length"), 6);
    assert.equal(await evaluate("document.querySelectorAll('.about-gallery img[src$=jpg]').length"), 3);
    assert.equal(await evaluate("document.querySelectorAll('.about .product-card-icon[src$=svg]').length"), 12);
    for (const id of ['products', 'history', 'contact', 'intro']) {
      await click('#' + id + '-tab');
      assert.deepEqual(await evaluate("Array.from(document.querySelectorAll('[role=tabpanel]:not([hidden])'), p => p.id)"), [id + '-content']);
    }
    assert.equal(await evaluate("document.querySelectorAll('.about-history li').length"), 32);
    await command('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
    await command('Page.navigate', { url: origin + '/' });
    await ready('/');
    await checkCardMotion(11);
    checkAcroFlex(await evaluate("document.querySelector('#architecture-title + p').innerText"));
    assert.equal(await evaluate("document.querySelectorAll('.feature-card img[src$=svg]').length"), 11);
    assert.equal(await evaluate(`[...document.querySelectorAll('.feature-card')].every(card => {
      const style = getComputedStyle(card);
      return style.backgroundColor === 'rgba(0, 0, 0, 0)' && style.backgroundImage === 'none' && style.boxShadow === 'none';
    })`), true);
    const homeSections = () => evaluate(`['main > section', '.step-number', '.comparison-table tbody tr',
      '#migration-dialog li', '#contactForm [name=requirements]'].map(selector => document.querySelectorAll(selector).length)`);
    const chineseHome = await homeSections();
    assert.deepEqual(chineseHome, [8, 14, 15, 9, 7]);
    const migrationOpen = () => evaluate("document.getElementById('migration-dialog').open");
    await click('#migration-info');
    assert.equal(await migrationOpen(), true);
    assert.deepEqual(await evaluate("Array.from(document.querySelectorAll('#migration-dialog ol'), list => list.children.length)"), [4, 5]);
    await click('#migration-dialog p');
    assert.equal(await migrationOpen(), true);
    await click('#migration-dialog button');
    assert.equal(await migrationOpen(), false);
    await click('#migration-info');
    for (const type of ['mousePressed', 'mouseReleased']) {
      await command('Input.dispatchMouseEvent', { type, x: 4, y: 4, button: 'left', clickCount: 1 });
    }
    await waitFor(async () => !(await migrationOpen()), 'migration backdrop close');
    await click('#migration-info');
    for (const type of ['keyDown', 'keyUp']) {
      await command('Input.dispatchKeyEvent', { type, key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27 });
    }
    await waitFor(async () => !(await migrationOpen()), 'migration Escape close');
    assert.deepEqual(await architectureState(), [0, 0]);
    assert.deepEqual(await visibleHosts(), [2, 0, 0]);
    assert.equal(await evaluate("getComputedStyle(document.querySelector('.architecture-hosts')).gridTemplateColumns.split(' ').length"), 1);
    await action('storage');
    assert.deepEqual(await architectureState(), [0, 2]);
    await action('storage');
    assert.deepEqual(await architectureState(), [0, 2]);
    await action('reset');
    await action('compute');
    assert.deepEqual(await architectureState(), [1, 0]);
    await waitFor(async () => (await visibleHosts()).join() === '2,1,0', 'first compute host');
    await waitFor(() => evaluate("new DOMMatrix(getComputedStyle(document.querySelector('.architecture-layer-compute'), '::before').transform).a === 1.5"), 'first compute expansion');
    await action('compute');
    assert.deepEqual(await architectureState(), [2, 0]);
    await action('compute');
    assert.deepEqual(await architectureState(), [2, 0]);
    await action('storage');
    assert.deepEqual(await architectureState(), [2, 2]);
    await waitFor(async () => (await visibleHosts()).join() === '2,2,2', 'all six hosts');

    const checkControls = async label => {
      assert.deepEqual(await evaluate("[...document.querySelectorAll('[data-architecture-action]')].map(b => b.dataset.architectureAction)"), ['compute', 'storage', 'reset']);
      assert.equal(await evaluate("document.querySelector('[data-architecture-action=reset]').textContent"), label);
    };
    await checkControls('回初始狀態');
    await action('reset');
    await waitFor(async () => (await visibleHosts()).join() === '2,0,0', 'return to initial hosts');
    assert.deepEqual(await architectureState(), [0, 0]);
    assert.deepEqual(await visibleHosts(), [2, 0, 0]);

    await command('Emulation.setDeviceMetricsOverride', { width: 1280, height: 800, deviceScaleFactor: 1, mobile: false });
    await command('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
    await command('Page.navigate', { url: origin + '/en/' });
    await ready('/en/');
    await checkCardMotion(11, true);
    checkAcroFlex(await evaluate("document.querySelector('#architecture-title + p').innerText"));
    assert.deepEqual(await homeSections(), chineseHome);
    await click('#migration-info');
    assert.equal(await migrationOpen(), true);
    assert.equal(await evaluate("document.querySelector('#migration-title').textContent"), 'A new alternative to VMware');
    await click('#migration-dialog button');
    assert.equal(await migrationOpen(), false);
    assert.equal(await evaluate(`(async () => {
      const { buildMailto } = await import('../assets/js/inquiry.js');
      const form = document.getElementById('contactForm');
      form.elements.company.value = 'Example';
      form.querySelector('[name=requirements]').checked = true;
      const draft = new URL(buildMailto(form));
      return draft.searchParams.get('subject') === 'AcroFlex inquiry from Example' &&
        draft.searchParams.get('body').includes('Server virtualization (VMs)');
    })()`), true);
    assert.equal(await evaluate("getComputedStyle(document.querySelector('.architecture-hosts')).gridTemplateColumns.split(' ').length"), 3);
    assert.deepEqual(await architectureState(), [0, 0]);
    await checkControls('Return to initial state');
    await action('compute');
    await action('compute');
    await action('storage');
    assert.deepEqual(await architectureState(), [2, 2]);
    assert.deepEqual(await visibleHosts(), [2, 2, 2]);
    assert.equal(await evaluate("document.querySelector('[data-architecture-counts]').textContent"), 'Hybrid: 2 · Compute: 2 · Storage: 2');
    assert.match(await evaluate("document.querySelector('[data-architecture-status]').textContent"), /expanded independently/);
    assert.equal(await evaluate("document.getElementById('modalVideo').hasAttribute('src')"), false);
    await click('#open-video');
    assert.equal(await evaluate("document.getElementById('videoModal').open"), true);
    assert.equal(await evaluate("document.getElementById('modalVideo').getAttribute('src')"), '../pic/expansion.mp4');
    await click('#videoModal button');
    assert.equal(await evaluate("document.getElementById('videoModal').open"), false);
    const pages = readdirSync(site).filter(file => file.endsWith('.html') && file !== 'visit.html');
    await command('Emulation.setDeviceMetricsOverride', { width: 1024, height: 800, deviceScaleFactor: 1, mobile: false });
    for (const page of pages) {
      const path = '/zh-hans/' + page;
      await command('Page.navigate', { url: origin + path + '?test=1' });
      await ready(path);
      await checkBrand('fixed wordmark on ' + page);
      assert.equal(await evaluate('document.documentElement.lang'), 'zh-Hans');
      assert.equal(await evaluate("document.querySelector('.language-picker summary').textContent"), '简体中文');
      assert.equal(await evaluate("document.querySelector('.language-picker a').href"), origin + '/' + page + '?test=1');
      assert.equal(await evaluate("new URL(document.querySelector('link[rel=canonical]').href).pathname"), page === 'index.html' ? '/zh-hans/' : path);
      assert.equal(await evaluate(`Array.from(document.links).every(a =>
        a.closest('.language-picker') || a.origin !== location.origin ||
        !a.pathname.endsWith('.html') || a.pathname.startsWith('/zh-hans/'))`), true, page);
      assert.equal(await evaluate(`document.querySelector('.site-brand').getBoundingClientRect().bottom >
        document.querySelector('.language-picker').getBoundingClientRect().top`), true, page);
      assert.equal(await evaluate("document.querySelector('a[href*=office-thin-client]').textContent"), '办公型瘦客户机');
      if (page === 'backup.html') {
        assert.match(await evaluate('document.body.textContent'), /差异备份/);
      }
      if (page === 'get_spec.html') {
        assert.equal(await evaluate("Array.from(document.querySelectorAll('[name=specs]')).some(el => el.value.includes('瘦客户机'))"), true);
      }
      if (page === 'index.html') {
        await action('compute');
        await action('storage');
        assert.deepEqual(await visibleHosts(), [2, 1, 2]);
        assert.match(await evaluate("document.querySelector('[data-architecture-counts]').textContent"), /计算|运算/);
      }
    }
    if (testPassword && new URL(origin).hostname === '127.0.0.1') {
      await command('Page.enable');
      await command('Page.addScriptToEvaluateOnNewDocument', { source: `
        const realFetch = window.fetch;
        window.geoCalls = [];
        window.fetch = async (url, options) => {
          if (!url.startsWith('ip_location.php?')) return realFetch(url, options);
          const ip = new URL(url, location.href).searchParams.get('ip');
          geoCalls.push(ip);
          if (ip === '1.1.1.1' && geoCalls.filter(value => value === ip).length === 1) return new Response('', {status: 503});
          return Response.json({success: true, ip, country: 'Country', region: 'Region', city: '<b>City</b>'});
        };
      ` });
      for (const width of [1280, 360]) {
        await command('Emulation.setDeviceMetricsOverride', { width, height: 800, deviceScaleFactor: 1, mobile: width < 600 });
        await command('Page.navigate', { url: origin + '/visit.html' });
        await waitFor(() => evaluate("location.pathname === '/visit.php' && !!document.querySelector('.login input[name=password]')"), 'login form');
        assert.equal(await evaluate('document.documentElement.scrollWidth <= innerWidth'), true);
        await evaluate(`document.querySelector('[name=username]').value = 'qa';
          document.querySelector('[name=password]').value = ${JSON.stringify(testPassword)};
          document.querySelector('.login form').requestSubmit()`);
        await waitFor(() => evaluate("!!document.querySelector('button[value=logout]')"), 'signed in');
        await waitFor(() => evaluate("document.querySelector('.geo-tools')?.hidden === false"), 'IP lookup controls');
        assert.equal(await evaluate("document.documentElement.scrollWidth <= innerWidth"), true);
        assert.equal(await evaluate("document.querySelector('tbody').textContent.includes('本地網路')"), true);
        assert.deepEqual(await evaluate('window.geoCalls'), []);
        await click('[data-geo-ip="8.8.8.8"]');
        await waitFor(() => evaluate("document.querySelectorAll('[data-geo-ip][hidden]').length === 2"), 'duplicate IP');
        assert.deepEqual(await evaluate(`Array.from(document.querySelector('[data-geo-ip="8.8.8.8"]').closest('tr').cells)
          .slice(2, 5).map(cell => cell.innerText.trim())`), ['Country', 'Region', '<b>City</b>']);
        await click('#geo-all');
        await waitFor(() => evaluate("document.querySelector('#geo-status').textContent.includes('失敗')"), 'lookup error');
        await click('#geo-all');
        await waitFor(() => evaluate("document.querySelector('#geo-all').hidden"), 'retry');
        assert.deepEqual(await evaluate('window.geoCalls'), ['8.8.8.8', '1.1.1.1', '1.1.1.1']);
        await click('button[value=logout]');
        await waitFor(() => evaluate("!!document.querySelector('.login') && !document.querySelector('table')"), 'signed out');
      }
      console.log('Browser: desktop and mobile visit.html login, IP location, retry and logout passed.');
    }
    console.log('Browser: verified Simplified Chinese navigation and metadata for', pages.length, 'pages.');
    console.log('Browser: bilingual architecture, independent actions, reset, reduction of motion and video entry passed.');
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
    for (const ip of ['192.168.92.39', '100.64.0.1', '::1', 'fe80::1', '::ffff:10.0.0.1', '2001:db8::1']) {
      const data = await fetch(origin + '/' + endpoint + '?ip=' + encodeURIComponent(ip)).then(r => r.json());
      assert.equal(data.country, '本地網路');
    }
    for (const ip of ['', 'invalid', '127.000.0.1', '256.1.2.3']) {
      const data = await fetch(origin + '/' + endpoint + '?ip=' + encodeURIComponent(ip)).then(r => r.json());
      assert.equal(data.success, false);
    }
  }
  console.log('PHP: access controls, private visit storage, repeat-safe import, CSV, clear and IP responses passed.');
}

try {
  if (release) {
    // Never serve or modify the local hosting credentials during automated tests.
    cpSync(release, site, { recursive: true, filter: source => source !== join(release, 'log') });
    assert.equal(existsSync(join(site, 'log')), false);
  }
  const password = randomBytes(24).toString('hex');
  const hash = execFileSync(php, ['-r', 'if (!in_array("sqlite", PDO::getAvailableDrivers(), true)) { fwrite(STDERR, "pdo_sqlite is required.\n"); exit(1); } echo password_hash(trim(stream_get_contents(STDIN)), PASSWORD_DEFAULT);'], {
    input: password, encoding: 'utf8',
  });
  const env = { ...process.env, ACRORED_DATA_DIR: workspace, ACRORED_ADMIN_USER: 'qa', ACRORED_ADMIN_PASSWORD_HASH: hash, IP2LOCATION_API_KEY: '' };
  const authorization = 'Basic ' + Buffer.from(`qa:${password}`).toString('base64');
  const origin = await startSite(env);
  await checkVisitAdmin(origin, { authorization }, env);
  const loginPath = '/visit.php?login=1';
  const entry = await fetch(origin + '/visit.html');
  assert.match(await entry.text(), /visit\.php\?login=1/);
  const privateEnv = { ...env };
  delete privateEnv.ACRORED_ADMIN_USER;
  delete privateEnv.ACRORED_ADMIN_PASSWORD_HASH;
  const host = mkdtempSync(join(workspace, 'hosting-'));
  const docRoot = join(host, 'public_html');
  const current = join(host, 'private');
  const legacy = join(host, 'acrored-private');
  mkdirSync(docRoot);
  mkdirSync(current);
  const resolveData = (env) => execFileSync(php, ['-r',
    '$_SERVER["DOCUMENT_ROOT"] = $argv[1]; require "app/visit-store.php"; echo visitDataDirectory();', docRoot,
  ], { cwd: site, env, encoding: 'utf8', stdio: 'pipe' });
  const autoEnv = { ...privateEnv };
  delete autoEnv.ACRORED_DATA_DIR;
  // Windows PHP expands short names in TEMP while Node may preserve them.
  const directoryId = path => {
    const { dev, ino } = statSync(path, { bigint: true });
    return [dev, ino];
  };
  assert.throws(() => resolveData(autoEnv), error => /ACRORED_DATA_DIR/.test(error.stdout + error.stderr));
  execFileSync(php, ['scripts/init-visit.php', 'qa', '--credentials-only'], {
    cwd: root, env: { ...autoEnv, ACRORED_DATA_DIR: current }, input: password,
  });
  assert.deepEqual(readdirSync(current), ['visit-admin.json']);
  mkdirSync(legacy);
  assert.throws(() => resolveData(autoEnv), error => /ACRORED_DATA_DIR/.test(error.stdout + error.stderr));
  const missingLog = execFileSync(php, ['-r',
    'define("ACRORED_VISIT_ENTRY", true); require "app/visit-mode.php"; require "app/visit-legacy.php"; legacyDirectory();',
  ], {cwd: site, env: autoEnv, encoding: 'utf8'});
  assert.match(missingLog, /index[.]html.*log\//);
  console.log('PHP: no implicit parent directory when ./log is missing.');
  assert.deepEqual(directoryId(resolveData(privateEnv)), directoryId(workspace));
  const isolated = await startSite(privateEnv);
  assert.equal((await fetch(isolated + loginPath)).status, 503);
  const init = () => execFileSync(php, ['scripts/init-visit.php', 'qa'], {
    cwd: root, env: privateEnv, input: password, stdio: 'pipe',
  });
  init();
  assert.throws(init);
  const restricted = await startSite({ ...privateEnv, ACRORED_ADMIN_IPS: '192.0.2.1' });
  assert.equal((await fetch(restricted + loginPath, { headers: { 'X-Forwarded-For': '192.0.2.1' } })).status, 403);
  const fileDir = mkdtempSync(join(workspace, 'private-'));
  const fileEnv = { ...privateEnv, ACRORED_DATA_DIR: fileDir, ACRORED_VISIT_STORE: 'file' };
  execFileSync(php, ['scripts/init-visit.php', 'qa'], { cwd: root, env: fileEnv, input: password });
  const fileSite = await startSite(fileEnv);
  const writer = await startSite(fileEnv);
  await Promise.all(Array.from({ length: 16 }, async (_, i) => {
    const res = await fetch((i % 2 ? writer : fileSite) + '/data_collection.php?title=QA-' + i);
    assert.equal(res.status, 200);
    await res.text();
  }));
  const log = join(fileDir, 'visits.jsonl');
  assert.equal(readFileSync(log, 'utf8').trim().split('\n').length, 16);
  for (const server of [origin, isolated, fileSite]) {
    const prompt = await fetch(server + loginPath);
    assert.equal(prompt.status, 200);
    const cookie = prompt.headers.get('set-cookie').split(';')[0];
    const csrf = (await prompt.text()).match(/name="csrf" value="([a-f0-9]+)"/)[1];
    const post = (session, fields) => fetch(server + loginPath, {
      method: 'POST', headers: { cookie: session }, body: new URLSearchParams(fields), redirect: 'manual',
    });
    assert.equal((await post(cookie, { username: 'qa', password })).status, 403);
    assert.equal((await post(cookie, { csrf, username: 'qa', password: randomBytes(20).toString('hex') })).status, 401);
    const login = await post(cookie, { csrf, username: 'qa', password });
    assert.equal(login.status, 303);
    const session = login.headers.get('set-cookie').split(';')[0];
    assert.notEqual(session, cookie);
    const headers = { cookie: session };
    const view = await (await fetch(server + loginPath, { headers })).text();
    assert.match(view, /登出/);
    const token = view.match(/name="csrf" value="([a-f0-9]+)"/)[1];
    assert.notEqual(csrf, token);
    const csv = server + '/visit_log_download.php?download=1';
    assert.equal((await fetch(csv, { headers })).status, 200);
    assert.equal((await fetch(server + '/clear_logs.php', { method: 'POST', headers, body: new URLSearchParams({ csrf: token }) })).status, 403);
    if (server === fileSite) {
      assert.match(view, /QA-15</);
      const exported = await (await fetch(csv, { headers })).text();
      assert.equal(exported.trim().split('\n').length, 17);
      const clear = await fetch(server + '/clear_logs.php', {
        method: 'POST', headers, body: new URLSearchParams({ csrf: token, confirm: '1' }),
      });
      assert.equal(clear.status, 200);
      assert.equal(readFileSync(log, 'utf8'), '');
    }
    assert.equal((await post(session, { csrf: token, action: 'logout' })).status, 303);
    assert.equal((await fetch(csv, { headers })).status, 401);
  }
  console.log('Session login, initialization, IP restriction, CSRF, CSV and logout passed.');
  // Synthetic file-store rows only. Public lookups are intercepted in Chrome.
  writeFileSync(log, ['8.8.8.8', '8.8.8.8', '192.168.95.121', '1.1.1.1'].map(ip =>
    JSON.stringify({ ip, time: '2026-01-01 00:00:00', title: 'QA geo', domain: '' }) + '\n').join(''));
  await checkPages(fileSite, password);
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
