import { chromium } from 'playwright';
import fs from 'node:fs';
import path from 'node:path';

const base = process.env.PLAYWRIGHT_BASE_URL || 'http://127.0.0.1:8000';
const codesPath = process.env.PROFIELBEHEER_CODES || 'storage/app/profielbeheer-r6-codes.json';
const outDir = process.env.SHOT_DIR || '/opt/cursor/artifacts/r6-screenshots';
const codes = JSON.parse(fs.readFileSync(codesPath, 'utf8'));

fs.mkdirSync(outDir, { recursive: true });

async function openHelp(page) {
  const root = page.locator('[data-testid="profielbeheer-flow"]');
  if ((await root.getAttribute('data-help-open')) !== '1') {
    // Prefer Livewire call: the sticky bar covers the «Lukt het niet?» trigger.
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

async function shot(page, name) {
  const file = path.join(outDir, name);
  await page.screenshot({ path: file, fullPage: true });
  console.log('wrote', file);
  return file;
}

const browser = await chromium.launch({ headless: true });
const results = [];

// 1) Review with help open, scrolled to bottom — 390 and 1440
for (const vp of [
  { name: '390', width: 390, height: 844 },
  { name: '1440', width: 1440, height: 900 },
  { name: '390x520', width: 390, height: 520 },
]) {
  const context = await browser.newContext({
    viewport: { width: vp.width, height: vp.height },
    deviceScaleFactor: 1,
  });
  const page = await context.newPage();

  await page.goto(`${base}/profielbeheer/${codes.review}`, { waitUntil: 'networkidle', timeout: 60000 });
  await page.waitForSelector('[data-testid="screen-review"]', { timeout: 15000 });
  await openHelp(page);
  await page.waitForTimeout(400);
  await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
  await page.waitForTimeout(300);
  results.push(await shot(page, `r6-review-help-open-scrolled-${vp.name}.png`));

  // Review buttons row (no help needed) — only once at 390 + 1440
  if (vp.name !== '390x520') {
    const close = page.locator('[data-testid="help-close"]');
    if (await close.count()) {
      await close.click();
      await page.waitForTimeout(200);
    }
    await page.locator('[data-testid="block-actions-company"]').scrollIntoViewIfNeeded();
    await page.waitForTimeout(200);
    results.push(await shot(page, `r6-review-klopt-aanpassen-row-${vp.name}.png`));
  }

  await context.close();
}

// 2) Onbekend done confirmation
{
  const context = await browser.newContext({
    viewport: { width: 390, height: 844 },
    deviceScaleFactor: 1,
  });
  const page = await context.newPage();
  await page.goto(`${base}/profielbeheer/${codes.onbekend_done}`, { waitUntil: 'networkidle', timeout: 60000 });
  await page.waitForSelector('[data-testid="screen-done"]', { timeout: 15000 });
  results.push(await shot(page, 'r6-onbekend-done-390.png'));

  await page.setViewportSize({ width: 1440, height: 900 });
  await page.waitForTimeout(200);
  results.push(await shot(page, 'r6-onbekend-done-1440.png'));
  await context.close();
}

// 3) Access with help bar (heeft_profiel) + onbekend access waiting
for (const [codeKey, fileBase] of [
  ['access_heeft_profiel', 'r6-access-help'],
  ['access_onbekend', 'r6-access-onbekend'],
]) {
  const context = await browser.newContext({
    viewport: { width: 390, height: 844 },
    deviceScaleFactor: 1,
  });
  const page = await context.newPage();
  await page.goto(`${base}/profielbeheer/${codes[codeKey]}?stap=toegang`, {
    waitUntil: 'networkidle',
    timeout: 60000,
  });
  await page.waitForSelector('[data-testid="screen-access"]', { timeout: 15000 });
  if (codeKey === 'access_heeft_profiel') {
    await openHelp(page);
    await page.waitForTimeout(400);
    await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
    await page.waitForTimeout(300);
  }
  results.push(await shot(page, `${fileBase}-390.png`));
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.waitForTimeout(200);
  if (codeKey === 'access_heeft_profiel') {
    await openHelp(page);
    await page.waitForTimeout(300);
  }
  results.push(await shot(page, `${fileBase}-1440.png`));
  await context.close();
}

await browser.close();
console.log(JSON.stringify({ count: results.length, results }, null, 2));
