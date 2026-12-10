import { chromium } from 'playwright';
import fs from 'node:fs';
import path from 'node:path';

const base = process.env.PLAYWRIGHT_BASE_URL || 'http://127.0.0.1:8000';
const codesPath = process.env.PROFIELBEHEER_CODES || 'storage/app/profielbeheer-r8-codes.json';
const outDir = process.env.SHOT_DIR || '/opt/cursor/artifacts/r8-screenshots';
const codes = JSON.parse(fs.readFileSync(codesPath, 'utf8'));

fs.mkdirSync(outDir, { recursive: true });

async function shot(page, name) {
  const file = path.join(outDir, name);
  await page.screenshot({ path: file, fullPage: true });
  console.log('wrote', file);
  return file;
}

async function wireCall(page, method, ...args) {
  await page.evaluate(async ({ method, args }) => {
    const el = document.querySelector('[data-testid="profielbeheer-flow"][wire\\:id], [wire\\:id]');
    const id = el?.closest('[wire\\:id]')?.getAttribute('wire:id') || el?.getAttribute('wire:id');
    if (! id || ! window.Livewire) {
      throw new Error('Livewire missing');
    }
    await window.Livewire.find(id).call(method, ...args);
  }, { method, args });
}

async function wireSet(page, prop, value) {
  await page.evaluate(async ({ prop, value }) => {
    const el = document.querySelector('[data-testid="profielbeheer-flow"][wire\\:id], [wire\\:id]');
    const id = el?.closest('[wire\\:id]')?.getAttribute('wire:id') || el?.getAttribute('wire:id');
    if (! id || ! window.Livewire) {
      throw new Error('Livewire missing');
    }
    await window.Livewire.find(id).set(prop, value);
  }, { prop, value });
}

const browser = await chromium.launch({ headless: true });
const results = [];

for (const vp of [
  { name: '390', width: 390, height: 844 },
  { name: '1440', width: 1440, height: 900 },
]) {
  // 1) Consent empty
  {
    const context = await browser.newContext({
      viewport: { width: vp.width, height: vp.height },
      deviceScaleFactor: 1,
    });
    const page = await context.newPage();
    await page.goto(`${base}/profielbeheer/${codes.consent}?stap=toegang`, {
      waitUntil: 'networkidle',
      timeout: 60000,
    });
    await page.waitForSelector('[data-testid="agency-create-consent"]', { timeout: 15000 });
    results.push(await shot(page, `r8-geen-profiel-consent-empty-${vp.name}.png`));

    // 2) Error after continue without checkbox
    await wireCall(page, 'confirmAgencyCreate');
    await page.waitForSelector('[data-testid="agency-create-consent-error"]', { timeout: 10000 });
    results.push(await shot(page, `r8-geen-profiel-consent-error-${vp.name}.png`));

    // 3) Checked (fresh page so no leftover error)
    await page.goto(`${base}/profielbeheer/${codes.consent}?stap=toegang`, {
      waitUntil: 'networkidle',
      timeout: 60000,
    });
    await page.waitForSelector('[data-testid="agency-create-consent-checkbox"]', { timeout: 15000 });
    await page.locator('[data-testid="agency-create-consent-checkbox"]').check();
    await page.waitForTimeout(400);
    await page.waitForFunction(
      () => document.querySelector('[data-testid="agency-create-consent-checkbox"]')?.checked === true,
      null,
      { timeout: 5000 },
    );
    results.push(await shot(page, `r8-geen-profiel-consent-checked-${vp.name}.png`));
    await context.close();
  }

  // 4) Video explanation after profile-created
  {
    const context = await browser.newContext({
      viewport: { width: vp.width, height: vp.height },
      deviceScaleFactor: 1,
    });
    const page = await context.newPage();
    await page.goto(`${base}/profielbeheer/${codes.video}?stap=toegang`, {
      waitUntil: 'networkidle',
      timeout: 60000,
    });
    await page.waitForSelector('[data-testid="verification-video"]', { timeout: 15000 });
    await page.locator('[data-testid="verification-video"]').scrollIntoViewIfNeeded();
    await page.waitForTimeout(200);
    results.push(await shot(page, `r8-geen-profiel-video-${vp.name}.png`));
    await context.close();
  }
}

await browser.close();
console.log(JSON.stringify({ count: results.length, results }, null, 2));
