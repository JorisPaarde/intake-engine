# Profielbeheer — persoonlijke keten

> **Documentversie:** 1.19 · **Laatste update:** 2026-12-14 · Onderhoud: zie [AGENTS.md](../AGENTS.md)

Status: BL-175 + BL-177–BL-185 (website-start `/profielbeheer/start` + round 10 mailguard). Mails/herinneringen/Rompslomp blijven deels in `jpwebcreation-scripts`; dit document dekt intake-engine + dry-run previews + Bearer Dagbord.

## Doel

Één keten voor Google Bedrijfsprofiel-beheer: feiten bevestigen → (eventueel) ja/voorwaarden → toegang → foto’s. Drie ingangen:

| `entry` | Wie | Standaard trial |
|---------|-----|-----------------|
| `mail` | Jamie e.d. via persoonlijke maillink | 2 maanden (`trial_months`) — alleen Jamie |
| `brief` | Schilders via QR/brief → bestaande landingspagina + `aanvraag.py` (ongewijzigd) | 0 (€79/mnd, geen «gratis») |
| `website` | Nieuwe klanten via jpwebcreation.nl → `/profielbeheer/start` | 0 (€79/mnd, geen «gratis») |

Een niet-schilder moet worden geïmporteerd met --entry=mail of met een expliciete branche. profielbeheer:import en POST /internal/profielbeheer/import gebruiken standaard entry=brief. Zonder expliciete branche geldt entry brief als schilder.

## Routes

| Route | Doel |
|-------|------|
| `GET`/`POST /profielbeheer/start` | Publieke website-start (optioneel `?branche=schilder`); maakt case (`entry=website`, `trial_months=0`) + Places-lookup (soft-fail → `onbekend`) en redirect naar `/{code}` |
| `GET /profielbeheer/{code}` · `/p/{code}` | Livewire-flow (zonder login, doorstuurbaar) |
| `GET /profielbeheer/{code}/status.json` | Interne status + `open_callbacks` / `open_tasks`. **Bearer** verplicht |
| `POST /internal/profielbeheer/import` | Feitenblad-import (zelfde Bearer; optioneel `fresh=true`) |
| `GET /internal/profielbeheer/callbacks` | Dagbord: open belverzoeken (`open_callbacks`) |
| `GET /internal/profielbeheer/tasks` | Dagbord: open taken (`open_tasks`, o.a. `create_profile`) |
| `GET /internal/profielbeheer/dagbord` | Beide lijsten samen |
| `POST /internal/profielbeheer/cases/{code}/profile-created` | Markeer Google-profiel aangemaakt (idempotent) |
| `GET /internal/profielbeheer/mail-previews` · `…/{file}` | Statische HTML+TXT-mailpreviews |

Artisan: `profielbeheer:create-pilot`, `profielbeheer:import` (`--fresh`), `profielbeheer:render-mail-previews`, `profielbeheer:status`, `profielbeheer:access`, `profielbeheer:profile`, `profielbeheer:profile-created {code}`, `profielbeheer:send-mail {code} {mail}`, `profielbeheer:mail-status`, `profielbeheer:extract-compare`.

**Staging-pilots:** Jamie, De Kwast, **De Kwast klaar** (`de_kwast_klaar` → videoscherm), MC van Galen, Bibalie, onbekend-schilder, **route-nee**, **claim-nee**, **joris_e2e** (brief + `onbekend`, `info@jpwebcreation.nl`). Skip van access-mails alleen op case-data.

### Staging-mailveiligheid + handmatig sturen (BL-184)

- Op `APP_ENV=staging` forceert `StagingMailGuard` **alle** uitgaande mail naar `info@jpwebcreation.nl` (`Mail::alwaysTo`; override via `MAIL_STAGING_ALWAYS_TO`). Production blijft onaangeroerd.
- Day-0/2/5/maandelijks/aanbod zitten **niet** in de Laravel-scheduler van deze app (deels nog `jpwebcreation-scripts`). Wel dagelijks: `intakes:send-reminders` (intake-klantmails, niet Profielbeheer).
- Eén mail nu sturen (na deploy):

```bash
gh workflow run staging-profielbeheer-send-mail.yml \
  -f mode=send -f code=JOUWCODE -f mail=day0
```

Andere `mail`-keuzes: `day2`, `day5`, `profile-ready`, `claim`, `aanbod`, `start-brief`, `fotos`, `maandelijks`, `einde-proef`, `einde-proef-bedankt`.  
SMTP-status (geen secrets): `-f mode=smtp-status`. SMTP aanzetten als credentials al in `shared/.env` staan: `-f mode=enable-smtp` (alleen staging).

### Mailketen (triggers / timing)

| Mail | Route / wanneer | Trigger in deze app |
|------|-----------------|---------------------|
| `start-brief` | brief-entry, start | handmatig / scripts |
| `aanbod` | mail-entry aanbod | handmatig / scripts |
| day-0 toegang | na akkoord (+ consent bij `geen_profiel`); niet bij `onbekend` | `AccessMailGate` + handmatig `send-mail day0`; claim-wissel → `SendClaimAccessMail` |
| `profile-ready` | `geen_profiel` na `profile-created` | `MarkProfileCreated` / `send-mail profile-ready` |
| day-2 / day-5 | herinnering toegang; `geen_profiel` pas ná profile-created | gate + handmatig / scripts (geen Laravel-cron) |
| `fotos` | na toegang / fotostap | handmatig / scripts |
| `maandelijks` | maandelijks beheer | handmatig / scripts |
| `einde-proef` (+ bedankt) | einde trial (Jamie) | handmatig / scripts |
| belverzoek | «Bel me terug» | `RequestCallback` → `notify_mail_to` (ook via staging-sink) |

## Route-logica (Places → presence)

| Lookup | `profile_presence` |
|--------|-------------------|
| Fail / geen hit / meerdere kandidaten / zwakke naam-match / geen API-key | `onbekend` (geen stille `geen_profiel`) |
| Sterke match + claimed false | `niet_geclaimd` |
| Sterke match + claimed true/null | `heeft_profiel` (klant kan «Dit profiel is nog niet van mij») |
| Feitenblad zonder place_id / persona De Kwast | `geen_profiel` (bewust) |

Bij `onbekend`: scherm «Heb je al een Google-bedrijfsprofiel?» (uitleg Google-kaartje) → Ja / Nee / Weet ik niet. «Weet ik niet» gaat door naar review + Dagbord-taak `route_unknown` («route onbekend, bel de klant»); geen automatische hulp. Na akkoord: «Gelukt, bedankt» zonder «Laat zien hoe»; toegangsscherm alleen wachtcopy («Ik zoek het voor je uit»). Ja + claimed onbekend → claimvraag met «Weet ik niet» (zelfde taak).

## Help («Lukt het niet?»)

Trigger onderaan elke stap. Auto-open als **vaste balk onderaan** (max 40% hoogte, CTAs naast elkaar, × «Hulp sluiten»): timer (90 s review/route/akkoord, 180 s toegang; opnieuw gezet na Livewire-schermwissel; reset bij elke tik); terugkeer alleen als laatste tik > 10 min geleden (`_steps_tick`, niet paginalaad); access «Nog niet binnen» > 24 u; tweede mislukte poging (akkoord-vinkje / review). Pagina-wrapper `#profielbeheer-page` krijgt `padding-bottom: calc(var(--help-bar-h) + 16px)` via ResizeObserver. Balk verborgen zolang input/textarea/select focus heeft. Geen timer/terugkeer-hulp op `geen_profiel`-toegang. «Bel me terug» = groene hoofdknop; «Stuur me een mailtje» omlijnd; bevestigingszin pas na belverzoek.

## geen_profiel

- Scherm vóór toestemming: kop «Ik maak je Google-profiel aan» + «Ik maak je Google-profiel voor je aan. Jij wordt eigenaar. Ik blijf beheerder…»
- **Toestemming (verplicht):** vinkje «Ik geef JP Web Creation toestemming om mijn Google-bedrijfsprofiel aan te maken en bij te houden.» → `agency_create_consent_at` + `agency_create_consent_text` (versie `agency-create-v1`). Zonder vinkje geen voortgang (server-side). Pas daarna Dagbord-taak `create_profile` en day-0-mail.
- Idle tot Joris klaar is. Dagbord-label: «Google-profiel aanmaken voor … en eigendom overdragen aan de klant» (+ consent-velden in Bearer/Dagbord).
- `profielbeheer:profile-created` / Bearer POST → videoscherm-kop «Je Google-profiel staat klaar»; beheerder-zin; «Je doet twee dingen» (accepteer uitnodiging + maak video); **verificatievideo**-stappen (Nu laten verifiëren / Zakelijke video / drie dingen); afsluitzin zonder doorlooptijd («Klaar met de video?…»); daaronder alleen «Lukt het niet?». Zelfde copy in `toegang-profiel-klaar` (geen herhaalde klaar-zin onder begroeting). Consent-fout focus/scroll naar vinkje. Daarna day-2/5 tot geaccepteerd (`AccessMailGate`).

## Beheerder (niet eigenaar) bij bestaande profielen

Klant nodigt `info@jpwebcreation.nl` uit als **Beheerder** (Mensen en toegang → Toevoegen → Beheerder → Uitnodigen). Geen keuze Eigenaar/Beheerder. Geruststelling: «Jij blijft eigenaar van je profiel. Ik krijg alleen toegang om het bij te houden.»

## UX-schermen

Kop: «Je Google-profiel». Klopt dit? (Klopt|Aanpassen naast elkaar, Overslaan eronder) → Bijna klaar → Gelukt → Laat zien hoe (niet bij onbekend) → Foto’s. Geen help bovenaan. Layout: `customer.js` (geen `Alpine.start`; Livewire 3 is de enige Alpine). Toegangsmails HTML: «Bel mij terug» als tikbare link (≥44 px); plain text houdt de URL op een eigen regel. Verificatievideo-stappen op scherm/mail als a–d.

### Bronlabels bij Klopt dit?

De blokken tonen `confirmed_fields`; `entry`, een `place_id` en `profile_presence` bewijzen niet dat deze waarden van Google komen. Website-start vult bedrijfsgegevens en werkgebied uit klantinvoer, ook na een geslaagde Places-lookup. `extraction_sources` bevat website-extracties, maar koppelt die niet aan alle getoonde reviewwaarden. Alleen een website-URL is daarom ook geen bewijs voor «van je website».

Regel in `ReviewBlocks`, per blok:

- Een door de klant aangepast blok (`_decisions=edited`) krijgt «van jou».
- Bij `fact_sheet` of `_from_fact_sheet` krijgen alleen blokken waarvan **alle getoonde, niet-lege velden** een aantoonbare Google-bron hebben «van Google». De veldkoppeling is `company_name` → `naam`, `address` → `adres`, `phone` → `telefoon`, `website` → `website`, `services` → `hoofdcategorie`, `work_area` → `plaats`, `opening_hours` → `openingstijden_aanwezig`. Controleer `bron` (bij website ook `bron_profiel` wanneer `bron` ontbreekt) op Google/Maps/my_business, hoofdletterongevoelig. Interne, fictieve, ontkennende of ontbrekende bronnen tellen niet. Een getoond telefoonnummer moet bovendien na telefoonopmaak gelijk zijn aan `telefoon.nummer`; een afwijkend aanvraagnummer verhindert het Google-label. Een extra getoond veld zonder bron (zoals KvK of merken) verhindert het label ook. Gemengde of lege blokken krijgen geen label.
- Website-start (`entry=website` of `_from_website_start`) krijgt «van jou» bij elk gevuld blok, inclusief Wat je doet.
- In overige gevallen blijft het label leeg. Klantlabels bevatten uitsluitend «van Google», «van jou» of niets; interne bronbenamingen worden nooit getoond.

De algemene startpagina gebruikt «bedrijven» bij de oprichtersprijs; ook het akkoord bij `entry=website` is branche-neutraal. Prijzen en bestaande mail-/briefteksten blijven gelijk.

## Mail-previews (o.a.)

`bibalie-toegang`, `mc-van-galen-toegang`, `de-kwast-toegang`, `de-kwast-toegang-profiel-klaar`, `de-kwast-toegang-dag2` (+ Jamie skipped access).

## Status / volgende stap

`next_step` kan `callback` («Eerst terugbellen»), `create_profile`, `profile_question`, of de bestaande ketenstappen zijn. Zonder Bearer → HTTP 401.
