# Intake Engine (Digitale Opname)

> **Documentversie:** 2.44 · **Laatste update:** 2026-12-26 · Onderhoud: zie [AGENTS.md](AGENTS.md)

**Werk je als agent aan dit project? Lees eerst [AGENTS.md](AGENTS.md)** — het projectgeheugen, de documentkaart en het onderhoudsprotocol.

Doel: na een bestaande aanvraag alle technische opname-informatie samenbrengen en zoveel mogelijk installateurstijd en onnodige locatiebezoeken besparen. De opname kan door de klant, volledig door de installateur of hybride worden gevuld. Domeinen: **airco** (volledig dossier) en **schilders** (korte klantopname, BL-186).

De centrale opname is het productmodel; de data-gedreven intake-engine is één van de invoerkanalen. Airco heeft daarnaast domeinobjecten voor gewenste ruimtes, plaatsings- en installatieopties en afzonderlijke koel-, condens- en stroomverbindingen. Het geïmplementeerde model staat in [docs/product-model.md](docs/product-model.md); zie [§ Huidige status](#huidige-status).

**Stack (feitelijk):** Laravel **13.20** · PHP **^8.3** (staging/CI **8.4**) · MySQL · Blade · Livewire **4.3** (package aanwezig) · Alpine.js · Tailwind CSS 3 · Breeze (auth) · Pest 4 · Pint · PHPStan/Larastan 6 · Vite 8

## Omgevingen (live)

| Omgeving | URL |
|----------|-----|
| Production | https://intake-engine.nl/ |
| Staging | https://staging.intake-engine.nl/ |

Productie draait **`v1.2.0`** (gedeployed 2026-10-02). Staging volgt `main` en loopt daarop vooruit; wat nog niet live staat, staat in [CHANGELOG § Unreleased](CHANGELOG.md#unreleased).

Inloggen op `/login`, dashboard op `/dashboard`, health-check op `/health`. Beide omgevingen gebruiken geldig HTTPS en hebben een eigen `.env`, app-key, sessiecookie, database, storage en releaseboom. `main` deployt naar staging; een `v*`-tag of bewuste handmatige production-dispatch deployt naar production.

## Installatie (macOS)

Vereisten: PHP 8.3+, Composer 2, Node 20+, MySQL 8 (bijv. [Laravel Herd](https://herd.laravel.com) of Homebrew).

```bash
git clone git@github.com:JorisPaarde/intake-engine.git
cd intake_engine
composer setup
# of: composer install && cp .env.example .env && php artisan key:generate && npm install && npm run build
```

```bash
# .env: DB_* aanpassen
mysql -u root -e "CREATE DATABASE intake_engine"
php artisan migrate --seed
```

Demo-login na seed: `installateur@example.com` / `password` (fictief).

**Uploadlimieten:** verhoog lokaal `upload_max_filesize` / `post_max_size` (zie `docs/uploads.md`). Standaard PHP CLI kan op 2M staan.

## Development

```bash
composer dev          # serve + queue + logs + vite
# of apart:
php artisan serve
npm run dev
php artisan queue:work
```

Kwaliteit (zelfde als CI):

```bash
composer lint      # Pint --test
composer fix       # Pint
composer analyse   # PHPStan level 6
composer test      # Pest
composer check     # lint + analyse + test
```

Branching, kwaliteitspoort en overige werkafspraken: [AGENTS.md § Werkafspraken](AGENTS.md#werkafspraken).

## Publieke interactieve demo

De publieke homepage is een productfunnel voor airco-installateurs: probleem en werkwijze, afzonderlijke voordelen voor installateur en klant, productweergaven met fictieve demo-inhoud, FAQ, interactieve demo en een interesseformulier voor een pilot.

Een gast kan vanaf `/` zonder account **Probeer de demo** kiezen (header: **Inloggen** + pilot). De app maakt per start een eigen tijdelijk installatiebedrijf en gebruiker, logt de bezoeker in als installateur en begeleidt via pop-ups: opnamelijst → *Nieuwe opname* (zelf postcode/huisnummer invullen) → rolkeuze i.p.v. mail (*klant* of *zelf*). Tijdens de demosessie staat overal **Demo beëindigen** (ook in de app-nav bij terugnavigeren); op `/` daarnaast **Verder in demo**. Een echt account ziet **Mijn opnames** (zelfde `/dashboard` als nav “Opnames”), geen demostart.

- dezelfde create-, dossier-, tenant-, upload- en klanttaaklogica als productie;
- adresverrijking na postcode/huisnummer en AI-foto-/tekstinterpretatie zoals in productie (wanneer die integraties aan staan);
- volledige klantwizard (zelfde airco-pad als productie) of installateurswerkplek met optioneel voorbeelddossier;
- vooraf berekende BAG-/EP-Online-/3DBAG- en AI-voorbeelddata bij sample-load als snelle boost (live PDOK-luchtfoto van het getypeerde adres blijft staan);
- synthetische foto’s via de normale dossier- en analysebeeldpipeline;
- geen klantmail of automatische PDF; wel optioneel demorapport-PDF op e-mailaanvraag (tegelijk productlead);
- automatische hard purge van dossier, media, gebruiker en bedrijf na standaard twee uur.

Een interesse-inzending wordt los van technische opnames in `product_interests` bewaard, zonder IP-adres. De dagelijkse purge verwijdert haar standaard na 365 dagen. Met `PRODUCT_INTEREST_MAIL_TO` en werkende SMTP wordt daarnaast een interne melding in de queue gezet; zonder mailconfig blijft de inzending gewoon bewaard.

Technisch plan en acceptatie: [docs/plans/bl-001-interactive-installer-demo.md](docs/plans/bl-001-interactive-installer-demo.md).

## Omgevingen & .env

| Omgeving   | Bestand              | Voorbeeld                 |
|------------|----------------------|---------------------------|
| local      | `.env`               | `.env.example`            |
| staging    | `shared/.env` server | `.env.staging.example`    |
| production | `shared/.env` server | `.env.production.example` |

Secrets nooit in git. Belangrijke vars: `APP_*`, `DB_*`, `QUEUE_CONNECTION`, `CACHE_STORE`, `SESSION_*`, `FILESYSTEM_DISK`, `MEDIA_DISK` (privé: `local` of `s3` + `AWS_*`), `MAIL_*`, `AI_*` (placeholders).

## Runtime: storage, queues & logging

- **Storage:** intakefoto's en aangeleverde documenten via `MEDIA_DISK` (privé `local` of `s3`; geen hardcoded disknamen) — [docs/uploads.md](docs/uploads.md)
- **Queues:** `QUEUE_CONNECTION=database`; op cPanel alleen cron `schedule:run` (die start de queue-worker) — [docs/DEPLOYMENT.md § Cron](docs/DEPLOYMENT.md); sync/async-keuzes: ADR-0004
- **Logging:** daily stack; lokaal `debug`, staging `info`, productie `warning`; server: `shared/storage/logs/`

## Deployment

Push `main` → staging; tag `v*` of handmatige production-dispatch → production. Beide gebruiken GitHub Actions → rsync → `deploy/activate.sh` (environmentguard, migrate, cache, atomische symlink). **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)**.

## Projectstructuur

```
app/Domains/     # Actieve domeinen, waaronder Intake en Branding; zie docs/ARCHITECTURE.md
app/Http/        # dunne framework-laag + Breeze auth
docs/            # architectuur, schema, engine, uploads, AI, ADRs
deploy/          # activate.sh
.github/workflows/
```

## Documentatie

De volledige documentkaart — welk document waarvoor de bron van waarheid is — staat in [AGENTS.md § Geheugenkaart](AGENTS.md#geheugenkaart-welk-document-is-waarvoor-de-bron-van-waarheid). Snelle ingangen:

- [docs/product-model.md](docs/product-model.md) — centrale opname, rollen, workflows, beslisgereedheid en airco-domeinmodel
- [docs/backlog.md](docs/backlog.md) — al het open werk en de uitvoeringsvolgorde
- [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) — gescheiden staging- en productiondeploy op cPanel
- [docs/metrics.md](docs/metrics.md) — definities van productmetrics en staging-smoke
- [docs/browser-test-flow.md](docs/browser-test-flow.md) — visuele browser-QA (echte browser op staging)
- [CHANGELOG.md](CHANGELOG.md) — wijzigingslog

## Huidige status

**Huidige implementatie:** MVP-fasen 1–6 én de dossiermigratie BL-030/035–042 zijn gebouwd. De app heeft één tenantgebonden opnamedossier met bron, zekerheid, status en bewijs; een beveiligde klantwizard; een vrije mobiele installateurswerkplek (acties eerst, sticky CTA als echte handeling, open punten met deep links, bewerkbare ruimtes/plaatsingen, 1-klik klanttaak vanuit uitzondering/foto, bewijs bij het object); gerichte hybride klanttaken; en beslisstatus per technisch gebied. Airco modelleert gewenste ruimtes, binnen-/buiten-/voedings-/afvoerposities, single-/multi-splitopties en afzonderlijke koel-, condens- en stroomverbindingen — met ruimtecentrische indoor↔outdoor-koppeling en cardinaliteitsvalidatie (BL-102) en haalbaarheidsbeoordeling vóór optionele klantvoorkeur (BL-103). De bestaande routebackend is per verbinding hergebruikt.

BAG/PDOK, PDOK-luchtfoto, EP-Online en 3DBAG vullen hetzelfde dossier automatisch. AI kan bron- en beeldbewijs synthetiseren tot plaatsingen, installatieopties, verbindingen, uitzonderingen en één gerichte vervolgtaak; voorstellen blijven controleerbaar en de installateur keurt het geheel goed. Iedere opgeslagen foto heeft een metadata-vrije dossierkopie en een kleinere analysekopie. `/metrics` meet onder meer offerte op afstand, prijsindicatie, actieve tijd, locatiebezoekredenen, voorstelafwijkingen en montageverrassingen.

De publieke homepage is een installateursfunnel met fictieve productweergaven, interactieve demo en een zelfstandige, privacybegrensde interesse-CTA, visueel afgestemd op de JPWebcreation-huisstijl; sinds BL-107 volgt de ingelogde app dezelfde productstijl (salie/bosgroen, oker, terracotta, Inter) met tenantkleur voor primaire acties. Contactinzendingen starten nooit een technische opname. Gebruikersgerichte app-teksten volgen gecontroleerd eenvoudig Nederlands ([docs/language.md](docs/language.md)); Nieuwe airco-opnames gebruiken template **v35**: de eenvoudige klantopname (BL-172, ADR-0017) — aanvraagtekst, kamerfoto + gevelkant, buitenunitfoto, meterkast, wensen, en versturen op de controlepagina “Dit hebben we gevonden” met correcties (BL-174); de overige vragen zijn installateurswerk (AI, externe bronnen, vervolgvraag). Daarnaast: **Schildersopname** (BL-186, template `schilders` v1) — zes korte klantstappen met conditioneel binnen/buiten/beide; demo via `/demo/start?template=schilders`. En **Profielbeheer** (BL-175) als aparte keten (`/profielbeheer/{code}`), met mail- en brief-entry en feitenblad-import — zie [docs/profielbeheer.md](docs/profielbeheer.md). Daaronder ligt v33 (BL-171 verhuurder/differs-labels + geen building-subtekst; BL-169 stap1/Afronden/merk/known-summary; BL-166 bedankt/pand/huur/teksten; zon/glas-tekst + leidinguitleg + embed-AVG BL-159; buitenunit-fototip + optionele meterkast-extra BL-158/v30; outdoor-assessment-v9 + meterkast-extra-hide BL-161; gedeelde ruimtevagen BL-153; around_house verborgen bij bruikbare buitenfoto + m² op het matenscherm BL-149; afvoer één scherm v27/#171; bundle E: preferred_indoor skip + catalogus unknown; drain/around_house BL-139/v25; glazing_type + unknown glas/zon BL-133; preferred_indoor_location + closing BL-129/v22; matenscherm L+B + optionele route-/afvoerfoto BL-124; je-vorm v20/BL-120; P1 foto-categorie/stelligheid v19/BL-119; foto-first + known-summary v18/BL-118; technische beslissingen v17/BL-116; vloeroppervlak L×B of m² + hoogte apart uit v16; dakkapel/`dormer` uit v15; korte kruipruimte-/matenlabels uit v14; meterkastfoto vóór vrije-groepvraag uit v13; offerte-kritisch bewijs uit v12; BL-063/064/074/077/082/101/116/118/119/120/124/129/132/133).

**Open operationeel werk:** de begeleidde BL-001-demo (installateursstart + rolkeuze + coachmarks) is codegereed maar blijft `in_progress` tot de staging-/mobiele smoke is uitgevoerd. `MEDIA_DISK=s3` is app-ondersteund (BL-013); omschakelen is env-only. Externe AI-activering is env-only (provider/key/featurevlaggen/budgetcaps); SMTP en overige host/env-acties staan in [docs/DEPLOYMENT.md § Handmatige acties](docs/DEPLOYMENT.md#handmatige-acties-producteigenaar). Visuele browser-QA: [docs/browser-test-flow.md](docs/browser-test-flow.md). Uitslag: [docs/functional-test-status.md](docs/functional-test-status.md).
