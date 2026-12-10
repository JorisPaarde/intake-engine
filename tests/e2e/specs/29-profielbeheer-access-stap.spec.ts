import { expect, test, type ConsoleMessage, type Page, type Response } from '@playwright/test';

/**
 * BL-183 round 9: verse load ?stap=toegang must bind Livewire clicks
 * (no second Alpine from app.js). Also asserts no Alpine multi-instance warning.
 */

function alpineMultiInstanceWarning(msg: ConsoleMessage): boolean {
  const text = msg.text();
  return /multiple instances of Alpine/i.test(text);
}

/** Livewire 3 may use `/livewire/update` or hashed `/livewire-{id}/update`. */
function isLivewirePost(response: Response): boolean {
  if (response.request().method() !== 'POST') {
    return false;
  }

  return /\/livewire/i.test(response.url());
}

async function waitForLivewireReady(page: Page): Promise<void> {
  await page.waitForFunction(() => Boolean(window.Livewire), null, { timeout: 15_000 });
}

test.describe('Profielbeheer access stap=toegang (round 9)', () => {
  test('fresh ?stap=toegang: geen_profiel consent + heeft_profiel help; no Alpine double', async ({
    page,
    request,
  }) => {
    const alpineWarnings: string[] = [];
    page.on('console', (msg) => {
      if (alpineMultiInstanceWarning(msg)) {
        alpineWarnings.push(msg.text());
      }
    });

    const prepare = await request.post('/__e2e__/profielbeheer/prepare');
    const prepareBody = await prepare.text();
    expect(prepare.ok(), `prepare failed ${prepare.status()}: ${prepareBody}`).toBeTruthy();
    const data = JSON.parse(prepareBody);

    expect(data.geen_profiel_consent?.url).toContain('stap=toegang');
    expect(data.heeft_profiel_access?.url).toContain('stap=toegang');

    // --- geen_profiel: fresh load, check + confirm creates progress ---
    await page.goto(data.geen_profiel_consent.url, { waitUntil: 'networkidle' });
    await waitForLivewireReady(page);
    await expect(page.getByTestId('screen-access')).toBeVisible({ timeout: 15_000 });
    await expect(page.getByTestId('agency-create-consent')).toBeVisible();

    const consentSync = page.waitForResponse(isLivewirePost, { timeout: 15_000 });
    await page.getByTestId('agency-create-consent-checkbox').check();
    await expect(page.getByTestId('agency-create-consent-checkbox')).toBeChecked();
    const consentRes = await consentSync;
    expect(consentRes.ok(), `Livewire consent sync status ${consentRes.status()}`).toBeTruthy();

    const confirmResponse = page.waitForResponse(isLivewirePost, { timeout: 15_000 });
    await page.getByTestId('confirm-agency-create').click();
    const response = await confirmResponse;
    expect(response.ok(), `Livewire confirm status ${response.status()}`).toBeTruthy();

    await expect(page.getByTestId('agency-create-consent')).toHaveCount(0, { timeout: 10_000 });
    await expect(page.getByText('Je hoeft nu niets te doen')).toBeVisible({ timeout: 10_000 });

    // --- heeft_profiel: fresh load, Lukt het niet? opens help ---
    await page.goto(data.heeft_profiel_access.url, { waitUntil: 'networkidle' });
    await waitForLivewireReady(page);
    await expect(page.getByTestId('screen-access')).toBeVisible({ timeout: 15_000 });
    await expect(page.getByTestId('lukt-het-niet')).toBeVisible();

    const helpResponse = page.waitForResponse(isLivewirePost, { timeout: 15_000 });
    await page.getByTestId('lukt-het-niet').click();
    const helpRes = await helpResponse;
    expect(helpRes.ok(), `Livewire help status ${helpRes.status()}`).toBeTruthy();
    await expect(page.getByTestId('help-panel')).toBeVisible({ timeout: 10_000 });

    expect(
      alpineWarnings,
      `Alpine multi-instance warnings: ${alpineWarnings.join(' | ')}`,
    ).toEqual([]);
  });
});
