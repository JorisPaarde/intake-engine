import { chromium } from 'playwright';
import fs from 'node:fs';
import path from 'node:path';

const base = process.env.PLAYWRIGHT_BASE_URL || 'http://127.0.0.1:8000';
const codesPath = process.env.PROFIELBEHEER_CODES || 'storage/app/profielbeheer-r8-codes.json';
const outDir = process.env.SHOT_DIR || '/opt/cursor/artifacts/r8c-screenshots';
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

const browser = await chromium.launch({ headless: true });
const results = [];
const focusChecks = [];

for (const vp of [
  { name: '390', width: 390, height: 844 },
  { name: '1440', width: 1440, height: 900 },
]) {
  // Consent error + focus/scroll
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
    await page.waitForSelector('[data-testid="agency-create-consent-checkbox"]', { timeout: 15000 });
    // Push content so scroll matters on short phones
    await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
    await wireCall(page, 'confirmAgencyCreate');
    await page.waitForSelector('[data-testid="agency-create-consent-error"]', { timeout: 10000 });
    await page.waitForTimeout(500);
    const focusState = await page.evaluate(() => {
      const el = document.getElementById('agency-create-consent-checkbox');
      const rect = el?.getBoundingClientRect();
      return {
        active: document.activeElement === el,
        inView: !!rect && rect.top >= 0 && rect.bottom <= (window.innerHeight || 0) + 40,
      };
    });
    focusChecks.push({ vp: vp.name, ...focusState });
    results.push(await shot(page, `r8c-geen-profiel-consent-error-${vp.name}.png`));
    await context.close();
  }

  // Video screen after profile created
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
    await page.waitForSelector('[data-testid="access-closing-message"]', { timeout: 5000 });
    await page.waitForTimeout(200);
    results.push(await shot(page, `r8c-geen-profiel-video-${vp.name}.png`));
    await context.close();
  }
}

await browser.close();
console.log(JSON.stringify({ count: results.length, results, focusChecks }, null, 2));
for (const check of focusChecks) {
  if (! check.active || ! check.inView) {
    console.error('FOCUS_FAIL', check);
    process.exitCode = 1;
  }
}
