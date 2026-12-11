# Databaseschema — Digitale Opname

> **Documentversie:** 3.28 · **Laatste update:** 2026-12-11 · Onderhoud: zie [AGENTS.md](../AGENTS.md)

Status: dit document beschrijft het **geïmplementeerde schema**, inclusief de uitbreidende dossiermigratie van BL-030 en BL-035 t/m BL-042 en de zelfstandige publieke interesse-inzendingen van BL-043. Bestaande antwoord-, bron-, upload-, review- en routetabellen blijven bewust bestaan naast de nieuwe dossierobjecten.
## Ontwerpprincipes

1. **Template ≠ uitvoering.** Definities (templateversies, secties, vragen) zijn los van antwoorden van een concrete opname.
2. **Immutabele gepubliceerde versies.** Een intake pin’t een `intake_template_version_id`. Afronden wijzigt die versie nooit.
3. **Bedrijf als tenantgrens.** Users, intakes, media en branding zijn via `company_id` geïsoleerd (ADR-0010).
4. **Privacy.** Persoonsgegevens, foto’s en documenten zitten in `intakes`, `intake_answers`, `intake_uploads`. Soft delete + expliciete purge-actie voor dossierverwijdering.
5. **JSON alleen waar zinvol.** Antwoordwaarden, validatieregels, compleetheidsnapshots. Geen volledige template-JSON als primaire bron — relationeel blijft leidend.
6. **Automatische feiten houden hun herkomst.** Externe gegevens staan los van klantantwoorden en bewaren bron, referentie, zekerheid en ophaaltijdstip (ADR-0007).
7. **Dossier vóór vraag.** Technische objecten hangen aan de opname; vragen, uploads, externe feiten en AI-runs zijn herleidbaar bewijs bij die objecten (ADR-0011).
8. **Uitbreidende en hervatbare migratie.** Bestaande opnames en gepinde templates blijven werken terwijl de idempotente migratiebrug de centrale dossierlaag vult. Iedere DDL-stap controleert haar eigen kolom of tabel, bewijsbackfill kan zonder duplicaten opnieuw draaien en expliciete constraintnamen blijven binnen MySQLs limiet van 64 tekens.
9. **Marketingcontact ≠ technische aanvraag.** Een publieke interesse-inzending is een zelfstandige, tijdelijk bewaarde contactvraag en krijgt geen tenant-, klant-, adres- of dossierrelatie.

## Enums (PHP backed enums, centrale bron)

| Enum | Waarden |
|------|---------|
| `IntakeStatus` | `draft`, `sent`, `in_progress`, `completed`, `reviewed`, `awaiting_customer`, `cancelled` |
| `QuestionType` | `short_text`, `long_text`, `number`, `single_choice`, `multi_choice`, `boolean`, `photo` |
| `TemplateVersionStatus` | `draft`, `published`, `archived` |
| `ReviewDecision` | `pending`, `prepare_quote`, `need_more_info`, `site_visit_needed`, `not_suitable` |
| `FollowUpItemType` | `text`, `photo`, `document`, `choice` |
| `FollowUpRoundStatus` | `open`, `completed`, `cancelled` |
| `AttentionPointSource` | `system`, `reviewer`, `ai` |
| `RuleOperator` | `equals`, `not_equals`, `in`, `not_in`, `gt`, `gte`, `lt`, `lte`, `filled` |
| `RuleEffect` | `show`, `require` |
| `PipeRouteStatus` | `collecting`, `proposed`, `approved`, `rejected` |
| `AttentionPointStatus` | `proposed`, `accepted`, `dismissed` |
| `PhotoUsabilityVerdict` | `ok`, `too_dark`, `too_small` |
| `ContributionMode` | `customer`, `installer`, `hybrid` |
| `IntakeSource` | `installer`, `embed` |
| `ContributionAudience` | `customer`, `installer` |
| `ContributionTaskStatus` | `proposed`, `open`, `completed`, `cancelled` |
| `DossierRecordKind` | `observation`, `conclusion` |
| `DossierRecordStatus` | `proposed`, `established`, `conflicted`, `superseded` |
| `DecisionAreaStatus` | `unknown`, `ready`, `review`, `blocked`, `not_applicable` |
| `DossierNextAction` | `prepare_quote`, `send_estimate`, `request_contribution`, `plan_site_visit`, `reject` |
| `AircoConfigurationType` | `single_split`, `multi_split`, `multiple_single_splits` |
| `AircoPlacementType` | `indoor_unit`, `outdoor_unit`, `power_source`, `drain_point` |
| `AircoOptionStatus` | `candidate`, `selected`, `rejected` |
| `AircoOptionFeasibility` | `pending`, `feasible`, `infeasible` |
| `AircoConnectionType` | `refrigerant`, `condensate`, `power` |
| `AircoConnectionStatus` | `unknown`, `proposed`, `plausible`, `needs_evidence`, `not_remotely_resolvable`, `approved` |
| `InstallationSiteVisitReason` | `power_uncertain`, `condensate_uncertain`, `route_uncertain`, `access_uncertain`, `construction_uncertain`, `customer_preference`, `other` |
| `InstallationProposalDelta` | `configuration`, `indoor_placement`, `outdoor_placement`, `refrigerant_route`, `condensate_route`, `power_route`, `cost` |

NL-labels (concept / verstuurd / …) horen in UI/resources, niet als DB-waarden.

## Geïmplementeerde dossiermigratie

De bestaande `intakes`-rij blijft het migratieanker en representeert de technische opname. De voorafgaande installatieaanvraag leeft in het bronsysteem; de opname bewaart een snapshot van de benodigde aanvraaggegevens en waar beschikbaar een externe aanvraagreferentie. Er wordt geen tweede installatielead-/CRM-flow in deze app gebouwd. `product_interests` hieronder staat daar los van en bevat alleen contactverzoeken over het product zelf.

| Tabel | Verantwoordelijkheid |
|-------|----------------------|
| `dossier_subjects` | Hiërarchische onderwerpen zoals gehele opname, ruimte, plaatsing of verbinding. |
| `dossier_records` | Waarneming of conclusie met waarde, actor/bron, vaststellingswijze, zekerheid, status en tijdstip. |
| `dossier_evidence_links` | Koppelt onderwerp/record aan bestaand antwoord, extern feit, upload, AI-run of bijdrage zonder broninhoud te kopiëren. |
| `contribution_tasks` | Afgebakende tekst-, foto- of documentopdracht voor klant/installateur, met doel, beslisgebied en lifecycle. |
| `dossier_decision_areas` | Status, blokkade, kostenrisico en volgende actie per technisch beslisgebied. |
| `airco_rooms` | Gewenste fysieke ruimtes, onafhankelijk van het aantal gekozen units. |
| `airco_placement_options` | Kandidaatpositie voor binnenunit, buitenunit, voedingsbron of afvoerpunt. Binnenunit vereist `airco_room_id`; buitenunit is gedeeld (geen ruimteeigendom). |
| `airco_installation_options` | Kandidaatconfiguratie met rang, bron, zekerheid en selectiestatus. |
| `airco_installation_option_placements` | Koppelt gebruikte posities aan één installatieoptie. |
| `airco_connections` | Koel-, condens- of stroomverbinding met eindpunten, segmentomschrijving, zekerheid en kostenimpact. Voor `refrigerant` geldt BL-102-cardinaliteit t.o.v. de installatieoptie. |
| `installation_outcomes` | Expliciete offerte-/plaatsingsuitkomst en privacyveilige tijd-, bezoek-, afwijkings- en montagefeedback. |

### Migratieregels

1. Voeg nieuwe tabellen/kolommen uitbreidend toe; verwijder of herinterpreteer geen historische template-/antwoordrecords.
2. Maak bewijslinks naar bestaande bronrecords. Kopieer foto-, register- of AI-inhoud niet naar een tweede JSON-waarheid.
3. `intakes.access_token` blijft als hoog-entropie lifecycle-anker bestaan; `customer_access_enabled=false` maakt installer-only-tokenroutes ontoegankelijk totdat een klanttaak wordt gestuurd.
4. `intake_follow_up_rounds/items` blijven werken en worden naar `contribution_tasks` gemapt.
5. `pipe_route_sessions/segments` blijven bestaan en zijn via een unieke nullable FK gekoppeld aan één `airco_connection`; zij zijn niet langer één globale route per opname.
6. Iedere tenantgebonden tabel bevat een ondubbelzinnige route naar `company_id`; positieve same-company- en negatieve cross-company-tests bewaken dit.
7. Een installateurscorrectie verwijdert de eerdere bron-/AI-conclusie niet; zij markeert de geselecteerde conclusie en bewaart de delta voor audit en metrics.

### Dossierrelaties

```mermaid
erDiagram
    intakes ||--o{ dossier_subjects : contains
    intakes ||--o{ dossier_records : records
    intakes ||--o{ contribution_tasks : assigns
    intakes ||--o{ dossier_decision_areas : evaluates
    intakes ||--o{ airco_rooms : contains
    airco_rooms ||--o{ airco_placement_options : offers
    intakes ||--o{ airco_installation_options : proposes
    airco_installation_options ||--o{ airco_connections : requires
    airco_connections ||--o| pipe_route_sessions : analyzes
    dossier_records ||--o{ dossier_evidence_links : supported_by
```

## Huidige tabellen (geïmplementeerd)

### `profielbeheer_cases`

Persoonlijke Profielbeheer-keten (BL-175), 1:1 gekoppeld aan een `intakes`-rij (template `profielbeheer`). Geen airco-dossier; wel hergebruik van intake/uploads voor foto’s.

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `intake_id` | FK unique → intakes | Cascade delete |
| `code` | string(64) unique | Persoonlijke URL `/profielbeheer/{code}` |
| `slug` | string(191) nullable unique | Feitenblad-slug (idempotent import) |
| `company_name` | string | |
| `website_url` | string nullable | Null → geen-website pad |
| `kvk_number` | string(32) nullable | |
| `place_id` | string nullable index | Google place_id (idempotent import) |
| `gbp_location_id` | string(64) nullable index | GBP listing id (`locations/{id}`); ≠ Places `place_id` |
| `gbp_performance_cache` | json nullable | Laatste maandtotalen (call/direction/website + optioneel vorige maand) |
| `gbp_performance_fetched_at` | timestamp nullable | Cache-tijd (TTL via `GBP_CACHE_TTL_HOURS`) |
| `entry` | string(16) | `mail` \| `brief` \| `website` |
| `case_status` | string(32) | o.a. `intake`, `active`, `terugbellen` |
| `profile_presence` | string(32) | `heeft_profiel` / `niet_geclaimd` / `geen_profiel` / `onbekend` |
| `is_claimed` | bool nullable | Uit feitenblad `geclaimd.waarde` |
| `verification_status` | string(32) | |
| `access_route` | string(64) nullable | Default `invite_manager` (config; legacy `request_access` blijft) |
| `trial_months` | tinyint nullable | Jamie 2, brief/schilders 0 |
| `accepted_at` | timestamp nullable | |
| `accepted_via` | string(32) nullable | `formulier` \| `aanvraag` |
| `terms_confirmed_at` | timestamp nullable | Bij brief-ja alleen voorwaarden |
| `aanvraag` | json nullable | naam/telefoon/keuze/at van QR-aanvraag |
| `fact_sheet` | json nullable | Ruwe feitenblad-snapshot |
| `confirmed_fields` | json nullable | Prefill + Klopt dit?-beslissingen |
| `access_status` | json nullable | |
| `website_pages` / `extraction_sources` / `profile_lookup_raw` | json nullable | |
| `has_search_console` / `has_analytics` | bool nullable | |
| `callback_requested_at` / `callback_payload` | | Belverzoek (Dagbord `open_callbacks`) |
| `tasks` | json nullable | Dagbord-taken (o.a. `create_profile` bij geen_profiel) |
| `timestamps` | | |

Zie [docs/profielbeheer.md](profielbeheer.md).

### `profielbeheer_gbp_oauth_credentials`

Agency OAuth voor Google Bedrijfsprofiel (BL-187). Eén rij `label=agency`.

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `label` | string(64) unique | Standaard `agency` |
| `google_account_email` | string nullable | Bijv. info@jpwebcreation.nl |
| `access_token` / `refresh_token` | text nullable | Laravel `encrypted` cast — nooit loggen of in git |
| `access_token_expires_at` | timestamp nullable | Auto-refresh via refresh_token |
| `scopes` | string nullable | o.a. `business.manage` |
| `connected_at` | timestamp nullable | |
| `timestamps` | | |

### `product_interests`

Zelfstandige publieke interesse-inzending voor een pilot of kennismaking met Digitale Opname. Dit is geen airco-aanvraag en de rij heeft daarom bewust geen `company_id`, `intake_id`, adres, IP-adres of technische dossierdata.

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `company_name` | string(120) | Organisatie van de prospect |
| `contact_name` | string(120) | Contactpersoon |
| `email` | string(254) | Antwoordadres |
| `phone` | string(40) nullable | Optioneel |
| `message` | text nullable | Optionele procesvraag/toelichting, max. 1.500 tekens via requestvalidatie |
| `notification_queued_at` | timestamp nullable | Interne mailmelding succesvol in de queue gezet |
| `expires_at` | timestamp index | Dagelijkse harde verwijdergrens, standaard na 365 dagen |
| `timestamps` | | |

Het publieke POST-pad is rate-limited en heeft een honeypot. Zonder geldige `PRODUCT_INTEREST_MAIL_TO`, of bij de `log`-mailer, blijft de rij bewaard maar wordt geen contactinhoud naar mail/log gestuurd. `product-interests:purge` verwijdert verlopen rijen dagelijks.

### `companies`

Tenantbron met UUID/slug, bedrijfsnaam, private logo-metadata en gecontroleerde primaire-, accent- en contrastkleur. Logo's staan op `MEDIA_DISK` onder `companies/{uuid}/branding/`.

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `embed_public_key` | string(64) nullable unique | Publieke sleutel voor het websiteformulier (`/embed/{key}`); CSPRNG, URL-safe; geen geheim |
| `embed_allowed_origins` | json nullable | Lijst hostnames (geen pad, geen wildcards); `www.`-variant expliciet opnemen |
| `embed_enabled` | boolean default false | Formulier aan/uit |
| `embed_daily_limit` | unsigned smallint default 20 | Max. nieuwe embed-opnames per kalenderdag; installateur stelt in (1–500) |

### `users` (bestaand)

Installateuraccounts met verplichte FK `company_id`; meerdere users kunnen bij hetzelfde bedrijf horen.

Privacy: `name`, `email`, `password` (hashed).

### `intake_templates`

Stabiele intaketypes (bijv. airco).

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `key` | string unique | Machinekey, bv. `airco` |
| `name` | string | Weergavenaam |
| `description` | text nullable | |
| `is_active` | boolean | Of nieuwe opnames dit type mogen kiezen |
| `timestamps` | | |

**Waarom:** scheidt het productconcept “Airco-opname” van concrete versies van de vragenlijst.

### `intake_template_versions`

Gepubliceerde of conceptversies van een template.

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `intake_template_id` | FK → templates, cascade | |
| `version` | unsigned int | Monotoon per template |
| `status` | string/enum | `draft` / `published` / `archived` |
| `published_at` | timestamp nullable | |
| `change_notes` | text nullable | Interne toelichting |
| `timestamps` | | |

Unique: `(intake_template_id, version)`.  
Index: `(intake_template_id, status)`.

**Regel:** na `published` mag de versie-inhoud (secties/vragen/opties/regels) niet meer wijzigen. Wijzigingen = nieuwe versie.

### `intake_sections`

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `intake_template_version_id` | FK, cascade | |
| `key` | string | Stabiel binnen versie, bv. `rooms` |
| `title` | string | |
| `description` | text nullable | |
| `sort_order` | unsigned int | |
| `is_repeatable` | boolean | Bijv. per binnenunit |
| `repeat_count_question_key` | string nullable | Vraag die het aantal herhalingen bepaalt |
| `timestamps` | | |

Unique: `(intake_template_version_id, key)`.

### `intake_questions`

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `intake_section_id` | FK, cascade | |
| `key` | string | Stabiel binnen versie |
| `type` | QuestionType | |
| `label` | string | |
| `help_text` | text nullable | |
| `photo_instructions` | text nullable | Alleen relevant bij `photo` |
| `is_required` | boolean | Basisverplichting (conditioneel via rules) |
| `sort_order` | unsigned int | |
| `validation_rules` | json nullable | Laravel-achtige regels / limieten |
| `meta` | json nullable | min/max, accept, max_files, … |
| `timestamps` | | |

Unique: `(intake_section_id, key)`.  
Index: `(intake_section_id, sort_order)`.

### `intake_question_options`

Keuze-opties voor single/multi choice.

| Kolom | Type |
|-------|------|
| `id` | bigint PK |
| `intake_question_id` | FK, cascade |
| `value` | string |
| `label` | string |
| `sort_order` | unsigned int |

Unique: `(intake_question_id, value)`.

### `intake_question_rules`

Conditionele zichtbaarheid / verplichting.

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `intake_question_id` | FK target, cascade | Vraag die beïnvloed wordt |
| `source_question_key` | string | Bronvraag (zelfde versie) |
| `operator` | RuleOperator | |
| `value` | json | Vergelijkingswaarde(n) |
| `effect` | RuleEffect | `show` of `require` |

Index: `(intake_question_id)`.

### `intakes`

Eén digitale technische opname. In de huidige implementatie bevat deze rij ook de snapshot van klant-/adresgegevens en de klanttoegang; er is geen aparte aanvraagentiteit.

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `uuid` | uuid unique | Stabiele interne referentie |
| `intake_template_version_id` | FK, restrict | Gepinde versie |
| `company_id` | FK → companies, restrict | Verplichte tenantgrens |
| `created_by` | FK → users, restrict | Installateur (bij embed: oudste user van de company) |
| `source` | IntakeSource | `installer` (standaard, ook bestaande rijen) of `embed` (websiteformulier) |
| `status` | IntakeStatus | |
| `workflow_mode` | ContributionMode | `customer`, `installer` of `hybrid` |
| `customer_name` | string | Privacy |
| `customer_email` | string | Privacy |
| `customer_phone` | string nullable | Privacy |
| `address_line` | string | Privacy |
| `address_postal_code` | string nullable | Privacy |
| `address_house_number` | unsigned integer nullable | Privacy; gestructureerde BAG-identiteit, nullable voor historische records |
| `address_house_number_addition` | string(20) nullable | Privacy; genormaliseerde huisletter/toevoeging voor exacte adresmatch |
| `address_city` | string nullable | Privacy |
| `access_token` | string(64) unique | Klantbearer-token (zie ADR-0002) |
| `customer_access_enabled` | boolean | Middlewarepoort; standaard uit voor installer-only en na afronding van gerichte klanttaken |
| `token_expires_at` | timestamp nullable | |
| `token_revoked_at` | timestamp nullable | |
| `internal_note` | text nullable | Alleen intern |
| `current_section_key` | string nullable | Wizard-cursor: huidige sectie |
| `current_question_key` | string nullable | Wizard-cursor: huidige vraag (BL-018) |
| `current_section_instance_key` | string nullable | Wizard-cursor: repeatable-instantie (`room-1`, …) |
| `progress_percent` | unsigned tinyint default 0 | Gecached |
| `is_demo` | boolean default false | Tijdelijke publieke demo-opname; mail/PDF uit, adresverrijking/AI mogen aan; index met tokenverval |
| `started_at` | timestamp nullable | Eerste klant- of installateursbijdrage |
| `completed_at` | timestamp nullable | |
| `reviewed_at` | timestamp nullable | |
| `reminder_sent_at` | timestamp nullable | BL-015: tijdstip van de (max. één) herinneringsmail |
| `completeness_snapshot` | json nullable | Momentopname bij afronding |
| `timestamps` | | |
| `deleted_at` | soft delete | |

Indexes: `status`, `created_by`, `customer_email`, `(status, created_at)`, `(company_id, status, created_at)`, `(is_demo, token_expires_at)`.

**Tokenstrategie:** zie ADR-0002. Token zit in URL en DB (hoge entropie); nooit in logs. De tokenwaarde alleen is niet genoeg: `EnsureCustomerIntakeAccess` vereist daarnaast actieve klanttoegang, een geldige vervaldatum en geen intrekking.

**Publieke demo-retentie:** iedere interactieve demosessie heeft een eigen herkenbare tijdelijke `companies`-/`users`-tenant. `intakes:purge-demos` force-deletet na de korte demo-TTL eerst de intake met alle gecascadeerde dossierobjecten en private media, en verwijdert daarna alleen een verweesde tenant waarvan zowel company-slug als user-e-mail aan het publieke demopatroon voldoen. Er zijn geen extra tabellen of zwakkere tenantregels voor demo’s.

### Centrale dossier- en bijdrageobjecten

| Tabel | Belangrijkste velden en invarianten |
|-------|-------------------------------------|
| `dossier_subjects` | `intake_id`, `company_id`, optionele `parent_id`, `type`, unieke `(intake_id,key)`, label en `meta`. Iedere bestaande opname krijgt bij migratie de root `survey`. |
| `dossier_records` | Onderwerp, `kind`, `key`, JSON-`value`, `actor_type/id`, `source_type/id`, `method`, `confidence`, `status`, `observed_at` en optionele `superseded_by_id`. Een correctie supersedeert de eerdere actieve record in plaats van haar te wissen. |
| `dossier_evidence_links` | Onderwerp, optionele record, polymorfe applicatiereferentie `evidence_type/evidence_id` en relatie (`supports`); bewaart geen kopie van foto-, antwoord- of broninhoud. |
| `contribution_tasks` | Onderwerp, optioneel legacy-`intake_follow_up_item_id`, doelgroep, type, prompt, beslisgebied, status, aanvrager, afrondende actor/tijd en `meta`. |
| `dossier_decision_areas` | Unieke `(intake_id,key)`, label, status, volgende actie, blocker, blocker-onderwerp, kostenrisico's, evidence-samenvatting en beoordelingstijd. |

Alle tabellen behalve de zuivere pivot dragen zowel `intake_id` als `company_id`. Services valideren dat gekozen onderwerpen, taken en airco-objecten bij dezelfde opname/tenant horen.

### Airco-opstellingen en verbindingen

| Tabel | Belangrijkste velden en invarianten |
|-------|-------------------------------------|
| `airco_rooms` | Gewenste ruimte met dossieronderwerp, unieke intake-key, naam, optioneel `name_source` (`installer` wint van `syncRooms`), `use_type` + optioneel `use_type_source` (installateur > klant > AI), volgorde, status, bron en optionele afmetingen in JSON `dimensions`. Vloeroppervlak via `length_m`+`width_m` óf betrouwbaar `area_m2` (+ `area_source`/`area_confidence`/`area_evidence`); `height_m` apart. Installateursmaten: `dimensions_source=installer` bij createRoom altijd en bij updateRoom alleen bij echte maatwijziging; `syncRooms` vult dan geen gaten vanuit antwoorden. Legacy `room-*`-instanties worden idempotent gemapt. |
| `airco_placement_options` | Optionele ruimte, dossieronderwerp, type, label/omschrijving, locatie-JSON, status, bron, zekerheid en kostenrisico's. |
| `airco_installation_options` | Label, configuratietype, rang, status (`candidate`/`selected`/`rejected`), haalbaarheid (`pending`/`feasible`/`infeasible`), optionele `infeasibility_reason`, samenvatting, kostenimpact, bron/zekerheid, maker en selectietijd. Single-split, multi-split en meerdere single-splits hebben server-side cardinaliteitscontrole. Selectie vereist `feasibility=feasible`. |
| `airco_installation_option_placements` | Pivot met rol/volgorde; een positie komt per installatieoptie maximaal eenmaal voor. |
| `airco_connections` | Installatieoptie, optionele concrete eindpunten, dossieronderwerp, type, status, lengteklasse, segmenten, obstakels, onzekerheden, kostenimpact, zekerheid, bron en integrale goedkeuring. Stroom zet `safety_check_required=true`. |

Iedere geselecteerde binnenpositie moet voor beslisgereedheid in een eigen koel- én condensverbinding voorkomen. Minimaal één stroomverbinding is vereist. `not_remotely_resolvable` stuurt het beslisgebied naar locatiebezoek; `unknown`/`needs_evidence` naar een gerichte aanvulling.

### `installation_outcomes`

Eén actuele uitkomst per opname: `result`, actieve installateur- en klantminuten, expliciet locatiebezoek, maximaal drie gecontroleerde `site_visit_reasons`, `quote_type`, montageverrassing/notitie, geselecteerde installatieoptie, gecontroleerde `proposal_delta`-codes en `installed_at`. Vrije notities worden niet als analyticsdimensie gebruikt.

### `intake_answers`

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `intake_id` | FK, cascade | |
| `question_key` | string | Verwijst naar key in gepinde versie |
| `section_instance_key` | string nullable | Bij repeatables: `room-1` |
| `value` | json | Genormaliseerde waarde |
| `prefill_source` | string nullable | Herkomst: o.a. `installer`, `pdok`, `epo`, `request_text` (sterk/lokaal uit openingszin), `ai_text` (catalogus-tekst-AI), `ai_photo` (foto-AI), legacy `ai`, `ai_text_suggestion` / `ai_photo_suggestion` (medium; legacy `ai_suggestion` = foto-suggestie), `derived_lxw` (m²/grootte uit L×B). De gepinde template bepaalt of een bronvraag zichtbaar blijft; legacy skiplijsten met alleen `ai` matchen ook `ai_text`/`ai_photo`. `null` bij normale klantinvoer. Zie [intake-engine.md § Prefill](intake-engine.md#prefill-van-bekende-gegevens-bl-016). |
| `fact_provenance` | string nullable | BL-136/138: `stated` / `inferred` / `unknown` — letterlijk gezegd vs. AI-aanname. |
| `fact_confidence` | unsignedTinyInteger nullable | BL-142: zekerheid 0–100 (genormaliseerd uit high/medium/low of 0.0–1.0). |
| `fact_evidence` | text nullable | BL-142: korte evidence-quote (voor stated: moet in brontekst staan). |
| `fact_source` | string nullable | BL-142: `klantantwoord` / `foto` / `afgeleid`. |
| `answered_at` | timestamp | |

Unique: `(intake_id, question_key, section_instance_key)`.  
Index: `(intake_id)`.

**Bewust niet genormaliseerd naar `question_id`:** keys blijven leesbaar in snapshots/rapporten; de versie is al gepind.

### `intake_external_facts`

Automatisch verzamelde feiten blijven gescheiden van klantantwoorden, zodat het dossier altijd laat zien waar een gegeven vandaan komt en wat nog gecontroleerd moet worden (ADR-0007).

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `intake_id` | FK, cascade | |
| `fact_key` | string | Stabiele machinekey, bv. `building_year` |
| `label` | string | Momentopname van leesbaar label |
| `value` | json | Gestructureerde waarde; mediafeiten bewaren ook `media_disk`/`media_path`/MIME/afmetingen, nooit bestandsbytes |
| `source` | string | Bronlabel, bv. `PDOK / BAG` of `PDOK Luchtfoto RGB` |
| `source_reference` | string nullable | BAG-identificatie of providerreferentie |
| `source_url` | text nullable | Controleerbare bron-URL |
| `confidence` | string | Huidig gebruikt o.a. `high`, `low`, `unknown`; bronservice bepaalt betekenis |
| `captured_at` | timestamp | Tijdstip waarop het feit is opgehaald |
| `timestamps` | | |

Unique: `(intake_id, fact_key, source)`. Index: `(intake_id, confidence)`.

BL-019 bewaart de WMS-luchtfoto als privaat bestand onder `intakes/{uuid}/external/pdok-aerial.jpg`; `aerial_image` bevat alleen opslagmetadata, WMS-laag, bbox en centrumcoördinaten. `HardDeleteIntake` verwijdert media uit externe feiten vóór de cascade-delete.

De BAG-woningtypeafleiding voegt geen schema toe. `building_type_inference` gebruikt dezelfde tabel en bewaart in `value`: templateoptie, leesbare afleidingsreden en aantal verblijfsobjecten. `source_reference` bevat het BAG-pand-ID, `source_url` de controleerbare pandquery en `source` is `PDOK / BAG pandgeometrie`. Het afgeleide antwoord blijft afzonderlijk in `intake_answers` staan met `prefill_source=pdok`.

BL-007 genereert voorstellen automatisch na eerste afronding en opnieuw na een afgeronde aanvullende ronde; er is geen handmatige genereerroute. De integrale AI-payload wordt niet in deze tabel opgeslagen: `ai_runs.input_hash` bewaart alleen de reproduceerbare hash. Voorstellen blijven `source=ai,status=proposed`; accept/dismiss door de installateur blijft de grens tussen voorstel en rapportwaardig aandachtspunt.

### `intake_uploads`

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `intake_id` | FK, cascade | |
| `question_key` | string | |
| `section_instance_key` | string nullable | |
| `intake_follow_up_item_id` | FK nullable, cascade | BL-027: foto of PDF bij een gerichte vervolgopdracht; `null` voor templatefoto's |
| `disk` | string | Waarde van `MEDIA_DISK` bij upload |
| `path` | string | Metadata-vrije dossier-JPEG (niet publiek voorspelbaar) |
| `analysis_path` | string nullable | Kleinere metadata-vrije JPEG voor externe vision |
| `analysis_mime_type` | string nullable | Altijd `image/jpeg` bij foto's |
| `analysis_size_bytes` | unsigned bigint nullable | |
| `analysis_checksum` | string nullable | SHA-256 van de analysekopie |
| `original_filename` | string | Alleen weergave |
| `mime_type` | string | Server-side gecontroleerd |
| `size_bytes` | unsigned bigint | |
| `checksum` | string nullable | Optioneel SHA-256 |
| `usability_verdict` | string nullable | BL-007: lokale fotokwaliteit-indicatie (`ok`/`too_dark`/`too_small`), `PhotoUsabilityVerdict`. Nooit blokkerend. |
| `content_assessment` | json nullable | BL-119: categorie-/inhoudsoordeel (`ok`/`wrong_subject`/`needs_clearer`/`not_assessed`) met expected/detected subject en klantmelding. |
| `assessment_status` | string nullable | BL-127/BL-134: pipeline-status `pending` / `assessed` / `heuristic_rejected` / `not_assessed` / `reused`. Poll stopt op terminaal. Legacy backfill-pending → `not_assessed`. |
| `assessment_source_upload_id` | FK nullable | Bij `reused`: bron-upload met dezelfde checksum + expected subject. |
| `assessment_attempts` | unsigned tinyint | Pipeline-dispatch marker (≥1 na `PhotoAssessmentLifecycle::dispatch`) + watchdog-pogingen (max via config). |
| `assessment_queued_at` | timestamp nullable | Start van huidige pending-wachttijd. |
| `sort_order` | unsigned int | |
| `timestamps` | | |
| `deleted_at` | soft delete | |

Index: `(intake_id, question_key)`.

Bestanden: privé disk, paden onder `intakes/{uuid}/…`. Telefoonoriginelen worden niet bewaard. Niet-beeld-PDF's hebben geen analysevariant. Geen publieke URL.

### `pipe_route_sessions` (BL-029, huidige backend)

Stateful synthese van één begeleide route. ADR-0012 vervangt de oorspronkelijke globale UI-aanname; iedere sessie kan uniek aan één concrete aircoverbinding zijn gekoppeld.

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `intake_id` | FK, cascade | Huidige koppeling aan opname |
| `airco_connection_id` | FK nullable, unique, cascade | Concrete koel-, condens- of stroomverbinding |
| `status` | PipeRouteStatus | `collecting`, `proposed`, `approved`, `rejected` |
| `confidence` | decimal(4,3) nullable | Synthesezekerheid 0..1 |
| `proposed_route` | json nullable | Gestructureerde voorgestelde route |
| `alternative_route` | json nullable | Alternatief |
| `uncertainties` | json nullable | Onzekerheden |
| `missing_checks` | json nullable | Ontbrekende controles |
| `next_photo_instruction` | text nullable | Eén gerichte volgende foto-opdracht |
| `approved_by` | FK users nullable | Installateursbeoordeling |
| `approved_at` | timestamp nullable | |
| `timestamps` | | |

Index: `(intake_id, status)`.

### `pipe_route_segments` (BL-029, huidige backend)

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `pipe_route_session_id` | FK, cascade | |
| `intake_upload_id` | FK nullable, null on delete | Bewijsfoto |
| `ai_run_id` | FK nullable, null on delete | Bijbehorende analyse |
| `sequence` | unsigned smallint | Volgorde |
| `label` | string nullable | Rol, bv. binnenwand/gevel/obstakel |
| `photo_usable` | boolean nullable | |
| `route_possible` | boolean nullable | |
| `confidence` | decimal(4,3) nullable | 0..1 |
| `analysis` | json nullable | Volledige gevalideerde segmentanalyse |
| `timestamps` | | |

Index: `(pipe_route_session_id, sequence)`.

### `intake_attention_points`

| Kolom | Type |
|-------|------|
| `id` | bigint PK |
| `intake_id` | FK, cascade |
| `source` | AttentionPointSource (`system`/`reviewer`/`ai`) |
| `code` | string nullable |
| `label` | string |
| `ai_confidence` | string nullable (`low`/`medium`/`high`) — machineleesbare zekerheid van een AI-voorstel |
| `evidence` | JSON nullable — maximaal tien `{source_type, reference}`-verwijzingen naar bestaande dossiercontext |
| `status` | string nullable — BL-007: AI-voorstellevenscyclus (`proposed`/`accepted`/`dismissed`), `AttentionPointStatus`. `null` voor system/reviewer (altijd gezaghebbend) |
| `is_resolved` | boolean |
| `resolved_at` | timestamp nullable |
| `resolved_by` | FK users nullable |
| `timestamps` | |

Uniek: `(intake_id, source, code)` voorkomt dubbele gecodeerde voorstellen bij gelijktijdige heranalyse. Bestaande dubbelen worden bij de hardeningsmigratie deterministisch geconsolideerd; een geaccepteerd/verwijderd besluit heeft daarbij voorrang op een open voorstel.

**Deployvoorwaarde voor `2026_07_25_160000_harden_ai_attention_points`:** stop vóór `php artisan migrate --force` alle queueworkers en blokkeer tijdelijk webwrites (onderhoudsmodus). De migratie consolideert eerst bestaande dubbelen en maakt daarna de unieke index; een nog draaiende oude worker kan anders precies tussen die stappen opnieuw een dubbel voorstel schrijven. Start pas na een geslaagde migratie de workers met de nieuwe releasecode.

### `intake_notes`

Interne notities van de installateur.

| Kolom | Type |
|-------|------|
| `id` | bigint PK |
| `intake_id` | FK, cascade |
| `user_id` | FK users, restrict |
| `body` | text |
| `timestamps` | |

### `intake_reviews`

Beoordeling na afronding (één actuele review per intake in MVP).

| Kolom | Type |
|-------|------|
| `id` | bigint PK |
| `intake_id` | FK unique, cascade |
| `reviewer_id` | FK users, restrict |
| `decision` | ReviewDecision |
| `site_visit_needed` | boolean |
| `enough_information` | boolean |
| `summary` | text nullable |
| `reviewed_at` | timestamp nullable |
| `timestamps` | |

### `intake_follow_up_rounds` (BL-027)

Genummerde aanvullende informatieronde na `need_more_info`.

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `intake_id` | FK, cascade | |
| `requested_by` | FK users, restrict | Installateur |
| `round_number` | unsigned tinyint | Monotoon per intake; standaard maximaal 3 |
| `purpose` | string | `follow_up` voor historie, `contribution` voor gerichte hybride taak |
| `status` | FollowUpRoundStatus | `open` / `completed` / `cancelled` |
| `return_status` | string nullable | Status waarnaar een gerichte klanttaak na afronding terugkeert |
| `sent_at` | timestamp | Beschikbaar via dezelfde klantlink |
| `completed_at` | timestamp nullable | |
| `timestamps` | | |

Unique: `(intake_id, round_number)`. Index: `(intake_id, status)`.

### `intake_follow_up_items` (BL-027)

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `intake_follow_up_round_id` | FK, cascade | |
| `type` | FollowUpItemType | `text`, `photo`, `document` of `choice` |
| `prompt` | text | Concrete vraag, foto- of documentopdracht; privacygevoelig |
| `response_text` | text nullable | Klantantwoord bij type `text`; privacygevoelig |
| `answered_at` | timestamp nullable | |
| `timestamps` | | |

Foto- en PDF-antwoorden staan in `intake_uploads` met `intake_follow_up_item_id`. Rapport en galerij tonen ronde en prompt als herkomst; `usability_verdict` blijft voor documenten `null`.

### `generated_reports`

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `intake_id` | FK unique, cascade | |
| `html` | longtext | HTML-rapportmomentopname (bron van waarheid) |
| `pdf_disk` | string nullable | BL-005: disk van de PDF (`MEDIA_DISK` bij generatie) |
| `pdf_path` | string nullable | BL-005: pad op disk (`intakes/{uuid}/reports/rapport.pdf`) |
| `pdf_generated_at` | timestamp nullable | |
| `meta` | json nullable | Compleetheidssamenvatting e.d. |
| `generated_at` | timestamp | |
| `timestamps` | | |

PDF is een afgeleid artefact (Dompdf, async); HTML heeft voorrang.

### `intake_activity_events` (lichtgewicht audit)

| Kolom | Type |
|-------|------|
| `id` | bigint PK |
| `intake_id` | FK, cascade |
| `actor_type` | string (`user` / `customer` / `system` / `embed`) |
| `actor_id` | nullable |
| `event` | string |
| `properties` | json nullable (geen ruwe tokens, geen bestandsbytes) |
| `created_at` | timestamp |

Index: `(intake_id, created_at)`.

BL-026 gebruikt deze tabel samen met bestaande intake-timestamps en relaties voor afgeleide productmetrics; er is bewust geen tweede analytics-tabel. `answer_saved` bewaart alleen `question_key` en `section_instance_key`, nooit de antwoordwaarde. De overige getelde klant-events zijn upload opslaan/verwijderen, vervolgtekst/-foto opslaan/verwijderen en hoofd-/vervolgronde afronden. Volledige definities: [metrics.md](metrics.md).

### Bewust niet in het schema

| Concept | Reden |
|---------|--------|
| Aparte installatie-`applications`-/leadstabel | De airco-aanvraag bestaat vóór deze app; `intakes` bewaart de benodigde snapshot. `product_interests` is uitsluitend een tijdelijk marketingcontact en geen installatieaanvraag/CRM-model. |
| `intake_participants` | Klantgegevens op `intakes` volstaan |
| Volledige event-sourcing | Te zwaar |

### `ai_runs` (Fase 6)

| Kolom | Type | Toelichting |
|-------|------|-------------|
| `id` | bigint PK | |
| `intake_id` | FK, cascade | |
| `upload_id` | FK nullable | BL-127: foto-run → `intake_uploads` (photo_quality / photo_assessment) |
| `type` | string | o.a. `summary`, `attention_points`, `photo_quality`, `photo_assessment`, `route_analysis`, `route_synthesis`, `dossier_synthesis` |
| `provider` | string | |
| `model` | string nullable | |
| `prompt_version` | string | |
| `provider_request_id` | string nullable | Provider completion-`id` (OpenRouter/OpenAI); BL-144 |
| `input_hash` | string(64) | |
| `output` | json nullable | |
| `status` | string | `pending` / `succeeded` / `partial` / `failed` / `skipped` |
| `error_message` | text nullable | Bij `partial`: samenvatting van afgewezen voorstellen; bij `skipped`: reden |
| `input_tokens` | unsigned integer nullable | Providerusage; geen promptinhoud |
| `output_tokens` | unsigned integer nullable | Providerusage; geen outputinhoud |
| `total_tokens` | unsigned integer nullable | Providerusage |
| `image_count` | unsigned small integer | Aantal beelden in de provider-call |
| `estimated_cost_cents` | unsigned integer nullable | Ceiling in hele centen (weergave/compat) |
| `estimated_cost_microcents` | unsigned bigint nullable | Fractionele kosten; 1 cent = 10_000 microcents |
| `started_at` / `finished_at` | timestamp nullable | |
| `timestamps` | | |

### `ai_traces` / `ai_trace_steps` (BL-116 + BL-125 + BL-132 + BL-144)

Volledige AI-ketenlogging (request → response → parse → dossier/restvragen) naast de compacte `ai_runs`. Zie [docs/ai.md § AI-traces](ai.md#ai-traces-bl-116--bl-125--bl-132--bl-140).

| Kolom (`ai_traces`) | Type | Toelichting |
|---------------------|------|-------------|
| `trace_id` | uuid UK | Publieke correlatie-ID |
| `intake_id` | FK nullable, **nullOnDelete** | Overleeft demo hard-delete |
| `intake_ref_id` | bigint nullable | Denormalised intake-id voor export/query na purge |
| `is_demo` | bool | Denormalised demo-flag |
| `request_id` | string nullable | Eerst HTTP/Livewire/`job:{id}`; na providerresponse completion-`id` |
| `provider_response_id` | string nullable | OpenRouter/OpenAI completion `id` (BL-132) |
| `ai_run_id` | FK nullable | Koppeling naar bestaande run |
| `upload_id` | bigint nullable | Foto-upload in dezelfde keten |
| `subject_type` / `subject_id` | string nullable | Kamer/onderdeel |
| `call_type` | string | o.a. `text_extraction`, `request_intent`, `photo_derive`, `photo_assess`, `follow_up_photo_subject`, `summary`, `attention_points`, `dossier_synthesis`, `route`, `route_review` |
| `status` | string | `pending` / `succeeded` / `failed` / `skipped` |
| `provider` / `model` / `model_parameters` | | Werkelijk gebruikte provider/model; parameters bevatten temperature/max_tokens/seed/response_format/schema |
| `prompt_version` | string nullable | |
| `correlation_id` / `parent_trace_id` | uuid nullable | Gedeelde uploadketen / escalatie-ouder |
| `fallback_used` / `retry_count` / `attempt` | | Queue-attempt (1-based) + retries (attempt−1) |
| `request_snapshot` / `photo_refs` | json nullable | Geredigeerd; foto-refs zonder base64 (wel filename) |
| `raw_response` | mediumtext nullable | |
| `finish_reason` | string nullable | Ook in export (BL-144) |
| `parsed_response` / `validation_errors` / `normalizations` / `field_outcomes` | json nullable | Normalizations: `{field, from, to, rule}` |
| `dossier_before` / `dossier_after` | json nullable | Compacte antwoordsnapshots |
| `remaining_questions_before` / `after` | json nullable | Zichtbare klantstappen |
| `persist_ms` / `network_upload_ms` / `queue_wait_ms` / `queued_at` / `preprocess_ms` / `provider_ms` / `process_ms` | | P2-fasen + queue-wacht; `queued_at` = dispatchtijdstip |
| tokens / `estimated_cost_cents` / `estimated_cost` | | Cents voor budget; `estimated_cost` decimal (provider `usage.cost`) |
| `error_message` / `started_at` / `finished_at` | | Bij `skipped`: reden |

`ai_trace_steps`: `step_key`, `sequence`, `payload`, `duration_ms`, `recorded_at` — o.a. `normalize`, `apply`, `customer_step` voor parallelle stromen via `AiTraceHandle::step()`.

`intake_uploads.processing_timings` (json nullable): `persist_ms`, `preprocess_ms`, `dossier_width`/`dossier_height`/`analysis_width`/`analysis_height`, optioneel `network_upload_ms` (client, via `AiTraceRecorder::recordNetworkUploadMs`) en `correlation_id`.

**Note:** `ai_runs.intake_id` blijft cascadeOnDelete (operationeel/idempotent; diagnostiek zit in traces).

## Cascadegedrag

| Ouder | Kind | On delete |
|-------|------|-----------|
| company | users/intakes | **restrict** |
| template | versions | cascade |
| version | sections | cascade |
| section | questions | cascade |
| question | options/rules | cascade |
| version | intakes | **restrict** (versie met opnames niet hard verwijderen) |
| intake | legacy records + dossiersubjects/-records/-bewijs/-beslisgebieden + bijdragentaken + airco-objecten + uitkomst | cascade |
| dossier subject | kindonderwerpen/records/bewijs | cascade |
| dossier record | bewijs | cascade; `superseded_by_id` wordt null |
| airco room | plaatsingsopties | cascade |
| airco installation option | pivot/verbindingen | cascade |
| airco placement option | pivot | cascade; verbindingseindpunt wordt null |
| airco connection | gekoppelde pipe-route-session | cascade |
| follow-up round | follow-up items | cascade |
| follow-up item | gekoppelde uploads/bijdragentaak | cascade |
| pipe-route session | pipe-route segments | cascade |
| upload / ai-run | gekoppeld route-segment | null on delete |
| user (created_by) | intakes | **restrict** |

Soft-deleted intakes: bestanden blijven tot daily `intakes:purge-deleted` (BL-009; default 30 dagen via `INTAKE_SOFT_DELETE_RETENTION_DAYS`).

## Privacygevoelige velden

| Gegeven | Locatie |
|---------|---------|
| Naam, e-mail, telefoon, adres | `intakes` |
| Afgeleide locatie-/gebouwgegevens, coördinaten, perceelreferentie | `intake_external_facts` |
| Vrije tekstantwoorden | `intake_answers.value` |
| Vervolgvragen en klantantwoorden | `intake_follow_up_items.prompt`, `response_text` |
| Foto’s (EXIF kan locatie bevatten) | `intake_uploads` + storage |
| Aangeleverde PDF-documenten | `intake_uploads` + storage |
| Interne notities | `intake_notes`, `intakes.internal_note` |
| Routevoorstellen, segmentanalyses en foto-instructies | `pipe_route_sessions`, `pipe_route_segments` |
| Technische waarnemingen, conclusies en bewijsrelaties | `dossier_records`, `dossier_evidence_links` |
| Plaatsingen, opstellingen en routes | `airco_placement_options`, `airco_installation_options`, `airco_connections` |
| Montagefeedback | `installation_outcomes.surprise_notes` |
| Rapport-HTML | `generated_reports.html` |
| Bedrijfs-/contactnaam, e-mail, telefoon en vrije toelichting van prospects | `product_interests` |

**Bewaartermijn:** actieve dossiers onbeperkt zolang account bestaat; na soft delete **30 dagen** hard purge inclusief beide beeldvarianten, aangeleverde documenten en rapport-PDF (`intakes:purge-deleted`, configureerbaar via `INTAKE_SOFT_DELETE_RETENTION_DAYS`). Publieke interesse-inzendingen worden zonder soft delete na standaard **365 dagen** verwijderd door `product-interests:purge` (`PRODUCT_INTEREST_RETENTION_DAYS`). Soft-delete-UI voor intakes volgt later; beide purge-jobs zijn actief. Geen echte klantdata in seeders/tests.

## Mermaid ER-diagram

```mermaid
erDiagram
    companies ||--o{ users : employs
    companies ||--o{ intakes : owns
    users ||--o{ intakes : creates
    users ||--o{ intake_notes : writes
    users ||--o{ intake_reviews : reviews

    intake_templates ||--o{ intake_template_versions : has
    intake_template_versions ||--o{ intake_sections : contains
    intake_sections ||--o{ intake_questions : contains
    intake_questions ||--o{ intake_question_options : has
    intake_questions ||--o{ intake_question_rules : has

    intake_template_versions ||--o{ intakes : pins
    intakes ||--o{ intake_answers : has
    intakes ||--o{ intake_external_facts : enriches
    intakes ||--o{ intake_follow_up_rounds : requests
    intake_follow_up_rounds ||--o{ intake_follow_up_items : contains
    intake_follow_up_items ||--o{ intake_uploads : receives
    intakes ||--o{ intake_uploads : has
    intakes ||--o{ intake_attention_points : has
    intakes ||--o{ intake_notes : has
    intakes ||--o| intake_reviews : has
    intakes ||--o| generated_reports : has
    intakes ||--o{ intake_activity_events : logs
    intakes ||--o{ ai_runs : has
    intakes ||--o{ dossier_subjects : structures
    dossier_subjects ||--o{ dossier_records : records
    dossier_subjects ||--o{ dossier_evidence_links : groups
    dossier_records o|--o{ dossier_evidence_links : supports
    intakes ||--o{ dossier_decision_areas : evaluates
    intakes ||--o{ contribution_tasks : assigns
    intake_follow_up_items o|--o| contribution_tasks : implements
    intakes ||--o{ airco_rooms : wants
    airco_rooms o|--o{ airco_placement_options : offers
    intakes ||--o{ airco_installation_options : proposes
    airco_installation_options ||--o{ airco_installation_option_placements : uses
    airco_placement_options ||--o{ airco_installation_option_placements : included
    airco_installation_options ||--o{ airco_connections : requires
    intakes ||--o| installation_outcomes : measures
    intakes ||--o{ pipe_route_sessions : analyzes
    airco_connections ||--o| pipe_route_sessions : details
    pipe_route_sessions ||--o{ pipe_route_segments : contains
    intake_uploads o|--o{ pipe_route_segments : evidences
    ai_runs o|--o{ pipe_route_segments : analyzes

    product_interests {
        bigint id PK
        string company_name
        string contact_name
        string email
        string phone
        datetime notification_queued_at
        datetime expires_at
    }

    companies {
        bigint id PK
        uuid uuid UK
        string slug UK
        string name
        string embed_public_key UK
        json embed_allowed_origins
        boolean embed_enabled
        int embed_daily_limit
    }

    intake_templates {
        bigint id PK
        string key UK
        string name
        boolean is_active
    }

    intake_template_versions {
        bigint id PK
        bigint intake_template_id FK
        int version
        string status
        datetime published_at
    }

    intake_sections {
        bigint id PK
        bigint intake_template_version_id FK
        string key
        boolean is_repeatable
    }

    intake_questions {
        bigint id PK
        bigint intake_section_id FK
        string key
        string type
        boolean is_required
        json validation_rules
    }

    intakes {
        bigint id PK
        uuid uuid UK
        bigint intake_template_version_id FK
        bigint company_id FK
        bigint created_by FK
        string source
        string status
        string workflow_mode
        string customer_name
        string customer_email
        string access_token UK
        boolean customer_access_enabled
        boolean is_demo
        timestamp reminder_sent_at
        json completeness_snapshot
    }

    intake_answers {
        bigint id PK
        bigint intake_id FK
        string question_key
        string section_instance_key
        json value
    }

    intake_external_facts {
        bigint id PK
        bigint intake_id FK
        string fact_key
        json value
        string source
        string confidence
        timestamp captured_at
    }

    intake_uploads {
        bigint id PK
        bigint intake_id FK
        string question_key
        string disk
        string path
        string analysis_path
        string mime_type
    }

    dossier_subjects {
        bigint id PK
        bigint intake_id FK
        bigint company_id FK
        bigint parent_id FK
        string type
        string key
    }

    dossier_records {
        bigint id PK
        bigint dossier_subject_id FK
        string kind
        string key
        string source_type
        decimal confidence
        string status
    }

    dossier_evidence_links {
        bigint id PK
        bigint dossier_subject_id FK
        bigint dossier_record_id FK
        string evidence_type
        bigint evidence_id
    }

    dossier_decision_areas {
        bigint id PK
        bigint intake_id FK
        string key
        string status
        string next_action
    }

    contribution_tasks {
        bigint id PK
        bigint intake_id FK
        bigint intake_follow_up_item_id FK
        string audience
        string type
        string status
    }

    airco_rooms {
        bigint id PK
        bigint intake_id FK
        bigint dossier_subject_id FK
        string key
        string name
        json dimensions
    }

    airco_placement_options {
        bigint id PK
        bigint intake_id FK
        bigint airco_room_id FK
        string type
        string status
    }

    airco_installation_options {
        bigint id PK
        bigint intake_id FK
        string configuration_type
        string status
        string feasibility
        string infeasibility_reason
        int rank
    }

    airco_installation_option_placements {
        bigint id PK
        bigint airco_installation_option_id FK
        bigint airco_placement_option_id FK
        string role
    }

    airco_connections {
        bigint id PK
        bigint airco_installation_option_id FK
        bigint from_placement_id FK
        bigint to_placement_id FK
        string type
        string status
    }

    installation_outcomes {
        bigint id PK
        bigint intake_id FK
        string result
        boolean site_visit_occurred
        json site_visit_reasons
        json proposal_delta
    }

    intake_reviews {
        bigint id PK
        bigint intake_id FK
        string decision
        boolean site_visit_needed
    }

    generated_reports {
        bigint id PK
        bigint intake_id FK
        longtext html
        string pdf_disk
        string pdf_path
        timestamp pdf_generated_at
    }

    pipe_route_sessions {
        bigint id PK
        bigint intake_id FK
        bigint airco_connection_id FK
        string status
        decimal confidence
        json proposed_route
    }

    pipe_route_segments {
        bigint id PK
        bigint pipe_route_session_id FK
        bigint intake_upload_id FK
        bigint ai_run_id FK
        int sequence
        json analysis
    }
```

## Seeddata

- 1 installateur (`test@example.com` of dedicated seeder-user)
- gepubliceerde airco-templateversies (v1–v9 historisch, v10 latest — gewenste ruimtes i.p.v. vooraf gekozen units)
- 1 open intake (`sent`)
- 1 gedeeltelijk ingevulde intake (`in_progress`)
- 1 afgeronde intake (`completed`) met veilige placeholder-uploads

Herhaalbaar, geen productie-overwrite.
