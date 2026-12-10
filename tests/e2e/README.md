# Playwright E2E — klantflow

> Browser end-to-end tests for the customer intake / follow-up flow. Runs in CI as job **E2E (Playwright)**.

## Vereisten

- PHP 8.4, Composer, Node 20+
- Chromium via Playwright
- App met `AI_PROVIDER=fake` (nooit echte AI in E2E)
- `AI_PHOTO_INFERENCE_ENABLED=true` (anders skip “foto-inferentie uitgeschakeld” → o.a. `04-targeted-customer-task` faalt zonder `follow-up-mismatch`)
- `E2E_HELPERS=true` (zet `/__e2e__/*` open voor scenario-setup)

## Lokaal draaien

```bash
# Eenmalig / bij dependency-wijziging
composer install
npm ci
npm run build
npx playwright install chromium
npm run e2e:fixtures

# Database + seed (SQLite-bestand)
cp .env.example .env   # indien nodig
php artisan key:generate
# Zet in .env (of exporteer) — dezelfde vars ook bij `artisan serve`:
#   APP_ENV=local
#   DB_CONNECTION=sqlite
#   DB_DATABASE=database/e2e.sqlite
#   QUEUE_CONNECTION=sync
#   AI_PROVIDER=fake
#   AI_PHOTO_INFERENCE_ENABLED=true
#   E2E_HELPERS=true
#   DEMO_ENABLED=true
#   PDOK_ENABLED=false
#   CACHE_STORE=file
#   SESSION_DRIVER=file
touch database/e2e.sqlite
php artisan e2e:prepare --fresh

# App starten (photo-inference aan in dit proces)
AI_PROVIDER=fake AI_PHOTO_INFERENCE_ENABLED=true E2E_HELPERS=true QUEUE_CONNECTION=sync \
  php artisan serve --host=127.0.0.1 --port=8000

# Tests (andere terminal)
E2E_BASE_URL=http://127.0.0.1:8000 npm run test:e2e
```

Met `QUEUE_CONNECTION=sync` hoeft er geen aparte queue-worker. Voor database-queue:

```bash
php artisan queue:work --queue=ai-photo,default --sleep=1 --tries=2
```

## Specs

| Bestand | Thema |
|---------|--------|
| `specs/01-wizard-happy-path.spec.ts` | Lege woonkamer → bedankt, geen raw keys |
| `specs/02-large-photo-upload.spec.ts` | 12 MP progressive JPEG meterkast + client-downscale |
| `specs/03-livewire-503-retry.spec.ts` | 503-retry na upload (Even geduld → Opnieuw proberen, BL-143) |
| `specs/04-targeted-customer-task.spec.ts` | Follow-up wrong/low-res + Toch doorgaan |
| `specs/05-photo-feedback.spec.ts` | Geen dubbele/stale feedback |
| `specs/06-progress.spec.ts` | % en Vraag X van Y consistent |
| `specs/07-drain-and-facade-reuse.spec.ts` | Afvoer-tekst + gevel-hergebruik |
| `specs/08-room-name-autosave.spec.ts` | Kamernaam-autosave verschuift vraag niet (BL-140 sticky) |
| `specs/19-embed-iframe-resize.spec.ts` | Embed iframe krimpt na adresbevestiging (BL-158) |
| `specs/20-differs-per-room-floors.spec.ts` | Verschilt per ruimte → per-kamer verdieping/zon tot Afronden (BL-162; screenshots `bl161-*`) |
| `specs/21-klanttest-run3-labels.spec.ts` | Geen “Vraag N”; % daalt niet; Vorige zonder klembord (BL-163) |
| `specs/22-bl164-progress-differs.spec.ts` | Verschilt per ruimte: % monotoon &lt;90% tot kamerfoto’s; 100% na Afronden (BL-164) |
| `specs/23-bl165-differs-floor-glass.spec.ts` | Zon-differs houdt verdieping/glas in volgorde + Afronden-terugsprong (BL-168; screenshots `bl165-*-390`; was parallel als BL-165) |
| `specs/24-bl166-klant-hertest.spec.ts` | Bedankt/pand/huur/teksten screenshots 390+1440 (BL-166) |
| `specs/25-bl169-ux-review-embed-landlord-differs.spec.ts` | UX-review punten 7–9: embed-test/AVG, verhuurder, differs-link + Opgeslagen (BL-169; screenshots `ux169-*`) |
| `specs/27-bl172-simple-flow.spec.ts` | Eenvoudige klantopname airco v35: aanvraag → kamerfoto + gevelkant → buitenunit → meterkast → wensen → controlepagina + correctie → bedankt op 390 px (BL-172/174; screenshots `bl172-*`, `bl174-review-390`). Overige specs draaien op v33 via `INTAKE_SEED_LATEST_AIRCO_TEMPLATE_VERSION=33` |
| `specs/28-profielbeheer-mail-brief.spec.ts` | Profielbeheer Jamie mail + MC brief |
| `specs/29-profielbeheer-access-stap.spec.ts` | Verse load `?stap=toegang`: geen_profiel consent-klik + heeft_profiel «Lukt het niet?»; geen Alpine-dubbel (round 9) |

## Helpers

- `POST /__e2e__/scenarios/{name}` — maakt intake + token (alleen met `E2E_HELPERS=true`)
- `POST /__e2e__/ai-scenario` — zet FakeAiClient-scenario (`good_photo`, `wrong_subject`, …)
- `GET /__e2e__/intakes/{id}/uploads` — server-side afmetingen/status na upload
- `php artisan e2e:prepare --fresh` / `php artisan e2e:scenario {name}`

AI-scenario’s leven in `storage/framework/e2e-ai-scenario.txt` zodat web + queue dezelfde stub zien.
