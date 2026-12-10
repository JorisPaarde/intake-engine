# Profielbeheer — persoonlijke keten

> **Documentversie:** 1.5 · **Laatste update:** 2026-12-10 · Onderhoud: zie [AGENTS.md](../AGENTS.md)

Status: BL-175 + BL-177 + BL-178 (UX round 3). Mails/herinneringen/Rompslomp blijven in `jpwebcreation-scripts`; dit document dekt intake-engine + dry-run previews.

## Doel

Één keten voor Google Bedrijfsprofiel-beheer: feiten bevestigen → (eventueel) ja/voorwaarden → toegang → foto’s. Twee ingangen:

| `entry` | Wie | Standaard trial |
|---------|-----|-----------------|
| `mail` | Jamie e.d. via persoonlijke maillink | 2 maanden (`trial_months`) — alleen Jamie |
| `brief` | Schilders via QR/brief → bestaande landingspagina + `aanvraag.py` (ongewijzigd) | 0 (€79/mnd, geen «gratis») |

## Routes

| Route | Doel |
|-------|------|
| `GET /profielbeheer/{code}` · `/p/{code}` | Livewire-flow (zonder login, doorstuurbaar) |
| `GET /profielbeheer/{code}/status.json` | Interne status (bron-URL’s + quotes + bedrijfs-PII). **Bearer** `PROFIELBEHEER_INTERNAL_TOKEN` verplicht — niet publiek. Token nooit loggen. CLI: `profielbeheer:status` |
| `POST /internal/profielbeheer/import` | Feitenblad-import (zelfde Bearer; optioneel `fresh=true`) |
| `GET /internal/profielbeheer/mail-previews` · `…/{file}.html` · `…/{file}.txt` | Statische HTML+TXT-mailpreviews (zelfde Bearer). Geen send. Plain URL’s via `/p/{code}`. |

Artisan: `profielbeheer:create-pilot`, `profielbeheer:import` (`--fresh`), `profielbeheer:render-mail-previews`, `profielbeheer:status`, `profielbeheer:access`, `profielbeheer:profile`, `profielbeheer:extract-compare`. Optioneel `--as=email` voor de creator (staging).

**Staging-pilots:** GitHub Actions → workflow_dispatch **Staging profielbeheer pilots** (environment `staging` only). Input `fresh` (boolean): elke pilot een **nieuwe** code; bestaande cases blijven staan. Pilots: Jamie (mail, trial 2, `access_status.manager_confirmed` sinds 2026-11-29 → access-stap + day0/2/5 overgeslagen via `AccessMailGate`), De Kwast (geen trial), MC van Galen (feitenblad, `niet_geclaimd`), Bibalie (feitenblad 09, `heeft_profiel`, geen website, trial 0, `accepted_via=aanvraag`). Skip van access-mails alleen op case-data, nooit op klantnaam. Codes in job-log + artifact `staging-profielbeheer-codes` + step summary. Deploy rsynct `tests/` niet mee; create-pilot faalt soft als fixtures ontbreken. Feitenbladen worden in de workflow geüpload naar een temp-pad.

```bash
gh workflow run staging-profielbeheer-pilots.yml -f fresh=true
```

## Import (brief)

Bron: feitenblad-JSON (velden `naam.waarde`, `adres`, `telefoon.nummer`, `website.url`, `maps.place_id`, `geclaimd.waarde`, …). Idempotent op `place_id` of `slug`. Met `--fresh` / `fresh=true`: altijd nieuwe case met unieke slug-suffix; andere cases onaangeroerd.

`aanvraag-keuze`:

- `kennismaken` / `profiel-eerst` → `accepted_at` = `aanvraag-at`, `accepted_via` = `aanvraag`, formlink; laatste scherm alleen voorwaarden + **Klopt, ga verder** (`terms_confirmed_at`).
- `terugbellen` → `case_status` = `terugbellen`, geen formlink (410); keten start na bel via opnieuw importeren met `kennismaken`.

## UX-schermen (klant)

Kop: «Je Google-profiel» + JP Web Creation (geen productlabel «Profielbeheer»). Bekende of ontbrekende website → direct Klopt dit? (geen apart «geen website»-scherm). Klopt dit?: max 5 schone diensten, NL-telefoon, lege blokken als «Niet gevonden» + Overslaan; bronlabels twee woorden. → Bijna klaar (trial alleen bij `trial_months` > 0; knop «Ja, start mijn … gratis maanden» of «Ja, start mijn abonnement»; zin «Je krijgt elke maand een factuur per mail»; geen SEPA/incasso) → Gelukt (geen mailbelofte; bij access klaar → foto’s) → Laat zien hoe → Foto’s.

**Toegang (round 3):** default route bij bestaand profiel = `invite_manager` (Uitnodigen, geen «Goedkeuren» tot Joris dat in Google ziet). Bel mij terug bovenaan op alle presence-varianten; MC-stappen starten met Google Business Profile Manager-taal waar van toepassing; geen dubbele «Toevoegen»-help op `heeft_profiel`. `AccessMailGate` skip day0/2/5 wanneer `access_status.manager_confirmed` of `gbp.received` (of `_manager_confirmed`). Telefoon uit config (`PROFIELBEHEER_PHONE`).

## Mail-previews

Dry-run HTML+TXT uit mirrored templates (`resources/profielbeheer/mail-templates/`). Output: `resources/profielbeheer/mail-previews/*.{html,txt}` + `index.json`. CTA-knop 44px donkergroen; handtekening «Groet, Joris»; plain links via `/p/{code}` (geen padsegment «profielbeheer»). Jamie access-previews: status `present_send_skipped` wanneer access in case-data al klaar is. Geen inventie van ontbrekende send-flows; intake-engine verstuurt deze klantmails niet.

## Status / volgende stap

`profielbeheer:status` (CLI) en `GET …/status.json` (HTTP + Bearer): `entry`, `accepted_via`, `profile_presence`, `trial_months`, `first_invoice_at`, `next_step`. Zonder Bearer → HTTP 401.

## Google-docs (geraadpleegd 10 dec 2026)

- Aanmaken / claimen: support.google.com/business/answer/2911778
- Beheerder / Mensen en toegang: support.google.com/business/answer/3403100
- Videoverificatie: support.google.com/business/answer/14271705

Default bij bestaand profiel: `invite_manager` (klant nodigt uit via Mensen en toegang → Uitnodigen). `request_access` blijft ondersteund als legacy route.
