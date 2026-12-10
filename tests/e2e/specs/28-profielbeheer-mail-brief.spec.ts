import { expect, test, type Page } from '@playwright/test';
import path from 'node:path';

const shotDir = process.env.SHOT_DIR || '/opt/cursor/artifacts';

async function decideBlock(page: Page, id: string): Promise<void> {
  const ok = page.getByTestId(`ok-${id}`);
  if ((await ok.count()) > 0) {
    await ok.click();
    return;
  }
  await page.getByTestId(`skip-${id}`).click();
}

test.describe('Profielbeheer mail + brief (BL-175)', () => {
  test('Jamie mail (trial) and MC van Galen brief (terms-only)', async ({ page, request }) => {
    const prepare = await request.post('/__e2e__/profielbeheer/prepare');
    const prepareBody = await prepare.text();
    expect(prepare.ok(), `prepare failed ${prepare.status()}: ${prepareBody}`).toBeTruthy();
    const data = JSON.parse(prepareBody);

    expect(data.jamie.entry).toBe('mail');
    expect(data.jamie.trial_months).toBe(2);
    expect(data.mc_van_galen.entry).toBe('brief');
    expect(data.mc_van_galen.trial_months).toBe(0);
    expect(data.mc_van_galen.accepted_via).toBe('aanvraag');

    await page.setViewportSize({ width: 390, height: 844 });

    // Jamie: bekende website → direct Klopt dit? (geen website-/geen-website-scherm)
    await page.goto(data.jamie.url);
    await expect(page.getByTestId('screen-review')).toBeVisible({ timeout: 15_000 });
    await expect(page.getByTestId('screen-website')).toHaveCount(0);
    await expect(page.getByTestId('screen-no-website')).toHaveCount(0);
    await expect(page.getByTestId('lukt-het-niet')).toBeVisible();
    await expect(page.getByText('Je Google-profiel')).toBeVisible();
    await expect(page.getByText('PROFIELBEHEER')).toHaveCount(0);
    await page.screenshot({ path: path.join(shotDir, 'pb-e2e-jamie-review-390.png'), fullPage: true });
    for (const id of ['company', 'work', 'where_when']) {
      await decideBlock(page, id);
    }
    await page.getByTestId('review-ready').click();
    await expect(page.getByTestId('screen-agreement')).toBeVisible({ timeout: 10_000 });
    await expect(page.getByTestId('screen-agreement')).toHaveAttribute('data-trial-months', '2');
    await expect(page.getByTestId('agreement-copy-trial')).toBeVisible();
    await expect(page.getByText('factuur per mail')).toBeVisible();
    await expect(page.getByTestId('accept-offer')).toHaveText('Ja, start mijn twee gratis maanden');
    await expect(page.getByTestId('lukt-het-niet')).toBeVisible();
    await expect(page.getByText('Liever bellen?')).toHaveCount(0);
    await expect(page.getByText('SEPA')).toHaveCount(0);
    await page.screenshot({ path: path.join(shotDir, 'pb-e2e-jamie-agreement-trial-390.png'), fullPage: true });

    // Jamie access al klaar in pilot-data → na ja naar foto’s, niet access
    await page.getByTestId('terms-checkbox').check();
    await page.getByTestId('accept-offer').click();
    await expect(page.getByTestId('screen-photos')).toBeVisible({ timeout: 15_000 });
    await expect(page.getByTestId('screen-access')).toHaveCount(0);
    await page.screenshot({ path: path.join(shotDir, 'pb-e2e-jamie-photos-skip-access-390.png'), fullPage: true });

    // MC van Galen: geen website → direct Klopt dit? → voorwaarden zonder nieuw ja
    await page.goto(data.mc_van_galen.url);
    await expect(page.getByTestId('screen-review')).toBeVisible({ timeout: 15_000 });
    await expect(page.getByTestId('screen-no-website')).toHaveCount(0);
    await page.screenshot({ path: path.join(shotDir, 'pb-e2e-mc-review-390.png'), fullPage: true });
    for (const id of ['company', 'work', 'where_when']) {
      await decideBlock(page, id);
    }
    await page.getByTestId('review-ready').click();
    await expect(page.getByTestId('screen-agreement')).toBeVisible({ timeout: 10_000 });
    await expect(page.getByTestId('screen-agreement')).toHaveAttribute('data-terms-only', '1');
    await expect(page.getByTestId('accept-offer')).toHaveText('Ja, start mijn abonnement');
    await expect(page.getByText('factuur per mail')).toBeVisible();
    await expect(page.getByText('gratis', { exact: false })).toHaveCount(0);
    await page.screenshot({ path: path.join(shotDir, 'pb-e2e-mc-terms-only-390.png'), fullPage: true });
  });
});
