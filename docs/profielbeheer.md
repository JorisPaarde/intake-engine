# Profielbeheer — persoonlijke keten

> **Documentversie:** 1.3 · **Laatste update:** 2026-12-10 · Onderhoud: zie [AGENTS.md](../AGENTS.md)

Status: eerste levering (BL-175). Mails/herinneringen/Rompslomp blijven in `jpwebcreation-scripts`; dit document dekt alleen intake-engine.

## Doel

Één keten voor Google Bedrijfsprofiel-beheer: feiten bevestigen → (eventueel) ja/voorwaarden → toegang → foto’s. Twee ingangen:

| `entry` | Wie | Standaard trial |
|---------|-----|-----------------|
| `mail` | Jamie e.d. via persoonlijke maillink | 2 maanden (`trial_months`) |
| `brief` | Schilders via QR/brief → bestaande landingspagina + `aanvraag.php` (ongewijzigd) | 0 |

## Routes

| Route | Doel |
|-------|------|
| `GET /profielbeheer/{code}` · `/p/{code}` | Livewire-flow (zonder login, doorstuurbaar) |
| `GET /profielbeheer/{code}/status.json` | Interne status (bron-URL’s + quotes + bedrijfs-PII). **Bearer** `PROFIELBEHEER_INTERNAL_TOKEN` verplicht — niet publiek (bevat o.a. bedrijfsnaam, KvK, place_id, klantlink). Token nooit loggen. CLI: `profielbeheer:status` |
| `POST /internal/profielbeheer/import` | Feitenblad-import (zelfde Bearer, token nooit loggen) |

Artisan: `profielbeheer:create-pilot`, `profielbeheer:import`, `profielbeheer:status`, `profielbeheer:access`, `profielbeheer:profile`, `profielbeheer:extract-compare`. Optioneel `--as=email` voor de creator (staging).

**Staging-pilots:** GitHub Actions → workflow_dispatch **Staging profielbeheer pilots** (environment `staging` only). Maakt Jamie (mail, trial 2), De Kwast (geen trial) en MC van Galen (feitenblad-import, brief/`kennismaken`); artifact `staging-profielbeheer-codes`. Deploy rsynct `tests/` niet mee; create-pilot faalt soft als fixtures ontbreken.

## Import (brief)

Bron: feitenblad-JSON (velden `naam.waarde`, `adres`, `telefoon.nummer`, `website.url`, `maps.place_id`, `geclaimd.waarde`, …). Idempotent op `place_id` of `slug`.

`aanvraag-keuze`:

- `kennismaken` / `profiel-eerst` → `accepted_at` = `aanvraag-at`, `accepted_via` = `aanvraag`, formlink; laatste scherm alleen voorwaarden + **Klopt, ga verder** (`terms_confirmed_at`).
- `terugbellen` → `case_status` = `terugbellen`, geen formlink (410); keten start na bel via opnieuw importeren met `kennismaken`.

## UX-schermen (klant)

Kop: «Je Google-profiel» + JP Web Creation (geen productlabel «Profielbeheer»). Bekende website → direct Klopt dit? (geen aparte website-stap). Klopt dit? (drie blokken, bronlabels «van Google» / «van je website», geen citaten) → Bijna klaar (trial- of factuurtekst volgens `trial_months`; op de kaart alleen «Lukt het niet?») → Gelukt (geen mailbelofte als er geen mail uitgaat) → Laat zien hoe (toegang; default `request_access`; Google-UI-labels tussen aanhalingstekens; «Uitleg van Google»; screenshot-assets alleen als er een echte URL is; verificatieparagraaf alleen als niet `verified`) → Foto’s. Footer overal: «Bel me liever · {telefoon}». Telefoon uit config (`PROFIELBEHEER_PHONE`).

## Status / volgende stap

`profielbeheer:status` (CLI, lokaal/SSH) en `GET …/status.json` (HTTP + Bearer): `entry`, `accepted_via`, `profile_presence`, `trial_months`, `first_invoice_at`, `next_step` (`intake` | `terms` | `toegang` | `fotos` | `factuur_klaarzetten` | `terugbellen`). Zonder Bearer → HTTP 401.

## Google-docs (geraadpleegd 2026-12-10)

- Beheerder / Mensen en toegang: support.google.com/business/answer/3403100
- Eigendom / claim / Geverifieerd worden: support.google.com/business/answer/4566671
- Videoverificatie: support.google.com/business/answer/14271705

Default bij bestaand profiel: `request_access` (ik vraag toegang; klant keurt Goedkeuren in Google-mail). Handmatige Beheerder-stappen als fallback.
