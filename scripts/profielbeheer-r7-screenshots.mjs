import { chromium } from 'playwright';
import fs from 'node:fs';
import path from 'node:path';

const base = process.env.PLAYWRIGHT_BASE_URL || 'http://127.0.0.1:8000';
const codesPath = process.env.PROFIELBEHEER_CODES || 'storage/app/profielbeheer-r7-codes.json';
const outDir = process.env.SHOT_DIR || '/opt/cursor/artifacts/r7-screenshots';
const codes = JSON.parse(fs.readFileSync(codesPath, 'utf8'));

fs.mkdirSync(outDir, { recursive: true });

async function openHelp(page) {
  const root = page.locator('[data-testid="profielbeheer-flow"]');
  if ((await root.getAttribute('data-help-open')) !== '1') {
    await page.evaluate(async () => {
      const el = document.querySelector('[data-testid="profielbeheer-flow"][wire\\:id], [wire\\:id]');
      const id = el?.closest('[wire\\:id]')?.getAttribute('wire:id') || el?.getAttribute('wire:id');
      if (! id || ! window.Livewire) {
        return;
      }
      const component = window.Livewire.find(id);
      if (component && ! component.get('helpOpen')) {
        await component.call('toggleHelp');
      }
    });
    await page.waitForFunction(
      () => document.querySelector('[data-testid="profielbeheer-flow"]')?.getAttribute('data-help-open') === '1',
      null,
      { timeout: 15000 },
    );
  }

  await page.locator('[data-testid="help-panel"]').waitFor({ state: 'visible', timeout: 5000 });
}

async function measureHelpBar(page) {
  return page.evaluate(() => {
    const panel = document.getElementById('profielbeheer-help-bar');
    if (! panel) {
      return { height: 0, cssVar: '0px' };
    }
    const rect = panel.getBoundingClientRect();
    const pageEl = document.getElementById('profielbeheer-page');
    const cssVar = pageEl ? getComputedStyle(pageEl).getPropertyValue('--help-bar-h').trim() : '';

    return {
      height: Math.ceil(rect.height),
      width: Math.ceil(rect.width),
      cssVar,
    };
  });
}

async function measureStuckMs(page) {
  return page.evaluate(() => {
    const root = document.querySelector('[data-testid="profielbeheer-flow"]');
    const fromDom = Number(root?.getAttribute('data-help-stuck-ms') || 0);
    let fromWire = 0;
    try {
      const el = document.querySelector('[data-testid="profielbeheer-flow"][wire\\:id], [wire\\:id]');
      const id = el?.closest('[wire\\:id]')?.getAttribute('wire:id') || el?.getAttribute('wire:id');
      if (id && window.Livewire) {
        fromWire = Number(window.Livewire.find(id)?.get('helpStuckMs') || 0);
      }
    } catch (_) {
      // ignore
    }

    return { fromDom, fromWire };
  });
}

async function shot(page, name) {
  const file = path.join(outDir, name);
  await page.screenshot({ path: file, fullPage: true });
  console.log('wrote', file);
  return file;
}

const browser = await chromium.launch({ headless: true });
const metrics = {
  helpBar: {},
  timer: {},
};
const results = [];

// 1) Review with help open, scrolled — measure help bar height at 390 + 1440
for (const vp of [
  { name: '390', width: 390, height: 844 },
  { name: '1440', width: 1440, height: 900 },
]) {
  const context = await browser.newContext({
    viewport: { width: vp.width, height: vp.height },
    deviceScaleFactor: 1,
  });
  const page = await context.newPage();

  await page.goto(`${base}/profielbeheer/${codes.review}`, { waitUntil: 'networkidle', timeout: 60000 });
  await page.waitForSelector('[data-testid="screen-review"]', { timeout: 15000 });
  await openHelp(page);
  await page.waitForTimeout(500);
  await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
  await page.waitForTimeout(300);
  metrics.helpBar[`review_${vp.name}`] = await measureHelpBar(page);
  results.push(await shot(page, `r7-review-help-open-scrolled-${vp.name}.png`));
  await context.close();
}

// 2) Access screens per route (Beheerder steps) at 390 + 1440
const accessCases = [
  ['access_heeft_profiel', 'r7-access-heeft-profiel'],
  ['access_niet_geclaimd', 'r7-access-niet-geclaimd'],
  ['access_geen_profiel', 'r7-access-geen-profiel'],
];

for (const [codeKey, fileBase] of accessCases) {
  for (const vp of [
    { name: '390', width: 390, height: 844 },
    { name: '1440', width: 1440, height: 900 },
  ]) {
    const context = await browser.newContext({
      viewport: { width: vp.width, height: vp.height },
      deviceScaleFactor: 1,
    });
    const page = await context.newPage();
    await page.goto(`${base}/profielbeheer/${codes[codeKey]}?stap=toegang`, {
      waitUntil: 'networkidle',
      timeout: 60000,
    });
    await page.waitForSelector('[data-testid="screen-access"]', { timeout: 15000 });
    await page.waitForTimeout(300);
    metrics.timer[`fresh_query_${codeKey}_${vp.name}`] = await measureStuckMs(page);
    results.push(await shot(page, `${fileBase}-${vp.name}.png`));
    await context.close();
  }
}

// 3) Timer after Livewire screen switch (done → openAccess) vs fresh ?stap=toegang
{
  const context = await browser.newContext({
    viewport: { width: 390, height: 844 },
    deviceScaleFactor: 1,
  });
  const page = await context.newPage();
  // Land on done, then switch via Livewire openAccess
  await page.goto(`${base}/profielbeheer/${codes.access_heeft_profiel}`, {
    waitUntil: 'networkidle',
    timeout: 60000,
  });
  // May already be access; force done→access via Livewire if needed
  const screen = await page.evaluate(() => {
    const el = document.querySelector('[data-testid="profielbeheer-flow"][wire\\:id], [wire\\:id]');
    const id = el?.closest('[wire\\:id]')?.getAttribute('wire:id') || el?.getAttribute('wire:id');
    if (! id || ! window.Livewire) {
      return null;
    }
    return window.Livewire.find(id)?.get('screen') || null;
  });
  if (screen === 'done' || screen === 'access') {
    await page.evaluate(async () => {
      const el = document.querySelector('[data-testid="profielbeheer-flow"][wire\\:id], [wire\\:id]');
      const id = el?.closest('[wire\\:id]')?.getAttribute('wire:id') || el?.getAttribute('wire:id');
      if (! id || ! window.Livewire) {
        return;
      }
      const component = window.Livewire.find(id);
      // Ensure we start from a non-access screen if possible, then openAccess.
      if (component.get('screen') !== 'access') {
        await component.call('openAccess');
      } else {
        // Simulate morph by re-setting helpStuckMs via openAccess after temporary leave.
        await component.set('screen', 'done');
        await component.set('helpStuckMs', 90000);
        await component.call('openAccess');
      }
    });
    await page.waitForSelector('[data-testid="screen-access"]', { timeout: 15000 });
    await page.waitForTimeout(400);
    metrics.timer.livewire_switch_to_access = await measureStuckMs(page);
  }

  await page.goto(`${base}/profielbeheer/${codes.access_heeft_profiel}?stap=toegang`, {
    waitUntil: 'networkidle',
    timeout: 60000,
  });
  await page.waitForSelector('[data-testid="screen-access"]', { timeout: 15000 });
  await page.waitForTimeout(300);
  metrics.timer.fresh_stap_toegang = await measureStuckMs(page);
  await context.close();
}

await browser.close();

const metricsPath = path.join(outDir, 'r7-metrics.json');
fs.writeFileSync(metricsPath, JSON.stringify(metrics, null, 2) + '\n');
console.log('metrics', JSON.stringify(metrics, null, 2));
console.log('wrote', metricsPath);
console.log(JSON.stringify({ count: results.length, results }, null, 2));
