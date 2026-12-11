import { chromium } from 'playwright';
import fs from 'node:fs';
import path from 'node:path';

const base = process.env.PLAYWRIGHT_BASE_URL || 'http://127.0.0.1:8000';
const codesPath = process.env.PROFIELBEHEER_CODES || 'storage/app/profielbeheer-samen-regelen-codes.json';
const outDirs = [
  process.env.SHOT_DIR || '/opt/cursor/artifacts/expert-council',
  process.env.SHOT_DIR_STORE || '/cursor/stores/self/artifacts/expert-council',
];
const codes = JSON.parse(fs.readFileSync(codesPath, 'utf8'));

for (const dir of outDirs) {
  fs.mkdirSync(dir, { recursive: true });
}

async function shot(page, name) {
  const buffers = [];
  for (const dir of outDirs) {
    const file = path.join(dir, name);
    await page.screenshot({ path: file, fullPage: true });
    console.log('wrote', file);
    buffers.push(file);
  }
  return buffers;
}

const browser = await chromium.launch({ headless: true });
const results = [];

for (const vp of [
  { name: '390', width: 390, height: 844 },
  { name: '1440', width: 1440, height: 900 },
]) {
  const context = await browser.newContext({
    viewport: { width: vp.width, height: vp.height },
    deviceScaleFactor: 1,
  });
  const page = await context.newPage();
  await page.goto(`${base}${codes.url}`, {
    waitUntil: 'networkidle',
    timeout: 60000,
  });
  await page.waitForSelector('[data-testid="samen-regelen"]', { timeout: 15000 });
  await page.waitForSelector('[data-testid="access-primary"]', { timeout: 10000 });
  // Scroll so the hulpblok is in view without cutting CTAs.
  await page.locator('[data-testid="samen-regelen"]').scrollIntoViewIfNeeded();
  await page.waitForTimeout(300);

  const sizes = await page.evaluate(() => {
    const pick = (sel) => {
      const el = document.querySelector(sel);
      if (! el) return null;
      const r = el.getBoundingClientRect();
      return { h: Math.round(r.height), w: Math.round(r.width) };
    };
    return {
      bel: pick('[data-testid="samen-regelen-bel"]'),
      wa: pick('[data-testid="samen-regelen-whatsapp"]'),
      cb: pick('[data-testid="samen-regelen-terugbel"]'),
    };
  });
  console.log('tap targets', vp.name, JSON.stringify(sizes));
  for (const key of Object.keys(sizes)) {
    const s = sizes[key];
    if (! s || s.h < 44) {
      throw new Error(`tap target ${key} < 44px at ${vp.name}: ${JSON.stringify(s)}`);
    }
  }

  results.push(...(await shot(page, `toegang-${vp.name}.png`)));
  await context.close();
}

await browser.close();
console.log(JSON.stringify({ results }, null, 2));
