import { chromium } from 'playwright';
import fs from 'node:fs';
import path from 'node:path';

const base = process.env.PLAYWRIGHT_BASE_URL || 'http://127.0.0.1:8000';
const codesPath = process.env.PROFIELBEHEER_CODES || 'storage/app/profielbeheer-r8-codes.json';
const outDir = process.env.SHOT_DIR || '/opt/cursor/artifacts/r8b-screenshots';
const codes = JSON.parse(fs.readFileSync(codesPath, 'utf8'));

fs.mkdirSync(outDir, { recursive: true });

async function shot(page, name) {
  const file = path.join(outDir, name);
  await page.screenshot({ path: file, fullPage: true });
  console.log('wrote', file);
  return file;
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
  await page.goto(`${base}/profielbeheer/${codes.video}?stap=toegang`, {
    waitUntil: 'networkidle',
    timeout: 60000,
  });
  await page.waitForSelector('[data-testid="verification-video"]', { timeout: 15000 });
  await page.waitForSelector('[data-testid="access-closing-message"]', { timeout: 5000 });
  await page.waitForTimeout(200);
  results.push(await shot(page, `r8b-geen-profiel-video-${vp.name}.png`));
  await context.close();
}

await browser.close();
console.log(JSON.stringify({ count: results.length, results }, null, 2));
