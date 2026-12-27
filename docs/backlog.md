# Backlog — Digitale Opname

> **Documentversie:** 5.51 · **Laatste update:** 2026-12-27 · Onderhoud: zie [AGENTS.md](../AGENTS.md)

De **enige backlog** van dit project: al het werk dat bewust niet in de afgeronde MVP-fasen 1–6 zit (zie `docs/implementation-plan.md`), plus nieuw ontdekt werk. Proces en statusregels: zie [AGENTS.md § Backlogproces](../AGENTS.md#backlogproces).
De MVP-bouwstenen staan historisch onder E1–E5. De productfase E6–E10 is op 2026-07-30 geïmplementeerd en volgt het [productmodel](product-model.md): één centrale technische opname na een bestaande aanvraag, meerdere bijdragers, beslisgereedheid en voor airco afzonderlijke koel-, condens- en stroomverbindingen.
Status: `backlog` · `ready` · `in_progress` · `done` · `dropped` — prioriteit: `high` · `medium` · `low`

**Leeswijzer:** scan de epictabel en de overzichtstabel hieronder; open daarna alleen de detailsectie van het item waaraan je werkt.

## Epics

### Geïmplementeerde dossierfase

| Epic | Naam | Resultaat |
|------|------|-----------|
| E6 | Centrale opname en beslisgereedheid | Eén technisch dossier met bewijs, herkomst, onzekerheden en beslisstatus per gebied; vragenlijstcompleetheid is alleen taakcompleetheid. |
| E7 | Klant-, installateur- en hybride bijdragen | De installateur kiest wie opneemt; zelf uitvoeren vereist geen klantlink; later kan altijd één afgebakende klanttaak worden gestuurd. |
| E8 | Airco-opstellingen en verbindingen | Gewenste ruimtes, kandidaatposities en installatieopties met afzonderlijke koel-, condens- en stroomroutes. |
| E9 | Automatisch vaststellen en uitzonderingen beoordelen | Bestaande bronnen en AI vullen het dossier; sterke afleidingen worden automatisch gebruikt en alleen beslissende uitzonderingen worden voorgelegd. |
| E10 | Aantoonbare tijd- en ritbesparing | Metingen op op-afstand-offerbaar, installateurstijd, klantinspanning, aanvullingsrondes, locatiebezoeken en montageverrassingen. |

### Geïmplementeerde MVP-fundering

| Epic | Naam | Historische functie |
|------|------|---------------------|
| E1 | Frictieloze basisflow | Betrouwbare klantwizard, uploads, omgevingen en eerste funnelmetrics. |
| E2 | Communicatie zonder handwerk | E-mail, herinneringen, afrondingssignaal en gerichte vervolgrondes. |
| E3 | Vraag minder, verzamel slimmer | Prefill, adaptieve vragen en openbare bronverrijking. |
| E4 | AI bespaart beoordeelwerk | Samenvatting, aandachtspunten, foto-afleiding en routebackend. |
| E5 | Bruikbaar dossier & klaar voor groei | PDF, tenancy, branding, demo, beheer en schaalbaarheid. |

BL-030 en BL-035 t/m BL-042 zijn in één uitbreidende implementatie geleverd. Hun eerdere afhankelijkheidsbanden blijven alleen in de detailsecties als historische ontwerpvolgorde herkenbaar. Open operationeel werk staat bij BL-001; S3-mediadisk (BL-013) is app-klaar en wacht op eventuele env-omschakeling; externe AI-activering is env-only (provider/key/featurevlaggen/budgetcaps) en is geen open implementatie-item (DPIA-procespoort verwijderd in BL-108).

## Overzicht

Geprioriteerd op totale installateurstijd, vermeden ritten, technische zekerheid en veilige stapsgewijze migratie. `done`/`dropped` staan zonder volgnummer.

**Nummering:** … **BL-187** Klantwizard lage landscape. **BL-188** Schildersdemo click-ID-brug. Nieuwe items starten bij BL-189.

| # | ID | Item | Epic | Status | Prioriteit | Band / afhankelijkheid |
|---|----|------|------|--------|------------|-------------------------|
| — | BL-188 | Schildersdemo: click-ID's via teruglink (consent-compliant) | E5 | done | high | 2026-12-27 · contract jpweb #185 · alleen schilders |
| — | BL-187 | Klantwizard: vraag bereikbaar op lage landscape (~844×390) | E1/E7 | done | high | 2026-12-27 · regressie na #348 · chrome in scroll |
| — | BL-186 | Schildersopname: branche-template + demo-flow (6 stappen) | E1/E5/E7 | done | high | 2026-12-27 · PR #345 + #347 + restpunten-polish |
| — | BL-185 | Profielbeheer publieke website-start `/profielbeheer/start` | E5 | done | high | 2026-12-11 · na BL-184 / jpwebcreation.nl-instroom |
| — | BL-184 | Profielbeheer round 10: joris_e2e + staging mail→info@ + send-mail workflow | E5 | in_progress | high | 2026-12-10 · na UX-hertoets 9 PASS / keten-test Joris |
| — | BL-183 | Profielbeheer UX round 8: geen_profiel toestemmingsvinkje + verificatievideo | E5 | done | high | 2026-12-10 · na BL-182 / besluit Joris 15:19 || — | BL-182 | Profielbeheer UX round 7: Beheerder-only, geen_profiel eigenaar-overdracht, hulpbalk ~80px, mail-links | E5 | done | high | 2026-12-10 · PR #334 · na BL-181 / besluit Joris + hertoets 6 |
| — | BL-181 | Profielbeheer UX round 6: hulpbalk dicht/padding, onbekend-wacht, timer 180s, Bel mij terug-link, review-rij | E5 | done | high | 2026-12-10 · PR #333 · na BL-180 / hertoets 5 FAIL |
| — | BL-180 | Profielbeheer UX round 5: sticky hulp, Weet-ik-niet-taak, wachttekst, claim-mail, plain URL | E5 | done | high | 2026-12-10 · PR #332 · na BL-179 / hertoets 4 FAIL |
| — | BL-179 | Profielbeheer UX round 4: help/belverzoek, onbekend, geen_profiel-taak, mails | E5 | done | high | 2026-12-10 · PR #331 · na BL-178 |
| — | BL-178 | Profielbeheer UX round 3: diensten/Klopt, access-mails, agreement, Jamie access_status | E5 | done | high | 2026-12-10 · PR #330 · na BL-177 |
| — | BL-177 | Profielbeheer: fresh pilots + Bibalie + access UX-hertest + mail-previews | E5 | done | high | 2026-12-10 · #328 follow-up · na BL-176 |
| — | BL-176 | Profielbeheer status.json: Bearer verplicht (geen publieke bedrijfs-PII) | E5 | done | high | 2026-12-10 · PR #328 · na BL-175 · zelfde token als import |
| — | BL-175 | Profielbeheer-keten: mail+brief entry, feitenblad-import, Klopt dit?/toegang/foto’s, trial per klant | E1/E5/E7 | done | high | 2026-12-10 · entry brief\|mail · `profielbeheer:import` + internal POST · zie `docs/profielbeheer.md` |
| — | BL-172 | Eenvoudige klantopname: aanvraagtekst → kamerfoto + gevelkant → buitenunit → meterkast → wensen; overige vragen installateur | E1/E3/E7 | done | high | airco v34 · ADR-0017 · prompt request-prefill-v16 · 2026-11-27 · PR #323 |
| — | BL-174 | Klantpagina “Dit hebben we gevonden” (luchtfoto, foto’s, bevindingen, correcties) + Versturen naar installateur | E1/E7 | done | high | airco v35 · prompt request-prefill-v17 · 2026-11-27 · gestapeld op PR #323 |
| — | BL-173 | Gevelrichting per ruimte uit BAG-pandcontour + dichtstbijzijnde straat (luchtfoto alleen visuele check) | E3/E9 | backlog | medium | na BL-172 (`room_facade_side`) |
| — | BL-169 | UX-review embed: stap 1 pandregel, Afronden, merk-radio, known-summary, postcode/autosave | E1/E7 | done | high | UX-review 13 nov staging embed · PR #322 · 2026-11-13 · parallel foto/bedankt + embed/koop-huur/kamers (BL-171/#320) |
| — | BL-171 | UX-review ≤8: embed-test/form (7), koop-huur+verhuurder (8), differs-link + Opgeslagen (9) | E1/E5/E7 | done | high | UX-review staging 13 nov · airco v33 · PR #320 · 2026-11-13 · was parallel als BL-169; hernummerd naar BL-171 |
| — | BL-168 | Verschilt per ruimte op zon: verdieping/glas in volgorde + Afronden-terugsprong | E1/E7 | done | high | na BL-164/#315 · klant-hertest 13 nov embed 2037GR 273 · prod v1.4.97 · PR #318 · 2026-11-13 · was parallel als BL-165; embed-test behield BL-165 via #317; coëxisteert met BL-166/#316 + BL-167/#319 |
| — | BL-167 | Klantwizard: intro + demobanner alleen op eerste stap + known-summary | E1/E7 | done | high | na BL-164 · parallel #316/#318 · PR #319 · 2026-11-13 |
| — | BL-166 | Klant-hertest 13 nov: bedankscherm, bedrijfspand, teksten, huur-verhuurder (airco v32) | E1/E7 | done | high | na BL-164 · staging embed-wizard hertest 13 nov · PR #316 · 2026-11-13 |
| — | BL-165 | Embed-test: installateursvriendelijke introtekst (geen sleutel/iframe-src/frame-ancestors) | E1/E5 | done | medium | na BL-153/160 · staging `/embed-test` · PR #317 · 2026-11-13 |
| — | BL-164 | Voortgang % springt niet naar ~97% vóór kamerfoto’s (Verschilt per ruimte / stale knownStepKeys) | E1/E7 | done | high | na BL-163/#314 · klanttest embed 2037GR 273 · 3 kamers differs · PR #315 · 2026-11-13 |
| — | BL-163 | Klanttest run 3: oppervlak-getal, overall kamernummering, geen Vraag N, Vorige zonder klembord | E1/E7 | done | high | klanttest 11 nov run 3 · PR #314 · 2026-11-13 · was parallel als BL-161; outdoor/#312 behield BL-161, differs/#313 → BL-162 |
| — | BL-162 | Verschilt per ruimte: per-kamer verdieping/zon + werkende Afronden-links | E1/E7 | done | high | klanttest 11 nov run 3 · PR #313 · 2026-11-11 · parallel als BL-161 met #312 |
| — | BL-161 | Klanttest ronde 3: outdoor-drempel soepeler + meterkast-extra na Toch doorgaan echt weg | E1/E4/E7 | done | high | na BL-158/#310 · klanttest 11 nov ronde 3 · outdoor-assessment-v9 · PR #312 · 2026-11-11 
| — | BL-160 | Embed: huisnummer tekstveld + adresbevestiging + iframe auto-resize / geen mobiele overflow | E1/E5 | done | high | klanttest 11 nov punten 8–9 · PR #311 · 2026-11-11 · was parallel als BL-158 |
| — | BL-159 | Klanttest 11 nov: zon/glas-tekst, leidinguitleg, embed-toestemming één keer + teller | E1/E7 | done | high | 2026-11-11 · PR #309 · airco v31 · was parallel als BL-156 |
| — | BL-158 | Buitenunit-fototip + drempel; meterkast-extra na Toch doorgaan; jargon uit klantweergave | E1/E4/E7 | done | high | klanttest 11 nov ronde 2 · airco v30 · PR #310 · 2026-11-11 |
| — | BL-157 | Foto-flow: Toch doorgaan écht door + sticky override-keuze (geen stille Volgende) | E1/E7 | done | high | klanttest 11 nov · foto-flow · PR #308 · 2026-11-11 · was parallel als BL-156 |
| — | BL-156 | Embed/klantwizard: energielabel tonen + soft melding bij geen label/EP-fout | E1/E2/E7 | done | high | na BL-154 · klanttest 11 nov · PR #307 · 2026-11-11 |
| — | BL-155 | Klantwizard: ruimte-eyebrow zonder verdieping + aaneengesloten teller (geen gaten) | E7 | done | high | na BL-153 · staging 390 Joris · PR #306 · 2026-11-11 |
| — | BL-154 | Embed BAG-verrijking: geen stil Onbekend; 2037GR 273 vult straat/plaats/bouwjaar/type | E1/E2 | done | high | na BL-152/153 · staging bug Joris · PR #305 · 2026-11-11 |
| — | BL-151 | Embed-formulier PR1: datamodel + bedrijfsinstellingen (sleutel/domeinen/limiet/snippet) | E1/E5 | done | high | A · PR #300 · 2026-11-09 · volgt BL-152/153 |
| — | BL-152 | Embed-formulier PR2: publieke GET/POST + beveiliging + CreateIntake zonder AI | E1/E2/E5 | done | high | na BL-151 · PR #301 · 2026-11-09 · frame-ancestors / limiet / honeypot / dedup |
| — | BL-153 | Embed-formulier PR3: AI-trigger bij klantstart + dashboardbadge + docs/staging | E3/E4/E5 | done | medium | na BL-152 · PR #302 · 2026-11-09 · zie docs/plans/embed-form.md |
| — | BL-150 | Publieke demo leftovers: nieuwe demo bij actieve sessie, login-verlopen, geen stille aanvraagtekst | E5 | done | medium | A · bij BL-001/066/091 · Notion QA 24 sep #5/#9 + 8 okt P2 · 2026-10-09 · PR #177 |
| — | BL-148 | Tekstinterpretatie terug naar het AI-model (geen regex/keywords in productie) | E3/E4/E9 | done | high | ADR-0016 · evaluatieset · PR #173 · 2026-10-09 |
| — | BL-149 | Klantwizard: around_house verbergen + maten L×B+m² op één scherm | E1/E7 | done | high | Notion #14 punten 2/3 · airco v28 · rest van #171 · PR #176 |
| 1 | BL-147 | UX-pakket werkplek/klantkant: layout/a11y + UX-uitkomst 8 okt (tekst/gedrag) | E6/E7 | in_progress | low | Notion #15/#16 (QA 8 okt) · PR #168 + rest na merge · open Joris-vragen zie detail |
| — | BL-145 | Klanttaken bundelen in conceptlijst + neutrale meterkasttekst (geen installateurstekst) | E7 | done | high | na BL-100/107 · Notion P2 test4/codeonderzoek-4 · 2026-10-04 |
| 1 | BL-144 | AI-trace gaps: provider_request_id, skip-runs, seed/queued_at, export finish_reason | E4/E5 | in_progress | high | na BL-125/132/133 · intakes 76–78/94–95 · rebase main@ba83825 |
| — | BL-143 | Upload vast na 503 op Livewire-update + grote progressive JPEG | E1/E7 | done | high | na BL-128 · prod intakes 94/95 · staging 78/80/81/92 · PR #140 |
| — | BL-142 | Prefill: confidence % + stated-quote; geen onbevestigde buren/cooling als feit | E3/E4/E9 | done | high | na BL-136 · intakes 78/84 · request-prefill-v10 · PR #143 |
| — | BL-141 | PHP memory_limit 256M (web+CLI) + 12 MP normalize-piektest | E1 | done | medium | A · hosting · na BL-106 · Hoasted PMEM 512 MB · PR #146 |
| — | BL-140 | Wizard: sticky step-id na kamernaam-autosave (geen Volgende-blokkade) | E1 | done | high | na BL-131 · Notion P1 intake 84/92 · PR #142 |
| — | BL-139 | Hertest 4 okt P2/P3: photo override + AI-voorstel + drain/around_house/progress | E1/E2/E4 | done | high | na BL-130/137 · airco v25 · prod 94/95 · PR #144 |
| — | BL-138 | AI: Gemini json_object + connections partial + attention_points model/truncated | E4/E9 | done | high | prod intake 94/95 · PR #139 · na BL-135 · main@b264e11 |
| 1 | BL-137 | Staging-retest: geen extra wand/deur-foto bij bruikbaar overzicht + stappenreductie | E1/E4 | in_progress | high | na BL-129/133 · airco v24 · main@24b7892 |
| 1 | BL-134 | Hotfix: legacy photo-assessment pending niet herqueuen / geen AI op submitted | E4 | in_progress | high | prod v1.4.0 · na BL-127 · rebase main@2d0871e |
| 1 | BL-117 | Installateur kan technisch open punt afhandelen vanuit de survey-werkplek | E7/E8 | backlog | high | na PR #115 · show/rapport `*_open` |
| — | BL-136 | Prefill-provenance + aannames in dossier | E3/E4/E9 | done | high | na BL-122/116 · PR #123 |
| — | BL-135 | AI: strikte dossiersynthese-output + partial accept + fractionele budgetteller | E4/E9 | done | high | na BL-109 · staging 76/77/run-243 · PR #123 |
| — | BL-133 | Staging AI-trace fixes: fusebox empty_module_space, glas/glazing, prefill, correlation | E3/E4/E9 | in_progress | high | AI/foto · na BL-126/127 · intakes 76–78 · airco v23 · PR #135 |
| — | BL-132 | AI-trace velden: provider response id, cost, queue wait, GPS-redactie | E4/E5 | done | high | AI/ops · na BL-125 · PR #136 |
| — | BL-131 | Wizard: stabiele stap-id + scoped foto-feedback (geen stale hints) | E1/E4 | done | high | na BL-121 (#124) · queue/poll intact · PR #129 |
| — | BL-130 | Follow-up: mismatch-override, klantcopy, review per ronde, reassessment | E1/E4/E7 | done | high | na BL-123 · case 81b · PR #125 |
| — | BL-129 | Klant-UX review v1.3.0: bedankt, foto-feedback, één voortgang, known-data, closing | E1/E5/E7 | done | high | na BL-124 · airco v22 · views/tekst · PR #134 |
| — | BL-128 | Grote telefoonfoto: inactiviteit-timeout + client-downscale + 8 MB + lege-200-retry | E1/E7 | done | high | A · na BL-124/127 · staging intake 78 · PR #131 |
| — | BL-127 | Foto-assessment: terminale status, soft-timeout, ai_runs.upload_id, watchdog | E4 | done | high | na #124 · staging intake 78 · PR #133 |
| — | BL-126 | Prompt/vision quality: route-categorie, ownership, kamernamen, free_group/glas | E3/E4/E9 | done | high | AI/foto · na BL-119/122 · PR #126 |
| — | BL-125 | AI-trace retentie na demo-purge, export, request_id, PDF-downscale | E4/E5 | done | high | AI/ops · na BL-116 · demo-purge · PR #130 |
| — | BL-124 | Form robustness: adresvalidatie, matenscherm L+B, optionele route-/afvoerfoto, upload-timeout | E1/E3/E7 | done | high | A · klanttest P1/P3 · airco v21 · PR #127 |
| — | BL-123 | Staging-retest: voortgang 100%, Volgende-mismatch, follow-up wrong_subject | E1/E4/E7 | done | high | na #115–#120 · case 80/81b · PR #121 |
| — | BL-122 | Soft catalogus-prefill: lange evidence / kapotte fill dumpt niet alles | E3/E9 | done | high | regressie case 81 · PR #120 · na BL-118/120 |
| — | BL-120 | Klanttest P2: voortgang, uploadfases, je-vorm (airco v20) | E1/E5/E7 | done | high | klanttest 2 okt P2 · PR #118 · na BL-119 |
| — | BL-119 | Klanttest 2 okt P1: foto-stelligheid, interne AI-velden, verkeerde-fotofeedback | E4/E7/E9 | in_progress | high | AI/foto · na BL-118 · airco v19 · PR #119 |
| — | BL-121 | Wizard fotobeoordeling async (queue ai-photo, 503-fix) | E4 | done | high | AI/foto · incident 3 okt 2026 · PR #124 |
| — | BL-118 | Klanttest 2 okt: foto-first, extractiedekking, kamernamen | E3/E9 | done | high | F · bij BL-064/098/101 · na BL-116 · airco v18 · PR #116 |
| — | BL-116 | AI-trace logging + P2 upload/analyse-timings (klanttest 2 okt) | E4/E9 | in_progress | high | AI · stap 1 herstelvolgorde · bij BL-028/104/109 · PR #117 |
| — | BL-116 | Technische beslissingen uit klantvragen (pomp/route/boringen/stroom) | E3/E7 | done | high | klanttest 2026-10-02 P0 · airco v17 · PR #115 |
| — | BL-115 | Gebruikte/ongeldige klantlink: NL-pagina i.p.v. kale 404 | E7 | done | medium | UX · bij BL-038/066 · demo-walk 24 sep |
| — | BL-114 | Sticky Volgende stap onderschept geen klikken eronder | E6 | done | medium | UX · bij BL-053/054 · demo-walk 24 sep |
| — | BL-113 | Nederlandse foutpagina’s 403/405/419/500/503 | E5 | done | medium | A · UX · bij BL-066/092 · demo-walk 24 sep |
| — | BL-112 | Aanspreekvorm je consistent (klant + installateur) | E5 | done | medium | UX/taal · bij BL-052 · demo-walk 24 sep |
| — | BL-111 | AI-voorstel-fout in foutstijl (niet groen) + BL-109 afronden | E9 | done | high | AI/UX · bij BL-109 · demo-walk 24 sep |
| — | BL-110 | Ruimtematen blijven bewaard na opslaan + herladen | E8 | done | high | A · syncRooms · demo-walk 24 sep · hoogste prio |
| — | BL-109 | Dossiersynthese: enum-normalisatie + volledige validatiefouten in ai_runs | E9 | done | high | AI · bij BL-041/108 · staging intake 63 · PR #111 |
| — | BL-108 | DPIA-/privacytoets-poort voor AI verwijderd | E4 | done | high | A · product/AI · bij BL-006/020/041/049 |
| — | BL-107 | App-huisstijl volgens productmockups + rustiger werkplek, Vraag de klant in één klik | E5/E6 | in_progress | high | UX/visueel · bij BL-043/053/099/100 |
| — | BL-106 | `public/.user.ini`: `memory_limit=512M` persist in git | E1 | done | medium | A · hosting/deploy · bij BL-003 · PR #109 |
| — | BL-105 | Publieke XML-sitemap + robots.txt-verwijzing | E5 | done | medium | A · SEO/marketing · bij BL-043 · PR #108 |
| — | BL-103 | Technische configuratie eerst, klantvoorkeur pas na haalbaarheidscheck | E7/E8 | done | high | na BL-102 · bij BL-038/039 · ADR-0012 · PR #107 |
| — | BL-104 | Dev: AI-invoer van Nieuwe opname veilig testen en verklaren | E3/E5 | done | medium | dev/QA · bij BL-028/064/065/093/098 · PR #105 |
| — | BL-100 | Opnamewerkplek: vooraf ingevulde klanttaak vanuit ieder onderdeel | E7 | done | high | opname-UX · na BL-099 · bij BL-038/061/062/089 · PR #106 |
| — | BL-102 | Ruimtecentrische binnen-/buitenunitkoppeling met juiste cardinaliteit | E8 | done | high | airco-configuratie · ADR-0012 · bij BL-039/040/060 · PR #104 |
| — | BL-101 | Ruimteoppervlakte: L×B óf betrouwbaar m², hoogte apart | E3/E7/E9 | done | high | ruimtegegevens · bij BL-074/079/098 · PR #103 |
| — | BL-099 | Opnamewerkplek: `Alle onderdelen` vervangt dubbele open-puntenlijsten | E6 | done | high | opname-UX · bij BL-053/055/056/084/086 · PR #102 |
| — | BL-098 | Openingszin: herhaalde kamers naar catalogus-AI + naam per type | E3/E9 | done | high | F · bij BL-048/064 |
| — | BL-097 | Create: browser-autofill mag adreszoekstatus niet laten hangen | E3 | done | high | A · product/UX · bij BL-033/080 |
| — | BL-096 | Browser-testspeelboek voor visuele agent-QA | E1/E5 | done | medium | A · docs/QA |
| — | BL-095 | Demo-welkom: korte uitleg hoe de app helpt | E5 | done | high | A · product/demo/UX |
| — | BL-094 | Create: dicteerknop spraak→tekst bij AI-beschrijvingsveld | E3/E5 | done | medium | A · product/UX · bij BL-093 |
| — | BL-093 | Create: AI vult vragen in via één beschrijvingsveld | E3/E5 | done | high | A · product/UX |
| — | BL-092 | HTTP 5xx/503-logging voor staging/production-debug | E5 | done | high | A · operationeel |
| — | BL-091 | Demo: opslaan op dossierdetail mag niet naar login/404 | E5 | done | high | A · product/demo |
| — | BL-084 | Opnamedetail: open punten direct aanklikbaar + volgende open punt | E6 | done | high | detailpagina-UX |
| — | BL-085 | Lege "AI-voorgestelde aandachtspunten" niet als dode sectie | E4 | done | medium | detailpagina-UX |
| — | BL-086 | Opnamedetailpagina herstructureren rond "wat nu te doen" | E6 | done | medium | detailpagina-UX |
| — | BL-087 | Actiegerichte contactgegevens (bellen/mailen/kaart) | E6 | done | medium | detailpagina-UX |
| — | BL-088 | Eén heldere aandachtspunten-sectie i.p.v. twee | E4 | done | medium | detailpagina-UX |
| — | BL-089 | Fotokwaliteitswaarschuwing → 1-klik klanttaak | E7 | done | medium | detailpagina-UX |
| — | BL-090 | Rapport lichter op detail + PDF-statusfeedback | E6 | done | low | detailpagina-UX |
| — | BL-035 | Centrale dossierkern en migratiebrug | E6 | done | high | N (done) |
| — | BL-039 | Airco: ruimtes, plaatsingsopties en installatieopties | E8 | done | high | P (done) |
| — | BL-036 | Beslisgereed installateursdossier en volgende acties | E6 | done | high | N (done) |
| — | BL-037 | Installateur voert opname volledig zelf uit | E7 | done | high | O (done) |
| — | BL-038 | Afgebakende klanttaken en hybride workflow | E7 | done | high | O (done) |
| — | BL-049 | Contextgebonden foto’s en technische notities | E7 | done | high | O (done) |
| — | BL-040 | Koel-, condens- en stroomverbindingen + routebrug | E8 | done | high | P (done) |
| — | BL-041 | AI-synthese, gerichte vervolgtaken en uitzonderingsreview | E9 | done | high | Q (done) |
| — | BL-042 | Uitkomstmetrics en montagefeedback | E10 | done | medium | R (done) |
| — | BL-030 | Foto-varianten: dossier + AI-analyse (JPEG, tokens/storage) | E9 | done | high | H (done) |
| ∥ | BL-001 | Demo-versie van de app | E5 | in_progress | medium | A · operationeel |
| — | BL-043 | Publieke productfunnel en interesse-CTA | E5 | done | medium | A (done) |
| — | BL-044 | Hervatbare MySQL-dossiermigratie | E5 | done | high | deployherstel (done) |
| — | BL-045 | Eenvoudige installateurstaal op de productfunnel | E5 | done | medium | A (done) |
| — | BL-046 | Brede productbelofte op de productfunnel | E5 | done | medium | A (done) |
| — | BL-050 | Productfunnel in JPWebcreation-huisstijl | E5 | done | medium | A (done) |
| — | BL-051 | Demo-PDF op aanvraag als lead | E5 | done | medium | A (done) |
| — | BL-066 | Demo beëindigen: bevestiging + verlopen-pagina | E5 | done | high | A · product/demo/UX |
| — | BL-067 | Demo-rolkeuze: installateur primair | E5 | done | high | A · product/demo/UX |
| — | BL-068 | Demo-create: geen ‘mailen’ als mail uit staat | E5 | done | high | A · product/demo/UX |
| — | BL-069 | Geen vragenlijst-100% als ‘opname compleet’ | E6 | done | high | A · product/demo/UX |
| — | BL-070 | Demo-tour: één progressielaag | E5 | done | medium | A · product/demo/UX |
| — | BL-071 | Rest-UI op language.md | E5 | done | high | A · product/demo/UX |
| — | BL-072 | Production-release van Unreleased | E5 | done | medium | A · operationeel (done) |
| — | BL-073 | Demo trial-killers: klantlink NL, geen Voorbeeldklant, eerlijke voortgang | E5 | done | high | A · product/demo/UX |
| — | BL-074 | Offerte-kritisch bewijs na installateurstrial (meterkast, fase, stopcontacten, rondom huis, kruipruimte, vloerisolatie, maten) | E3/E7/E9 | done | high | product · airco-pad |
| — | BL-075 | Demo-voorbeelddossier mag live PDOK-luchtfoto niet verbergen | E5 | done | high | A · product/demo |
| — | BL-076 | Demo-banner: installateurstaal i.p.v. featuresheet | E5 | done | high | A · product/demo/UX |
| — | BL-077 | Meterkastfoto vóór vrije-groepvraag (geen ja/nee zonder foto) | E3/E5 | done | high | product · airco-pad |
| — | BL-078 | Demo-klantpad: volledige airco-wizard i.p.v. 2-vragen-allowlist | E5 | done | high | A · product/demo |
| — | BL-079 | Werkplek: één L×B×H-formulier per ruimtekaart | E7 | done | high | O · bij BL-059 |
| — | BL-080 | Create-form: adres zonder chrome + compact prefill + geen demo-mail in UI | E3/E5 | done | high | A · product/UX |
| — | BL-081 | Werkplek-copy: binnen-/buitenunit i.p.v. plekken/posities | E7 | done | high | O · bij BL-053/059 |
| — | BL-082 | Installateurstaal: multi-split/singles + Notitie + demo-chrome + airco v14 | E5/E7 | done | high | A · product/UX |
| — | BL-083 | Werkplek ruimtekaart: geen herhaalde naam/type + korte copy | E7 | done | high | O · bij BL-079/081 |
| — | BL-052 | Gecontroleerd eenvoudig Nederlands in de app-UI | E5 | done | medium | A (done) |
| — | BL-053 | Mobiele werkplek: acties eerst, info dicht | E5 | done | high | O · bij BL-037 |
| — | BL-054 | Sticky CTA = echte handeling | E5 | done | high | O · bij BL-053 |
| — | BL-055 | Open punten tikken door naar werkblok | E5 | done | high | O · bij BL-054 |
| — | BL-056 | Sticky/open punten inkorten + mobiele volgorde | E5 | done | high | O · bij BL-054 |
| — | BL-057 | Bewijsfoto’s bij het object | E5 | done | medium | O · bij BL-049/053 |
| — | BL-058 | Licht afronden na voorstelgoedkeuring | E5 | done | medium | O · bij BL-054 |
| — | BL-059 | Ruimtes bewerken na aanmaken | E7 | done | high | O · bij BL-037/054 |
| — | BL-060 | Plaatsingen bewerken na aanmaken | E8 | done | high | O · bij BL-039/054 |
| — | BL-061 | AI-uitzondering → 1-klik klanttaak | E7 | done | high | O · bij BL-038/041 |
| — | BL-062 | Open punt / foto → vraag klant | E7 | done | high | O · bij BL-054/049 |
| — | BL-063 | Openingszin: buitenunitplek + koel-synoniemen | E3 | done | high | F · bij BL-048 |
| — | BL-064 | AI-prefill tegen volledige vraagenset | E3 | done | high | F · ADR-0013 · bij BL-048/063 |
| — | BL-065 | Herbeoordeling prefill bij nieuwe context | E3 | done | high | F · ADR-0014 · bij BL-064 |
| — | BL-047 | Gestructureerde adresregistratie en BAG-herstel | E3 | done | high | F (done) |
| — | BL-048 | Openingszin hergebruiken en broninformatie terugbrengen | E3 | done | high | F (done) |
| — | BL-013 | S3 als mediadisk | E5 | done | low | I · operationeel |
| — | BL-029 | Begeleide leidingroute volgens één globale routeflow | E4 | dropped | high | Vervangen door ADR-0012 / BL-040; backend blijft |
| — | BL-034 | Splitconfiguratie als installateursaandachtspunt | E4 | done | medium | H (done) |
| — | BL-033 | Postcode-eerst adresaanvulling bij nieuwe opname | E3 | done | high | F (done) |
| — | BL-012 | Multi-accountplatform voor installatiebedrijven | E5 | done | high | I (done) |
| — | BL-031 | White-label branding uit installateurslogo | E5 | done | high | I (done) |
| — | BL-032 | Modern, strak en Apple-achtig productdesign | E5 | done | high | I (done) |
| — | BL-028 | Dev-admin: staging-inzage in dienststatus en opname-data | E5 | done | medium | I (done) |
| — | BL-020 | Foto-gedreven afleiding en adaptieve vervolgvragen | E4 | done | medium | H (done) |
| — | BL-019 | Afleiden uit adres en openbare bronnen (luchtfoto, BAG) | E3 | done | medium | F (done) |
| — | BL-026 | Kernmetrics voor frictie en dossierbruikbaarheid | E1 | done | medium | M (done) |
| — | BL-027 | Gerichte aanvullende-informatieronde na beoordeling | E2 | done | high | L (done) |
| — | BL-025 | Wizard-responstijd: dubbele queries per Livewire-request terugdringen | E1 | done | low | J (done) |
| — | BL-006 | Externe LLM-provider (clientlaag; activering via env + key) | E4 | done | medium | H (done) |
| — | BL-007 | AI-uitbreidingen: attention points, fotokwaliteit, accepteren/verwijderen | E4 | done | low | H (done) |
| — | BL-022 | Voortgang en "ontbreekt nog" kloppend en klikbaar maken | E1 | done | medium | J (done) |
| — | BL-023 | Eén tik minder per vraag: automatisch door na eenduidige keuze | E3 | done | medium | J (done) |
| — | BL-021 | Foto's: meerdere tegelijk uploaden en galerijkeuze niet blokkeren | E1 | done | high | J (done) |
| — | BL-024 | Leesbaar dossier: vraaglabels i.p.v. keys in installateursweergave | E5 | done | low | K (done) |
| — | BL-014 | Afrondingsnotificatie voor de installateur | E2 | done | medium | E (done) |
| — | BL-015 | Herinnering bij stilliggende intake | E2 | done | medium | E (done) |
| — | BL-005 | PDF-export van rapporten | E5 | done | medium | G (done) |
| — | BL-009 | Purge-job voor soft-deleted intakes (bewaartermijn) | E5 | done | low | I (done) |
| — | BL-004 | Automatische e-mail van klantlink (SMTP) | E2 | done | medium | E (done) |
| — | BL-016 | Hergebruik bekende gegevens (prefill) | E3 | done | high | B (done) |
| — | BL-008 | HEIC-ondersteuning bij foto-uploads | E1 | done | high | C (done) |
| — | BL-002 | Functionele hertest staging (Fase 3–6) | E1 | done | high | A (done) |
| — | BL-011 | Eigen domein + geldig SSL voor staging | E1 | done | high | D (done) |
| — | BL-010 | Production-deployworkflow (tags + eigen omgeving) | E5 | done | low | I (done) |
| — | BL-017 | Airco-template v2: vraag-voor-vraag audit op het ontwerpprincipe | E3 | done | high | — |
| — | BL-018 | Vraag-voor-vraag klantflow (één vraag per scherm) | E3 | done | high | — |
| — | BL-003 | Staging PHP-uploadlimieten verifiëren/verhogen | E1 | done | high | — |

## Epic E6 — Centrale opname en beslisgereedheid

### BL-035 — Centrale dossierkern en migratiebrug

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-30 · **PR:** deze PR · **Band:** N · **Ref:** [product-model.md](product-model.md), ADR-0011
- **Doel:** maak de opname technisch leidend zonder de huidige productieflow of gepinde templateversies te breken.
- **Scope:**
  - introduceer generieke, tenantgebonden objecten voor dossierwaarnemingen/conclusies, bewijslinks en bijdrageopdrachten;
  - ieder record bewaart actor/bron, vaststellingswijze, zekerheid, status en tijdstip;
  - koppel bestaande `intake_answers`, `intake_external_facts`, `intake_uploads` en installateurswaarnemingen via een migratiebrug aan dossieronderwerpen;
  - houd bestaande vraag-/upload-FK's tijdens de migratie intact;
  - maak expliciet onderscheid tussen **taak compleet** en **technisch beslisgereed**;
  - lever services waarmee domeinen een beslisgebied en blokkerende onzekerheid kunnen registreren.
- **Acceptatie:** bestaande intakes blijven leesbaar en af te ronden; nieuwe records zijn tenantgescope en auditbaar; één feit kan zonder duplicatie als bewijs bij een dossierobject worden gebruikt; geen documentatie of UI claimt dat een toekomstige tabel al bestaat.
- **Niet in scope:** nieuwe klant- of installateurs-UI, airco-opstellingen, verwijderen van de huidige template-engine.
- **Resultaat:** uitbreidende migration met dossieronderwerpen, records, bewijslinks, bijdragentaken en beslisgebieden; bestaande antwoorden, bronnen, uploads en vervolgrondes worden idempotent gebridged. Gepinde templates en legacyrapport/review blijven werken; tenant- en cross-company-invarianten zijn getest.

### BL-036 — Beslisgereed installateursdossier en volgende acties

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-30 · **PR:** deze PR · **Band:** N · **Afhankelijk:** BL-035 + BL-039
- **Doel:** vervang “100% compleet” als installateurswaarheid door een dossier dat direct laat zien welke beslissing mogelijk is.
- **Scope:** status per beslisgebied; installatievoorstel + bewijs; alleen conflicten/uitzonderingen prominent; kostenbepalende risico's; primaire acties **Offerte voorbereiden**, **Prijsindicatie**, **Gerichte aanvulling**, **Locatiebezoek**, **Afwijzen**.
- **Beoordeling:** de installateur keurt het complete voorstel en de uitzonderingen goed; geen checkbox per automatisch feit. Correcties blijven bron en voorgaande AI-/bronconclusie bewaren.
- **Acceptatie:** een klanttaak kan afgerond zijn terwijl één technisch beslisgebied openstaat; iedere blokker toont welk bewijs ontbreekt en welke volgende actie zinvol is; bestaande reviewbeslissingen migreren of mappen reproduceerbaar.
- **Resultaat:** `DecisionReadinessService` berekent acht gebieden en volgende acties; de technische werkplek toont gereed, controle, blokkade, bewijs, kostenrisico en integraal voorstel los van wizardpercentage. Bestaande reviews blijven historisch leesbaar.

### BL-069 — Geen vragenlijst-100% als ‘opname compleet’

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-24 · **PR:** #79 · **Epic:** E6 · **Band:** A (product/demo/UX)
- **Aanleiding:** AGENTS.md/product-model verbieden één vragenlijstpercentage als technische waarheid. Na de verkorte klantroute toont het installateursoverzicht `100% compleet` terwijl het dossier 2/8 is.
- **Doel:** taakcompleetheid en klaar-voor-offerte gescheiden in de UI. Nooit 100% compleet tonen als synoniem voor een afgeronde technische opname.
- **Scope:** installateursoverzicht en gerelateerde progressielabels; scheiding taak-% vs. beslisgebieden / volgende actie; demo- en productpaden.
- **Acceptatie:** after short customer demo path, overview does not say the opname is 100% complete; decision areas / next action remain the source of truth.
- **Resultaat:** overzicht toont **Klanttaak: X% beantwoord** naast **Klaar voor offerte: Y/Z** (+ volgende actie); dashboardkolom hernoemd naar Klanttaak; geen `% compleet` meer als opname-waarheid.

## Epic E7 — Klant-, installateur- en hybride bijdragen

### BL-037 — Installateur voert opname volledig zelf uit

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-30 · **PR:** deze PR · **Band:** O · **Afhankelijk:** BL-035
- **Doel:** bied vanaf **Nieuwe opname** de keuze **Zelf de opname uitvoeren**, zonder klantlink aan te maken of te versturen.
- **Scope:** mobiele camera-first werkweergave, vrije navigatie, zelf ruimtes, contextgebonden notities en foto's toevoegen, technische conclusies direct vastleggen en AI-controles op de achtergrond.
- **UX-regel:** geen eenvoudige klantinstructies of verplichte foto bij een eigen technische notitie; de installateur kan direct naar elk relevant dossieronderdeel springen.
- **Acceptatie:** een volledige opname en offertebasis kan zonder actieve klanttoken worden gemaakt; tokenroutes blijven ontoegankelijk zolang geen klanttaak bestaat; alle tenant- en private-mediaregels blijven gelden.
- **Resultaat:** startkeuze **Zelf de opname uitvoeren**, uitgeschakelde klanttoegang en directe mobiele werkplek voor ruimtes, posities, opties, routes, technische notities en foto-upload. BL-049 heeft de oorspronkelijke losse onderwerp-/methodekeuze daarna vervangen door objectgebonden acties. Eerste installateursbijdrage zet de lifecycle correct; installer-only-tokenroutes geven 404.

### BL-038 — Afgebakende klanttaken en hybride workflow

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-30 · **PR:** deze PR · **Band:** O · **Afhankelijk:** BL-037
- **Doel:** maak klantbijdragen optionele taken binnen het dossier in plaats van één verplichte volledige intake.
- **Scope:** bestaande klantflow als taakset; klantboodschap **Met uw hulp kunnen we uw airco sneller plaatsen**; link alleen bij klanttaken; installateur kan zelf beginnen en later één taak sturen; klant ziet uitsluitend open klanttaken; klantopname kan door installateur worden aangevuld.
- **Hergebruik:** generaliseer `intake_follow_up_rounds/items` zodat gerichte taken vóór én na een eerste afronding mogelijk zijn; behoud beveiligde token-, autosave-, upload- en hervatprincipes.
- **Acceptatie:** tests voor volledig klant, volledig installateur, hybride, en installateur-start → één latere klantfoto; wisselen van workflow maakt geen dubbel dossier of tweede waarheid.
- **Resultaat:** gerichte tekst-/foto-/PDF-taken delen de bestaande beveiligde vervolgflow, activeren toegang alleen voor open klantwerk en zetten haar na afronding weer uit. Klant-, installateur- en hybride bijdragen landen in hetzelfde dossier; tests dekken de vier kernscenario's.

### BL-049 — Contextgebonden foto’s en technische notities

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-31 · **PR:** deze PR · **Band:** O · **Volgt op:** BL-035/037/040
- **Aanleiding:** de werkplek vroeg de installateur bij **Camera en bewijs** en **Vakwaarneming** zelf een intern dossieronderwerp, vrije sleutel en vaststellingsmethode te kiezen. De lijst mengde opname, ruimtes, posities en verbindingen; telefonisch verkregen informatie kon daardoor als definitieve vakwaarneming worden opgeslagen en foto en conclusie leken dezelfde handeling.
- **Resultaat:** foto’s en technische notities worden rechtstreeks vanaf de betreffende ruimte, positie of verbinding toegevoegd. De route bepaalt het onderwerp; de server maakt sleutel, methode en herkomst. Een routefoto blijft tegelijk routesegment. Bij een gewone ruimte- of positiefoto mag beeld-AI maximaal drie korte, beslisrelevante constateringen voorstellen; alleen voorstellen boven de configureerbare zekerheidsgrens verschijnen en blijven `proposed` totdat de installateur **Klopt** kiest of de tekst aanpast. Telefonisch verkregen informatie heeft geen handmatige snelweg meer naar een 100%-zekere vakwaarneming.
- **UX:** de losse kaarten **Camera en bewijs** en **Vakwaarneming** zijn verwijderd. De acties heten **Foto maken** en **Technische notitie**; bronlabels worden automatisch getoond. De bronsectie heet **Woninggegevens** met een korte uitleg zonder dossierjargon.
- **Acceptatiebewijs:** featuretests bewaken context- en tenantgrenzen, servergegenereerde sleutels/methoden, foto- en AI-evidence, minimale zekerheid, `proposed` → door installateur bevestigd/aangepast en afwezigheid van interne velden. Externe beeld-AI blijft standaard uit, soft-fail en achter provider-/featurevlag-/budgetgates; staging- en mobiele controle staat als `todo` in `functional-test-status.md`.

## Epic E8 — Airco-opstellingen en verbindingen

### BL-039 — Airco: ruimtes, plaatsingsopties en installatieopties

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-30 · **PR:** deze PR · **Band:** P · **Afhankelijk:** BL-035 · **Ref:** ADR-0012
- **Doel:** modelleer de technische oplossing los van de huidige aanname “aantal gewenste ruimtes = vooraf gekozen aantal binnenunits”.
- **Scope:** gewenste ruimtes; kandidaatposities voor binnen-/buitenunit, voeding en afvoer; installatieopties die posities koppelen; single-split, multi-split of meerdere single-splits als voorstellen; rangschikking, status en bewijs.
- **Migratie:** airco v9 en bestaande `room-*`-antwoorden blijven bruikbaar; maak een nieuwe templateversie alleen voor de bijdrageflow, wijzig gepubliceerde versies nooit.
- **Acceptatie:** twee slaapkamers kunnen meerdere installatieopties hebben; klant kiest geen configuratie; AI/installateur kan voorstellen toevoegen en de installateur selecteert of corrigeert.
- **Resultaat:** persistente gewenste ruimtes, binnen-/buiten-/voedings-/afvoerposities en gevalideerde single-/multi-/meerdere-single-splitopties. Airco v10 behoudt de repeatable compatibiliteitskey maar vraagt klantgericht om gewenste ruimtes en geen unitpositie.

### BL-040 — Koel-, condens- en stroomverbindingen + routebrug

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-30 · **PR:** deze PR · **Band:** P · **Afhankelijk:** BL-039 + BL-030 · **Vervangt resterende BL-029-scope**
- **Doel:** maak per installatieoptie de drie kosten- en uitvoeringsbepalende routes volwaardig.
- **Scope:** verbindingstype `refrigerant`, `condensate`, `power`; concrete eindpunten; segmenten; lengteklasse, doorvoeren/obstakels, bereikbaarheid, onzekerheid en kostenimpact; per binnenunit eigen condensroute; gedeelde of aparte stroomroute waar passend.
- **Routebrug:** koppel `pipe_route_sessions/segments` aan één verbinding; hergebruik fotoanalyse/modeltiering, maar bouw geen globale routewizard. Start een foto-voor-fotolus alleen als kandidaatposities bestaan en het ontbrekende segment de beslissing kan veranderen.
- **Stroomveiligheid:** meterkast, groep/capaciteit, kabelroute en het systeemafhankelijke aansluitpunt horen bij één stroomverbinding; klant voert geen elektrische handelingen uit; eindcontrole installateur.
- **Acceptatie:** single-split en twee-slaapkamer/multi-split zijn modelleerbaar; iedere verbinding heeft eigen bewijs/open punten; een onoplosbare route leidt onderbouwd tot locatiebezoek.
- **Resultaat:** verbindingen hebben concrete optie-eindpunten, eigen status/segmenten/obstakels/onzekerheden/kostenimpact en vereiste stroomveiligheidscontrole. Iedere binnenpositie vereist koel én condens; stroom is apart. Een routesessie is uniek per verbinding, schrijft synthese terug en heropent veilig bij nieuw bewijs.

## Epic E9 — Automatisch vaststellen en uitzonderingen beoordelen

### BL-041 — AI-synthese, gerichte vervolgtaken en uitzonderingsreview

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-30 · **PR:** deze PR · **Band:** Q · **Afhankelijk:** BL-036/038/040 + BL-030
- **Doel:** laat AI de opname zoveel mogelijk voorbereiden zonder bevestigingsadministratie of autonome eindbeslissing.
- **Scope:** combineer aanvraaggegevens, BAG/PDOK, luchtfoto, EP-Online, 3DBAG, klant-/installateursbewijs en routes; stel plaatsingen/installatieopties voor; leg conclusies alleen automatisch vast wanneer een objectspecifieke serverregel bronkwaliteit, evidence, consistentie en impact als vrijwel zeker kwalificeert; genereer alleen de kleinste veilige taak die een blokkerende onzekerheid kan oplossen.
- **Review:** toon voorstel, afwijkingen, conflicten en open kosten-/veiligheidspunten; installateur corrigeert of keurt het geheel goed. Bewaar model/prompt/evidence/confidence en de delta naar de uiteindelijke keuze.
- **Gates:** budget-, PII-redactie-, beeldvariant- en soft-failregels blijven verplicht. Providerfalen resulteert in handmatige dossierwerking, nooit in dataverlies of blokkade.
- **Acceptatie:** geen bron- of AI-veld-voor-veld-confirmatiescherm; onzekere of tegenstrijdige feiten worden niet stil toegepast; dezelfde context is idempotent; een vervolgtaak heeft aantoonbare besliswaarde.
- **Resultaat:** begrensde, geschoonde dossiersynthese met maximaal twaalf analysekopieën; harde referentie-, cardinaliteits-, route- en evidencevalidatie; idempotente vervanging van alleen AI-kandidaten; uitzonderingen en maximaal drie nog door installateur te versturen klanttaakvoorstellen. Geselecteerde/menselijke objecten en klanttoegang worden nooit autonoom gewijzigd.

## Epic E10 — Aantoonbare tijd- en ritbesparing

### BL-042 — Uitkomstmetrics en montagefeedback

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-07-30 · **PR:** deze PR · **Band:** R · **Afhankelijk:** BL-036/041
- **Doel:** bewijs dat de opname installateurstijd en locatiebezoeken vermindert zonder montagekwaliteit te verslechteren.
- **Scope:** percentage op afstand offerbaar; prijsindicatie versus definitieve offerte; actieve installateurstijd; klanttijd/-acties; gerichte rondes; percentage met locatiebezoek; redenen voor locatiebezoek; AI-voorstel versus definitieve keuze; verrassingen/meerwerk bij montage.
- **Meting:** splits wachttijd, klantinvultijd en actieve installateurstijd; behoud privacyveilige events; voeg na plaatsing een korte uitkomstregistratie toe.
- **Acceptatie:** definities zijn reproduceerbaar in `metrics.md`; historische BL-026-cijfers blijven herkenbaar; dashboards labelen duidelijk welke metrics al gemeten en welke nog onvoldoende geïnstrumenteerd zijn.
- **Resultaat:** één expliciete uitkomst per opname met offerte/indicatie/bezoek/plaatsing, handmatige actieve minuten, gecontroleerde bezoekredenen, vergeleken voorstel en deltacodes, montageverrassing en geselecteerde optie. `/metrics` toont reproduceerbare percentages/medianen en reden-/afwijkingsverdeling zonder klantinhoud.

## Epic E1 — Frictieloze basisflow

Historische MVP-epic: maakte de oorspronkelijke klantwizard, uploads en omgevingen betrouwbaar. De resultaten blijven de fundering voor de nieuwe bijdrageworkflows.

### BL-002 — Functionele hertest staging (Fase 3–6)

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-18 · **PR:** #14 (fixes) + docs-afronding · **Ref:** `docs/functional-test-status.md`
- **Doel:** de sinds de testsessie van 2026-07-17 gedeployde functionaliteit handmatig verifiëren op staging: producthomepage `/`, klantintake `/o/{token}`, foto-uploads, afronden + rapport + review, AI-samenvatting via queue, registratie + e-mailverificatie, end-to-end queue-job.
- **Resultaat:** kernflow Fase 3–5 **pass** (incl. hergenereren, intrekken, foto's, afronden → bedankt, HTML-rapport, installateur-review). Tijdens de test bugs gevonden en gefixt (#14: boolean-validatie, regenerate-knop, foto-hydrate). AI-samenvatting **blocked** (`AI_PROVIDER=null`, soft-fail by design). Queue-worker niet los end-to-end bewezen; demo-user niet geseeded op staging. **Let op:** deze hertest liep vóór de deploy van BL-018/BL-017 — die flow-/template-wijzigingen hebben nog een eigen hertest nodig (zie `todo`-regels in `docs/functional-test-status.md`).
- **Afhankelijkheden:** geen meer — BL-003 is done (uploadlimieten op staging ok).

### BL-003 — Staging PHP-uploadlimieten verifiëren/verhogen

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-18 · **PR:** #12 (limieten + `/health`), docs-afronding #13
- **Doel:** PHP-limieten ≥ app-limiet (5 MB): minimaal `upload_max_filesize=10M`, `post_max_size=12M`; gemeten waarden documenteren in `docs/uploads.md`.
- **Resultaat:** staging web-SAPI via `GET /health` → `php_upload`: `upload_max_filesize=512M`, `post_max_size=512M`, `max_file_uploads=20` (ruim boven minimum). `public/.user.ini` (10M/12M) blijft in git als vangnet; host staat hoger. Gemeten waarden in `docs/uploads.md`.
- **Waarom:** te lage PHP-limieten breken mobiele foto-uploads stil — en een mislukte upload is voor de aanvrager de duurste handeling die er is.

### BL-008 — HEIC-ondersteuning bij foto-uploads

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-18 · **PR:** #24 · **Ref:** `docs/functional-test-status.md`
- **Doel:** iPhones maken standaard HEIC-foto's; de allowlist is nu jpeg/png/webp. Onderzoek server-side conversie (Imagick op cPanel?) of client-side conversie vóór upload. De aanvrager mag nooit zelf hoeven converteren of instellingen omzetten.
- **Resultaat:** upload-input accepteert jpeg/png/webp/heic/heif; server-side MIME-detectie blijft leidend (incl. ISO BMFF-brand-sniffing voor HEIC/HEIF bij `application/octet-stream`). HEIC/HEIF wordt met Imagick automatisch naar JPEG omgezet (auto-orient, metadata strippen, max lange zijde, kwaliteitsstappen binnen app-limiet). Opgeslagen bestanden blijven jpeg/png/webp; preview-routes blijven ongewijzigd. Staging iPhone-smoketest staat als `todo` in `docs/functional-test-status.md`.

### BL-011 — Eigen domein + geldig SSL voor staging

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-21 · **Ref:** `README.md`, `docs/DEPLOYMENT.md`
- **Parallel:** band **D** (done).
- **Doel:** het tijdelijke `.cpanel.site`-domein (self-signed, "Technical Domain"-tussenscherm) vervangen door een eigen (sub)domein met Let's Encrypt. Daarna README-omgevingstabel bijwerken.
- **Waarom:** het tussenscherm en de browserwaarschuwing zijn twee extra handelingen (en een vertrouwensbreuk) vóór de aanvrager ook maar één vraag heeft gezien.
- **Resultaat:** `https://intake-engine.nl/` is gekoppeld aan de publieke cPanel-omgeving en antwoordt via geldig HTTPS zonder Technical Domain-tussenscherm. README, deploymentdocumentatie en beide server-env-sjablonen gebruiken de nieuwe canonical URL. De aparte productie-deployworkflow blijft bewust BL-010.

### BL-021 — Foto's: meerdere tegelijk uploaden en galerijkeuze niet blokkeren

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-18 · **PR:** #29 · **Ref:** `docs/uploads.md`, `docs/functional-test-status.md`
- **Parallel:** band **J** (done) — kettingkop; vervolg is BL-023 → BL-022 → BL-025.
- **Doel:** twee verbeteringen op de bestaande foto-upload in de klantwizard:
  - **Meerdere foto's in één keer selecteren:** de file-input heeft nu geen `multiple`, terwijl vragen tot `meta.max_files = 5` foto's toestaan — de aanvrager tikt nu per foto opnieuw "Foto maken of kiezen". Multiselect + upload per bestand (één mislukte foto blokkeert de rest niet).
  - **Galerijkeuze niet blokkeren:** de input hardcodet `capture="environment"`, wat op veel mobiele browsers direct de camera afdwingt. Wie de foto's al gemaakt heeft (of even rondloopt en daarna uploadt) kan er nu niet bij — beide paden (camera én galerij) moeten open staan.
- **Resultaat:** file-input heeft `multiple` en geen `capture`; `IntakeWizard::uploadPhotosForComposite` verwerkt elk bestand apart (succes blijft staan bij gedeeltelijke fout); UI toont resterende slots / “maximum bereikt”; `max_files` blijft server-side in `StoreIntakeUpload`. Staging-smoketest als `todo` in `docs/functional-test-status.md`.
- **Waarom (hoofddoel):** airco v2/v3 vraagt tot ~20 foto's per intake (ruimtes 5+3 per unit, buiten 5+3, route 5, meterkast 3, afvoer 3). Elke foto is nu een aparte tik-cyclus; multiselect en galerijkeuze halveren de duurste handelingenreeks van de hele intake.
- **Kaders:** bestaande server-side pijplijn per bestand blijft leidend (validatie, MIME-detectie, HEIC→JPEG-normalisatie uit BL-008); `max_files` server-side handhaven; per-bestand-foutmelding zodat de aanvrager alleen de mislukte foto opnieuw doet.
- **Afhankelijkheden:** geen — puur klantwizard (`IntakeWizard::updatedPhotoFiles` + upload-blok in de wizard-view).

### BL-022 — Voortgang en "ontbreekt nog" kloppend en klikbaar maken

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-07-18 · **PR:** #31 · **Ref:** `docs/intake-engine.md`, `docs/functional-test-status.md`
- **Parallel:** band **J** (done) — na BL-023; vervolg is BL-025.
- **Doel:** drie verbeteringen op de bestaande voortgangs- en compleetheidsweergave:
  - **Percentage dat klopt met "klaar":** `ProgressCalculator` telt ook optionele onbeantwoorde vragen mee, waardoor een intake die klaar is om af te ronden op bv. 98% blijft hangen. Baseer het getoonde percentage op verplichte zichtbare vragen (of toon verplicht/optioneel gescheiden) zodat 100% = afronden kan.
  - **Ontbrekende vragen klikbaar:** de lijst "Nog niet alles is ingevuld" toont nu alleen labels; laat elk item naar de betreffende stap springen (`goToStep` bestaat al) in plaats van de aanvrager te laten terugbladeren.
  - **Leesbare instantienamen:** toon "Ruimte 2" in plaats van de rauwe `section_instance_key` (`room-2`) in de ontbrekend-lijst.
- **Resultaat:** `ProgressCalculator` baseert `%` alleen op verplichte zichtbare vragen (100% wanneer `CompletenessChecker` compleet is, optionele leeg mag); ontbrekende items hebben `instance_label` (zelfde patroon als wizard: “Ruimtes 2”); klikbare knoppen via `IntakeWizard::goToMissing`. Staging-smoketest als `todo`.
- **Waarom (hoofddoel):** de laatste meters vóór afronden kosten nu zoekwerk: een misleidend percentage en een niet-navigeerbare foutlijst zijn extra handelingen op het moment dat de aanvrager al bijna klaar was — precies waar afhakers vallen.
- **Kaders:** `CompletenessChecker` blijft de enige poort voor afronden; dit is presentatie/navigatie, geen wijziging van compleetheidsregels.
- **Afhankelijkheden:** geen harde; na BL-023 (done) in band J plannen wegens gedeelde bestanden.

### BL-025 — Wizard-responstijd: dubbele queries per Livewire-request terugdringen

- **Status:** done · **Prioriteit:** low · **Datum:** 2026-07-18 *(verbeterronde 2026-07-18)*
- **Parallel:** band **J** (done) — raakt `IntakeWizard` (puur intern).
- **Doel:** `IntakeWizard` haalt per Livewire-request meerdere keren dezelfde data op: `intake()` doet telkens een verse `findOrFail` en `version()` laadt telkens de volledige sections/questions/options/rules-graaf, terwijl `steps()`, `render()`, `currentStep()` en de visibility-checks elkaar per request herhaaldelijk aanroepen. Memoizeer per request (met bewuste invalidatie na saves) en meet de responstijd van autosave/"Volgende" vóór en na.
- **Resultaat:** request-lokale memoization van `intake()` / `version()` / `steps()` in `IntakeWizard`, met invalidatie (`forgetIntakeDerivedCaches()`) na antwoord-saves en uploads. Gedrag ongewijzigd; bestaande featuretests groen.
- **Waarom (hoofddoel):** elke vraag is een server-roundtrip (autosave + stapnavigatie); onnodig trage responses voelen op mobiel als wachten per vraag — frictie op precies het pad dat we het lichtst willen maken.
- **Kaders:** gedrag ongewijzigd (pure performance); let op Livewire-hydration en stale state na `SaveIntakeAnswer`/uploads; bestaande featuretests blijven de poort.
- **Afhankelijkheden:** geen harde; na de andere band-J-items zodat er niet in hetzelfde bestand geparallelliseerd wordt.

### BL-026 — Kernmetrics voor frictie en dossierbruikbaarheid

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-07-20 · **Ref:** `docs/metrics.md`
- **Parallel:** band **M** — parallel met productwerk; raakt vooral privacyveilige events en een interne meetweergave.
- **Doel:** meet per intake de uitkomsten waarop het product wordt gestuurd: afrondingspercentage, doorlooptijd, aantal klantacties, uitvalpunt, aantal aanvullende contact-/informatierondes, oordeel `enough_info`, en tijd van aanvraag tot installateursbesluit.
- **Waarom:** zonder deze metingen is niet aantoonbaar of een wijziging werkelijk minder werk oplevert. De bestaande activity events dekken losse gebeurtenissen, maar nog geen samenhangende funnel of beslissnelheid.
- **Kaders:** geen tokens, vrije klanttekst of foto-inhoud in analytics; gebruik bestaande identifiers/timestamps en expliciete gebeurtenistypen; definieer elke metric in documentatie zodat cijfers reproduceerbaar blijven; interne toegang voor installateurs/beheerders.
- **Acceptatie:** een testbare metrics-service levert de definities per intake en geaggregeerd; een interne weergave toont ten minste completion, mediane doorlooptijd, acties, aanvullende rondes, `enough_info` en beslissnelheid; nulmeting en staging-smoke zijn vastgelegd.
- **Afhankelijkheden:** BL-027 levert het expliciete aantal aanvullende informatierondes; zonder dat item mag de metric als `0/onbekend` worden weergegeven.
- **Resultaat:** `IntakeMetricsService` leidt zonder extra analytics-opslag per intake en geaggregeerd completion, mediane klanttijd/-acties, uitvalpunt, rondes, `enough_information` bij de **eerste** beoordeling en tijd tot eerste beoordeling af. `/metrics` is auth+verified, filtert 30/90/alles, sluit demo's uit en toont geen PII/vrije tekst/tokens. `answer_saved` registreert vanaf nu alleen de veilige vraag-/instantiekey; historische intakes gebruiken een antwoordrecord-fallback. Exacte definities, lokale nulmeting en staging-smokechecklist staan in `docs/metrics.md`; staging-smoke blijft `todo` tot deploy.

## Epic E2 — Communicatie zonder handwerk

Historische MVP-epic: automatiseerde linkmail, afrondingssignaal, herinneringen en gerichte vervolgrondes. BL-038 hergebruikt die bouwstenen voor optionele klanttaken.

### BL-004 — Automatische e-mail van klantlink (SMTP)

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-07-18 · **PR:** #25
- **Doel:** klantlink automatisch mailen i.p.v. alleen kopieerbaar maken. Vereist werkende SMTP-configuratie (staging heeft nu `MAIL_MAILER=log`); daarna ook registratie/e-mailverificatie betrouwbaar.
- **Resultaat:** na aanmaken (en na token-hergenereren) stuurt `SendCustomerIntakeLink` een Nederlandse mailable naar `customer_email`; detailpagina heeft **Opnieuw mailen**. Kopieerbare `#customer-link` blijft fallback. Bij `MAIL_MAILER=log` wordt mail **overslagen** (geen tokens in logs, ADR-0002); soft-fail bij SMTP-fouten. Demo-intakes mailen nooit. Activity-event `customer_link_mailed` zonder token/URL.
- **Nog te doen op staging:** SMTP zetten in `shared/.env` (zie [DEPLOYMENT § Handmatige acties](DEPLOYMENT.md#handmatige-acties-producteigenaar) / § Mail) + smoke-test; zie `todo` in `docs/functional-test-status.md`.
- **Afhankelijkheden:** SMTP-account op host of externe mailprovider (voor echte bezorging).
- **Let op:** tokens nooit in logs (ADR-0002); kopieerbare link blijft bestaan als fallback.

### BL-014 — Afrondingsnotificatie voor de installateur

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-07-18 · **PR:** #26
- **Doel:** zodra de klant afrondt, krijgt de installateur een signaal (mail en/of dashboard-markering) zodat de beoordeling direct kan starten. Bespaart het periodiek handmatig checken van het dashboard.
- **Resultaat:** dashboard markeert en sorteert **Nieuw afgerond** (`status=completed` + `reviewed_at` null). Na afronden stuurt `SendInstallerIntakeCompleted` een mailable naar de creator; skip bij demo/`MAIL_MAILER=log`; activity-event `installer_completion_mailed` zonder PII. Staging-smoke wacht op SMTP (zelfde als BL-004).
- **Afhankelijkheden:** mailvariant vereist SMTP (BL-004-kaders); dashboard-deel werkt zonder.

### BL-015 — Herinnering bij stilliggende intake

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-07-18 · **PR:** #26
- **Doel:** scheduled command: klant kreeg een link maar rondde niet af binnen N dagen → één automatische herinnering met dezelfde hervat-link. Bespaart de installateur het nabellen en de aanvrager het terugzoeken van de link.
- **Resultaat:** daily `intakes:send-reminders`; `INTAKE_REMINDER_DAYS` (default 3); kolom `reminder_sent_at`; max. één mail; stopt bij demo/ingetrokken/verlopen/niet-klanttoegankelijk; skip bij `MAIL_MAILER=log` (ADR-0002); activity-event `customer_reminder_mailed`.
- **Afhankelijkheden:** SMTP voor echte bezorging (zelfde als BL-004).
- **Niet doen:** herhaald mailen; maximaal één herinnering per intake, en stoppen bij ingetrokken/verlopen token.

### BL-027 — Gerichte aanvullende-informatieronde na beoordeling

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-20
- **Parallel:** band **L** (done).
- **Doel:** als het dossier nog niet genoeg informatie bevat, formuleert de installateur één of meer concrete vervolgvragen, foto- of documentopdrachten, verstuurt het systeem die in één klantvriendelijke ronde, en opent de klant alleen de ontbrekende stappen. Na aanvullen wordt hetzelfde dossier opnieuw ter beoordeling aangeboden.
- **Waarom:** `need_more_info` registreert nu alleen een besluit. De installateur moet daarna buiten het systeem achterhalen wat ontbreekt, contact opnemen en losse antwoorden terugplaatsen; dat is precies het nawerk dat het productdoel wil verwijderen.
- **Kaders:** installateur blijft beslisser; vragen zijn expliciet en bewerkbaar; bestaande klanttoken en privacyregels hergebruiken; geen volledige intake opnieuw doorlopen; elke ronde en doorlooptijd wordt als privacyveilig activity event vastgelegd voor BL-026.
- **Acceptatie:** installateur kan gerichte vervolgitems toevoegen en versturen; klant ziet uitsluitend die items, kan tekst/foto's/documenten aanleveren en afronden; status en notificatie doorlopen opnieuw de reviewketen; rapport behoudt eerdere antwoorden en markeert de nieuwe bron/ronde; featuretests dekken tekst, foto, PDF, verlopen token en maximaal toegestane rondes.
- **Afhankelijkheden:** SMTP voor echte bezorging; de flow moet ook met de bestaande kopieerbare link bruikbaar blijven.
- **Resultaat:** `need_more_info` vereist 1–5 concrete tekst-, foto- of PDF-documentitems en zet de intake op `awaiting_customer`; dezelfde geldige token opent een aparte vervolgmodus met alleen die items. Tekst autosavet; foto's gebruiken dezelfde normalisatie/private storage; PDF's worden op server-MIME én `%PDF-`-signatuur gecontroleerd en eveneens privé bewaard. Na complete aanvulling wordt ronde + privacyveilig event vastgelegd, rapport/PDF herbouwd en de intake opnieuw `completed` met installateursnotificatie. Installateurdetail toont alle rondes, antwoorden, foto's en documenten. Standaard max. 3 rondes, 5 foto's of 3 documenten per item; SMTP blijft fail-soft met de kopieerbare klantlink als fallback. Featuretests dekken tekst, foto, PDF, ongeldige documentinhoud, mail, rapport, gesloten token na afronding, verlopen token en rondelimiet; staging-smoke staat als `todo`.

## Epic E3 — Vraag minder, verzamel slimmer

Historische MVP-epic: bouwde prefill, adaptieve vragen en automatische BAG/PDOK-, luchtfoto-, EP-Online- en 3DBAG-verrijking. ADR-0011 maakt die bestaande keten dossierbron in plaats van losse wizardoptimalisatie.

### BL-033 — Postcode-eerst adresaanvulling bij nieuwe opname

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-26 · **PR:** #51 + #52
- **Parallel:** band **F** — bouwt voort op BL-019 en raakt alleen de installerflow voor een nieuwe opname plus de bestaande PDOK-adreslookup.
- **Doel:** bij het aanmaken eerst postcode, huisnummer en optionele toevoeging invullen; de applicatie zoekt daarna het exacte BAG/PDOK-adres en vult straat en plaats aan. Dit voorkomt vrije adreszoektekst en dubbele invoer.
- **Kaders:** postcode en huisnummer worden server-side gevalideerd en genormaliseerd; meerdere toevoegingen blijven expliciet selecteerbaar; de gekozen lookup-ID en zichtbare adresvelden moeten bij elkaar passen. PDOK blijft fail-soft: storing of geen resultaat toont een duidelijke handmatige adresfallback en blokkeert het aanmaken niet. Geen API-call tijdens renderen; automatisch zoeken start pas na complete geldige invoer en een korte debounce.
- **Acceptatie:** postcode staat vóór adresvelden; `1234 AB + 10 (+ toevoeging)` levert via het bestaande authenticated/throttled endpoint één of meer veilige adressuggesties; keuze vult straat/postcode/plaats en lookup-ID; wijziging van postcode/huisnummer wist een oude selectie; toetsenbord en statusfeedback zijn toegankelijk; validatie en featuretests dekken exact resultaat, meerdere toevoegingen, ongeldige invoer, PDOK-storing en handmatige fallback.
- **Resultaat:** geldige postcode + huisnummer starten zonder extra knop automatisch de exacte lookup; toevoegingswijzigingen zoeken opnieuw. Debounce, abort en request-identiteitscontrole voorkomen dubbele of verouderde resultaten en automatische resultaten verplaatsen de focus niet.

### BL-047 — Gestructureerde adresregistratie en BAG-herstel

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-30 · **PR:** #60 · **Band:** F · **Volgt op:** BL-019/033
- **Aanleiding:** `2037 GR` + `273` kon als vrije tekst `Bernadottelaan, 273, 273` worden bewaard. De invoer valideerde het losse huisnummer wel, maar `CreateIntake` sloeg het niet op; de open BAG-route vergeleek daarna opnieuw de samengestelde tekst. Een test accepteerde ten onrechte dat alleen de optionele Kadaster-key dit achteraf kon repareren.
- **Resultaat:** postcode, huisnummer en toevoeging zijn persistente intakevelden; suggestiekeuze synchroniseert de canonieke toevoeging; PDOK/BAG zoekt en matcht op die gestructureerde identiteit en schrijft de BAG-spelling terug. De hervatbare migratie normaliseert alleen het exacte dubbele-huisnummerpatroon en vult veilig afleidbare bestaande huisnummers aan. Bij `not_found`/`unavailable` kan de installateur de adrescontrole opnieuw starten.
- **Acceptatiebewijs:** één ketentest voert exact `2037 GR` + `273` door requestnormalisatie, opslag, open PDOK-zoekquery, BAG-object en canonieke dossierregel, met `BAG_API_ENABLED=false`. Een aparte migratietest dekt backfill, hervatten en rollback.

### BL-048 — Openingszin hergebruiken en broninformatie terugbrengen

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-30 · **PR:** #61 · **Band:** F · **Volgt op:** BL-016/019/047
- **Aanleiding:** de installateur kon in `request_reason` al schrijven dat twee airco’s twee slaapkamers op zolder moeten koelen, maar `DeriveIntentFromRequest` draaide pas wanneer de klant zélf die vraag opsloeg. De klant kreeg daardoor opnieuw de vragen naar functie, aantal ruimtes en ruimtetype. De installateursweergave behandelde daarnaast ruwe BAG-logistiek zoals coördinaten, perceelreferentie en volledige gebruiksoppervlakte als even belangrijk als bouwjaar en isolatie.
- **Resultaat:** een begrensde lokale parser verwerkt alleen evidente Nederlandse formuleringen direct na aanmaken en bij het openen van een oudere nog actieve klantlink. De exacte voorbeeldzin levert `cooling`, twee gewenste ruimtes, twee slaapkamers en voor beide `floor_level=attic`; zolder is de verdieping en geen derde ruimte. De bron `request_text` geldt voor gepinde templates als sterke tekstafleiding, zonder externe AI-call. De primaire bronweergave toont alleen energielabel/isolatie, bouwjaar, relevante 3D-context en meterkastbeoordeling; ruwe brondata blijft voor audit en dev-admin bewaard en de luchtfoto staat ingeklapt.
- **EP-Online:** de bestaande verrijking blijft fail-soft en vereist op de omgeving `EP_ONLINE_ENABLED=true` plus een RVO-key. Bij resultaat vervalt de isolatievraag en toont het dossier de labelletter, isolatie-indicatie en beschikbare energiebehoefte. Zonder key of zonder geregistreerd label blijft de klantvraag staan.
- **Acceptatiebewijs:** unit- en featuretests voeren letterlijk `Ik wil twee airco’s om m’n slaapkamers op zolder te koelen.` door parser, HTTP-aanmaak, opslag en klantstappen met externe tekst-AI uit. Zij bewijzen ook dat beide slaapkamertaken de zolderverdieping overnemen. EP-Online-tests bewijzen de isolatie-afleiding en de opgeschoonde presenter; staging-smokes blijven als `todo` in `functional-test-status.md`.
- **Vervolg:** BL-064 (ADR-0013) vult keuzevragen via AI tegen de volledige templatecatalogus i.p.v. heuristiek.

### BL-063 — Openingszin: buitenunitplek + koel-synoniemen

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-11 · **PR:** #74 → port #97 · **Epic:** E3 · **Band:** F · **Afhankelijk:** BL-048
- **Aanleiding:** bij reden `Twee airco’s op slaapkamers om ze koud te krijgen buitenunit kan op dak dakkapel` faalde de lokale parser (geen “koelen”) én werd de buitenunitplek nooit afgeleid; de klant kreeg daardoor opnieuw “Waar kan de buitenunit staan?”.
- **Doel:** evidente koel-formuleringen (`koud te krijgen`) herkennen offline; buitenunitplekken via AI-catalogus (BL-064), niet via keuzeheuristiek.
- **Resultaat:** lokale parser houdt `koud te krijgen` + ruimtes als offline-fallback; airco **v15** voegt optie `dormer` (dakkapel) toe. Outdoor-heuristiek is bewust niet uitgebreid — zie ADR-0013 / BL-064.

### BL-064 — AI-prefill tegen volledige vraagenset

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-11 · **PR:** #74 → port #97 · **Epic:** E3 · **Band:** F · **Afhankelijk:** BL-048/063 · **ADR:** [0013](decisions/0013-ai-prefill-from-template-catalog.md)
- **Aanleiding:** keuzevragen (buitenunitplek e.d.) laten zich niet betrouwbaar met regex oplossen; de producteigenaar wil alle vooraf bekende info naar een model dat de volledige templatevraagenset kent.
- **Doel:** `PrefillAnswersFromKnownContext` stuurt openingszin + antwoorden + feiten + vraagcatalogus naar `request_prefill`; high → auto-invullen (`ai`), medium → voorzet, low → niets.
- **Scope:** catalogusbuilder, contextbuilder, prompt v1, DeriveIntent-orchestratie (AI aan → catalogus; AI uit → bevroren lokale fallback). Geen verdere outdoor-heuristiek.
- **Acceptatie:** met tekst-AI aan vult de voorbeeldzin o.a. `dormer`/`roof` en slaat die vragen over; FakeAiClient ontvangt `question_catalog`; zonder tekst-AI blijft lokale fallback beperkt tot koel/ruimte/zolder.
- **Resultaat:** ADR-0013; `PrefillAnswersFromKnownContext` + `request-prefill-v1`; airco **v15** (`dormer`); lokale parser alleen offline-fallback zonder outdoor-heuristiek.

### BL-065 — Herbeoordeling prefill bij nieuwe context

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-11 · **PR:** #75 → port #97 · **Epic:** E3 · **Band:** F · **Afhankelijk:** BL-064 · **ADR:** [0014](decisions/0014-reconsider-prefill-on-new-context.md)
- **Aanleiding:** prefill draaide vóór BAG-verrijking en niet opnieuw bij latere notities/feiten; met AI aan werd foutloze lokale heuristiek overgeslagen.
- **Doel:** bij groeiende context opnieuw beoordelen wat automatisch invulbaar is — heuristiek waar foutloos, AI voor cataloguskeuzes.
- **Scope:** hybrid `DeriveIntentFromRequest`; enrich→derive op create/retry; hertrigger na installateursnotitie; observaties in AI-context; prompt v2.
- **Acceptatie:** create ziet feiten in AI-context; notitie met dakkapel vult `dormer` later; lokale koel/ruimte-fills blijven ook met AI aan; `composer check` groen.
- **Resultaat:** ADR-0014; hybrid lokaal+AI; herbeoordeling na enrich/retry/notitie; `request-prefill-v2` met installateursobservaties.

### BL-016 — Hergebruik bekende gegevens (prefill)

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-18 · **Ref:** [intake-engine.md § Prefill](../docs/intake-engine.md#prefill-van-bekende-gegevens-bl-016)
- **Doel:** gegevens die al bekend zijn nooit opnieuw aan de aanvrager vragen:
  - wat de installateur bij het aanmaken al invulde (bijv. aanleiding/klantcontext) vooraf tonen of overslaan;
  - afleidbare waarden berekenen i.p.v. uitvragen;
  - binnen repeatable secties (ruimtes) zinvolle antwoorden van de vorige instantie als voorzet aanbieden.
- **Resultaat:** deterministische prefill via vraag-`meta`, altijd als bewerkbare, gemarkeerde voorzet die de aanvrager bevestigt (geen LLM):
  - **Installateur-prefill** (`installer_prefillable`): de installateur beantwoordt bekende `request`-vragen bij het aanmaken; opgeslagen met `intake_answers.prefill_source = 'installer'` en in de wizard getoond als "alvast ingevuld — controleer". Zet de intake niet op `in_progress`.
  - **Repeatable-prefill** (`prefill_from_previous`): `IntakePrefillResolver` biedt in ruimte 2..n het antwoord van de vorige ruimte aan (airco: `floor_level`); pas bij "Volgende" opgeslagen als eigen antwoord.
  - Airco **v3** gepubliceerd (v2-vragenset + vlaggen; ADR-0001). Nieuwe migratie `prefill_source`.
- **Bewust nog niet (was derde deeldoel):** afleidbare/berekende waarden (bouwjaar, gebouwtype, geometrie) vergen externe bronnen (adres/BAG/foto's) en vallen onder **BL-019** en **BL-020** — daar opgepakt, met dezelfde voorzet-kaders.
- **Kaders:** prefill is een voorzet, geen verborgen aanname — de aanvrager ziet en bevestigt wat is overgenomen. Deterministisch, geen LLM in deze keten (`docs/intake-engine.md`).

### BL-017 — Airco-template v2: vraag-voor-vraag audit op het ontwerpprincipe

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-18 · **PR:** #21
- **Doel:** elke vraag in de airco-template toetsen aan het ontwerpprincipe: is dit al bekend of afleidbaar (schrappen)? Is er een snellere/duidelijkere verzamelmethode (foto i.p.v. meetvraag, keuzelijst i.p.v. vrije tekst, boolean i.p.v. open vraag)? Feedback van installateurs meenemen.
- **Resultaat:** `database/data/templates/airco/v2.php` + seeder publiceert v1 én v2 (nieuwe intakes → latest = v2; ADR-0001). Concrete wijzigingen: kamermaten → `room_size_indication`; vrije tekst → keuzelijsten (`outdoor_location`, `outdoor_accessibility`, `pipe_route_description`, `drain_location`, `floor_level`); afstanden ontdubbeld (alleen optionele `pipe_distance_indication`); `facade_overview_photo` en `free_group_known` optioneel; `distance_to_indoor` / `fusebox_distance` / exacte maten geschrapt. Verdere afleiding volgt in BL-019/BL-020.
- **Afhankelijkheden:** geen harde; installateurs-feedback kan later tot v3 leiden.

### BL-018 — Vraag-voor-vraag klantflow (één vraag per scherm)

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-18 · **PR:** #18
- **Doel:** de klantwizard toont nu een hele sectie per scherm; de producteigenaar wil vragen **stap voor stap** stellen: één vraag (of één logisch mini-cluster, zoals een foto-opdracht met bijbehorende controle­vraag) per scherm, met autosave per antwoord en duidelijke voortgang.
- **Waarom (hoofddoel):** één vraag per scherm voelt lichter, werkt beter op mobiel en maakt conditionele logica direct zichtbaar (vervolgvraag verschijnt pas als die relevant is) — minder scrollen en minder afhaken.
- **Kaders:** de datastructuur (secties → vragen) blijft ongewijzigd; dit is een presentatielaag bovenop de bestaande engine. Sectietitels blijven als hoofdstukmarkering zichtbaar. Regels (`show`/`require`) evalueren per antwoord, zodat overgeslagen vragen nooit getoond worden.
- **Resultaat:** `IntakeStepBuilder` bouwt één stap per zichtbare vraag; wizard toont sectietitel + “Vraag X van Y”; hervatten via `current_question_key` / `current_section_instance_key`; conditionele vragen verschijnen/verdwijnen live uit de stappenlijst. Mini-clusters (foto + controlevraag) nog niet als apart meta-mechanisme — elke vraag is nu één scherm.
- **Afhankelijkheden:** geen harde; combineert goed met BL-017 (minder vragen) en BL-016 (prefill).

### BL-023 — Eén tik minder per vraag: automatisch door na eenduidige keuze

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-07-18 · **PR:** #30 · **Ref:** `docs/intake-engine.md`, `docs/functional-test-status.md`
- **Parallel:** band **J** (done) — na BL-021; vervolg is BL-022 → BL-025.
- **Doel:** de bestaande vraag-voor-vraag-flow (BL-018) één handeling per vraag lichter maken:
  - **Auto-doorgaan bij eenduidige keuzes:** `single_choice` en `boolean` saven al direct (`wire:model.live`), maar de aanvrager moet daarna alsnog "Volgende" tikken. Ga na de keuze automatisch door (met korte visuele bevestiging); "Vorige" blijft altijd werken om te corrigeren.
  - **Enter = Volgende** bij tekst-/nummervelden, zodat het toetsenbord niet dicht hoeft voor de knop.
  - **Niet** auto-doorgaan bij `multi_choice`, foto's en `long_text` — daar is de laatste invoer niet eenduidig "klaar".
- **Resultaat:** `IntakeWizard::maybeAutoAdvanceAfterChoice` na save van `.value`/`.bool` (alleen single_choice/boolean; niet op laatste stap); bevestiging via “Opgeslagen” op het volgende scherm; `advanceFromEnter` voor short_text/number (sync vóór `next` omdat `wire:model.blur` Enter niet meeneemt); Vorige ongewijzigd. Staging-smoketest als `todo`.
- **Waarom (hoofddoel):** airco v2/v3 telt per intake (1 unit) zo'n 17 `single_choice`/`boolean`-schermen; dat zijn nu ~17 "Volgende"-tikken die geen informatie toevoegen. Bij meerdere units loopt dat verder op.
- **Kaders:** conditionele vragen blijven live evalueren; auto-doorgaan mag een nét verschenen vervolgvraag nooit overslaan (bestaand `realignToActiveStep`-pad is het ankerpunt). Verplichte-veldcontrole van `next()` blijft ongewijzigd.
- **Afhankelijkheden:** geen harde; in band J na BL-021 plannen wegens gedeelde bestanden.

### BL-019 — Afleiden uit adres en openbare bronnen (satellietbeeld, BAG)

- **Status:** done *(code; staging-smoke open)* · **Prioriteit:** medium · **Datum:** 2026-07-20 · **Ref:** ADR-0007, `docs/intake-engine.md`, `docs/database.md`
- **Parallel:** band **F** — parallel met A/D/E/G/H/I; gebruikt BL-016-kaders (voorzet, geen verborgen aanname).
- **Doel:** het adres is al bekend bij het aanmaken van de opname (`intakes.address_*`); gebruik dat om vragen te schrappen of te verifiëren i.p.v. ze te stellen:
  - **Satelliet-/luchtfoto** (bijv. Google Maps Static API of PDOK-luchtfoto) tonen in het installateursrapport en als context bij de buitenunit-/gevelvragen — kan `facade_overview_photo` deels vervangen of de aanvrager alleen om bevestiging vragen ("klopt dit beeld van uw woning?");
  - **BAG/open data:** bouwjaar (`build_year`) en gebouwtype (`building_type`) zijn vaak uit openbare registers af te leiden; toon als voorzet die de aanvrager alleen bevestigt (kader BL-016: prefill is een voorzet, geen verborgen aanname).
- **Kaders:** afgeleide waarden zijn deterministisch of door de aanvrager bevestigd; API-keys via `.env`, nooit in git; kosten/quota van externe API's afwegen (PDOK/BAG is gratis en Nederlands, Google Maps betaald). Privacy: adres alleen naar externe API sturen wanneer de omgeving dat toestaat; uitzetten via `PDOK_ENABLED` / `PDOK_AERIAL_ENABLED`.
- **Resultaat:** authenticated adres-autocomplete via PDOK Locatieserver vult straat, postcode en plaats in één selectie. Na aanmaken haalt een fail-soft verrijkingsactie BAG-verblijfsobject/pand op en bewaart bouwjaar, gebruiksdoel, gebruiksoppervlakte, coördinaten en perceelreferentie met bron/zekerheid. Airco **v4** slaat `build_year` alleen over bij een eenduidig BAG-antwoord. Bij coördinaten haalt de server ook `Actueel_orthoHR` via PDOK WMS op als gevalideerde private JPEG; installateursdetail, HTML en PDF tonen die met centrumstip, schaalcontext, bron en onzekerheid. WMS-falen laat BAG intact; purge verwijdert media. De optionele gevelfoto vervalt bewust niet: bovenaanzicht bewijst gevel, route, obstakels en montageplek niet.
- **Resterende gate (niet-code):** staging-smoke vóór echte klantdata; zo nodig `PDOK_ENABLED=false` of alleen `PDOK_AERIAL_ENABLED=false`.
- **Afhankelijkheden:** geen harde; rapportintegratie kan los van de klantflow.

## Epic E4 — AI bespaart beoordeelwerk

Historische MVP-epic: leverde samenvatting, aandachtspunten, fotokwaliteit/-afleiding en de routebackend. BL-041 bouwt daarop door met herleidbare technische voorstellen en uitzonderingsreview; de installateur blijft beslissen.

### BL-034 — Splitconfiguratie als installateursaandachtspunt

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-07-26 · **PR:** #53
- **Doel:** de klant geen technische single-/multi-splitkeuze laten maken, maar de installateur bij meerdere binnenunits expliciet laten beoordelen of één multi-split of meerdere single-splits passend zijn.
- **Resultaat:** `CompletenessChecker` maakt bij meer dan één binnenunit het deterministische systeemaandachtspunt `review_split_configuration`, inclusief het gekozen aantal. Bij één binnenunit verschijnt geen extra punt. De buitenunit- en leidingroutesecties blijven éénmalig en vragen dus niet per binnenunit dezelfde foto's.

### BL-006 — Externe LLM-provider

- **Status:** done *(clientlaag; activering via env + key + budgetcaps)* · **Prioriteit:** medium · **Datum:** 2026-07-18 · **Ref:** ADR-0005, `docs/ai.md`
- **Doel:** OpenAI (of vergelijkbaar) client achter `AiClientInterface` naast null/fake/heuristic.
- **Resultaat:** `OpenAiClient` (OpenAI-compatibel, Laravel `Http`, JSON-mode) achter `AiClientInterface`; provider-keuze op `AI_PROVIDER`; `AiInputRedactor` verwijdert e-mail/telefoon vóór verzending; config `AI_BASE_URL`/`AI_MODEL`/`AI_API_KEY`/`AI_TIMEOUT_SECONDS`. Standaard `null`; getest met `Http::fake()`.
- **Resterende gate (niet-code):** key + budgetcaps + gewenste featurevlaggen in `.env` door producteigenaar. Geen e-mail/telefoon/adres in AI-payloads; soft-fail zonder provider.

### BL-108 — DPIA-/privacytoets-poort voor AI verwijderd

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-25 · **PR:** #110 · **Epic:** E4 · **Band:** A · **Volgt op:** BL-006/020/041/049
- **Aanleiding:** producteigenaar wil de DPIA-/privacytoets-poort voor AI-functies weg; die stond in docs/comments als “pas na DPIA” maar blokkeerde runtime niet.
- **Resultaat:** geen runtime-DPIA-check gevonden of toegevoegd. Documentatie, config-comments en env-voorbeelden spreken niet langer van een DPIA-activatiepoort. AI hangt van `AI_PROVIDER` / key / featurevlaggen / budgetcaps af. Daarnaast: expliciete OpenRouter-docs, optioneel `AI_VISION_MODEL` + attributieheaders, key-redactie in exceptions. Intact: budgetcaps, PII-redactie, geen beeldbytes in logs/DB, soft-fail, intakeveld `privacy_consent`. ADRs blijven ongewijzigd (immutabel).
- **Acceptatie:** `composer check` groen; docs/CHANGELOG/backlog bijgewerkt.

### BL-109 — Dossiersynthese: enum-normalisatie + volledige validatiefouten

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-25 · **PR:** #111 · **Epic:** E9 · **Band:** AI · **Volgt op:** BL-041/108 · **Ref:** staging intake 63 / ai_run 85
- **Aanleiding:** na meterkastfoto faalde `dossier_synthesis` soft met `ValidationException` op `option_proposals.0.connections.2.length_class` (model leverde waarde buiten `short|medium|long|unknown`); provider-call zelf slaagde. `error_message` toonde alleen de eerste fout (“and 1 more error”).
- **Resultaat:** `DossierSynthesisOutputNormalizer` + `AiEnumNormalizer` normaliseren enums vóór validatie (synoniemen/haakjes; `unknown`-fallback waar toegestaan; `approved` wordt nooit genormaliseerd naar een schrijfbare status). Prompt `dossier-synthesis-v3` met strikte tokens. `AiValidationFailureFormatter` schrijft alle attributen + afgewezen waarde naar log/`ai_runs.error_message`. Soft-fail/budget/PII/beeldbytes intact. Geen env-only fix.
- **Acceptatie:** Pest met afwijkende `length_class` slaagt; `composer check` groen.

### BL-110 — Ruimtematen blijven bewaard na opslaan + herladen

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-10-02 · **Epic:** E8 · **Band:** A · **Volgt op:** BL-039/101 · **Ref:** demo-walk 24 sep intakes 77/78
- **Aanleiding:** op `/intakes/{id}/opname` gaf “Wijzigingen opslaan” “Ruimte bijgewerkt”, maar na herladen stond opnieuw “Maten nog leeg”. Oorzaak: workspace-GET roept `DossierManager::initialize()` → `syncRooms` die `dimensions` overschreef met lege antwoorden uit de template-brug.
- **Resultaat:** `syncRooms` merge’t maten (bestaande winnen); naam/gebruik bij bestaande kamers niet meer wissen. Waarschuwing bij ongeopgeslagen matenformulieren. Featuretest: L×B opslaan + workspace-reload houdt 4,2×3,1 / 13,0 m².
- **Acceptatie:** Pest groen; staging-smoke: maten blijven na opslaan + herladen.

### BL-111 — AI-voorstel-fout in foutstijl + BL-109 meenemen

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-10-02 · **Epic:** E9 · **Volgt op:** BL-109 · **Ref:** demo-walk 24 sep
- **Aanleiding:** “AI-voorstel vernieuwen” toonde mislukte synthese in groene statusbalk; BL-109 (enum-normalisatie) stond open als draft-PR.
- **Resultaat:** BL-109 meegenomen; mislukte/uitgeschakelde synthese flasht `session('error')` met rode alert i.p.v. groene `status`.
- **Acceptatie:** Pest op foutstijl; staging: vernieuwen levert voorstel of rode foutmelding.

### BL-112 — Aanspreekvorm je consistent

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-10-02 · **Epic:** E5 · **Volgt op:** BL-052 · **Ref:** `docs/language.md`
- **Aanleiding:** klantpad mengde “Je bekijkt…” (demo) met “Met uw hulp… / Uw installateur”.
- **Resultaat:** klantwizard, follow-up, klantmails, auth-copy en 404 op **je/jij/jouw**. Gepubliceerde templatevragen ongemoeid (ADR-0001).
- **Acceptatie:** geen `uw` meer in geraakte views/mails; Pest-asserts bijgewerkt.

### BL-113 — Nederlandse foutpagina’s 403/405/419/500/503

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-10-02 · **Epic:** E5 · **Volgt op:** BL-066/092
- **Aanleiding:** GET op POST-only routes (bijv. ruimte-update) toonde Engelse Symfony “Oops! An Error Occurred”.
- **Resultaat:** branded NL-pagina’s voor 403/405/419/500/503 (zelfde stijl als 404); gedeelde `_layout`.
- **Acceptatie:** Pest render-checks; staging GET op POST-route toont NL 405.

### BL-114 — Sticky Volgende stap onderschept geen klikken

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-10-02 · **Epic:** E6 · **Volgt op:** BL-053/054 · **Ref:** 1280×800 / 390
- **Aanleiding:** sticky balk over Foto maken / velden onderschepte klikken.
- **Resultaat:** `pointer-events-none` op sticky container, `pointer-events-auto` op interactieve kinderen.
- **Acceptatie:** staging: file-picker onder sticky bereikbaar.

### BL-117 — Installateur kan technisch open punt afhandelen vanuit de survey-werkplek

- **Status:** backlog · **Prioriteit:** high · **Epic:** E7/E8 · **Band:** na BL-116 · **Volgt op:** BL-116 · **Ref:** ADR-0015
- **Aanleiding:** na BL-116 blijven technische `*_open`-punten (pomp, route, boringen, stroom) bewust open in show/rapport; er is nog geen UI/actie om ze vanuit de survey-werkplek af te handelen. Vandaag sluit ook niets anders attention points via antwoordbron.
- **Doel:** de installateur kan een technisch open punt beoordelen en afronden vanuit de survey-werkplek, met herleidbaar besluit in het dossier.
- **Scope:** werkplek-UX + persistente afhandeling van system `*_open`-punten; geen heropening van klanttechnische ja/nee.
- **Niet in scope:** klantwizard-wijzigingen; AI die zelf sluit.
- **Acceptatie:** open technisch punt is vanuit de werkplek afhandelbaar; status zichtbaar in show/rapport; Pest + `composer check` groen.

### BL-116 — Technische beslissingen uit klantvragen (klanttest 2026-10-02 P0)

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-10-03 · **PR:** #115 · **Epic:** E3/E7 · **Band:** klanttest P0 · **Volgt op:** BL-077/103 · **Ref:** productregels Joris + Notion-klanttest · **ADR:** [0015](decisions/0015-runtime-filter-technical-decision-questions.md)
- **Aanleiding:** case 80 — na Condensafvoer “Weet ik niet” kreeg de klant een verplichte ja/nee over condenspomp; hetzelfde patroon bij leidingroute, boringen en technische stroomvragen.
- **Doel:** klant toont situatie (foto/observatie) en wensen; technische beslissingen (pomp, route, boringen, elektrische voorziening) blijven open voor installateur; AI mag voorstellen; geen stilzwijgende ja/nee-default.
- **Scope:** `VisibilityResolver`+`TechnicalDecisionKeys` (ADR-0015); technische bron zonder antwoord = voldaan in alle modi; airco v17 optionele drain-observatie + altijd zichtbare `drain_photo`; optionele `outdoor_mount_type`; leesbare AI-/klantlabels op `*_open`; `dossier-synthesis-v4`.
- **Niet in scope:** foto-first/bekende velden (andere stroom); afhandelen van open punten (BL-117); herberekenen open-puntlabel na late fotoafleiding; rebase op #117 tot gevraagd.
- **Acceptatie:** klant rondt af zonder verzonnen techniek; “Weet ik niet” → afvoerfoto (ook op v16); open punten blijven staan (ook bij AI-/klantwaarde); Pest + `composer check` groen.
- **Resultaat:** PR #115; review-rondes 1–3.
### BL-119 — Klanttest 2 okt P1: foto-stelligheid, interne velden, verkeerde-fotofeedback

- **Status:** in_progress · **Prioriteit:** high · **Epic:** E4/E7/E9 · **Band:** AI/foto · **PR:** #119 · airco v19
- **Aanleiding:** case 80 buitenunitfoto → “zeker geen doorboring”; interne velden als klantvraag; verkeerde foto’s zonder feedback.
- **Doel:** content_assessment + soft-continue; InternalCustomerQuestions; TechnicalDecisionKeys routevoorstellen; refrigerant PipeRoute|OutdoorUnit.
- **Acceptatie:** Pest groen; `composer check` groen.


### BL-125 — AI-trace retentie, export, request_id en PDF-downscale

- **Status:** done · **Datum:** 2026-10-03 · **PR:** #130 · **Prioriteit:** high · **Epic:** E4/E5 · **Band:** AI/ops · **Volgt op:** BL-116- **Doel:** traces overleven demo-purge (`intake_id` nullOnDelete + `intake_ref_id`/`is_demo`); retentie alleen via `ai:purge-traces`; `request_id`; consistente verplichte tracevelden per call type; `ai:traces:export` (jsonl/md, bundling, split, masking); demo-purge ruimt uploadmap op; PDF embedt downscaled foto’s (max 1600px / JPEG ~75) zonder originelen te wijzigen.
- **Waarom niet `ai_runs`:** blijven cascadeOnDelete — operationele/idempotente apply-records zonder intake; duurzame diagnostiek zit in `ai_traces`.
- **Resultaat:** merge #130.

### BL-134 — Hotfix: legacy photo-assessment pending niet herqueuen

- **Status:** in_progress · **Prioriteit:** high · **Epic:** E4 · **Volgt op:** BL-127 (#133) · **Ref:** prod v1.4.0 · rebased onto main@2d0871e — intake 23 / upload 82 kreeg onterecht `photo_assessment`
- **Aanleiding:** migratie `2026_10_03_200000` backfillde historische uploads zonder `content_assessment` als `pending` (+ `assessment_queued_at=now`). Watchdog `photos:requeue-pending-assessments` (everyMinute) herdispatched die naar `AssessUploadedPhotoJob` → AI-kosten + datawijziging op oude/submitted intakes.
- **Doel:** (1) migratie legacy pending → terminal (`assessed`/`not_assessed`), NULL blijft NULL; (2) watchdog alleen pipeline-dispatched (`attempts>=1`) + max-age + klantfase + cap — submitted/closed nooit aanraken; (3) job op submitted/closed: `sealPreservingContent` (geen AI, geen content_assessment-overwrite, geen event); (4) Pest incl. exacte prod-repro intake 23.
- **Acceptatie:** legacy pending niet herqueued; verse stuck pending wél; submitted nooit AI; cap werkt; `composer check` groen.

### BL-132 — AI-trace veldverbeteringen (provider id, cost, queue, redactie)

- **Status:** done · **Datum:** 2026-10-03 · **PR:** #136 · **Prioriteit:** high · **Epic:** E4/E5 · **Band:** AI/ops · **Volgt op:** BL-125 · **Ref:** follow-up lege `request_id` / grove kosten na #130
- **Doel:** `request_id` + `provider_response_id` (OpenRouter completion `id`) en stabiele `correlation_id` per request/upload; generation settings in `model_parameters`; `queue_wait_ms` + `attempt`/`retry_count`; fijnmazige `estimated_cost` (provider `usage.cost`); GPS/EXIF-redactie; minder false positives (huisnummer/m²/IDs).
- **Acceptatie:** Pest voor OpenRouter-id/cost/queue/GPS/false-positives; `composer check` groen; docs/ai.md + database.md bijgewerkt.
- **Resultaat:** merge #136. Resterende gaten (ai_runs.provider_request_id, skip-runs, seed/queued_at, export finish_reason) → **BL-144**.

### BL-120 — Klanttest P2: voortgang, uploadfases, je-vorm

- **Status:** done · **Datum:** 2026-10-03 · **PR:** #118 · **Prioriteit:** high · **Epic:** E1/E5/E7 · **Volgt op:** BL-022/038/112/119 · **Ref:** klanttest 2 okt 2026 P2 · airco v20
- **Doel:** klantvoortgang op afgeronde taken; zichtbare Uploaden/Beoordelen-fases met timeout/herstel/dedupe; je-vorm + feitelijke vrije-groepuitleg in airco v20.
- **Acceptatie:** “Onderdeel 1 van 1” start op 0%; twee Livewire-round-trips + remount/Alpine-timeout; templatevragen zonder u/uw; vrije-groephelp zonder “lege plek = vrije groep”.
- **Scope:** ProgressCalculator/FollowUpProgressCalculator + PrefillSources; IntakeWizard uploadfases (behoudt #117 timings/`rememberStoredUpload` en #119 content-assessment); airco v20 op v19. Geen dubbele logging of meta.internal.

### BL-121 — Fotobeoordeling via queue (503-fix)

- **Status:** done · **Datum:** 2026-10-03 · **PR:** #124 · **Prioriteit:** high · **Epic:** E4 · **Volgt op:** BL-119/BL-123 · **Ref:** prod-incident 3 okt 2026 (5×503 / 40s, LiteSpeed LVE EP20)
- **Doel:** alle AI-fotobeoordeling uit de webrequest naar `AssessUploadedPhotoJob` (`ai-photo`); poll in wizard; soft-fail `not_assessed`; complete ai_trace↔ai_run; cron/docs.
- **Acceptatie:** upload dispatcht job zonder sync AI; poll toont resultaat; failure → not_assessed; `composer check` groen; hosting-cronregel in DEPLOYMENT.md.
- **Resultaat:** queue `ai-photo` + poll; soft-fail `not_assessed`; hourly scheduler-worker + minutelijk `--queue=ai-photo,default`.

### BL-127 — Foto-assessment terminale status + watchdog

- **Status:** done · **Datum:** 2026-10-03 · **PR:** #133 · **Prioriteit:** high · **Epic:** E4 · **Volgt op:** BL-121 (#124) · **Ref:** staging intake 78 (uploads 187/188/190 stuck “Ontvangen”, jobs=0)
- **Aanleiding:** na #124 bleven sommige uploads op `usability_verdict` zonder `content_assessment` / `photo_assessment` ai_run; poll wachtte oneindig. Oorzaken: job early-return zonder terminal status, `too_small` zonder pipeline-afronding, verloren queue-jobs na deploy, recover met stale relations.
- **Doel:** elke upload precies één terminale `assessment_status`; poll stopt altijd (soft-timeout ~90 s); `ai_runs.upload_id`; watchdog herdispatch pending > ~3 min.
- **Acceptatie:** Pest voor zelfde file/twee vragen, too_small→heuristic_rejected, AI-fout→not_assessed, watchdog; `composer check` groen.
- **Resultaat:** PR #133; terminal `assessment_status` + soft-timeout + `ai_runs.upload_id` + watchdog.

### BL-131 — Wizard: stabiele stap-id + scoped foto-feedback

- **Status:** done · **Datum:** 2026-10-03 · **PR:** #129 · **Prioriteit:** high · **Epic:** E1/E4 · **Volgt op:** BL-121 (#124) · **Ref:** klantwizard room_name-shrink + stale foto-hints
- **Aanleiding:** na `room_name` invullen kromp de stappenlijst; `Volgende`/`saveStep` valideerden via verschoven `stepIndex` (andere vraag) of stalen form-`upload_ids`. Foto-hints en “Na je foto…”-notities bleven zichtbaar na Vervang/Verwijderen zonder reload.
- **Doel:** navigatie + verplichte-check via stabiele `activeStepKey`; foto-hints gescopeerd op upload-ids + analysis-token; clear bij delete/replace/nieuwe upload; fotovalidatie via DB (`PhotoContentSatisfaction`), niet via Livewire-form.
- **Scope:** `IntakeWizard` (+ Pest). Bouwt op BL-121 queue/poll + BL-129 UX; **geen** sync AI in de Livewire-request. Nummering: BL-130 elders bezet (#125 follow-up) → dit item is BL-131.
- **Acceptatie:** room_name → wall_outlet zonder index-drift; shrink/grow mid-flow stabiel; stale hints weg na replace/delete; known-facts skip + “Weet ik niet” intact; `composer check` groen.
- **Resultaat:** `activeStepKey`/`resolveDisplayedStep`/`photoHintScope`; Pest `WizardNavigationPhotoFeedbackTest` (queue+poll); geen sync AI.

### BL-122 — Soft catalogus-prefill (case 81 regressie)

- **Status:** done · **Datum:** 2026-10-03 · **PR:** #120 · **Prioriteit:** high · **Epic:** E3/E9 · **Volgt op:** BL-118/120 · **Ref:** staging demo intakes 67/68, klanttest case 81
- **Aanleiding:** na #115–#119 produceerde AI-tekstprefill voor de lange multi-room openingszin (case 81) niets (0 kamers, klantvraag koelen/verwarmen opnieuw), terwijl korte case 80 wél werkte. Oorzaak: harde envelope-validatie (`evidence` max 500) dumpte de hele catalogusrespons wanneer het model de openingszin (>500 tekens) als evidence echo’de; lokale parser geeft bij herhaald kamertype `null`.
- **Doel:** geldige fills altijd toepassen; te lange evidence inkorten; één kapotte fill alleen die fill rejecten (reden in AI-trace); betere `error_message` bij harde fouten.
- **Scope:** `RequestPrefillOutcomeClassifier`, `PrefillAnswersFromKnownContext`, `EvaluateRequestIntent`; Pest case 80/81 stagingteksten + unit soft-envelope. Geen template-/promptversiebump.
- **Acceptatie:** case 81 met evidence = volledige openingszin + één scalar-fill → kamers/feiten opgeslagen, technische keys uitgesloten; `composer check` groen.
- **Resultaat:** soft-envelope + per-fill apply-isolatie + staging-regressietests; AI-trace toont `validation_errors` bij ingekorte evidence.


### BL-133 — Staging AI-trace fixes (fusebox/glass/prefill/follow-up)

- **Status:** in_progress · **Prioriteit:** high · **Epic:** E3/E4/E9 · **Band:** AI/foto · **Volgt op:** BL-126/127/129 · **Ref:** staging intakes 76–78 (pre-#126 traces) · **PR:** #135
- **Aanleiding:** meterkast “groepsruimtes bezet” → free_group Nee; glas leeg; cooling uit “Nog geen airco”; size-banden mismatch; “handmatig controleren” als klanttaak; follow-up zonder trace; gedeelde correlation_id.
- **Doel:** `empty_module_space` + nooit free_group_known uit foto; glazing_type + unknown glas/zon; size = RoomAreaAcceptance; prefill-guard; filter interne notities; follow-up trace/assessment; correlation per upload (op BL-127 `upload_id`/lifecycle).
- **Scope:** fusebox/room/prefill/dossier prompts + Assess*/Derive*/job/classifier/normalizer; airco **v23** (op v22 UX); géén OpenAiClient; geen dubbele assessment_status-kolommen.
- **Acceptatie:** Pest per finding; `composer check` groen.
- **Opmerking:** oorspronkelijk als BL-127/BL-129/BL-130/BL-132 gestart; hernummerd naar **BL-133** na merge van #133/#131/#134/#125/#129/#136 (BL-129–132 bezet).

### BL-126 — Prompt/vision quality: route, ownership, kamernamen, classificatie

- **Status:** done · **Datum:** 2026-10-03 · **PR:** #126 · **Prioriteit:** high · **Epic:** E3/E4/E9 · **Band:** AI/foto · **Volgt op:** BL-119/121/122 · **PR:** #126
- **Aanleiding:** routefoto (goot/doorvoer) → “Dit is een andere foto”; ownership flaky; Ouders/Kind niet op labels; free_group Ja/Nee wisselend; glas leeg bij grote ramen.
- **Doel:** route-categorie mapping + prompts; OwnershipNormalizer; room_name→installer labels; unknown i.p.v. gok; classification temperature 0 via config (zonder OpenAiClient-internals).
- **Scope:** extraction/prefill/photo-assessment prompts + PhotoSubject/PhotoContentAssessment mapping (compatibel met `AssessUploadedPhotoJob`); géén dossier-synthesis/OpenAiClient.
- **Acceptatie:** fixture-test routefoto; ownership-phrasings; room_name sync + skip; Vervang foto/Toch doorgaan intact; lege woonkamer geen extra stopcontactvraag; `composer check` groen.
- **Resultaat:** merge #126.

### BL-172 — Eenvoudige klantopname (airco v34)

- **Status:** done · **Datum:** 2026-11-27 · **PR:** #323 · **Prioriteit:** high · **Epic:** E1/E3/E7 · **ADR:** [0017](decisions/0017-simple-customer-intake.md)
- **Aanleiding:** producteigenaar 27 nov: klant moet eerst in eigen woorden zeggen wat hij wil, dan foto’s (ruimtes, buitenunitplek, meterkast) en een open wensenveld met voorbeeldvragen; de rest halen we uit tekst, foto’s en BAG/energielabel/3DBAG/luchtfoto. Geen vragen weggooien.
- **Scope:** airco **v34** (`audience: installer` op alle niet-klantvragen; `room_facade_side` als companion op het kamerfotoscherm; `app_control_wanted`; `wish_prompts`); `CustomerAudience` + `SimpleCustomerFlow`; geen known-summary in v34; wensenscherm met dynamische voorbeeldvragen + dicteertip; prompt `request-prefill-v16` met `customer_wishes`; `PrefillFromCustomerWishesJob` na versturen vóór samenvatting/synthese.
- **Acceptatie:** Playwright `27-bl172-simple-flow` (390 px tot bedankt; overige specs gepind op v33 via `INTAKE_SEED_LATEST_AIRCO_TEMPLATE_VERSION`); Pest `Bl172SimpleCustomerFlowTest` (stappen, voorbeeldvragen, compleetheid zonder installateursvragen, gevelkant blijft op het scherm, keten + post-submit prefill zonder nieuwe ruimtes); v33-regressietests gepind met `pinAircoTemplateVersion(33)`; `composer check` groen.
- **Niet in scope:** klantpagina met bevindingen (BL-174); automatische gevelrichting (BL-173).

### BL-173 — Gevelrichting per ruimte uit BAG-contour

- **Status:** backlog · **Prioriteit:** medium · **Epic:** E3/E9 · **Volgt op:** BL-172
- **Doel:** uit de BAG-pandcontour en de dichtstbijzijnde straat (voorgevel) de kompasrichting van voor-/achter-/zijgevel afleiden; samen met `room_facade_side` geeft dat per ruimte de zonkant (`sun_exposure`-voorstel). Luchtfoto (noord-boven) alleen als visuele controle, pixels nooit als bron van waarheid.
- **Acceptatie:** feit met herkomst + zekerheid in het dossier; geen overschrijving van klant-/installateursantwoorden; eval-cases op enkele echte (privacyveilige) adressen.

### BL-188 — Schildersdemo click-ID's via teruglink

- **Status:** done · **Datum:** 2026-12-27 · **Prioriteit:** high · **Epic:** E5 · **Volgt op:** BL-186 / jpweb #185 · **Aanleiding:** bezoeker opent demo vóór advertentietoestemming; click-ID raakt kwijt bij terugkeer
- **Doel:** optionele `jpwc_demo_*` queryparams op `/demo/start` tijdelijk in demosessie; alle jpweb-teruglinks zetten ze terug vóór het anker (UTM + anker behouden); verlopen sessie → niets; airco ongewijzigd.
- **Acceptatie:** strikte validatie; geen cookies/storage/DB/logs/ad-calls; allowlist `DemoReturnLink` intact; Pest `SchildersDemoFunnelTest`; geen merge/deploy zonder akkoord.
- **Resultaat:** `DemoReturnLink::clickParameters`/`withClickParameters`; sessie `public_demo_click_params`; `PublicDemoSession::proposalUrl` append; StartDemoController alleen schilders.

### BL-187 — Klantwizard bereikbaar op lage landscape (~844×390)

- **Status:** done · **Datum:** 2026-12-27 · **Prioriteit:** high · **Epic:** E1/E7 · **Volgt op:** BL-186 / #348 · **Aanleiding:** staging-regressie na flex-footer: demobanner+kop buiten scroll → ~12 px middenvlak
- **Doel:** op lage schermen (telefoon liggend, toetsenbord) blijven vraag, invoervelden en knoppen bereikbaar voor airco én schilders (demo en gewone opnames), zonder dat de knoppenbalk keuzes overlapt.
- **Acceptatie:** chrome in `customer-wizard-scroll`; footer erbuiten; Pest `KlantwizardLageSchermenLayoutTest`; viewport-checks 844×390 / 390×844 / 1440×900.
- **Resultaat:** demobanner/kop scrollen mee; `h-[100dvh]` + `interactive-widget=resizes-content`; stapwissel scroll-top / fout-scroll / autosave behoudt positie; ≤500 px hoog → document-scroll; bedankadres houdt postcode+plaats bij elkaar.

### BL-186 — Schildersopname branche-template + demo-flow

- **Status:** done · **Datum:** 2026-12-27 · **PR:** #345 + #347 + restpunten-polish · **Prioriteit:** high · **Epic:** E1/E5/E7 · **Aanleiding:** brief schilders Digitale Opname (26 dec 2026)
- **Doel:** complete schildersversie via bestaande template-engine: 6 klantstappen (type → wat → staat → bereikbaarheid → foto’s → timing/contact), conditioneel binnen/buiten/beide, demo-tenant met `?template=schilders`, geen airco-aandachtspunten op niet-airco templates.
- **Acceptatie:** template `schilders` v1 gepubliceerd via seeder; create-formulier toont survey-templates (airco + schilders, geen profielbeheer); demo `GET|POST /demo/start?template=schilders`; Pest `SchildersTemplateFlowTest`; geen merge/deploy zonder akkoord.
- **Resultaat (PR):** zie CHANGELOG Unreleased · `database/data/templates/schilders/v1.php` · `SurveyTemplates` · CompletenessChecker airco-gate · CustomerCompletionSummary highlights. **Fix:** wizard-groep rendert `multi_choice`/`short_text`; werkplek zonder airco-beslisgebieden voor schilders. **Restpunten:** flex-voettekst i.p.v. fixed overlap; schildersteksten (samenvatting/detail/bedankt); filter valse “geen overzichtsfoto”-AI-punten.

### BL-185 — Profielbeheer website-start (`/profielbeheer/start`)

- **Status:** done · **Datum:** 2026-12-11 · **Prioriteit:** high · **Epic:** E5 · **Volgt op:** BL-175/BL-184 · **Aanleiding:** nieuwe schilders via jpwebcreation.nl zonder persoonlijke briefcode
- **Resultaat:** `GET`/`POST /profielbeheer/start` (optioneel `?branche=schilder`); case met `entry=website`, `trial_months=0`, Places-lookup soft-fail → `onbekend`; redirect naar bestaande flow; throttle 10/min; Pest `WebsiteStartRouteTest`.

### BL-184 — Profielbeheer round 10 (joris_e2e + staging-mail)

- **Status:** in_progress · **Datum:** 2026-12-10 · **Prioriteit:** high · **Epic:** E5 · **Volgt op:** BL-183 / UX-hertoets 9 PASS · **Aanleiding:** volledige keten-test door Joris (brief → einde) met echte mails naar info@
- **Doel:** verse pilot `joris_e2e`; hard staging-mailguard → alleen info@; SMTP-status/enable via workflow; handmatig één latere mail afvuren zonder productie.

### BL-183 — Profielbeheer UX round 8

- **Status:** done · **Datum:** 2026-12-10 · **Prioriteit:** high · **Epic:** E5 · **Volgt op:** BL-182 · **Aanleiding:** besluit Joris 10 dec 15:19 (toestemming + verificatievideo)
- **Resultaat:** `agency_create_consent_at`/`agency_create_consent_text` (v1); create_profile + day-0 pas ná vinkje; verificatievideo op scherm + `toegang-profiel-klaar`; Pest UxRound8; artifacts r8. Round 8b: videoscherm-kop «Je Google-profiel staat klaar»; eigenaar-uitnodiging één keer; afsluitzin; mail de-dupe; artifacts r8b. Round 8c: «Je doet twee dingen» + videostappen Nu laten verifiëren/drie dingen; afsluitzin zonder doorlooptijd; consent-fout focus; artifacts r8c.

### BL-182 — Profielbeheer UX round 7

- **Status:** done · **Datum:** 2026-12-10 · **PR:** #334 · **Prioriteit:** high · **Epic:** E5 · **Volgt op:** BL-181 · **Aanleiding:** besluit Joris 10 dec (Beheerder, niet eigenaar) + hertoets 6 restpunten
- **Resultaat:** Beheerder-only uitnodiging; geen_profiel → klant eigenaar / Joris beheerder; Dagbord eigendom-overdracht; hulpbalk ~85 px; timer 180 s na morph; HTML-linkteksten; Pest UxRound7; artifacts mail-previews-r7 + r7-screenshots.

### BL-181 — Profielbeheer UX round 6

- **Status:** done · **Datum:** 2026-12-10 · **PR:** #333 · **Prioriteit:** high · **Epic:** E5 · **Volgt op:** BL-180 · **Aanleiding:** UX-hertoets 5 FAIL op PR #332
- **Resultaat:** hulpbalk sluitknop + `--help-bar-h` + input-focus hide; onbekend zonder «Laat zien hoe» + wachtcopy; access-timer 180 s; HTML «Bel mij terug»; review Klopt|Aanpassen naast elkaar.

### BL-180 — Profielbeheer UX round 5

- **Status:** done · **Datum:** 2026-12-10 · **PR:** #332 · **Prioriteit:** high · **Epic:** E5 · **Volgt op:** BL-179 · **Aanleiding:** UX-hertoets 4 FAIL op PR #331
- **Resultaat:** sticky hulpbalk (90/180 s, tick-reset, gezien pas na tik, terugkeer >10 min, geen timer op geen_profiel-toegang, 2e akkoordfout); «Weet ik niet» → review + `route_unknown`; wachttekst heeft/niet_geclaimd; routewissel-status + claim-mail; plain URL mails; pilots route-nee/claim-nee.

### BL-179 — Profielbeheer UX round 4

- **Status:** done · **Datum:** 2026-12-10 · **PR:** #331 · **Prioriteit:** high · **Epic:** E5 · **Volgt op:** BL-178
- **Resultaat:** UX-copy (akkoordknop, je gegevens, MC/Bibalie, plain URL’s, fotomail). Help onderaan «Lukt het niet?» + belverzoek/Dagbord. Places-twijfel → `onbekend` + Ja/Nee/Weet ik niet. geen_profiel: idle-scherm, `create_profile`-taak, profile-created follow-up, day0 zonder reminders tot klaar. Access-mails per route + previews; pilot `onbekend-schilder`. Pest HelpPanel/GeenProfielTask/AccessUx; E2E 28.

### BL-178 — Profielbeheer UX round 3

- **Status:** done · **Datum:** 2026-12-10 · **PR:** #330 · **Prioriteit:** high · **Epic:** E5 · **Volgt op:** BL-177
- **Resultaat:** Klopt dit? toont max 5 schone diensten + NL-telefoon (`CustomerFacingText`); geen apart «geen website»-scherm; Bijna klaar CTA «Ja, start mijn abonnement» + zin «Je krijgt elke maand een factuur per mail» (geen SEPA/incasso); access-mails/uitleg = uitnodigen-beheerder (default `invite_manager`); mail CTA 44px + «Groet, Joris»; HTML+TXT previews via `/p/{code}`; `AccessMailGate` skip op case-data (`manager_confirmed` / `gbp.received`); Jamie-pilot `access_status` sinds 2026-11-29 → access-stap + day0/2/5 overgeslagen. Pest AccessUx/MailPreview/TrialMonths/FactSheet. Zie `docs/profielbeheer.md`.

### BL-177 — Profielbeheer fresh pilots + access UX-hertest + mail-previews

- **Status:** done · **Datum:** 2026-12-10 · **Prioriteit:** high · **Epic:** E5 · **Volgt op:** BL-176
- **Resultaat:** workflow input `fresh`; Bibalie feitenblad 09; access-copy Google Help (claim/aanmaken/toevoegen); mail-previews onder `resources/profielbeheer/mail-previews/` + Bearer-routes; Pest AccessUx/MailPreview/import-fresh. Zie `docs/profielbeheer.md`.

### BL-176 — Profielbeheer status.json Bearer-only

- **Status:** done · **Datum:** 2026-12-10 · **PR:** #328 · **Prioriteit:** high · **Epic:** E5 · **Volgt op:** BL-175
- **Aanleiding:** `GET /profielbeheer/{code}/status.json` was publiek en toonde o.a. `company_name`, `kvk_number`, `place_id` en `customer_url` (klanttoken).
- **Resultaat:** zelfde Bearer `PROFIELBEHEER_INTERNAL_TOKEN` als import; zonder token 401. CLI `profielbeheer:status` blijft voor SSH. Pest `StatusJsonAuthTest`.

### BL-175 — Profielbeheer-keten (mail + brief/QR)

- **Status:** done · **Datum:** 2026-12-10 · **Prioriteit:** high · **Epic:** E1/E5/E7
- **Resultaat:** template `profielbeheer` v1 + Livewire-flow `/profielbeheer/{code}`; `entry` mail|brief; `trial_months` per case (Jamie 2, schilders 0); feitenblad-import CLI + `POST /internal/profielbeheer/import` (Bearer); aanvraag-keuze kennismaken/profiel-eerst = `accepted_via=aanvraag` + voorwaardenknop «Klopt, ga verder»; `terugbellen` zonder formlink; status met `next_step`. UX B/C/D/E/G (geen SEPA, bronlabels twee woorden, telefoon uit config). Docs: `docs/profielbeheer.md`. Pest `tests/Feature/Profielbeheer/*`.
- **Buiten scope:** aanbod-/toegang-/foto-/maandmails en Rompslomp (`jpwebcreation-scripts`); bestaande QR-landingspagina’s/`aanvraag.php` ongewijzigd.

### BL-174 — Klantpagina “Dit hebben we gevonden” + versturen

- **Status:** done · **Datum:** 2026-11-27 · **PR:** gestapeld op #323 (branch `claude/bl-174-klantpagina-bevindingen`) · **Prioriteit:** high · **Epic:** E1/E7 · **Volgt op:** BL-172
- **Resultaat:** airco **v35**: versturen = controlepagina (`meta.review_page`) met luchtfoto, *Je woning* / *Je ruimtes* / *Je wensen* met herkomst, foto’s en correctieveld `customer_corrections`; `privacy_consent` vóór de controlepagina. `CustomerFindings`, route `customer.aerial.show`, prompt `request-prefill-v17` (correcties gaan vóór afleidingen), job ook bij alleen correcties. Vervolgvraag installateur: bestaande follow-up rounds; `SendCustomerFollowUpRequest` kent geen embed-beperking (code gecontroleerd, nog niet functioneel getest). Pest `Bl174ReviewPageTest`; E2E spec 27 uitgebreid.
- **Doel:** na de korte opname één pagina voor de klant: adres, luchtfoto van de woning, foto’s, en in gewone taal wat we uit tekst/foto’s/BAG/energielabel haalden, met per punt “klopt niet?” (correctie = klantuitspraak, geen feit). Knop **Versturen** stuurt naar de installateur; versturen wacht niet op de AI (AI-punten verschijnen zodra klaar).
- **Let op:** klant ziet niet het installateursrapport (geen zekerheidsscores/interne notities). Installateur kan daarna via bestaande follow-up rounds (tekst/foto/document/keuze) een extra vraag stellen; check dat dat ook vanuit embed-intakes werkt.

### BL-169 — UX-review embed: stap 1, Afronden, merk, known-summary, overal

- **Status:** done · **Datum:** 2026-11-13 · **PR:** #322 · **Prioriteit:** high · **Epic:** E1/E7 · **Band:** A · **Ref:** UX-review staging embed 13 nov (cijfers &lt;8)
- **Scope:** punt 2 stap 1 pandregel + leeg reden-veld; punt 4 Afronden-teksten/validatie; punt 5 merk-radio + sticky padding + closing altijd in flow; punt 6 known-summary per ruimte; overal postcode-spatie + embed-autosave-tekst. Geen foto-stappen/bedankscherm/embed-pagina (parallel → BL-171/#320).
- **Doel/resultaat:** klantwizard onder UX-cijfer 8 voor deze schermen. Pest `Bl169UxWizardFixTest`; E2E `26-bl169-ux-wizard-fix` + screenshots 390/1440. Branch merge’t #320/v33 als BL-171.

### BL-171 — UX-review ≤8: embed-test/form, verhuurder, differs-link + Opgeslagen

- **Status:** done · **Datum:** 2026-11-13 · **PR:** #320 · **Prioriteit:** high · **Epic:** E1/E5/E7 · **Band:** A · **Volgt op:** BL-165/166/168 · **Ref:** UX-review staging embed 13 nov, punten 7–9 (overige punten parallel door andere agents)
- **Aanleiding:** Joris wil alles onder UX-cijfer 8. Punten 7–9: driedubbele frames + hint op `/embed-test`; zware AVG-tekst; Toevoeging-label breekt; verhuurdervraag/opties; “Gegevens over het gebouw.”; stippelrand-differs; losse Opgeslagen-regel.
- **Doel:** (7) één witte kaart in embed-test, geen hintregel; AVG “Ik geef … te gebruiken. Privacy”; fout alleen “Zonder dit vinkje…”; Toev. + aria. (8) “Weet je verhuurder ervan?” + nieuwe optielabels; map yes/not_asked/no in dashboard/bedankt; geen building-subtekst. (9) “Verschilt dit per ruimte?” als link; Opgeslagen in voortgangsregel met vinkje.
- **Scope:** embed views + `StoreEmbedIntakeRequest`; airco **v33**; `LandlordPermissionLabels` + weergave in answerblocks/completion/dossier/rapport; wizard blade (differs + save); Pest + Playwright embed/differs; screenshots 390/1440.
- **Acceptatie:** Pest groen; E2E `19-embed-iframe-resize` + differs; screenshots zonder echte PII.
- **Nummer:** parallel als BL-169 in #320; hernummerd naar **BL-171** (BL-169 = stap1/Afronden/merk/known-summary).

### BL-168 — Verschilt per ruimte op zon: verdieping/glas + Afronden-terugsprong

- **Status:** done · **Datum:** 2026-11-13 · **PR:** #318 · **Prioriteit:** high · **Epic:** E1/E7 · **Band:** A · **Volgt op:** BL-164/#315 · **Ref:** klant-hertest 13 nov staging embed 2037GR 273, airco-flow, prod v1.4.97 · parallel gestart als BL-165; embed-test behield BL-165 via #317 → dit item is BL-168
- **Aanleiding:** (1) **Verschilt per ruimte** op de gedeelde zonvraag → flow naar kamer 1; verplichte verdieping pas bij Afronden (“Nog niet alles is klaar”); link werkte maar daarna ~20 beantwoorde stappen opnieuw. (2) Glasvragen (optioneel) verdwenen stil — installateur mist info zonder melding.
- **Oorzaak:** room `sort_order` zet zon/glas vóór verdieping; `chooseSharedDiffers` landde op `room-1::*` ná het hele gedeelde blok, waardoor latere shareables wegvielen. Afronden-return: na antwoord verdween de stap via `updated`/realign zonder `photoFixReturnStepKey` te honoreren → sprong naar kamerfoto’s i.p.v. terug naar Afronden.
- **Doel:** verdieping én glas in normale volgorde na zon-differs; Afronden-link → fix → direct terug (geen herwalk); voortgang monotoon (BL-164).
- **Resultaat:** differs-expansie in het gedeelde blok; `updated`/`next` honoreren return-anker; Pest `Bl165DiffersFloorGlassOrderTest`; E2E `23-bl165-differs-floor-glass` + screenshots 390 (`bl165-*` artifact-namen); regressie 20/22 groen. Coëxisteert met BL-166 (airco v32 / #316) en BL-167 intro-gating (#319).

### BL-167 — Klantwizard-intro + demobanner alleen op start + known-summary

- **Status:** done · **Datum:** 2026-11-13 · **PR:** #319 · **Prioriteit:** high · **Epic:** E1/E7 · **Band:** A · **Volgt op:** BL-164 · **Parallel:** #316 (BL-166 bedrijfspand in intro) · #318 (BL-168)
- **Aanleiding:** introblok (“Met jouw hulp…” + BAG + bedrijfspand) en demobanner (“Demo — wat de klant ziet”) stonden op elke stap → veel schermruimte op 390 px.
- **Doel/resultaat:** `showWizardIntro` alleen op eerste stap + known-summary (+ prefill-wacht); demobanner mee; logo/naam/voortgang blijven. Pest `Bl167WizardIntroVisibilityTest`; 390-screenshots stap 1 / known-summary / latere stap.

### BL-166 — Klant-hertest 13 nov: bedankt, pand, teksten, huur

- **Status:** done · **Datum:** 2026-11-13 · **PR:** #316 · **Prioriteit:** high · **Epic:** E1/E7 · **Band:** A · **Volgt op:** BL-164 · **Ref:** staging embed-wizard / airco-flow hertest 13 nov
- **Aanleiding:** (1) bedankscherm zonder termijn of overzicht; (2) Grote Markt 2 (Haarlem) als bedrijfspand onder “woninggegevens” zonder waarschuwing; (3) interne stopcontact-/merkteksten, bank-voorbeeld in slaapkamer, verkeerde geluid-help, dubbele merkuitleg; (4) bij Huur geen vraag over verhuurderstoestemming.
- **Doel:** bedankt met configureerbare termijn + klantoverzicht; BAG niet-woonfunctie → “pandgegevens” + melding; energielabel alleen uit EP-Online; airco **v32** teksten + optionele `landlord_permission` in wizard/rapport; Pest + screenshots 390/1440.
- **Scope:** `CustomerCompletionSummary`, `Intake` housing helpers, airco v32, closing/known-summary copy, SharedRoomAnswers (geen room_outlet share), E2E `24-bl166-klant-hertest`.
- **Resultaat:** merge-kandidaat #316; Pest + E2E screenshots 390/1440.

### BL-165 — Embed-test introtekst voor installateurs

- **Status:** done · **Datum:** 2026-11-13 · **PR:** #317 · **Prioriteit:** medium · **Epic:** E1/E5 · **Band:** A · **Volgt op:** BL-153/160 · **Ref:** staging `/embed-test` technische lead/meta
- **Aanleiding:** boven het formulier stond technische uitleg (frame-ancestors, Happy path, Testbedrijf, Sleutel, Iframe-src) die een installateur zonder technische kennis niet helpt.
- **Doel:** korte NL-tekst (je/jij, geen we/wij/ons): kop “Zo ziet het opnameformulier eruit op jouw website” + voorbeeld-/testomgeving-uitleg. Sleutel, iframe-src en frame-ancestors alleen in HTML-comment/docs; smoke/E2E blijven groen; pagina 404 op production.
- **Resultaat:** zichtbare meta weg; Pest `EmbedRequestPrefillAndBadgeTest`; screenshots `bl165-embed-test-intro-390.png` / `…-1440.png`; E2E `19-embed-iframe-resize` ongewijzigd.


### BL-164 — Voortgang % niet naar ~97% vóór kamerfoto’s

- **Status:** done · **Datum:** 2026-11-13 · **PR:** #315 · **Prioriteit:** high · **Epic:** E1/E7 · **Band:** A · **Volgt op:** BL-163/#314 · **Ref:** staging embed-test 2037GR 273, 3 kamers, Verschilt per ruimte (verdieping + zon) na main@44550da
- **Aanleiding:** voortgang 0% → 6% → 12% → **97%** en bleef daar staan t/m kamerfoto’s en Afronding.
- **Oorzaak:** na groei van de stappenlijst (ruimtes) bleef `knownStepKeys` de korte pre-rooms-lijst; bij verdwijnen van een `_shared`-stap (antwoord voor alle kamers) zocht `realignToActiveStep` de verdwenen key niet in die stale lijst en viel terug op de **laatste** overlevende oude key (vaak `truth_confirmation`) → hoog `stepIndex` → `progressHighWater` ≈ 97%. High-water daalde daarna niet meer.
- **Doel:** % stijgt monotoon; nooit terug; nooit ≥~90% zolang verplichte stappen (kamerfoto’s) open zijn; 100% alleen na afronden; per-kamer-expansie mag % niet laten dalen.
- **Resultaat:** `landOnStepIndex` ververst `knownStepKeys`; veilige realign-anker; high-water-cap onder 90% bij open required; Pest `Bl164ProgressHighWaterDiffersTest`; E2E `22-bl164-progress-differs` + screenshots 390 (Kamer 1-foto 19%, Afronding 100%). Regressie 06/20/21 groen.

### BL-163 — Klanttest run 3: oppervlak, kamernummering, teller, Vorige/klembord

- **Status:** done · **Datum:** 2026-11-13 · **PR:** #314 · **Prioriteit:** high · **Epic:** E1/E7 · **Band:** A · **Volgt op:** BL-155/159 · **Ref:** klanttest 11 nov run 3 (2037GR 273, “3 kamers van 3 bij 5”) · parallel gestart als BL-161; outdoor behield BL-161 via #312, differs → BL-162/#313 → dit item is BL-163
- **Aanleiding:** (1) known-summary toonde “berekend uit L×B” i.p.v. 15 m²; (2) eyebrow “Woonkamer 1 van 3” / “Slaapkamer 2 van 3” mengde per-soort-index met overall totaal; (3) zichtbare “Vraag N” bleef plakken / telde terug na herladen ondanks BL-159; (4) klik Vorige zette iets op het klembord (geen `navigator.clipboard` in klantwizard — selectie-side-effect).
- **Keuze kamernummering:** overall `Kamer N van M (type)` — “van M” klopt altijd met het aantal kamers; type blijft ter oriëntatie. Per-soort zonder “van M” was minder duidelijk bij gemengde types.
- **Doel/resultaat:** derived m² als getal + L×B-toelichting; overall eyebrow; nooit zichtbare “Vraag N” (alleen balk/%); Vorige wist selectie. Pest `KlanttestRun3WizardLabelsTest`; E2E `21-klanttest-run3-labels`. Geen overlap met BL-161 outdoor / BL-162 differs.

### BL-162 — Verschilt per ruimte: per-kamer + Afronden-links

- **Status:** done · **Datum:** 2026-11-11 · **PR:** #313 · **Prioriteit:** high · **Epic:** E1/E7 · **Band:** A · **Volgt op:** BL-159/160 · **Ref:** klanttest 11 nov run 3 (2037GR 273, 3× slaapkamer 3×5) · parallel gestart als BL-161 naast #312 (outdoor behield BL-161 → dit item is BL-162)
- **Aanleiding:** na **Verschilt per ruimte** op verdieping (en zon) kwam de per-kamer-vraag niet; Afronden op ~99% toonde “Nog niet alles is klaar” met 3 dode links naar die vraag (ook na herladen). Alleen 21× Vorige + één verdieping voor alles werkte.
- **Oorzaak:** Completeness telt shareable vragen per `room-*`, terwijl de wizard tot differs alleen `_shared` toont — `goToMissing` zocht room-N-stappen die er niet zijn. Daarnaast kon differs-expansie hapëren (stale `knownStepKeys`, stille `prefill_from_previous`-kopie, marker alleen op `_shared`).
- **Doel:** na Verschilt direct per-kamer verdieping én zon; Afronden-links altijd naar een zichtbare stap; geen dode links.
- **Resultaat:** remap + force-show in `goToMissing`/`enrichCompletionMissing`; duurzame differs-marker; geen stille prefill na differs; Pest `SharedDiffersPerRoomNavigationTest`; E2E `20-differs-per-room-floors` + screenshots `bl161-*` (artifact-namen). Geen templateversie.

### BL-161 — Klanttest ronde 3: outdoor-drempel + meterkast-extra echt weg

- **Epic:** E1/E4/E7 · **Prioriteit:** high · **Status:** done · **Datum:** 2026-11-11 · **PR:** #312
- **Aanleiding:** (4) buitenunit: 0/7 tuin-/gevelfoto’s goedgekeurd over testruns — drempel na BL-158/#310 nog te streng (`detected=other` / retake). (5) meterkast: na **Toch doorgaan** kwam weer een (verplichte) `fusebox_photo_extra` — waiver un-requirede alleen; late AI zette `fusebox_clarity` terug.
- **Doel:** normale tuin/gevel → `ok`; retake alleen zwart/wazig/binnen; na Toch doorgaan geen extra meterkastfoto meer (ook niet na herladen/late job).
- **Scope:** `outdoor-assessment-v9`; `PhotoContentAssessment` outdoor-coerce; `AssessFuseboxPhotos` + `PhotoFollowUpWaiver` hide; Pest + eval-fixtures. Geen airco-templatebump; geen verschilt/kamernummering.
- **Acceptatie:** Pest outdoor garden/facade fixtures → ok; kamer/fusebox blijft wrong; N73 late AI + override → geen `fusebox_photo_extra`; `composer check` groen.
- **Resultaat:** PR #312.

### BL-160 — Embed adresbevestiging + iframe auto-resize

- **Status:** done · **Datum:** 2026-11-11 · **PR:** #311 · **Prioriteit:** high · **Epic:** E1/E5 · **Band:** A · **Volgt op:** BL-152/153/159
- **Aanleiding:** klanttest 390+desktop: (8) `type=number` huisnummer veranderde via muiswiel (2→1) → verkeerd adres; (9) vaste iframe-hoogte 720 px gaf scroll-in-scroll en invoervelden liepen op mobiel rechts buiten de kaart.
- **Doel:** tekstvelden met `inputmode`/`pattern`/autocomplete; na opzoeken bevestiging “Is dit je adres? …” met Ja/Aanpassen vóór create; host-snippet auto-resize via `postMessage`+origin-check (ook krimpen); geen horizontale overflow op 320/360/390. AVG blijft één checkbox op het embed-formulier (BL-159); geen tweede toestemming.
- **Resultaat:** tekstvelden + bevestigingsstap; `EmbedIframeSnippet` in settings/`/embed-test` met krimpende auto-hoogte (content-measure); Pest + Playwright `19-embed-iframe-resize`; browser 390/1440. Opruim: `intakes:purge-test --email-domain=…` (dry-run / `--confirm`, weigert production). Parallel gestart als BL-158; buitenunit/meterkast behield BL-158 via #310 → dit item is BL-160.

### BL-159 — Klanttest 11 nov: zon/glas-tekst, leidinguitleg, embed-toestemming

- **Status:** done (2026-11-11, PR #309) · **Prioriteit:** high · **Epic:** E1/E7 · **Band:** A · **Volgt op:** BL-153/155
- **Aanleiding:** klanttest 11 nov op staging embed: (1) zon/glas-uitleg verwees naar een foto terwijl de eerste slaapkamerfoto later komt; label “deze ruimte” terwijl het antwoord voor alle slaapkamers geldt; (2) “zichtwerk of weggewerkt” zonder uitleg; (3) teller 26/26 → 27/27 door toestemmingsstap ná waarheidsverklaring terwijl embed al AVG vroeg. Tweede test: totaal 26→31 / na herladen 22 van 23; **Verschilt per ruimte** op zon kwam niet per kamer terug.
- **Doel:** tekst/meervoud zonder vroegtijdige fotoverwijzing (airco v31); klantvriendelijke leidingvoorkeur; één expliciete AVG-stap (embed-formulier) die in de wizard niet opnieuw verschijnt; stabiele voortgang (geen oplopend “X van Y” — alleen balk/%). Waarheidsverklaring blijft apart. **Verschilt per ruimte** → vraag per kamer (niet stil weg via AI-prefill).
- **AVG:** embed-checkbox blijft verplicht, niet vooraf aangevinkt, tekst noemt gegevens én foto’s; opslag als echt `privacy_consent`-antwoord (`prefill_source=null`) zonder intake te starten; wizard toont geaccepteerde must-accept niet opnieuw. Niet-embed-opnames blijven toestemming in de wizard vragen.
- **Scope:** airco **v31** (bovenop v30/BL-158); `IntakeStepBuilder` share-labels + differs-volgorde/prefill-guard; wizard-teller zonder “van N”; `StartEmbedIntake` + embed-form copy; Pest `EmbedPrivacyConsentMergeTest` / `SharedRoomAnswersTest` / `StableStepCounterTest` / `PublishTemplateTest`. Geen energielabel-, foto-afkeur-, meterkast-, buitenunit- of adres/iframe-wijzigingen.
- **Resultaat:** PR #309. Parallel gestart als BL-156; energielabel behield BL-156 (#307), foto-override → BL-157 (#308), buitenunit/meterkast → BL-158 (#310) → dit item is BL-159.

### BL-158 — Buitenunit-fototip/drempel + meterkast-extra + jargon (klanttest ronde 2)

- **Status:** done · **Datum:** 2026-11-11 · **PR:** #310 · **Prioriteit:** high · **Epic:** E1/E4/E7 · **Band:** A · **Volgt op:** BL-157 · **Ref:** klanttest 11 nov ronde 2 (390 + desktop)
- **Aanleiding:** (7) alle 5 buitenunit-testfoto’s afgekeurd; tip sprak zichzelf tegen (“hele gevel” vs “één specifieke muur”). (10) na **Toch doorgaan** op meterkast bleef verplichte `fusebox_photo_extra` met `*`; DIN-rail/interne notities zichtbaar voor de klant.
- **Doel:** één eenduidige buitenunit-tip (mobiel=desktop); redelijke gevel-/buitenmuurfoto’s accepteren; na meterkast-override geen verplichte extra foto; AI-retake/jargon sanitizen naar klanttaal.
- **Drempel was → nu:** derive-pad outdoor met `detected` in `{outdoor_location,outdoor_unit}` + `subject_match=no` was `wrong_subject`; elke niet-lege `retake_instruction` was `needs_clearer`. Nu: accepted-set wint (gelijk follow-up); geaccepteerd outdoor-onderwerp blijft `ok` (retake over montage/kader blokkeert niet). Verkeerd onderwerp en usability (te donker/klein) blijven blokkeren.
- **Scope:** airco **v30**; `PhotoContentAssessment` + outdoor/fusebox prompts (v8/v7); `CustomerFacingTaskText` sanitize; `IntakeWizard::clearForcedExtraFuseboxPhoto`; Pest.
- **Acceptatie:** Pest groen; viewport-screenshots 390+1440; CI groen; geen tag/prod.
- **Resultaat:** PR #310; screenshots in artifacts; niet zelf mergen.

### BL-157 — Foto-flow: Toch doorgaan écht door + sticky override-keuze

- **Status:** done · **Datum:** 2026-11-11 · **PR:** #308 · **Prioriteit:** high · **Epic:** E1/E7 · **Band:** A · **Volgt op:** BL-139/147 · **Ref:** klanttest 11 nov (desktop + 390 px)
- **Aanleiding:** (A) afgekeurde slaapkamerfoto + **Toch doorgaan** landde op verplichte extra wand/deur-foto; (B) buitenfoto’s met waarschuwing: groene Volgende leek actief maar deed niets, instructie buiten beeld; op 390 px leek meerdere keren bevestigen nodig. Parallel gestart als BL-156; energielabel behield BL-156 in #307 → hernummerd naar BL-157.
- **Doel:** Toch doorgaan gaat naar de volgende inhoudelijke vraag (geen verplichte extra overzichtsfoto na override); sticky footer toont **Opnieuw maken** / **Toch doorgaan** i.p.v. stille Volgende; één bevestiging voor alle probleemfoto’s op de stap; auto-scroll naar meldingspaneel.
- **Scope:** `IntakeWizard` (acceptPhotoMismatch + clearForcedExtraRoomOverview + footer/scroll); `intake-wizard.blade.php`; Pest `KlantwizardFotoStatusTest`; E2E `05-photo-feedback`. Geen templatebump.
- **Acceptatie:** Pest/E2E groen; browser 390 + 1440 screenshots; CI groen; geen tag/prod.
- **Resultaat:** sticky footer-override; room override → `room_extra_overview_needed=complete` (+ form-sync); screenshots in artifacts. PR #308.

### BL-156 — Embed/klantwizard energielabel tonen + soft melding

- **Status:** done · **Datum:** 2026-11-11 · **PR:** #307 · **Prioriteit:** high · **Epic:** E1/E2/E7 · **Band:** A · **Volgt op:** BL-154
- **Aanleiding:** klanttest 11 nov op staging embed: na adres verschenen straat/plaats/bouwjaar/woningtype wel, maar geen energielabel (Warschaustraat 18 / 2034VL Haarlem heeft label A; Grote Markt 2 idem leeg).
- **Oorzaak:** (1) `Intake::knownHousingFactLines()` toonde alleen bouwjaar + woningtype — ook als `energy_label` wél in `intake_external_facts` stond. (2) Bij geen label / EP-fout / EP uit werd geen status vastgelegd, dus geen klantmelding. Endpoint/auth (`/api/v5/PandEnergielabel/AdresseerbaarObject/{BAG-VBO-id}`, `Authorization: EP_ONLINE_KEY`) bleven correct.
- **Doel:** labelletter in de bekende-woninggegevenslijst; bij `not_found`/`unavailable` soft NL-melding zonder flowblokkade; Pest met gemockte EP-responses (gevonden / geen label / timeout).
- **Scope:** `knownHousingFactLines` + `energyLabelCustomerNote`; `EnrichIntakeAddress::captureEnergyLabel` statusfeit; wizard-blade; smoke `--expect-energy-label=`; docs. Geen echte secrets in code/logs.
- **Acceptatie:** Pest groen; met `EP_ONLINE_ENABLED`+key toont Warschaustraat 18 label A; zonder label/storing geen blokkade + soft melding.
- **Resultaat:** PR #307; live Warschaustraat-A-check op staging vereist geconfigureerde EP-key (niet in deze cloud-run).

### BL-155 — Klantwizard ruimte-eyebrow + aaneengesloten teller

- **Status:** done · **Datum:** 2026-11-11 · **PR:** #306 · **Prioriteit:** high · **Epic:** E7 · **Band:** A · **Volgt op:** BL-153
- **Aanleiding:** staging 390 (3 slaapkamers, 2037GR 273): eyebrow `SLAAPKAMER 1, KELDER / SOUTERRAIN VAN 3 · VRAAG …`; teller sprong 25→27 (26 ontbrak) terwijl totaal 29 bleef.
- **Doel:** eyebrow `Slaapkamer N van M` zonder verdieping ertussen; “Kelder / souterrain” bleek uit `floor_level`-antwoord (dossier `appendFloorLabel`), niet uit bedroom-default — eyebrow gebruikt type-label i.p.v. dossiernaam. Teller pruned ordinals van weggevallen stappen (aaneengesloten); totaal mag omlaag met de live lijst.
- **Scope:** `IntakeStepBuilder::rawRoomName` + `IntakeWizard::resolveStableStepDisplay`/prune; Pest `RoomEyebrowLabelTest` + `StableStepCounterTest`.
- **Acceptatie:** Pest groen; E2E groen; geen tag/prod.
- **Resultaat:** gemerged in #306.

### BL-154 — Embed BAG-verrijking (stil Onbekend / 2037GR 273)

- **Status:** done · **Datum:** 2026-11-11 · **PR:** #305 · **Prioriteit:** high · **Epic:** E1/E2 · **Band:** A · **Volgt op:** BL-152/153
- **Aanleiding:** staging embed (`/embed-test`) met `2037GR` liet header `… 2037GR Onbekend` zien; bouwjaar/type/BAG-velden leeg; vragen bleven staan. Oorzaak: placeholder-plaats `Onbekend` blokkeerde `matchesIntake` (stad ≠ Haarlem) waardoor PDOK/BAG fail-soft `not_found` werd; onbekend huisnummer `1` werd stil geaccepteerd.
- **Doel:** embed lost straat/plaats via PDOK suggest vóór create; onbekend adres → nette 422; structured match negeert placeholder-stad; wizard/mail-copy over “bekende woninggegevens” alleen mét BAG-feiten; vaste smoke `2037GR 273`.
- **Scope:** `StartEmbedIntake` + `PdokAddressService::matchesIntake` + voorwaardelijke klantcopy; Pest `EmbedAddressEnrichmentTest`; `php artisan embed:smoke-bag-address` (live PDOK, local/staging). Minimale overlap met parallel PR #304 (alleen kleine blade-copy).
- **Acceptatie:** Pest: embed `2037GR 273` → Bernadottelaan/Haarlem + bouwjaar + woningtype, vragen skippen; `2037GR 1` → 422 NL zonder intake. Staging-smoke-command groen. 390 px screenshot met straat/plaats/bouwjaar/type.
- **Testadressen:** bekend `2037GR 273` (Bernadottelaan, Haarlem); onbekend `2037GR 1`.
- **Resultaat:** gemerged in #305.

### BL-151 — Embed-formulier PR1: datamodel + bedrijfsinstellingen

- **Status:** done · **Datum:** 2026-11-09 · **PR:** #300 · **Prioriteit:** high · **Epic:** E1/E5 · **Band:** A · **Volgt op:** —
- **Doel:** installateur kan op bedrijfsinstellingen een publieke sleutel, toegestane hostnames, dagplafond en iframe-snippet beheren; schema klaar voor publieke embed (PR2).
- **Scope:** migratie `companies.embed_*` + `intakes.source`; settings-UI (genereren/roteren/domeinen/limiet/aan-uit/snippet); Pest settings. **Buiten scope:** publieke `/embed/{key}`-routes (BL-152), AI-trigger/dashboardbadge (BL-153).
- **Vaste keuzes:** `created_by` bij embed = oudste company-user; dagplafond default 20 (instelbaar); adres v1 = postcode+huisnummer (+toevoeging); `frame-ancestors` strikt op geregistreerde hostnames; backup-mail met klantlink aan (in PR2).
- **Acceptatie:** settings alleen eigen company; hostname-validatie weigert wildcards/paden/schemes; snippet wijst naar `/embed/{public_key}`; `composer check` groen.
- **Resultaat:** gemerged in main (`a45a3f5`); publieke routes volgen in BL-152.

### BL-152 — Embed-formulier PR2: publieke GET/POST + beveiliging

- **Status:** done · **Datum:** 2026-11-09 · **PR:** #301 · **Prioriteit:** high · **Epic:** E1/E2/E5 · **Band:** A · **Volgt op:** BL-151
- **Doel:** iframe-formulier op IE; same-origin POST; redirect top-window naar `/o/{token}`; CreateIntake zonder AI; Origin/Referer-allowlist; honeypot; dagplafond; dedup open intake per e-mail; backup-mail.
- **Scope:** `GET/POST /embed/{public_key}`; CSP `frame-ancestors`; `StartEmbedIntake` (CreateIntake + EnrichIntakeAddress, geen `DeriveIntentFromRequestJob`); throttle `embed-start`; Pest `EmbedIntakeFormTest`. **Buiten scope:** AI bij eerste klantstap + dashboardbadge (BL-153).
- **Acceptatie:** Pest voor honeypot/origin/limiet/geen AI-dispatch; CSP `frame-ancestors` alleen allowlist + `'self'`.
- **Resultaat:** publieke embed-route + beveiliging + CreateIntake zonder AI; staging-smoke blijft `todo` in `docs/functional-test-status.md`.

### BL-153 — Embed-formulier PR3: AI-trigger + dashboardbadge + docs

- **Status:** done · **Datum:** 2026-11-09 · **PR:** #302 · **Prioriteit:** medium · **Epic:** E3/E4/E5 · **Band:** F · **Volgt op:** BL-152
- **Doel:** request-prefill bij eerste echte klantstap als die nog ontbreekt; dashboardlabel “website”; docs/plans + staging-smoke-todo.
- **Scope:** `DispatchEmbedRequestPrefillIfNeeded` (wizard stap/foto/Volgende, idempotent via RequestIntent-ai_runs); badge **Nieuw via website** (dashboard + detail); `docs/plans/embed-form.md`; staging-testpagina `/embed-test` + `embed:prepare-staging-test` (local/staging); Pest `EmbedRequestPrefillAndBadgeTest`.
- **Acceptatie:** geen AI bij louter create/GET embed; wel na klantactie precies één dispatch; badge zichtbaar voor `source=embed`; niet-embed ongewijzigd.
- **Resultaat:** zie [docs/plans/embed-form.md](plans/embed-form.md); staging-URL: `https://staging.intake-engine.nl/embed-test`. Staging-deploy (`activate.sh`) draait `embed:prepare-staging-test` automatisch (fail-soft; nooit op production).
- **Afronding na Joris-stagingtest (2026-11-09):** root cause “knoppen doen niets” = sync `DeriveIntentFromRequest` in `persistComposite` bij `request_reason` (~20 s Livewire POST, geen `wire:loading`). Fix: embed async + wachtscherm; knopfeedback; ruimtelabel `Slaapkamer N van M` (eyebrow); L×B stated → geen matenscherm. **Gedeelde ruimtevagen** (v29): hoogte/verdieping/zon/glas/beglazing/stopcontact één keer met **Verschilt per ruimte**; Joris-scenario 43→30 stappen; Pest `EmbedWizardUxAfrondingTest` + `SharedRoomAnswersTest`. PR #304.

### BL-150 — Publieke demo leftovers (nieuwe demo, login-verlopen, lege aanvraag)

- **Status:** done · **Datum:** 2026-10-09 · **PR:** #177 · **Prioriteit:** medium · **Epic:** E5 · **Band:** A · **Volgt op:** BL-001/066/091 · **Ref:** Notion *IE: Homepage: nieuwe demo starten bij actieve sessie*, *IE: Login-redirect na verlopen sessie*, *IE: Demo vult lege aanvraag stil met standaardtekst*
- **Doel:** terugkerende demobezoeker kan een schone demo starten; verlopen sessie legt uit wat er gebeurde; lege aanvraag blijft leeg.
- **Scope:** homepage-CTA **Nieuwe demo starten** (bevestigen → `POST demo.start` sluit de oude sessie af); `demo.start` mag van een demogebruiker (niet `guest`-only; echte accounts gaan naar dashboard); `/login` na gast-redirect toont **Je sessie is verlopen** + inloggen / nieuwe demo; geen stille `prefill.request_reason` uit `DEMO_REQUEST_REASON` (alleen placeholder).
- **Acceptatie:** actieve sessie op `/` toont **Verder in demo** én **Nieuwe demo starten**; restart maakt een nieuwe ephemeral user; gast op `/dashboard` → login met de melding; lege demo-create slaat geen `request_reason` op en toont geen known-summary “uit je aanvraag”.
- **Resultaat:** `StartDemoController` herstart lopende demosessies; login toont amber **Je sessie is verlopen**; `IntakeController` injecteert geen voorbeeld-`request_reason`. Pest in `StartDemoTest` / `AuthenticationTest` / PDOK-demo-create.
- **Niet in deze PR:** tekstinterpretatie, UX-pakketten BL-147, klantwizard-leftovers. Notion-taken niet zelf gesloten.

### BL-148 — Tekstinterpretatie terug naar het AI-model

- **Status:** done · **Datum:** 2026-10-09 · **Prioriteit:** high · **Epic:** E3/E4/E9 · **PR:** #173 · **ADR:** [0016](decisions/0016-text-interpretation-belongs-to-the-model.md) · **Notion:** *IE: Tekstinterpretatie terug naar het AI-model*
- **Aanleiding:** ADR-0014 besluit 1 (altijd lokale parser) plus latere keyword-guards (eigendom, “geen airco”, verdieping, hoogte, claimherschrijving) namen betekenis van vrije tekst over. De producteigenaar herbevestigde: interpretatie hoort bij het model; code bewaakt.
- **Doel:** met tekst-AI aan geen applicatiecode die vrije tekst duidt; lokale parser alleen offline-fallback; nieuwe formulering → prompt/schema/`eval:interpretation`.
- **Scope:** `DeriveIntentFromRequest` slaat de lokale parser over als tekst-AI aan is; `OwnershipNormalizer` map’t alleen korte fill-tokens; classifier injecteert geen eigendom/cooling/verdieping; `InterpretFollowUpText` + prompt `follow-up-text-v1`; `DerivedClaimConfidenceGuard` markeert zonder te herschrijven; promptbumps `request-prefill-v13` / `summary-v2` / `dossier-synthesis-v11`. Evaluatieharness uit stap 1 blijft. **Buiten scope:** echte-model-baseline (vereist `AI_API_KEY`); andere leftover Notion-taken.
- **Acceptatie:** Pest groen; met tekst-AI aan vult een lege modeloutput niet stil via regex; hoogtegetallen alleen als ze in de brontekst staan; `composer check` groen.
- **Resultaat:** ADR-0016; catalogus-AI is het enige betekenispad wanneer tekst-AI aan staat.

### BL-149 — Klantwizard overbodige vragen (Notion #14 punten 2/3)

- **Status:** done · **Datum:** 2026-10-09 · **PR:** #176 · **Prioriteit:** high · **Epic:** E1/E7 · **Ref:** Notion *IE: Klantwizard stelt vragen die overbodig lijken* (#14) · rest van PR #171
- **Aanleiding:** #171 leverde punten 1 (afvoer één scherm, v27), 4 (categorieconsistentie) en 5 (klantmaten in werkplek). Punt 2: bruikbare buitenfoto liet `around_house_photos` optioneel in beeld. Punt 3: m² stond nog als apart scherm i.p.v. op het matenscherm.
- **Doel:** (2) bruikbare outdoor/gevel-foto → stap verbergen en niet meetellen; anders gerichte vervolgvraag met **Foto maken** / **Weet ik niet / sla over**. (3) L×B + optioneel m² op één scherm, live oppervlak, link “Weet je alleen het oppervlak in m²?”.
- **Scope:** airco **v28**; `OutdoorPhotoReuse` + `IntakeStepBuilder`; matenscherm Livewire/Blade; leeg `room_area_m2` persist’t niet over `derived_lxw`. **Buiten scope:** demo-leftovers, tekstinterpretatie, UX-pakketten, punten 1/4/5.
- **Acceptatie:** bruikbare `outdoor_location_photos` → geen around_house-stap; zonder foto vervolgvraag + skip; L+B → volgende stap is geen m²; live m² + reveal-link; Pest groen.
- **Resultaat:** airco v28; `OutdoorPhotoReuse` verbergt de stap; matenscherm L×B+m². Punten 1/4/5 blijven in #171.

### BL-147 — UX-pakket werkplek/klantkant (Notion #15/#16)

- **Status:** in_progress · **Prioriteit:** low · **Epic:** E6/E7 · **Ref:** Notion *IE: UX-pakket installateurswerkplek* (#15) en *IE: UX-pakket klantkant* (#16), demotest 8 okt 2026
- **Aanleiding:** losse P3-punten uit de demotest. Een deel is puur layout/toegankelijkheid; de rest vraagt een tekst- of gedragskeuze van de UX-expert.
- **Deel (a), in PR:** ankers onder sticky balk (`scroll-mt-36`, ook `#dossier-area-*`); inklapknoppen ≥ 44 px tikvlak zonder visuele verschuiving; terug naar bewerkt blok na **Wijzigingen opslaan** (ruimte/unit); tekstveld vervolgronde gekoppeld aan zichtbare opdracht (`aria-labelledby`).
- **Deel (b), UX-uitkomst 8 okt, in PR #168:** #15.1 kop “Nieuw van klant · (ruimte)”, knop “Beoordeel bij (ruimte)” / “Beoordeel in opname”, sprong naar `#room-{id}` + veld 2 s oplichten (`data-highlight-fields`, `.field-flash`); #15.2 capaciteitshint per gevraagde sleutel (`meta.requested_field` of trefwoorden in de taaktekst); #15.3 ruimtekaart-samenvatting + “Nog kiezen”; #15.4 flash per `AircoPlacementType` in het blok (`session('block_status')`); #15.10 `<x-confirm-dialog>` voor **Demo beëindigen**; #15.11 je-vorm + tweede melding weg; #16.1 bedankscherm één kop + één zin; #16.2 knop terug (demo) of “Je kunt dit venster nu sluiten.”; #16.3 “Toch doorgaan” + één `OVERRIDE_MESSAGE`; #16.4 prullenbakicoon + 8 s ongedaan maken (soft delete, `DeleteFollowUpUpload::softRemove/restore/finalize`).
- **Niet in #168 (andere stromen, later op main):** #15.7 naam verplicht + #15.12 telefoon (stroom 4 / #170); #16.6 per-foto status (stroom 1 / #172, rest in ronde 4); copy verlopen klantlink (stroom 3 / #169).
- **Ronde 3 (besluiten 8 okt middag), in PR #168:** geen “(type) verwijderd.” en geen verwijderknop/-route; geen “Naar de website van (bedrijf)”; bedankscherm hoofdwizard (echte klant) ook “Je kunt dit venster nu sluiten.”. `/demo/beeindigd`: kop + titel “De demo is beëindigd”, tekst “Je demogegevens worden automatisch gewist. Je kunt altijd een nieuwe demo starten.” (verlopen-variant ongewijzigd). Verzendknop blijft “Aanvulling versturen”, hoofdwizard “Afronden”. Prullenbak: foto in de prullenbak telt nergens mee (rapport, AI-samenvatting, dossier-AI, aandachtspunten — Pest `FollowUpUploadBinTest`); echt wissen (`intake_uploads.purged_at`) bij volgend bezoek aan de klantlink, bij “Aanvulling versturen” en via `photos:purge-removed` (uurlijks, > `INTAKE_FOLLOW_UP_REMOVED_UPLOAD_PURGE_MINUTES` = 10 min); niet bij tabblad sluiten. Hoofdwizard wist direct, melding “Foto verwijderd.”. Demostrook na aanvulling altijd “Je hebt als klant een aanvulling verstuurd. …”. Beoordeel zonder ruimte: kop “Nieuw van klant · (beslisgebied)”, knop “Beoordeel bij (beslisgebied)”, sprong naar `#dossier-area-{key}` (ook capaciteit, was `#workspace-rooms`) en “Nieuwe aanvulling ontvangen” 2 s oplichten; zonder beslisgebied “Nieuw van klant” / “Beoordeel in opname” → `#workspace-open-items`. Unittype-keuzes (bewerken + toevoegen): labels lopen door of één kolom als het kader te smal is, tikvlak 44 px.
- **Ronde 4 (rest na merge #168):** #15.9 keuzemodal alleen op het overzicht, nooit op `/opname`; **Sluiten**; aanmaakscherm + `ContributionMode` “Zelf de opname doen”. #16 extra: geen “Ronde (nummer)” bij de klant, bij >1 opdracht “Opdracht 1 van 2”. #16.5 zichtbaar label “Je antwoord”. #16.6 soft-timeout onder de foto, geen topbanner / geen “Status: Ontvangen” tijdens bekijken.
- **Ronde 5 (in PR #178):** hoofdwizard-prullenbak + 8 s ongedaan maken (inclusief afgeleide antwoorden). Notion #15/#16 blijven To Do tot de producteigenaar sluit.
- **Open (product):** unit-verwijderroute (“(type) verwijderd.”) en bedrijfswebsite (“Naar de website van (bedrijf)”) — uitgewerkt op `cursor/bl-147-parked-placement-website`, bewust niet in #178.
- **Acceptatie (a+b):** 390/768/1440 geen horizontale overflow; meldingen en gemarkeerde velden onder de sticky balk; ankerdoel ≥ 12 px onder de sticky balk; tikvlak inklapknoppen ≥ 44 px en binnen het eigen kader (raakt geen andere inhoud); ingeklapte kaders pixel-gelijk; Pest groen.

### BL-145 — Klanttaken bundelen in conceptlijst + neutrale meterkasttekst

- **Status:** done · **Datum:** 2026-10-04 · **Prioriteit:** high · **Epic:** E7 · **Volgt op:** BL-100/107 · **Ref:** Notion installateurstest 4 okt (test4 / codeonderzoek punt 4) + bevinding installateurstekst als klantopdracht
- **Aanleiding:** **Vraag de klant** activeerde via `tasks.quick` meteen één taak; tweede taak tijdens open ronde geweigerd. Installateur zag geen preview. Meterkasttekst noemde 1-/3-fase; mismatch-diagnose (“handmatig controleren”) kon als klantprompt lekken.
- **Doel:** snelle acties verzamelen in een zichtbare conceptlijst met bewerkbare klanttekst; één ronde versturen (max 5); alleen klantvriendelijke tekst; meterkast neutraal.
- **Scope:** `ask-customer-button` → `tasks.prepare`; sessie `customer_task_drafts`; workspace-formulier; `CustomerFacingTaskText`; `ContextualCustomerTaskBuilder`; `CreateCustomerContributionRequest`; `DossierManager` null-subject behouden; Pest + Playwright. **Buiten scope:** evidence linking (B1), photo subject metadata (B2), synthesis (D), wizard (E), UI-polish (F), export (G), upload.
- **Acceptatie:** zolderhoogte + meterkast → twee taken in één link, tekst vooraf zichtbaar, brononderwerp behouden; geen installateurstekst naar klant; Pest groen.
- **Resultaat:** conceptlijst + sanitizer + neutrale meterkastprompt; Pest `SurveyWorkspaceTest` / `CustomerFacingTaskTextTest` / `ContextualCustomerTaskBuilderTest`; Playwright `tests/e2e/customer-task-draft-bundle.spec.ts`.

### BL-144 — AI-trace gaps afronden (provider_request_id, skip, seed, queued_at, export)

- **Status:** in_progress · **Prioriteit:** high · **Epic:** E4/E5 · **Band:** AI/ops · **Volgt op:** BL-125 (#130) / BL-132 (#136) / BL-133 (#135) · **Ref:** AI-loganalyse intakes 76–78 / 94–95 · rebase main@ba83825 (#140)
- **Aanleiding:** na merge van #130/#136 bleven gaten: `ai_runs.provider_request_id` ontbrak (docs claimden hem al), uploads zonder AI-call lieten geen `skipped`-run achter, `seed`/`queued_at`/`finish_reason` ontbraken in model_parameters/export, correlatie per upload was deels al gefixt in #135.
- **Doel:** elke AI-actie (prefill, foto, follow-up subject, dossier, attention_points) logt prompt/response/provider-id/gen-settings/queue/finish_reason/retries/tokens/fijnmazige kosten; skip zonder AI-call → `ai_runs`+trace `skipped` + reden; unieke `correlation_id` per upload; export zonder `exports/exports`.
- **Scope:** trace/run-velden + `AiSkipRecorder` + export payload; **geen** dossier/attention_points request-logica (#139), hertest-UX (#144), wizard-nav (#142), memory_limit (#146), prefill-facts (#143), upload-503 (#140).
- **Acceptatie:** Pest per gap (follow-up `provider_request_id`, skip-reden, correlatie-uniekheid, seed/finish_reason/queued_at in export); `composer check` groen.

### BL-140 — Wizard: sticky step-id na kamernaam-autosave

- **Status:** done · **Datum:** 2026-10-04 · **PR:** #142 · **Prioriteit:** high · **Epic:** E1 · **Volgt op:** BL-131 · **Ref:** Notion P1 intakes 84/92
- **Aanleiding:** na blur/autosave van `room_name` kromp de lijst (21→20), vraagnummer bleef staan, Volgende toonde validatiefout op stopcontact ondanks beoordeelde foto; reload nodig.
- **Doel:** actieve stap blijft zichtbaar tot Volgende/Vorige (sticky `activeStepKey`); validatie alleen op getoonde vraag-id; teller = voortgangsbalk.
- **Scope:** `IntakeStepBuilder` sticky step-keys, `IntakeWizard` steps/next, Pest `WizardNavigationPhotoFeedbackTest`. Geen templateversie.
- **Acceptatie:** Pest `kamernaam-autosave houdt actieve vraag vast…` groen; Volgende na naam+foto zonder reload; `composer check` groen.
- **Resultaat:** sticky step-keys in builder; autosave springt niet meer; key-based validatie behouden; Pest + E2E-scenario in PR-beschrijving (Playwright nog niet op main). Renumber: BL-140 omdat BL-138/139 elders bezet (#139/#144).

### BL-139 — Hertest 4 okt P2/P3: photo override + AI-voorstel + drain/around_house/progress

- **Status:** done · **Datum:** 2026-10-04 · **PR:** #144 · **Prioriteit:** high · **Epic:** E1/E2/E4 · **Volgt op:** BL-130/137 · **Ref:** Notion “Hertest 4 oktober 2026”, prod intakes 94/95 · main@e95631f
- **Aanleiding:** lage-resolutiefoto in gerichte taak toonde 0/1 maar “Aanvulling versturen” rondde stil af; meterkast-AI toonde “Nee, nog te beoordelen” zonder veldlabel; dubbele fotofeedback; drain-tekst vs optionele foto; around_house dubbel; % ≠ “X van Y”.
- **Doel:** één override-beleid voor elke niet-goede foto; AI-voorstel = label + waarde + onzekerheid; P3 UX-fixes; airco v25.
- **Scope:** `PhotoOverridePolicy`, `TechnicalProposalCopy`, `OutdoorPhotoReuse`, airco **v25**, wizard/follow-up, Pest `Hertest4OktP2P3FixesTest`. **Buiten scope:** upload-stall; dossier/attention_points (andere agents / BL-138).
- **Acceptatie:** Pest per item groen; bedankt geen “afgerond” bij override; geen raw keys in AI-voorstel; `composer check` groen.
- **Resultaat:** merge #144.

### BL-138 — AI: Gemini OpenRouter 400 + connections partial + attention_points model/truncated

- **Status:** done · **Datum:** 2026-10-04 · **PR:** #139 · **Prioriteit:** high · **Epic:** E4/E9 · **Volgt op:** BL-135 · **Ref:** prod intake 94 (v1.4.0) + intake 95/run 357 (v1.4.1 @ d56c634)
- **Aanleiding:** (1) dossiersynthese afgewezen op `connections` min:3 (run-336 / staging 77); (2) attention_points “ongeldige JSON” op afgekapte response, trace `model=openai`; (3) op v1.4.1 Gemini HTTP 400 bij dossier `json_schema`.
- **Doel:** incomplete options droppen partial; Gemini → `json_object`; provider-400 `error.message` in traces; attention_points zelfde model/parameters + truncated retry/`error_class`.
- **Scope:** `OpenAiClient`, `DossierSynthesisJsonSchema`/`PartialAcceptor`, `SuggestAttentionPoints`, prompt v7, Pest, docs.
- **Acceptatie:** run-336 fixture partial; Gemini-payload zonder unsupported schema-keywords / json_object; 400 message in exception; attention_points model gevuld; `composer check` groen.
- **Resultaat:** merge #139 (main@b264e11).

### BL-137 — Staging-retest: geen altijd-extra ruimtefoto + stappenreductie

- **Status:** in_progress · **Prioriteit:** high · **Epic:** E1/E4 · **Volgt op:** BL-129/133 · **Ref:** staging demo intake (1 lege woonkamer, woonkamer-1440.jpg) op main@24b7892
- **Aanleiding:** na ruimtefoto kreeg de klant altijd “Extra foto: ontbrekende wand, deur of stopcontact”; known-summary/wizard toonde ~26–30 stappen i.p.v. ~14.
- **Doel:** extra overzicht alleen bij expliciete assessment-gap; verwijder installateurs-/duplicaatstappen uit de klantwizard; pin Pest voor lege woonkamer + referentie-keylijst.
- **Scope:** airco **v24**, `room_extra_overview_needed` + room-assessment-v8, `pipe_route_photos`/`outdoor_mount_type` audience=installer, Pest, docs.
- **Acceptatie:** lege woonkamer + bruikbaar overzicht → geen `indoor_unit_position_photo`/`wall_outlet_photo`; needs_photo → wel extra overzicht; referentie-keys zonder pipe_route/outdoor_mount/altijd-extra; `composer check` groen.

### BL-142 — Prefill confidence % + stated-quote (geen onbevestigde buren/cooling)

- **Status:** done · **Datum:** 2026-10-04 · **PR:** #143 · **Prioriteit:** high · **Epic:** E3/E4/E9 · **Volgt op:** BL-136 · **Ref:** intakes 78/84 (buren uit balkon; cooling met verzonnen “koelen”)
- **Aanleiding:** known-summary toonde “Buren dichtbij = Ja” terwijl tekst alleen balkon noemde; tekstprefill zette `cooling_heating=cooling` met made-up evidence.
- **Doel:** elke extractie met provenance + confidence 0–100 + bron + evidence; stated-quote server-side; drempel; inferred nooit als feit.
- **Scope:** `FactAcceptance`/`FactSource`, classifier quote-check, `intake_answers.fact_confidence|evidence|source`, known-summary/skip, dossier %-weergave, prompt v10, Pest. Geen Playwright-suite op main → E2E-scenario in PR.
- **Acceptatie:** balkon-fixture geen neighbours als feit; cooling zonder tekst geen confirmed fill; drempel uit config; % zichtbaar in dossier; `composer check` groen.
- **Resultaat:** stated-quote validatie + confidence-drempel; known-summary alleen stated/confirmed; dossier toont percentage + “afgeleid, niet bevestigd”; wizard “Klopt dit?” voor aannames.

### BL-143 — Upload vast na 503 op Livewire-update + grote progressive JPEG

- **Status:** in_progress · **Prioriteit:** high · **Epic:** E1/E7 · **Volgt op:** BL-128 · **PR:** [#140](https://github.com/JorisPaarde/intake-engine/pull/140) · **Ref:** prod intakes 94/95 (4 okt); staging 78/80/81/92
- **Aanleiding:** `meterkast-groot.jpg` (2,2 MB progressive 3024×4032) upload-file 200 + complete tmp, daarna Livewire-update 503 (LiteSpeed). Staging intake 81: na tmp-ready twee concurrente Livewire-updates (één 200, één 503) → geen `photo_quality`-run (stille loss).
- **Doel:** (1) client-resize ≤2000 px; (2) geen concurrente POSTs naast `_finishUpload` (deferred `$set` + block live `$set`/poll); (3) update-retry zelfde tmp, backoff 2/20/60s; (4) `ProcessIntakePhotoVariantsJob`; (5) sync poll-in-upload + override-panel als enige follow-up quality copy.
- **Scope:** `photo-prepare.js`, `server-resilience.js`, `livewire-resilience.js`, Alpine wizard, Store*-Upload, variants-job, Vitest+Pest, docs.
- **Acceptatie:** progressive fixture; update-503 retry → assessment; geen concurrent `$set`+`_finishUpload`; `composer check` + `npm run test:js` groen.
- **Opmerking:** eerst als BL-138/BL-141 gestart; **BL-143** omdat BL-138–142 op main bezet zijn.

### BL-136 — Prefill-provenance + aannames in dossier

- **Status:** done · **Datum:** 2026-10-03 · **PR:** #123 · **Prioriteit:** high · **Epic:** E3/E4/E9 · **Volgt op:** BL-122/116 · **Ref:** prod-test intakes 82/84/86 (gpt-4o-mini)
- **Aanleiding:** `noise_sensitive` e.d. inferred als bevestigd; installateursdossier toonde raw keys zonder bron/zekerheid.
- **Doel:** elke fill met provenance; inferred risico ≠ confirmed; dossier toont “aanname” met NL-labels.
- **Scope (deze PR):** `FactProvenance`/`RiskRelevantPrefillKeys`/`fact_provenance`, classifier defaults, dossier `ai_assumption` + NL UI. **Buiten scope (parallel):** ownership-normaliser/prompt, room_name-sync (BL-126).
- **Acceptatie:** Pest voor balkon→aanname + NL labels; `composer check` groen.
- **Resultaat:** `fact_provenance`, dossier aannames met veldlabel/bron/zekerheid; geen raw keys in de installateursweergave.

### BL-135 — AI: strikte dossiersynthese-output + fractionele budgetteller

- **Status:** done · **Datum:** 2026-10-03 · **PR:** #123 · **Prioriteit:** high · **Epic:** E4/E9 · **Volgt op:** BL-109 · **Ref:** staging/prod `google/gemini-3.1-flash-lite` via OpenRouter; ai_runs 3 okt 2026
- **Aanleiding:** dossiersynthese faalde op élk model (`connections`/`placement_references`/`subject_reference`/`evidence_references`; 20s timeout bij 8–12 beelden). Budgetteller boekte min. 1 cent terwijl Gemini ~0,1–0,5 cent kost; dossier-runs misten `image_count`/tokens. Prod run-243: `subject:298` i.p.v. placement-ref + te weinig placements/connections.
- **Doel:** `json_schema` strict structured output; partial acceptance per voorstel; prompt v5+; aparte dossier-timeout; fractionele microcents + usage op dossier-runs (ook fail).
- **Scope:** AI-domain (`OpenAiClient`, `SynthesizeSurveyDossier`, budget, migratie, prompt, docs, tests) + subject→placement remap. Geen IntakeWizard/Livewire foto-upload.
- **Acceptatie:** Pest voor partial fixtures + run-243 + json_schema request body + fractional budget; `composer check` groen.
- **Resultaat:** strict schema + partial acceptance (`partial`/`succeeded`); `dossier-synthesis-v6`; staging 76/77 fixtures; `AI_DOSSIER_TIMEOUT_SECONDS=45`; `estimated_cost_microcents`; usage/image_count op dossier-runs; run-243 remap + drop bij te weinig refs.

### BL-123 — Staging-retest acceptance (#115–#120)

- **Status:** done · **Datum:** 2026-10-03 · **PR:** #121 · **Prioriteit:** high · **Epic:** E1/E4/E7 · **Volgt op:** BL-119/120/122 · **Ref:** staging retest main@7031743, case 80 + follow-up 81b intake 73
- **Aanleiding:** vier acceptance-fouten na merge #115–#120: (1) wizard 100% bij “Vraag 16 van 20”; (2) Volgende zonder soft-continue toonde geen waarschuwing; (3) follow-up wrong_subject → 100%; (4) werkplek Stroomtoevoer zonder wrong-subject-reden.
- **Doel:** UI-100% alleen als klantdeel echt klaar; Volgende-blok + zichtbare soft-continue-copy; follow-up mismatch telt niet als af; installateur ziet korte reden op Aanvulling nodig.
- **Scope:** `IntakeWizard` display-% + mismatch alerts; `FollowUpProgressCalculator`; `DecisionReadinessService`/`PhotoContentAssessment::followUpMismatchReason`; Pest. Geen templateversiebump; #115–#120-beslissingen intact.
- **Acceptatie:** Pest voor alle vier paden; `composer check` groen; geen prod-tag/deploy.
- **Resultaat:** stapgebaseerde balk/% (zelfde noemer als “Vraag X van Y”) + sessie-hoogwater; soft-continue-waarschuwing bij banner+footer; follow-up mismatch = “Nog te vervangen”; Stroomtoevoer-blocker met wrong-subject-reden.

### BL-130 — Follow-up mismatch-override, klantcopy, review per ronde, reassessment

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-10-03 · **PR:** #125 · **Epic:** E1/E4/E7 · **Volgt op:** BL-119/123 · **Ref:** case 81b follow-up meterkast
- **Aanleiding:** (1) Aanvulling versturen bleef aan bij verkeerde categoriefoto en sloot de taak zonder override; (2) ronde 2 toonde interne diagnose als klantinstructie (dubbel advies); (3) installateursreview toonde na goede ronde-2-foto alleen de oude mismatch; (4) vervangende juiste foto → Beoordeeld/100% zonder nieuwe AI-run, open punt hield oude reden.
- **Doel:** bekende mismatch blokkeert versturen of vereist **Toch versturen**; klant krijgt actiegerichte je-tekst; installateur ziet per ronde verdict + superseded; nieuwe upload triggert herbeoordeling en wist/vervangt de open reden.
- **Scope:** `IntakeWizard` follow-up soft-continue (geen sync AI); submit wait/gate op queue-`content_assessment` + terminale `assessment_status`; `CompleteFollowUpRound`; `ContextualCustomerTaskBuilder`/`PhotoSubject::customerRetakePrompt`; `FollowUpEvidenceReview` + show-view; `DecisionReadinessService` solving follow-up-powerfoto’s; reassessment via opnieuw `AssessUploadedPhotoJob`. Pest. Geen templateversiebump; conflicten blijven proposals; 100%-op-lege-taak-fix blijft.
- **Acceptatie:** Pest voor mismatch-blok+override, not_assessed soft, klantcopy zonder diagnose, superseded review, reassessment met nieuwe AiRun; `composer check` groen.
- **Resultaat:** submit-gate + Toch versturen; klantcopy via `customerRetakePrompt`; review per ronde + superseded; reassessment op `ai-photo`-queue (na rebase op BL-121/#124 + BL-127 terminal status); show-blade `@php`-blokfix; `composer check` groen.

### BL-129 — Klant-UX review v1.3.0

- **Status:** done · **Datum:** 2026-10-03 · **PR:** #134 · **Prioriteit:** high · **Epic:** E1/E5/E7 · **Volgt op:** BL-120/123/124 · **Ref:** UX-review productie v1.3.0
- **Aanleiding:** bedanktscherm lekte aandachtspunten/keys; foto-feedback onder sticky; dubbele voortgangstellers; known-summary twee CTA’s + ontbrekende binnenunitplek; merk/planning/opmerkingen los; extra overzicht te vaag.
- **Doel:** klantgerichte teksten/layout: bedankt zonder installateursdebug; mismatch direct onder foto + “Kies: foto vervangen of toch doorgaan”; één stappenmaat; known-summary één CTA + binnenunitplek; closing op één scherm; extra overzicht noemt wand/deur/stopcontact.
- **Scope:** views/tekst + airco **v22** (`preferred_indoor_location`, overzichtsteksten); minimale IntakeWizard (progress display, closing_wishes, thank-you). Bouwt op BL-124 (`question_group`, `skipOptionalPhoto`) en BL-128 upload-timeouts.
- **Acceptatie:** Pest op thank-you/keys, foto-plaatsing, één voortgang, known-summary CTA, closing-bundle, extra-overzicht; `composer check` groen; geen regressie op prefill-skip, kamernamen, uploadfases, “Weet ik niet”.

### BL-128 — Grote telefoonfoto betrouwbaar uploaden

- **Status:** done · **Datum:** 2026-10-03 · **PR:** #131 · **Prioriteit:** high · **Epic:** E1/E7 · **Band:** A · **Volgt op:** BL-124/121/127 · **Ref:** staging intake 78 (2× meterkast, 2,2 MB / 4000px+; lege 200 op upload-file)
- **Aanleiding:** na #127 faalden grote telefoon-JPG’s met “Uploaden duurde te lang” (wandklok ~15 s); kleinere webp/jpg lukten. Sync `PhotoUploadNormalizer` op 4k-beelden belast LVE extra. Hosting-log: upload-file POST 200 met **lege body**, daarna timeout in de browser terwijl een latere POST wél slaagde.
- **Doel:** 3–8 MB telefoonfoto op trage verbinding betrouwbaar; timeout alleen bij stilstand/geen voortgang (niet terwijl de server nog bezig is); lege/ongeldige upload-file-200 → retry met verse signed URL; zwaar verkleinen client-side (originele resolutie als metadata). Past naast BL-127 terminal assessing (aparte fase).
- **Scope:** Alpine inactiviteit- + server-wait-timeout (upload-fase); XHR-guard + `freshSignedUploadUrl`; `app.js` canvas-downscale + `photoClientOriginals`; limiet 8 MB; Pest met `meterkast-groot.jpg`; docs. Assessing blijft BL-127 (`assessment_status` + soft-timeout ~90 s).
- **Acceptatie:** Pest grote fixture + client-meta + signed-URL; blade/JS zonder 15 s-wandklok; lege-200-retry aanwezig; assessing soft-timeout/terminal status intact; `composer check` groen.
- **Niet in scope:** prod-tag; volledige normalize-queue-migratie (client-downscale dekt JPEG/PNG/WebP; HEIC blijft server-Imagick).
- **Resultaat:** inactiviteit-timeout + client-downscale + 8 MB + lege-200-retry; coëxisteert met BL-127 terminal assessing; `composer check` groen.

### BL-124 — Form robustness: adresvalidatie, matenscherm, optionele route-/upload

- **Status:** done · **Datum:** 2026-10-03 · **PR:** #127 · **Prioriteit:** high · **Epic:** E1/E3/E7 · **Band:** A · **Volgt op:** BL-097/101/120 · **Ref:** klanttest P1/P3 adres + maten + route/upload
- **Aanleiding:** (1) vroeg submit tijdens adreslookup liet `setCustomValidity` (“Controleer dit veld.”) vastzitten op autofilled straat/plaats; (2) lengte en breedte apart terwijl m² al bekend; (3) verplichte routefoto terwijl route installateursopen punt is; (4) upload “Uploaden…” >20 s zonder timeout/fout; LiteSpeed 503-Engels; lage-resolutie-flag op thumbnail i.p.v. origineel.
- **Doel:** validity wissen/herberekenen na lookup/autofill/input/change/vóór submit; submit disabled tijdens lookup; één L+B-scherm (optioneel bij bekende m², derived m² uit L×W); optionele route-/afvoer-/muurfoto’s met “Weet ik niet / sla over”; ~15 s upload-timeout + NL-fout + Opnieuw proberen (naast BL-121 poll/120 s beoordeling, niet eroverheen); resolutie op origineel.
- **Scope:** create-adres-JS + `app.js` validity; airco **v21**; `IntakeStepBuilder` `wizard_group`; wizard upload/skip UI; `PhotoUploadNormalizer`/`PhotoUsabilityHeuristic` original dims; Pest; docs.
- **Resultaat:** airco v21 + adresvalidity + 15s upload-timeout + original-dims usability; `composer check` groen.
- **Niet in scope:** wizard-navigatie/photo-queue/UX-tekst parallelwerk van andere agents; geen tweede assessing-recovery naast BL-121.
- **Resultaat:** v21 + adresvalidity + eerste upload-timeout; aangescherpt door BL-128 (inactiviteit + client-downscale + lege-200-retry); assessing blijft BL-127 terminal status.

### BL-118 — Klanttest 2 okt: foto-first, extractiedekking, kamernamen

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-10-03 · **PR:** #116 · **Epic:** E3/E9 · **Band:** F · **Volgt op:** BL-064/098/101/116 · **Ref:** Notion-klanttest 2026-10-02 (stroom 3 van 5)
- **Aanleiding:** live klanttest case 80/81 — foto’s te laat; bekende maten opnieuw als losse vragen; eerste tekst slechts deels benut; beide kamers “Ruimte 1”.
- **Doel:** foto-opdrachten vóór afleidbare vragen; bekende zekere velden in één overzicht met wijzigen; extractie dekt alle expliciete case-81-feiten met bron; unieke kamer-ID/naam/type/verdieping/hoogte blijven intact bij foto-updates.
- **Scope:** airco **v18** (op v17), `request-prefill-v6`, known-summary, `name_source`/`dimensions_source`, `TechnicalDecisionKeys` (geen losse TextPrefillBlocklist); Pest case 80/81 + review-rondes.
- **Resultaat:** v18 + known-summary + review-rondes 1–5; `composer check` groen; tip op `origin/main` (na squash #117+#115).

### BL-115 — Gebruikte/ongeldige klantlink: NL-pagina i.p.v. 404

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-10-02 · **Epic:** E7 · **Volgt op:** BL-038/066
- **Aanleiding:** gebruikte `/o/{token}` gaf kale 404; bedoeld dat toegang dichtgaat na afronden/revoke.
- **Resultaat:** bekende maar ongeldige token → HTTP 410 + NL-pagina (“al gebruikt” / “verlopen” / “werkt niet meer”); onbekende token blijft 404.
- **Acceptatie:** Pest 410 + copy; staging heropen gebruikte link.

### BL-116 — AI-trace logging + P2 upload/analyse-timings

- **Status:** done · **Datum:** 2026-10-03 · **Prioriteit:** high · **Epic:** E4/E9 · **Band:** AI · **Volgt op:** BL-028/104/109 · **PR:** #117 · **Ref:** Notion-klanttest 2026-10-02 § AI-logging + P2 meetdeel
- **Aanleiding:** Joris eist per mislukte/onjuiste AI-uitkomst onderscheid model vs prompt vs parser vs opslag vs klantflow; trage uploads/analyse zonder aparte fase-meting.
- **Scope (deze PR):** `ai_traces`/`ai_trace_steps`, helper `AiTraceRecorder`/`AiTraceHandle::step()`, instrumentatie tekstextractie/fotoanalyse/synthese + upload timings, redactie, `/dev/ai-traces` + CLI, retention purge. Geen vragenlijst-/klantvraagtekst-wijzigingen (stromen 2–5).
- **Acceptatie:** cases 80/81-tekst door extractie met fake provider → volledige keten in trace; mislukte call wist geen bestaand antwoord; geen secrets in log; `composer check` groen.

### BL-007 — AI-uitbreidingen

- **Status:** done · **Prioriteit:** low · **Datum:** 2026-07-18 · **Ref:** [ai.md § Aandachtspunten](../docs/ai.md#aandachtspunten-voorstellen-bl-007) + § Fotokwaliteit
- **Doel:** `SuggestAttentionPoints`, `AssessPhotoUsability`, en UI waarmee de installateur AI-voorstellen accepteert of verwijdert. AI blijft ondersteunend, nooit bron van waarheid; niets blokkeert de kernflow.
- **Resultaat:** `SuggestAttentionPoints` gebruikt prompt v2 en een privacybegrensde integrale dossiercontext (antwoorden + labels/prefillbron, BAG/PDOK/EP-Online/3DBAG-feiten met provenance, uploadkwaliteit, aanvullende rondes, systeemsignalen, review en leidingrouteanalyses) → aandachtspunten met `source=ai`/`status=proposed`. Analyse start automatisch bij afronding en opnieuw na een aanvullende ronde; de handmatige knop/endpoint is verwijderd. De installateur accepteert (→ in rapport) of verwijdert; idempotent, soft-fail en bestaande beslissingen blijven behouden. `AssessPhotoUsability` (lokaal, GD) → niet-blokkerende "foto te donker/klein"-hint voor de klant + kwaliteitslabel voor de installateur (`intake_uploads.usability_verdict`). Provider `null` = geen voorstellen, zonder blokkade.
- **Waarom (hoofddoel):** `AssessPhotoUsability` geeft de aanvrager direct feedback zolang die tóch al bezig is — één handeling nu i.p.v. een extra ronde later.

### BL-020 — Foto-gedreven afleiding en adaptieve vervolgvragen

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-07-20 · **PR:** (deze PR)
- **Parallel:** band **H** — **ná** BL-006, parallel met BL-007; template-kant mag aansluiten op afgeronde BL-016/v2/v3.
- **Doel:** foto's niet alleen opslaan maar er informatie uit **afleiden**, zodat vragen vervallen of juist gericht gesteld worden. Voorbeelden (richting, geen letterlijke scope):
  - **Meterkastfoto:** herken of er een vrije groep is; zit de kast vol → stel gericht de vervolgvragen die daarbij horen (uitbreiding groepenkast, 1-fase/3-fase) en sla `free_group_known` als vraag over;
  - **Ruimtefoto's:** schat afmetingen/volume van de kamer in → kamermaatvragen (BL-017) vervallen of worden een te bevestigen voorzet;
  - **Route-/gevelfoto's:** schat leidinglengte en boringen in als voorzet voor de installateur.
- **Kaders (ADR-0005, docs/ai.md):** AI-uitkomsten zijn altijd een **voorzet** — de aanvrager of installateur bevestigt; deterministische regels (`show`/`require`) blijven de enige poort voor verplichte velden. Een AI-afleiding mag een vraag *invullen als voorzet* of een *conditionele vervolgvraag activeren via een bevestigd antwoord*, maar nooit stil een verplicht veld wegnemen. Foto-analyse loopt async (ADR-0004) en mag de flow nooit blokkeren: geen of trage analyse = gewoon de vraag stellen.
- **Uitvoering (gefaseerd):** eerst de template-kant (vragen conditioneel maken op een bevestigbaar afleidingsantwoord, via BL-017-versie), dan `AssessPhoto*`-acties achter `AiClientInterface`, dan de klantflow-integratie ("wij zien op uw foto X — klopt dat?").
- **Afhankelijkheden:** BL-006-clientlaag is er (activering via env + key); een **multimodale** LLM productief is nog nodig voor betrouwbare beeldherkenning. BL-007 legde de `AssessPhotoUsability`-basis (done); BL-017/BL-018 voor de template- en flowkant.
- **Resultaat:** airco v5 markeert `fusebox_photo` voor multimodale beoordeling. `AssessFuseboxPhotos` verstuurt na expliciete featurevlag (`AI_PHOTO_INFERENCE_ENABLED`) maximaal twee private meterkastfoto's via de bestaande providerinterface, valideert een beperkte vrije-groep-/fase-uitkomst en vult alleen een hoge-zekerheidswaarde als zichtbare, door de klant te bevestigen voorzet in. Onzekere output levert een concrete herhaalfoto-instructie; klantantwoorden worden nooit overschreven. Dossier/HTML/PDF tonen het afgeleide feit met provider, runreferentie, bron en verplichte installateurscontrole. Dezelfde afbeeldingshash is idempotent; verwijderen van bewijs wist afleiding. OpenAI-beeldinput gebruikt data-URL's alleen in transit, nooit in DB/logs. Runtime blijft standaard uit; key, env-activatie en staging-smoke staan in deployment/teststatus.

## Epic E5 — Bruikbaar dossier & klaar voor groei

Historische MVP-epic: leverde rapport/PDF, demo, tenancy, branding, beheer en deployfundering.

### BL-005 — PDF-export van rapporten

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-07-18 · **PR:** #26
- **Doel:** naast het HTML-rapport (`generated_reports`) een PDF-pad, zodat het dossier direct in de offerte-/archiefflow van de installateur past zonder knip- en plakwerk. **Async** job (ADR-0004); HTML blijft bron.
- **Resultaat:** lichte Dompdf-export via `GenerateIntakePdfJob` na afronden; opslag op `MEDIA_DISK` (`pdf_disk`/`pdf_path`/`pdf_generated_at`); detailpagina **Download PDF** + opnieuw genereren; demo’s skippen PDF; hard purge ruimt PDF-bestanden op.

### BL-001 — Demo-versie van de app

- **Status:** done · **Datum:** 2026-10-03 · **PR:** #125 · **Prioriteit:** medium · **Band:** A (operationeel, parallel) · **Ref:** [issue #5](https://github.com/JorisPaarde/intake-engine/issues/5)
- **Plan:** [bl-001-interactive-installer-demo.md](plans/bl-001-interactive-installer-demo.md)
- **Doel:** publiek of semi-publiek demopad zodat prospects/installateurs het product kunnen ervaren zonder eigen accountsetup of echte klantdata — het hoofddoel ("zo min mogelijk handelingen") toegepast op de allereerste kennismaking.
- **Nieuwe invulling (begeleide flow):** **Probeer de demo** → tijdelijke tenant/user → dashboard met welkomstpopup → *Nieuwe opname* waarin de installateur zelf postcode/huisnummer intypt → rolkeuze-modal i.p.v. mail (*Bekijk wat de klant ziet* / *Zelf de opname doen*) → **volledige** klantwizard (zelfde airco-pad als productie) of werkplek met optioneel voorbeelddossier; coachmark-popups op elke stap.
- **Scenario (optioneel laden):** vaste BAG-/luchtfoto-/EP-Online-/3DBAG-voorbeeldcontext, twee gewenste ruimtes, synthetisch beeldbewijs, multi-splitvoorstel, koel-/condens-/stroomroutes, vooraf berekende AI-synthese en één voorgestelde meterkasttaak — als snelle boost naast live verrijking/AI.
- **Kaders:** `is_demo`, standaard-TTL twee uur, hourly hard purge inclusief tijdelijke demo-tenant en orphaned demo-workspaces; geen echte klantdata of klantmail. Adresverrijking en AI (foto/tekst/synthese) draaien wanneer die integraties aan staan. PDF alleen op vrijwillige aanvraag (BL-051).
- **Acceptatie:** start op dashboard; create toont postcode-lookup + BAG-verrijking; branch zonder mail; beide paden begeleid met AI zichtbaar waar aan; sample-dossier op verzoek; isolatie/TTL; tests groen.
- **Resultaat code:** begeleidde installateursstart, rolkeuze, volledige klantroute (BL-078), live verrijking/AI in demo, `LoadDemoSurveyScenario`, Alpine/native coachmarks en bijgewerkte Pest-dekking. Homepage-CTAs onderscheiden gast (**Probeer de demo** / **Inloggen**), actieve demosessie (**Verder in demo** / **Nieuwe demo starten** / **Demo beëindigen**) en echt account (**Mijn opnames**); **Demo beëindigen** blijft in de app-nav zichtbaar zolang de demosessie loopt. **Nieuwe demo starten** bij een lopende sessie is BL-148.
- **Na deploy:** staging-smoke homepage → create (verrijking zichtbaar) → branch → beide paden (foto-/tekst-AI) → sample-dossier → klanttaak → PDF-aanvraag; daarna BL-001 op `done`. Controleer ook terugkeer naar `/` tijdens demosessie en **Demo beëindigen**. Resterende smoke moet ook een pad **zonder** *Toon voorbeelddossier* bevatten. UX-items BL-066–071 hoeven niet te wachten op merge van AI-prefill draft PR’s #74/#75.

### BL-051 — Demo-PDF op aanvraag als lead

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-08-24 · **PR:** #77 · **Band:** A (bij BL-001) · **Epic:** E5
- **Doel:** laat de installateur aan het eind van de demo een PDF van het demorapport ontvangen door een e-mailadres in te vullen; dat adres is meteen een productlead.
- **Gedrag:** formulier op demo-werkplek en dossierpagina; bouwt/vernieuwt rapport-HTML; genereert PDF synchroon via `GenerateIntakePdf` (automatische PDF-jobs blijven demos skippen); stuurt PDF naar de prospect; slaat `product_interests` op met `source=demo_pdf_request` en notificeert `PRODUCT_INTEREST_MAIL_TO` (default `info@jpwebcreation.nl`).
- **Kaders:** honeypot + bestaande interest-throttle; bij `MAIL_MAILER=log` wel lead + downloadbare PDF, geen mailqueue; geen echte klantdata in de lead — alleen het vrijwillig opgegeven adres.
- **Acceptatie:** PDF-mail + lead-mail in tests met `Mail::fake()`; staging-smoke met SMTP zodra mailer niet `log` is.
- **Resultaat:** `RequestDemoReportPdf` + route `demo.report-pdf` + UI-component op werkplek/dossier; featuretests dekken PDF-mail, lead-mail, honeypot, `MAIL_MAILER=log` en afwijzing van niet-demo-opnames. Interne leadinbox wordt niet meer in de UI-copy getoond.

### BL-066 — Demo beëindigen: bevestiging + verlopen-pagina

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-24 · **PR:** #79 · **Epic:** E5 · **Band:** A (product/demo/UX)
- **Aanleiding:** één klik op Demo beëindigen (geen confirm) droeg een actieve opname; daarna kale Laravel `404 | Not Found` op `/intakes/{id}/opname`.
- **Doel:** per ongeluk afsluiten voorkomen; bij verlopen/beëindigde demo een Nederlandse pagina met ‘start opnieuw’, geen framework-404.
- **Scope:** confirm-dialog vóór **Demo beëindigen**; Nederlandse expired/ended-demo-pagina met CTA; geen Laravel-404 voor verlopen demosessies.
- **Acceptatie:** confirm-dialog vóór einde; expired/ended demo nooit 404; CTA terug naar homepage/nieuwe demo.
- **Resultaat:** confirm op alle end-demo-knoppen; TTL/logout → `/demo/beeindigd`; Nederlandse `errors/404`.

### BL-067 — Demo-rolkeuze: installateur primair

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-24 · **PR:** #79 · **Epic:** E5 · **Band:** A (product/demo/UX)
- **Aanleiding:** in een installateursdemo is ‘Doorgaan als klant’ de paarse hoofdknop. Prospects moeten acteren als hun eigen klant.
- **Doel:** primaire actie is zelf de opname doen of (in productie) naar de klant sturen. Klantpad in de demo is secundair: ‘Bekijk wat de klant ziet’.
- **Scope:** rolkeuze-UI/copy in de demo (en afgestemde productstart waar dezelfde knoppen gelden); installer-first CTA; klantpad blijft bereikbaar maar niet primair.
- **Acceptatie:** installer-first CTA; customer path remains reachable but not primary; copy does not present role-play as the real start.
- **Resultaat:** **Zelf de opname doen** is indigo-primair; **Bekijk wat de klant ziet** is outline-secundair.

### BL-068 — Demo-create: geen ‘mailen’ als mail uit staat

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-24 · **PR:** #79 · **Epic:** E5 · **Band:** A (product/demo/UX)
- **Aanleiding:** knop ‘Opslaan en link mailen’ terwijl demo geen klantmail stuurt, daarna rolkeuze.
- **Doel:** knoptekst en vervolg matchen wat er gebeurt (opslaan / naar de klant sturen alleen als mail echt gaat).
- **Scope:** create-/branch-copy in demo vs. productie; geen claim dat e-mail is verstuurd wanneer demo-mail uit staat.
- **Acceptatie:** demo-copy never claims email was sent; production copy may still say mailen when SMTP sends.
- **Resultaat:** demo-knop **Opname aanmaken**; JS overschrijft die niet meer; flash/branch zonder ‘mailen we’.

### BL-070 — Demo-tour: één progressielaag

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-08-24 · **PR:** #79 · **Epic:** E5 · **Band:** A (product/demo/UX)
- **Aanleiding:** tour 6/6 overlays + product 8/8 sticky + 4 tabbladen. Installateur weet niet waar hij is. Sample-dossier is een shortcut; lege werkplek is de echte start.
- **Doel:** max één korte welkomstlaag; daarna de echte werkplek. Voorbeelddossier blijft optioneel, niet de default happy path.
- **Scope:** democoach/overlays en sticky progressie; voorbeelddossier als duidelijk gelabelde boost, niet als verplichte start.
- **Acceptatie:** no 6-step modal stack; prospect can finish a real empty opname without loading the sample; sample remains a clearly labeled boost.
- **Resultaat:** alleen welkom + rolkeuze-modal; geen Stap N/6; sample-CTA **Optioneel: toon voorbeelddossier**.

### BL-071 — Rest-UI op language.md

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-24 · **PR:** #79 · **Epic:** E5 · **Band:** A (product/demo/UX)
- **Aanleiding:** BL-052 is done, maar live UI breekt docs/language.md nog: chrome ‘Intake Engine’, ‘Open technische opname’, badge `Airco-opname · v11`, AI ‘power · zekerheid 0.76’, klant u/je-mix, Engelse HTML5-validatie (‘Please fill out this field.’) en Engelse 404.
- **Doel:** gebruikersgerichte tekst volgt language.md. Merk in UI: Digitale Opname of gewoon opname. ‘Open technische opname’ → ‘Opname openen’. Geen templateversie in de UI. AI-onzekerheid in gewone taal (‘Meterkast: groepen niet scherp. Vraag een betere foto.’). Klanttekst consequent u. Validatie/expired in het Nederlands.
- **Scope:** installateurs-, klant- en demo-UI; chrome/merknaam; knoppen/badges; AI-onzekerheidsteksten; HTML5-/validatiemeldingen; expired/404-pagina’s. Volgens [docs/language.md](language.md); geen nieuw jargon.
- **Acceptatie:** listed strings gone from installer/customer/demo UI; language.md glossary applied; no new jargon.
- **Resultaat:** `APP_NAME=Digitale Opname`; **Opname openen**; geen `· vN` in overzicht; AI-gebiedslabels + confidencePhrase; klant/demo **u**; NL-validatie in `app.js`; NL 404/ended.

### BL-072 — Production-release van Unreleased

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-10-02 · **PR:** #112 · **Epic:** E5 · **Band:** A (operationeel)
- **Aanleiding:** enige git-tag is v1.0.0 (2026-07-22). Dossier-product, nieuwe demo, taal en werkplek staan in CHANGELOG [Unreleased]. Production-smoke via tag/dispatch is todo. Live vs staging-versie is onzeker.
- **Doel:** bewuste production-release ná staging-smoke van BL-001, of documenteren welke commit nu op production draait.
- **Scope:** README/DEPLOYMENT productieversie; tag + `/health`-smoke óf expliciete notitie bij dispatch zonder tag; geen tag vóór BL-001 staging-smoke.
- **Acceptatie:** README/DEPLOYMENT state the live production version; either a new tag with /health production smoke, or an explicit note if production was dispatched without tag. Do not tag until BL-001 staging smoke passes.
- **Stand 2026-10-02:** `v1.1.0` (`d6e60ea6`) is getagd en staat sinds 2026-09-06 op production ([deploy-run 34046769097](https://github.com/JorisPaarde/intake-engine/actions/runs/34046769097), groen). CHANGELOG heeft nu een eigen `[1.1.0] - 2026-09-06`-sectie; README en DEPLOYMENT noemen de live versie. De `/health`-smoke van die release is niet door de agent zelf gecontroleerd (egress naar de live sites is in de cloud-sandbox geblokkeerd). **Release 2026-10-02:** op expliciete go van de producteigenaar is `[Unreleased]` (BL-105–BL-115) uitgebracht als `v1.2.0` (CHANGELOG-sectie + tag → Deploy production). De BL-001-staging-smoke was op dat moment nog niet uitgevoerd; die blijft onder BL-001 open. Volgende releases volgen het stappenplan in DEPLOYMENT § Production.

### BL-073 — Demo trial-killers: klantlink NL, geen Voorbeeldklant, eerlijke voortgang

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-26 · **PR:** #80 · **Epic:** E5 · **Band:** A (product/demo/UX)
- **Aanleiding:** live production-demo (intake 38, 26 aug 2026): (1) **Klantweergave activeren** zonder klanttaak toont Engelse Laravel-validatie; (2) lege/echte werkplek toont **Voorbeeldklant** + persistente voorbeelddossier-CTA; (3) sticky `1/8` suggereert bijna-lege opname terwijl ruimtes/foto’s er al zijn; AI-voorstel “nog leeg” zonder uitleg.
- **Doel:** klantpad weer bruikbaar; demo-trust herstellen; voortgang eerlijk over “met inhoud” vs klaar-voor-offerte. Prioriteit: klantlink eerst (mag alleen shippen).
- **Scope:** `requestContribution`-validatie NL; demo create zonder vooringevulde Voorbeeldklant; sample-CTA alleen vóór echte werkplek-inhoud; `filled_count` + copy AI/opstelling; language.md je-regel; tests.
- **Niet in scope:** draft AI-prefill #74/#75; fake 100%; mail bij `is_demo`.
- **Acceptatie:** lege klanttaak → NL actionable fout, geen Engels; gevulde opdracht activeert klantweergave (demo zonder mail); nieuwe demo-opname toont getypte naam/adres; sample-CTA verdwijnt na plekken/foto’s/opstelling; counter toont met-inhoud + klaar-voor-offerte apart; lege AI verklaart ontbrekende opstelling.
- **Resultaat:** NL-validatie op klanttaakpad; geen Voorbeeldklant-prefill; sample-CTA conditional; `filled_count` in dossieroverzicht; AI-empty copy; tests + language.md je-regel.

### BL-074 — Offerte-kritisch bewijs na installateurstrial (Jamie Elderenbos, 28 aug 2026)

- **Status:** done · **Prioriteit:** high · **Epic:** E3/E7/E9 · **Band:** product · airco-pad
- **Aanleiding:** eerste echte installateurstrial: ontbrekende of verborgen quote-kritische signalen (meterkast/fase, stopcontacten, foto’s rondom het huis, kruipruimte, vloerisolatie, kamermaten).
- **Doel:** standaard airco-opnamepad verzamelt dit bewijs zonder twintig extra ja/nee-klantvragen; fase en stopcontacten komen uit foto’s met extra-foto-fallback.
- **Scope:**
  1. Meterkastfoto in het standaardpad (klanttaak én open punt op de werkplek).
  2. 1-/3-fase uit dezelfde meterkastfoto (`AssessFuseboxPhotos`); extra meterkastfoto bij lage zekerheid; geen losse fasevraag.
  3. Stopcontacten uit ruimte-/wandfoto; extra wandfoto alleen als buiten beeld; geen ja/nee als de foto het toont.
  4. Verplichte foto’s rondom het huis (gevel/buiten/montageplek); géén Street View/luchtfoto als vervanging.
  5. Kruipruimte als kleine veilige waarneming (klant of installateur).
  6. Vloerisolatie: EP-Online als aanwezig (fail-soft, geen key verplicht in deze PR); anders korte vraag.
  7. Kamer L×B×H zichtbaar op de werkplek; klantpad optionele meters of foto-voorzet (geen BL-017-meetspam).
- **Niet in scope:** nieuw domeinmodel; Google Street View-integratie; verplichten van `EP_ONLINE_KEY`.
- **Acceptatie:** backlog-item bestaat; default airco-pad vraagt meterkast + rondom-huis; fase/outlets uit foto’s met extra-foto-fallback; kruipruimte vastlegbaar; vloerisolatie via EP-Online of vraag; maten zichtbaar; tests; `composer check` groen.
- **Hypothese (geverifieerd):** vooral collection-path / template v12 / workspace open-punten / bestaande AI-fotopad — geen nieuw domain model.

### BL-081 — Werkplek-copy: binnen-/buitenunit i.p.v. plekken/posities

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-01 · **PR:** #86 · **Epic:** E7 · **Band:** O · **Afhankelijk:** BL-053/059
- **Aanleiding:** producteigenaar: “Plekken en posities toevoegen” / “Mogelijke plekken” is vaag; installateurs spreken over binnenunit en buitenunit (enum-labels zijn al Binnenunit, Buitenunit, Stroomaansluiting, Afvoerpunt).
- **Doel:** herschrijf installateurs-UI-chrome (geen domain keys): sectiekop, toevoegen/sticky CTA, labels, bodycopy zonder “plekken”/“posities”; typekeuze als vier altijd zichtbare radio’s i.p.v. dropdown “Soort positie”.
- **Scope:** `workspace.blade.php`, `WorkspacePrimaryActionResolver`, validatie-/blocker-copy, [docs/language.md](language.md) woordenlijst; regressietests. Geen model-/routewijziging.
- **Acceptatie:** geen “Mogelijke plekken”, “Plek toevoegen”, “Soort positie”, “Positie opslaan”, “Posities in deze optie” in installateurs-UI; sticky = **Binnen- of buitenunit toevoegen**; body = “Leg eerst vast waar de binnenunit en buitenunit komen.”; add/edit tonen Binnenunit, Buitenunit, Stroomaansluiting, Afvoerpunt als radio’s (`name="type"`).
- **Resultaat:** chrome herschreven; type-select → zichtbare radio-chips; woordenlijst: plekken/posities → binnenunit/buitenunit.

### BL-084 — Opnamedetail: open punten direct aanklikbaar + volgende open punt

- **Status:** done · **Datum:** 2026-09-03 · **PR:** #91 · **Prioriteit:** high · **Epic:** E6 · **Band:** detailpagina-UX
- **Aanleiding:** productie (`/intakes/54`): de kop meldt "Volgende actie: Nog iets aan de klant vragen. Los eerst de gemarkeerde open punten op", maar er is geen makkelijke weg naar die open punten — laat staan naar de eerstvolgende — om ze op te lossen. De "Naar opname"-knop springt naar de bovenkant van de werkplek, niet naar het open punt.
- **Doel:** de open punten op de detailpagina zijn direct handelbaar. De "Volgende actie"-regel wordt een duidelijke CTA die deep-linkt naar het betreffende open punt; de blockers uit `DecisionReadinessService` worden een korte, klikbare lijst die per punt naar de juiste plek in de werkplek scrollt, plus een "volgende open punt"-actie.
- **Scope:** `resources/views/installer/intakes/show.blade.php` (kopblok "Volgende actie" + een compacte open-puntenlijst), deep-links naar bestaande ankers in `workspace.blade.php` (`#workspace-open-items`, `#room-{id}`); waar een fijner anker per gebied ontbreekt, dat anker toevoegen in de werkplek. Hergebruik `DecisionReadinessService` (blockers/`next_action` per gebied); geen nieuw datamodel. `SurveyWorkspaceTest`/detailpagina-test.
- **Acceptatie:** vanaf de detailpagina is met één klik de eerstvolgende open punt te openen op de exacte plek in de werkplek; elke gemarkeerde blocker is los aanklikbaar; `composer check` groen.
- **Hypothese:** UI + deep-links op bestaande readiness-data; geen modelwijziging.

### BL-085 — Lege "AI-voorgestelde aandachtspunten" niet als dode sectie

- **Status:** done · **Datum:** 2026-09-03 · **PR:** #91 · **Prioriteit:** medium · **Epic:** E4 · **Band:** detailpagina-UX
- **Aanleiding:** productie (`/intakes/54`): de sectie "AI-voorgestelde aandachtspunten" is leeg en oogt kapot. Zonder geactiveerde externe AI (provider/key) of zonder gedraaide run zijn er nooit voorstellen, dus "Geen openstaande AI-voorstellen" staat er permanent zonder uitleg of actie.
- **Doel:** de sectie toont een betekenisvolle staat i.p.v. een dode lege lijst: leg uit waaróm er niets is (AI staat uit / nog niet gedraaid) en bied, waar AI beschikbaar is, een expliciete "AI-aandachtspunten voorstellen"-actie; anders de sectie inklappen/verbergen.
- **Scope:** `resources/views/installer/intakes/show.blade.php` (aandachtspunten-blok), evt. een terugkerende suggest-actie via bestaande `intakes.attention.suggest`-route; `config('ai.*')`-status om de staat te bepalen. Detailpagina-test op de drie states (uit / leeg-maar-mogelijk / voorstellen aanwezig).
- **Acceptatie:** met AI uit toont de sectie een uitleg (geen kale "geen voorstellen"); met AI aan en niets gedraaid een trigger; met voorstellen de bestaande lijst met accepteren/verwijderen; `composer check` groen.
- **Hypothese:** UI-conditielogica + optionele bestaande trigger; geen modelwijziging.

### BL-086 — Opnamedetailpagina herstructureren rond "wat nu te doen"

- **Status:** done · **Datum:** 2026-09-03 · **PR:** #91 · **Prioriteit:** medium · **Epic:** E6 · **Band:** detailpagina-UX
- **Aanleiding:** productie (`/intakes/54`): de detailpagina is als geheel niet gebruiksvriendelijk — een lange dichte opsomming waarin de eigenlijke vervolgactie ondersneeuwt, terwijl de handelende werkplek een aparte pagina is.
- **Doel:** de pagina ordenen rond de eerstvolgende handeling: bovenaan een actie-samenvatting (volgende actie + open punten, zie BL-084) en een duidelijke primaire CTA naar de werkplek; ruwe data (woninggegevens, uploads, activiteit) naar secundaire/inklapbare secties. Overweeg convergentie van detailpagina (lees-dossier) en werkplek (handelen) zodat er één heldere plek is om verder te werken.
- **Scope:** `resources/views/installer/intakes/show.blade.php` (herindeling/prioritering), mogelijk lichte aanpassing aan de relatie met `workspace.blade.php`; `docs/language.md` voor teksten. Bouwt voort op BL-084/085. Geen datamodelwijziging beoogd.
- **Acceptatie:** een installateur ziet binnen één blik wat de volgende stap is en komt met één klik op de juiste plek; de ruwe data staat er nog maar leidt niet meer af; desktop + mobiel zonder overflow; `composer check` groen.
- **Hypothese:** overwegend layout/informatiearchitectuur; grotere UI-pass dan BL-084/085, daarom apart en als `backlog`.

### BL-087 — Actiegerichte contactgegevens (bellen/mailen/kaart)

- **Status:** done · **Datum:** 2026-09-03 · **PR:** #91 · **Prioriteit:** medium · **Epic:** E6 · **Band:** detailpagina-UX
- **Aanleiding:** op de detailpagina zijn e-mail, telefoon en adres platte tekst. Op mobiel moet de installateur nummer/adres overtypen om te bellen, mailen of navigeren.
- **Doel:** telefoon als `tel:`-link, e-mail als `mailto:`-link, en adres als link naar kaart/navigatie (nieuw tabblad). Alleen als het veld gevuld is; geen gedrag veranderen als het leeg is.
- **Scope:** `resources/views/installer/intakes/show.blade.php` (kerngegevens-`dl`). Puur UI; geen datamodel. Detailpagina-test op de links.
- **Acceptatie:** telefoon belt, e-mail opent mail, adres opent kaart; lege velden tonen `—` zonder link; `composer check` groen.
- **Hypothese:** kleine UI-wijziging.

### BL-088 — Eén heldere aandachtspunten-sectie i.p.v. twee

- **Status:** done · **Datum:** 2026-09-03 · **PR:** #91 · **Prioriteit:** medium · **Epic:** E4 · **Band:** detailpagina-UX
- **Aanleiding:** de pagina toont vlak na elkaar "Aandachtspunten" (overgenomen/systeem) en "AI-voorgestelde aandachtspunten" (voorstellen). Twee bijna gelijke koppen is verwarrend, en opgeloste punten blijven in de lijst staan.
- **Doel:** één sectie "Aandachtspunten" met duidelijk onderscheid tussen *overgenomen/actueel* en *AI-voorstel (accepteren/verwijderen)*; opgeloste punten inklappen of naar onder. Sluit aan op de lege-staat-fix van BL-085.
- **Scope:** `resources/views/installer/intakes/show.blade.php` (blokken regels ~295 en ~314 samenvoegen); geen wijziging aan `attentionPoints`-model of accept/dismiss-routes. Detailpagina-test.
- **Acceptatie:** één kop, helder onderscheid voorstel vs. actueel, opgeloste punten niet meer prominent; accepteren/verwijderen werkt onveranderd; `composer check` groen.
- **Hypothese:** UI-herindeling; geen modelwijziging.

### BL-089 — Fotokwaliteitswaarschuwing → 1-klik klanttaak

- **Status:** done · **Datum:** 2026-09-03 · **PR:** #91 · **Prioriteit:** medium · **Epic:** E7 · **Band:** detailpagina-UX
- **Aanleiding:** bij een foto met een automatische bruikbaarheidswaarschuwing (⚠) staat alleen een badge; de installateur moet zelf een aparte klanttaak opstellen om een betere foto te vragen.
- **Doel:** naast de waarschuwing een 1-klik-actie "Vraag betere foto" die een afgebakende klanttaak voor precies die foto/vraag voorbereidt (hergebruik bestaande vervolgtaak-/klantopdracht-flow).
- **Scope:** `resources/views/installer/intakes/show.blade.php` (fotogalerij-badge) + koppeling naar de bestaande follow-up/klanttaak-actie (werkplek). Feature-test dat de knop de juiste taak voorbereidt.
- **Acceptatie:** een gemarkeerde foto biedt een directe "vraag betere foto"-actie die de vervolgtaak vooraf invult; `composer check` groen.
- **Hypothese:** UI + hergebruik bestaande klanttaak-actie; mogelijk kleine controllerlijm.

### BL-090 — Rapport lichter op detail + PDF-statusfeedback

- **Status:** done · **Datum:** 2026-09-03 · **PR:** #91 · **Prioriteit:** low · **Epic:** E6 · **Band:** detailpagina-UX
- **Aanleiding:** zodra er een rapport is, staat er altijd een 32rem-`iframe` op de detailpagina (zwaar op mobiel), en "PDF wordt voorbereid…" is een dood spoor zonder verversing of status.
- **Doel:** het rapport standaard als lichte kaart/knop (inklapbaar of aparte view) i.p.v. een altijd-geladen iframe, en bij een nog niet klare PDF een duidelijke status met verversing (of automatische statusupdate) zodat de installateur weet wanneer hij klaar is.
- **Scope:** `resources/views/installer/intakes/show.blade.php` (rapport-blok, regels ~374-446); geen wijziging aan rapportgeneratie zelf. Detailpagina-test (iframe niet standaard geladen; statusweergave klopt).
- **Acceptatie:** detailpagina laadt niet standaard een zware iframe; PDF-status is begrijpelijk en ververst; `composer check` groen.
- **Hypothese:** UI + kleine statuslogica; geen wijziging aan PDF-pijplijn.

### BL-095 — Demo-welkom: korte uitleg hoe de app helpt

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-04 · **PR:** #96 · **Epic:** E5 · **Band:** A · product/demo/UX · **Afhankelijk:** BL-001/070
- **Aanleiding:** demostart moet meteen duidelijk maken wat de Digitale Opname doet voor de installateur — niet alleen “je bent tijdelijk ingelogd”.
- **Doel:** welkomstpopup bij demostart in een paar zinnen: aanvraag binnen → invullen wat je al weet in eigen woorden → AI haalt data op en vult aan → jij beoordeelt / offert sneller (vaak zonder voorbezoek).
- **Scope:** `resources/js/demo-guide.js` (welcome-copy) + `demo-guide.blade.php` (meerdere alinea’s); Pest op brontekst; docs. Geen flowwijziging.
- **Acceptatie:** welcome-titel/body leggen productflow uit; CTA blijft *Start met nieuwe opname*; `composer check` groen.
- **Resultaat:** welcome = **Zo werkt de Digitale Opname** met drie korte alinea’s (aanvraag / AI-aanvullen / offerte zonder voorbezoek); meta “Hoe het werkt”; lange create-banner (“Vul zelf een klantnaam…”) verwijderd — tipadres blijft.
- **Hypothese:** pure copy/UI; bestaande welcome→create-flow blijft.

### BL-098 — Openingszin: herhaalde kamers naar catalogus-AI + naam per type

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-04 · **PR:** #101 · **Epic:** E3/E9 · **Band:** F · bij BL-048/064
- **Aanleiding:** “Drie slaapkamers en woonkamer koelen woonkamers is 5 bij 7 meter en de slaapkamers 20m2 elk” leverde extra kamers zonder maten; de woonkamer heette **Woonkamer 3**. Product: dit mag niet deterministisch; de AI bepaalt.
- **Doel:** lokale parser niet uitbreiden met maten/anaphora-invulling (ADR-0013). Bij herhaald kamertype: geen lokale high-confidence. Catalogus-AI vult aantal/type/L×B. Namen per type (Woonkamer 1).
- **Scope:** `LocalRequestIntentParser` v4 (herhaald type → null), `request-prefill-v3`, `PrefillAnswersFromKnownContext` ruimt extra `room-N` op, `DossierManager` naam per type, Pest-voorbeelden.
- **Acceptatie:** gebruikerszin lokaal geen kamers; met catalogus-AI 3 slaapkamers + woonkamer + L×B; namen Slaapkamer 1–3 en Woonkamer 1; `composer check` groen.

### BL-099 — Opnamewerkplek: `Alle onderdelen` vervangt dubbele open-puntenlijsten

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-06 · **PR:** #102 · **Epic:** E6 · **Band:** opname-UX · **Volgt op:** BL-053/055/056/084/086
- **Aanleiding:** feedback op `/intakes/61/opname#room-130`: bovenaan de opnamewerkplek staan dezelfde beslisgebieden achtereenvolgens als losse kaarten onder **Open punten**, nogmaals onder **Nog 3 open** en daarna als **Alle onderdelen**. De installateur moet drie representaties vergelijken en detailinformatie wordt herhaald.
- **Doel:** maak **Alle onderdelen** het centrale klikbare en uitklapbare overzicht voor status, ontbrekende informatie en de eerstvolgende handeling per onderdeel.
- **Scope:** `resources/views/installer/intakes/workspace.blade.php`, de bestaande `DossierOverviewBuilder`-data en targets uit `WorkspacePrimaryActionResolver`; één responsieve onderdelenlijst met status/telling, detail op verzoek en een gerichte deep-link of actie. De sticky volgende-stapbalk mag een compacte samenvatting houden, maar geen tweede inhoudelijke lijst. Geen nieuw datamodel.
- **Niet in scope:** wijzigen van de acht beslisgebieden, readinessregels of de aparte aandachtspunten op de lees-detailpagina.
- **Acceptatie:** elk dossieronderdeel komt precies één keer voor in het centrale overzicht; open, te controleren, gereed en niet-relevante onderdelen zijn vanuit hetzelfde overzicht herkenbaar; een onderdeel is volledig aanklikbaar/uitklapbaar en toont zijn blocker/detail zonder dezelfde tekst elders te herhalen; **Open punten** en **Nog N open** renderen geen tweede kaartenlijst; bestaande ankers en volgende-stapnavigatie blijven werken; desktop en circa 390 px hebben geen overflow; `SurveyWorkspaceTest` dekt beide staten (met en zonder open punten); `composer check` groen.
- **Hypothese:** informatiearchitectuur/UI op bestaande readiness-data; geen modelwijziging.

### BL-100 — Opnamewerkplek: vooraf ingevulde klanttaak vanuit ieder onderdeel

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-06 · **PR:** #106 · **Epic:** E7 · **Band:** opname-UX · **Afhankelijk:** BL-099 · **Volgt op:** BL-038/061/062/089
- **Aanleiding:** op `/intakes/{intake}/opname` bestaat een los blok **Taak voor de klant** met maximaal drie handmatig in te vullen opdrachten. Snelle klanttaken bestaan alleen bij enkele open punten, AI-uitzonderingen en fotovoorstellen; vanuit een willekeurig onderdeel kan de installateur ontbrekende informatie nog niet direct als herkenbare, vooraf ingevulde taak voorbereiden.
- **Doel:** bied vanuit ieder relevant dossieronderdeel één contextuele actie om alleen de ontbrekende klantinformatie als vooraf ingevulde taak te maken.
- **Scope:** het onderdelenoverzicht en de ruimte-, unit-, configuratie- en verbindingsblokken in `workspace.blade.php`; bestaande `intakes.workspace.tasks.store`/`tasks.quick`, `SurveyWorkspaceController` en `CreateCustomerContributionRequest`. Voorinvullen omvat minimaal taaktype, korte concrete opdracht, `decision_area_key` en waar aanwezig het dossieronderwerp/object. De installateur kan de tekst controleren voordat klanttoegang of mail wordt geactiveerd. Het losse handmatige klanttaakblok blijft alleen als algemene/meer-opdrachtenfallback en concurreert niet met de contextuele actie.
- **Niet in scope:** de klant een technische keuze, unitpositie, route of veiligheidscontrole laten uitvoeren; meerdere gelijktijdige open klantrondes toestaan; mail-/tokenregels vervangen.
- **Acceptatie:** ieder onderdeel met veilig door de klant aan te leveren ontbrekende informatie toont **Vraag de klant**; de taak opent vooraf ingevuld met het juiste type, onderdeel en objectcontext; vanuit een ruimte zoals `#room-{id}` verwijst de opdracht herkenbaar naar die ruimte; onderdelen waarvoor de installateur zelf moet beslissen tonen geen misleidende klantactie; de installateur kan controleren en daarna versturen/activeren; bestaande limieten, open-rondeblokkade, tenantgrenzen, tokenbeveiliging en demo-zonder-mail blijven gelden; featuretests dekken minimaal ruimte, foto, verbinding en niet-klantgeschikte technische keuze; `composer check` groen.
- **Resultaat:** `ContextualCustomerTaskBuilder` + `tasks.prepare`; knoppen op ruimte/verbinding/foto en klantveilige Alle-onderdelen-rijen; review in `#demo-customer-task` vóór store; multi-split zonder klantactie; feature- + unittests groen.

### BL-101 — Ruimteoppervlakte: L×B óf betrouwbaar m², hoogte apart

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-06 · **PR:** #103 · **Epic:** E3/E7/E9 · **Band:** ruimtegegevens · **Volgt op:** BL-074/079/098
- **Aanleiding:** de ruimtekaart op `/intakes/{intake}/opname#room-{id}` vraagt altijd lengte, breedte en hoogte. Het dossier en de readinesscontrole kennen alleen die drie maten. Wanneer de klant of AI al een betrouwbaar vloeroppervlak in m² heeft gevonden, blijven lengte en breedte daardoor alsnog als ontbrekend terugkomen; hoogte wordt tegelijk als verplichte derde maat behandeld terwijl zij niet voor iedere beslissing nodig is.
- **Doel:** gebruik voor de vloeroppervlakte precies één voldoende betrouwbare route: óf lengte × breedte, óf een expliciet en betrouwbaar vastgesteld aantal m². Behandel hoogte als een afzonderlijk technisch gegeven dat alleen wordt gevraagd of blokkeert wanneer zij een beslissing kan veranderen.
- **Scope:** ruimtegegevens/bronregistratie, `AircoRoom.dimensions`, `DossierManager`, `DecisionReadinessService`, de ruimtekaart en relevante AI-/prefillregels. Bewaar bij exact m² de bron, evidence en zekerheid; leid vanuit alleen m² nooit fictieve lengte/breedte af. Toon bij L×B het berekende oppervlak en voorkom een tweede oppervlaktevraag. Als de klantvraagstructuur wijzigt, publiceer een nieuwe immutable airco-templateversie volgens ADR-0001.
- **Niet in scope:** een capaciteitsberekening of vermogensadvies ontwerpen; volledige BAG-gebruiksoppervlakte als kameroppervlakte gebruiken; lage-zekerheids-AI zonder controle als waarheid opslaan.
- **Acceptatie:** per ruimte kan de oppervlaktegrondslag `length_m + width_m` of een afzonderlijk `area_m2` zijn; één geldige grondslag voorkomt de dubbele vraag en maakt het oppervlakte-deel van capaciteit compleet; conflicterende L×B en m² worden als controlepunt getoond in plaats van stil overschreven; exact AI-m² telt alleen wanneer een objectspecifieke acceptatieregel bronkwaliteit, evidence, consistentie en impact voldoende vindt; bron en zekerheid blijven zichtbaar; ontbrekende hoogte blokkeert capaciteit niet standaard en verschijnt alleen als aparte taak wanneer een expliciete regel haar nodig maakt; handmatige correctie herberekent readiness; tests dekken L×B, betrouwbaar m², lage zekerheid, conflict en hoogte-wel/niet-nodig; `composer check` groen.
- **Hypothese:** kleine uitbreiding van het ruimtedomein plus aanpassing van readiness/UI; geen wijziging van het onderscheid tussen klanttaakcompleetheid en technische beslisgereedheid.
- **Resultaat:** `RoomDimensions`/`RoomAreaAcceptance`/`RoomHeightRequirement`; capaciteit via L×B of trusted `area_m2`; conflict/lage zekerheid = controlepunt; hoogte alleen bij zolderregel; airco v16 + `request-prefill-v4`; tests + `composer check`.

### BL-102 — Ruimtecentrische binnen-/buitenunitkoppeling met juiste cardinaliteit

- **Status:** done (2026-09-06, #104) · **Prioriteit:** high · **Epic:** E8 · **Band:** airco-configuratie · **Volgt op:** BL-039/040/060/081/082 · **Ref:** ADR-0012
- **Aanleiding:** op `/intakes/{intake}/opname#room-{id}` staan binnenunits wel bij een ruimte, maar de herkenbare koppeling met de buitenunit wordt pas verderop via een globale keuze en losse verbindingen opgebouwd. Daardoor is vanuit de ruimte niet direct zichtbaar welke binnenunit bij welke buitenunit hoort en bewijst de huidige telling van units nog niet alle één-op-één- of gedeelde koppelingen.
- **Doel:** maak de technische relatie vanuit de ruimte begrijpelijk en expliciet: een binnenunit hoort bij precies één gewenste ruimte en wordt binnen een installatieoptie aan een herkenbaar gelabelde buitenunit gekoppeld.
- **Scope:** ruimtekaart, unitblokken, installatieopties, koelleiding-eindpunten en validatie in `AircoSurveyService`; hergebruik de bestaande plaatsingsopties, optie-placementpivot en concrete `refrigerant`-verbindingen uit ADR-0012. Buitenunits blijven gedeelde plaatsingsopties en worden niet rechtstreeks eigendom van een ruimte.
- **Niet in scope:** gewenste ruimtes gelijkstellen aan een definitief aantal units; de klant zelf posities of de technische configuratie laten kiezen; ADR-0012 vervangen.
- **Acceptatie:** iedere binnenunitpositie in een geldige optie heeft exact één `airco_room_id` en een expliciete koelleiding naar één herkenbare buitenunit; vanuit de ruimtekaart zijn binnenunit, gekoppelde buitenunit en configuratietype zichtbaar en bewerkbaar zonder naar losse globale lijsten te moeten zoeken; single-split valideert precies één binnenunit ↔ één buitenunit; multi-split valideert minimaal twee binnenunits die ieder naar dezelfde ene buitenunit koppelen; meerdere single-splits valideert evenveel binnen- als buitenunits met uitsluitend unieke één-op-éénparen; onvolledige, dubbele of kruis-opnamekoppelingen worden afgewezen en als gericht open punt getoond; tests dekken de drie configuraties, tenantgrenzen en herberekende readiness; `composer check` groen.
- **Hypothese:** het bestaande model bevat de benodigde objecten; de belangrijkste aanvulling is expliciete relatievalidatie en ruimtecentrische UX, mogelijk zonder nieuwe hoofdtabel.
- **Oplevering:** `AircoUnitCouplingValidator` + `AircoSurveyService::syncRoomUnitCoupling` / strengere plaatsings- en koelleidingvalidatie; ruimtekaart toont/bewerkt binnenunit, gekoppelde buitenunit en configuratie; readiness toont ontbrekende/ongeldige koppelingen als open punt.

### BL-103 — Technische configuratie eerst, klantvoorkeur pas na haalbaarheidscheck

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-06 · **PR:** #107 · **Epic:** E7/E8 · **Band:** airco-configuratie · **Afhankelijk:** BL-102 · **Volgt op:** BL-038/039 · **Ref:** productmodel + ADR-0012
- **Aanleiding:** feedback op de opnamewerkplek maakt de beslisvolgorde expliciet: single-split of multi-split is een technische keuze van de installateur. Een klantvoorkeur heeft pas betekenis nadat de installatieopties technisch zijn beoordeeld en mag niet via een vroege vraag impliciet het systeemontwerp bepalen.
- **Doel:** borg in de werkplek en bijdrageflow dat de installateur eerst de technisch haalbare opties vaststelt; alleen daarna kan hij desgewenst een klantvoorkeur vragen tussen die haalbare alternatieven.
- **Scope:** status/acties bij **Multi-split of singles**, selectie van haalbare installatieopties en een daarop gebaseerde contextuele klanttaak. Een voorkeur wordt als afzonderlijke bijdrage met bron opgeslagen en blijft ondergeschikt aan de uiteindelijke installateursselectie. Gebruik gewone klanttaal over merkbare gevolgen; toon geen technische ontwerpvelden die de klant moet invullen.
- **Niet in scope:** de klant een definitieve single-/multi-splitconfiguratie, unitpositie, route, vermogen of veiligheidsbesluit laten kiezen; automatisch een installatieoptie selecteren op basis van voorkeur; nieuwe offerteprijsadministratie.
- **Acceptatie:** vóór technische haalbaarheidsbeoordeling is geen klantvoorkeuractie beschikbaar; de installateur kan één of meer concrete opties als haalbaar markeren en onhaalbare opties motiveren; bij nul of één haalbare optie wordt geen onnodige keuzevraag aangeboden; bij meerdere haalbare opties kan de installateur een vooraf ingevulde voorkeurstaak controleren en versturen; de klant ziet alleen begrijpelijke, technisch geldige alternatieven en kan ook **Geen voorkeur** kiezen; het antwoord selecteert niets automatisch en de installateur neemt aantoonbaar het eindbesluit; wijziging van de haalbare opties maakt een nog open of oud voorkeurantwoord zichtbaar verouderd en vereist herbeoordeling; tests dekken de poort, één/meerdere opties, geen voorkeur en ongewijzigde installateursverantwoordelijkheid; `composer check` groen.
- **Resultaat:** `feasibility`/`infeasibility_reason` op installatieopties; voorkeurspoort ≥2 haalbaar; Choice-klanttaak + dossierobservatie zonder auto-select; stale bij wijziging haalbare set; Pest + `composer check` groen.
- **Hypothese:** workflow-/statusuitbreiding op bestaande installatieopties en klanttaken; geen nieuw architectuurprincipe omdat het productmodel deze rolverdeling al voorschrijft.

### BL-104 — Dev: AI-invoer van Nieuwe opname veilig testen en verklaren

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-09-06 · **PR:** #105 · **Epic:** E3/E5 · **Band:** dev/QA · **Volgt op:** BL-028/064/065/093/098 · **Ref:** ADR-0013/0014
- **Aanleiding:** staging heeft onder **Dev-admin** al tabs voor opname-inspectie, AI-runs, activiteit en systeemstatus, maar geen eenvoudige manier om los te testen wat het veld **Beschrijf wat de klant wil** op **Nieuwe opname** doet. Een tester wil een vrije proeftekst zoals “Ik wil drie airco’s voor al mijn slaapkamers en één voor mijn woonkamer om te koelen” invoeren en daarna kunnen doorgronden welke stap welke uitkomst veroorzaakt, zonder daarvoor een echte opname of klantflow te starten.
- **Doel:** voeg in de afgeschermde devomgeving een tab **AI-invoer testen** toe die met één knop dezelfde lokale parser, templatecatalogus, AI-prefill, normalisatie en validatieregels uitvoert als `Nieuwe opname`, en het volledige hypothetische resultaat begrijpelijk toont.
- **Scope:** een nieuwe route/controller/view onder de bestaande `dev.access`-groep en een tab in `resources/views/dev/_nav.blade.php`; één begrensd tekstveld met de actieve templateversie die `CreateIntake` voor een nieuwe airco-opname zou kiezen. De uitvoering hergebruikt `DeriveIntentFromRequest`, `LocalRequestIntentParser`, `RequestPrefillContextBuilder`, `TemplateQuestionCatalogBuilder` en `PrefillAnswersFromKnownContext` via één gedeelde preview-/evaluatielaag die ook het productiepad gebruikt; kopieer geen prompt, catalogus, confidencegrenzen of validatieregels naar devcode. Respecteer de echte stagingconfiguratie en provider-/featurevlaggen: als externe tekst-AI uitstaat, toon dat als reden en voer alleen het werkelijk beschikbare lokale pad uit; gebruik nooit stil een mock. Toon per fase: effectieve template-, parser-, prompt-, provider- en modelversie; lokale afleidingen; AI-kandidaten met vraag-/ruimtelabel, genormaliseerde waarde, evidence en zekerheid; indeling **zou invullen**, **voorzet**, **niet ingevuld** of **afgewezen** met concrete reden; het resulterende hypothetische formulier-/dossierbeeld; en de vragen die zichtbaar/open zouden blijven. Deze indeling is uitsluitend diagnostiek in dev: productie blijft waarden met voldoende zekerheid automatisch invullen en de installateur kan ze via de bestaande bewerkpaden aanpassen.
- **Veiligheid en privacy:** de proef draait uitsluitend op local/staging achter `auth` + `verified` + `dev.access` en geeft op production hard 404. Gebruik een geïsoleerde dry-runcontext; maak of wijzig geen duurzame `intakes`, antwoorden, dossierrecords, AI-runs, activiteiten, klanttaken of uploads. Verstuur nooit klantmail en start geen queuejob. Bewaar of log de vrije proeftekst niet; toon geen API-key, token, systeemsecret of ongeredigeerd providerrequest. Begrens invoerlengte en verzoektempo om foutieve of kostbare herhaalcalls te voorkomen.
- **Niet in scope:** een algemene prompt-playground voor willekeurige systeemprompts of modellen; prompt-/templateversies vanuit de UI wijzigen; resultaten vanuit het proefscherm opslaan of naar een echte opname kopiëren; een extra bevestigings-, goedkeurings- of auditstap toevoegen aan de productieflow; het bestaande automatische prefill- en correctiegedrag wijzigen; adresverrijking, foto-AI, dossiersynthese of e-mail testen; de bestaande AI-runs-/opname-inspectortabs vervangen.
- **Acceptatie:** een geautoriseerde stagingtester opent **AI-invoer testen**, voert de voorbeeldtekst in en start met één knop een echte, niet-gemockte evaluatie volgens de actuele configuratie; het scherm laat alle genoemde fasen en versies zien en verklaart per catalogusvraag waarom een waarde automatisch zou worden ingevuld, alleen een voorzet is, open blijft of wordt afgewezen; onbekende question keys, ongeldige keuzevalues, lage zekerheid, conflicten en niet-invulbare/fotovragen hebben een zichtbare afwijzings- of overslaanreden; bij uitgeschakelde/providerfalende AI blijft de lokale uitkomst zichtbaar met een heldere melding en zonder 500; een contracttest bewijst dat bij gelijke template, context, configuratie en providerrespons de dev-preview exact dezelfde geclassificeerde fills/voorzetten/afwijzingen oplevert als de keten `CreateIntake` → `DeriveIntentFromRequest`; na succes én fout zijn aantallen in alle relevante producttabellen ongewijzigd en zijn geen mails/jobs verstuurd; onbevoegde gebruikers en production krijgen 404; raw proeftekst en secrets staan niet in logs; featuretests dekken toegang, dry-run, provider-uit, validatie-uitleg, rate-limit en side-effectvrijheid; `composer check` groen.
- **Hypothese:** een pure evaluatie-/resultaatlaag kan de bestaande muterende apply-stap voorafgaan; productie en dev formatteren dan dezelfde evaluatie-uitkomst, terwijl alleen productie deze op een echte opname toepast.
- **Oplevering:** `EvaluateRequestIntent` + `RequestPrefillOutcomeClassifier` gedeeld met productie-apply; Dev-tab **AI-invoer testen**; contract- + featuretests.

### BL-097 — Create: browser-autofill mag adreszoekstatus niet laten hangen

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-04 · **PR:** #100 · **Epic:** E3 · **Band:** A · product/UX · **Afhankelijk:** BL-033/080
- **Aanleiding:** browser-autofill vult *Straat en huisnummer* / *Plaats* meteen; status **Adres wordt automatisch gezocht…** blijft staan.
- **Oorzaak:** `input` op straat/plaats riep `markAddressAsManuallyEdited` → `cancelActiveRequest()` (timer/fetch weg) zonder de status te wissen.
- **Doel:** postcode+huisnummer-lookup loopt af; autofill op straat/plaats breekt die niet; status verdwijnt na resultaat of fout.
- **Scope:** `create.blade.php` lookup-JS + `autocomplete="off"` op straat/plaats; featuretest op bron; docs. Geen PDOK-API-wijziging.
- **Acceptatie:** straat/plaats-input tijdens debounce/fetch annuleert de lookup niet; `composer check` groen.
- **Resultaat:** `shouldIgnoreStreetCityInput()` tijdens pending lookup + korte grace na selectie; hangende zoekstatus wordt gewist bij afgebroken/ongeldige zoekactie.

### BL-096 — Browser-testspeelboek voor visuele agent-QA

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-09-04 · **PR:** #99 · **Epic:** E1/E5 · **Band:** A · docs/QA
- **Aanleiding:** er was geen stapsgewijs script voor een agent die een echte browser opent en naar het scherm kijkt; `functional-test-status.md` is alleen de uitslagentabel, AGENTS.md § Staging-testen alleen valkuilen, Pest geen visuele QA.
- **Doel:** één kopieerbaar speelboek (`docs/browser-test-flow.md`) met prompt + Flow A (demo-installateur), B (klantpad), optioneel C (Dicteren) en D (negatief), desktop + mobiel, staging-only.
- **Scope:** docs + geheugenkaart/taakrouting; geen productcode. Uitvoering vult `docs/functional-test-status.md`, niet dit item.
- **Acceptatie:** speelboek is de bron voor visuele browser-QA; Pest telt niet als uitvoering.
- **Resultaat:** `docs/browser-test-flow.md` v1.0; AGENTS.md wijst taaktype “Functioneel testen” daarheen.

### BL-091 — Demo: opslaan op dossierdetail mag niet naar login/404

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-03 · **PR:** #93 · **Epic:** E5 · **Band:** A · product/demo · **Afhankelijk:** BL-001/084–090
- **Aanleiding:** producteigenaar: “Als ik in de demo iets opsla word ik naar inlog scherm gestuurd.” Follow-up: “Als ik inlog ging ik naar een 404 en als ik dan op de site weer mijn opnames klikte kwam ik wel in m’n omgeving.”
- **Oorzaak:** (1) `RestrictPublicDemoSession` allowlist dekte werkplek-POSTs maar niet dossierdetail-acties die BL-084–090 zichtbaar maakten → 404. (2) Gepurgede ephemeral user → `auth` faalt vóór demo-middleware → echt `/login`. (3) `redirect()->guest(demo.ended)` zet `url.intended` op de dode demo-intake-URL; na echt inloggen hervat `redirect()->intended(dashboard)` die URL → 404; “Mijn opnames” → `/dashboard` werkt wél.
- **Doel:** demo-saves op show/workspace blijven ingelogd; stale demo-auth naar `/demo/beeindigd`; echt inloggen na demo-residue → dashboard (geen 404).
- **Scope:** `RestrictPublicDemoSession`, `bootstrap/app.php` `redirectGuestsTo`, `AuthenticatedSessionController` + `PublicDemoSession::forget`/`hasSessionFlags`, `demo.ended` wist `url.intended`, Pest in `StartDemoTest`.
- **Acceptatie:** demo POST adres/beoordeling/aandachtspunten/ruimte → geen 404/login; stale/purged demo → `demo.ended`; login met demo-residue + intended demo-URL → dashboard; metrics/profiel blijven 404; `composer check` groen.
- **Resultaat:** allowlist uitgebreid; stale/purged demo → `demo.ended`; login wist demo-flags + `url.intended`; featuretests groen.
- **Hypothese:** middleware-allowlist + guest-redirect + intended-cleanup; geen UI-herontwerp.

### BL-093 — Create: AI vult vragen in via één beschrijvingsveld

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-04 · **PR:** #95 · **Epic:** E3/E5 · **Band:** A · product/UX
- **Aanleiding:** multi-veld *Alvast invullen* is dubbel; beperk tot **1 tekstveld** waarvan AI alles invult wat kan en bepaalt welke vragen nog open blijven — duidelijk in veldnaam/copy; installateur maakt opname en stuurt klantlink.
- **Doel:** create toont **AI vult de vragen in** + **Beschrijf wat de klant wil** (`prefill[request_reason]`); geen koelen/ruimtes/maten-prefill-UI.
- **Scope:** `create.blade.php` copy/veld; `_prefill-field` + multi-blok-JS weg; featuretest; docs. Backend `DeriveIntentFromRequest` blijft.
- **Acceptatie:** precies één `prefill[...]`-veld; copy noemt AI-invullen + open vragen overslaan; `composer check` groen.
- **Resultaat:** create-UI = AI-beschrijvingsveld; multi-veld-prefill weg; intent-afleiding ongewijzigd.
- **Hypothese:** UI/copy maakt productintentie helder; bestaande afleiding dekt koelen/ruimtes/verdieping.

### BL-094 — Create: dicteerknop spraak→tekst bij AI-beschrijvingsveld

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-09-04 · **PR:** #95 · **Epic:** E3/E5 · **Band:** A · product/UX · **Afhankelijk:** BL-093
- **Aanleiding:** installateur wil de aanvraag kunnen **inspreken** i.p.v. alleen typen bij **Beschrijf wat de klant wil**.
- **Doel:** knop **Dicteren** naast het veld; browser zet spraak om naar Nederlandse tekst in hetzelfde textarea (geen server-upload van audio).
- **Scope:** `create.blade.php` (Web Speech API `nl-NL`); featuretest op markup/script; docs. Geen nieuwe API-keys.
- **Acceptatie:** knop in HTML; script gebruikt `SpeechRecognition`/`webkitSpeechRecognition`; knop verborgen zonder ondersteuning; NL-foutteksten bij microfoonweigering; `composer check` groen.
- **Resultaat:** knop **Dicteren**/**Stop** naast het AI-beschrijvingsveld; client-side `nl-NL` recognition; knop `hidden` tot API beschikbaar; NL-status/fouten.
- **Hypothese:** client-side dicteren; Chrome/Edge betrouwbaar, overige browsers graceful hide.
- **Beperking:** werkt in browsers met Web Speech API (HTTPS); geen server-side transcriptie in deze slice.

### BL-092 — HTTP 5xx/503-logging voor staging/production-debug

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-04 · **PR:** #94 · **Epic:** E5 · **Band:** A · operationeel
- **Aanleiding:** tester krijgt herhaaldelijk LiteSpeed-**503** (“temporarily busy”) op production bij o.a. **Opname aanmaken**; zonder app-log is de oorzaak (timeout, fatal, entry-limit) niet te zien. Follow-up: algemene error-logfunctie om gebruikersfouten te volgen.
- **Doel:** gedeelde `AppErrorLogger` + elke door Laravel geproduceerde ≥500-response én abrupte PHP-einden (fatal/abort) landen in `laravel.log` met veilige request-context; documenteer host-errorlog voor 503 zonder PHP-trail.
- **Scope:** `App\Support\Logging\AppErrorLogger`, `LogServerErrorResponses`; `bootstrap/app.php` (HttpException ≥500 reporten); [docs/DEPLOYMENT.md](DEPLOYMENT.md); Pest.
- **Acceptatie:** abort(503) → logregel met path/route; 404 niet als server error; `AppErrorLogger::error()` verrijkt met request-context; tokens in `/o/{token}` geredacteerd; `composer check` groen.
- **Resultaat:** `AppErrorLogger` + web-middleware loggen ≥500 en abrupte einden; HttpException ≥500 weer gerapporteerd; deploy-docs voor app- vs host-errorlog.
- **Hypothese:** middleware terminate + exception report + herbruikbare logger; geen gedragswijziging van de create-flow in deze slice.


### BL-083 — Werkplek ruimtekaart: geen herhaalde naam/type + korte copy

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-01 · **PR:** #89 · **Epic:** E7 · **Band:** O · **Afhankelijk:** BL-079/081/082
- **Aanleiding:** productie-screenshot: “Slaapkamer” vier keer op één kaart (h4, use_type-subtitels, Herkenbare naam, Gebruik); helper “Een ruimte is nog geen gekozen binnenunit.”; knop “Technische notitie toevoegen”.
- **Doel:** één bewerkbare naam (**Naam**), Gebruik-dropdown zonder dubbele type in header, maten alleen als “Maten nog leeg” of `4,2 × 3,1 × 2,5 m`, korte sectiehelper of geen puzzelzin, **Notitie toevoegen**.
- **Scope:** `workspace.blade.php` (Gewenste ruimtes), `_subject-tools.blade.php`, `SurveyWorkspaceTest`, [docs/language.md](language.md). Geen templateversie, geen domain keys.
- **Acceptatie:** geen “Een ruimte is nog geen” / “Herkenbare naam” / “Maten L×B×H nog niet” / “Technische notitie toevoegen” in werkplek-UI; tests; `composer check` groen.
- **Resultaat:** puzzelzin weg; geen dubbele h4/use_type; veld **Naam**; maten-subtitels kort; **Notitie toevoegen**; plus zelfde-klas leftovers (collegehelpers, demo **je**, PDF/ended, sample-captions zonder positie).
- **Hypothese:** pure UI-copy/layout; geen modelwijziging.

### BL-082 — Installateurstaal: multi-split/singles + Notitie + demo-chrome + airco v14

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-01 · **PR:** #88 · **Epic:** E5/E7 · **Band:** A · product/UX · **Afhankelijk:** BL-076–081
- **Aanleiding:** producteigenaar: rest-junk na BL-076–081 — abstracte “opstelling”/“optie”, “Technische waarneming”, demo “boost”/“echte werkplek”/“Voorbeeldroute”, u-vorm, te lange kruipruimte-/matenessays.
- **Doel:** concrete installateurstaal zonder raden: combinatiekeuze = **multi-split of singles** (zelfstandig naamwoord desnoods **keuze**, nooit een derde productwoord); plaatsingsveld **Notitie**; demo-marker **Demo** + optioneel voorbeelddossier; **je**; airco **v14** met korte kruipruimte-/L×B×H-labels.
- **Scope:** `workspace.blade.php`, `show.blade.php`, sticky/blocker/flash-copy, demo-coach JS, airco v14 + seeder, [docs/language.md](language.md); geen PHP-class-/domain-key-rename.
- **Acceptatie:** grep installateursviews: geen user-visible “opstelling” / “technische waarneming” / “echte werkplek” / “Voorbeeldroute” / “boost” (sr-only ok); sticky/sectie multi-split of singles; v14 gepind op nieuwe intakes; tests; `composer check` groen.
- **Resultaat:** chrome herschreven naar multi-split/singles + keuze; Notitie; demo-marker Demo; je-vorm; airco v14 gepubliceerd; `composer check` groen.
- **Hypothese:** copy + templateversie; geen nieuw domeinmodel.

### BL-079 — Werkplek: één L×B×H-formulier per ruimtekaart

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-01 · **PR:** #86 · **Epic:** E7 · **Band:** O · **Afhankelijk:** BL-059
- **Aanleiding:** op de installateurswerkplek toonde elke ruimtekaart twee POST-formulieren naar `rooms.update`: een altijd zichtbaar “Maten opslaan”-blok (alleen L×B×H) én een details-accordion “Ruimte bewerken” met dezelfde maten plus naam/gebruik — dubbele velden, twee knoppen.
- **Doel:** één altijd zichtbaar bewerkformulier per bestaande ruimte: herkenbare naam, gebruik, L×B×H, één knop “Wijzigingen opslaan”. Geen aparte “Maten opslaan”-shortcut; geen accordion voor deze velden. “Ruimte toevoegen” blijft apart.
- **Scope:** `resources/views/installer/intakes/workspace.blade.php` (ruimtekaart); regressietest in `SurveyWorkspaceTest`. Geen controller-/servicemodelwijziging.
- **Acceptatie:** geen ruimtekaart rendert `length_m` twee keer; grep toont geen `Maten opslaan` / `-length-inline` meer op de kaart; plek-bewerken blijft uniek (type/room/label/description).
- **Resultaat:** één always-on editformulier per ruimtekaart; “Maten opslaan” en accordion verwijderd.

### BL-075 — Demo-voorbeelddossier mag live PDOK-luchtfoto niet verbergen

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-01 · **PR:** #82 · **Epic:** E5 · **Band:** A · product/demo
- **Aanleiding:** na zelf postcode/huisnummer in de publieke demo toonde *Toon voorbeelddossier* de synthetische Haarlem-luchtfoto terwijl het adres (en de live PDOK-capture) van de prospect bleef — “Als ik bij demo mijn adres invul klopt er niks van de luchtfoto.”
- **Doel:** sample-load mag de live BAG/PDOK-luchtfoto van het getypeerde adres niet vervangen of verbergen; alleen ruimtes/foto’s/AI-voorbeeldcontent injecteren.
- **Scope:** `DemoSurveyScenarioBuilder::storeExampleContext` slaat synthetische `aerial_image` over wanneer `PDOK Luchtfoto RGB` al bestaat; `ExternalFactPresenter` prefereert live PDOK boven bronnen met “fictief demo-voorbeeld”; featuretest Damrak/Amsterdam → enrich → sample → present.
- **Niet in scope:** lat/lon-swap; AI-keys; herschrijven van andere fictieve BAG/EP/3DBAG-contextfeiten.
- **Acceptatie:** na live aerial + sample load toont presenter bron `PDOK Luchtfoto RGB` met live grondmaat (~180 m), niet fictief 80×55; sample zonder live aerial blijft synthetische luchtfoto krijgen; bestaande Pdok-tests groen.
- **Resultaat:** geen tweede aerial-fact bij bestaande live capture; presenter last-wins niet meer ten gunste van fictief demo-voorbeeld.

### BL-076 — Demo-banner: installateurstaal i.p.v. featuresheet

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-01 · **PR:** #83 · **Epic:** E5 · **Band:** A · product/demo/UX
- **Aanleiding:** producteigenaar: de klant-demo-banner (“Demo — korte klantroute” + “Wel aan / Bewust uitgeschakeld”-lijsten) is geen goede installateurstaal; jargon (klantroute, foto-AI, productie, productielijst, afgeschermde klanttaak).
- **Doel:** korte installateur-tot-installateur copy in `demo-scope-notice` (banner + complete), zonder featuresheet; feiten (geen echte klant, geen uitgaande mail, tijdelijke data, PDF niet automatisch) in één à twee zinnen; **je** volgens [docs/language.md](language.md). Geen suggestie dat de demoklantvragenlijst verkort/“expres kort” is (productintentie: zo compleet mogelijke opname; allowlist-verwijdering is apart).
- **Scope:** alleen copy in `resources/views/components/demo-scope-notice.blade.php` + stringasserts in `StartDemoTest`; geen gedrag/AI/mail-wijziging.
- **Niet in scope:** short-customer allowlist in code; flashteksten elders, democoach, AI-flags, mailverzending.
- **Acceptatie:** geen “Wel aan / bewust uitgeschakeld”-checklists; geen “productie”/“klantroute”/“expres kort”; tests groen; `composer check` groen.
- **Resultaat:** banner “Demo — wat de klant ziet” (“Je vult in wat de klant invult…”) / “Demo — aanvulling door de klant” en complete-footer herschreven tot korte prose; featurelijsten verwijderd.

### BL-077 — Meterkastfoto vóór vrije-groepvraag (geen ja/nee zonder foto)

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-01 · **PR:** #85 · **Epic:** E3/E5 · **Band:** product · airco-pad
- **Aanleiding:** op live Digitale Opname (na PR #82) kon de klantwizard “Is er een vrije groep in de meterkast?” tonen zonder meterkastfoto — in strijd met BL-074.
- **Doel:** eerste elektrische vraag is altijd de meterkastfoto; de ja/nee verschijnt alleen als fallback wanneer AI `free_group` niet uit de foto kon aflezen.
- **Scope:**
  1. Airco **v13**: `free_group_known` alleen zichtbaar als `fusebox_photo` gevuld is; blijft weg bij AI-prefill (`skip_when_prefilled_by=ai`); verplicht als zichtbare fallback.
  2. Featuretest: nul uploads → geen vrije-groepvraag, wel `fusebox_photo`; duidelijke foto met afgeleide `free_group` → geen ja/nee.
- **Niet in scope:** demo allowlist/short-keys (BL-078); nieuwe fasevraag; AI-providerwijziging.
- **Acceptatie:** wizard: electrical path begint met meterkastfoto; na duidelijke foto met free_group geen ja/nee; tests; docs + `composer check` groen.
- **Hypothese (geverifieerd):** v12 liet `free_group_known` staan zonder show-regel op de foto; demo allowlist versterkte het (opgelost in BL-078).
- **Resultaat:** airco v13 + featuretests; geen herintroductie van `short_customer_question_keys`.

### BL-078 — Demo-klantpad: volledige airco-wizard i.p.v. 2-vragen-allowlist

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-01 · **PR:** #84 · **Epic:** E5 · **Band:** A · product/demo
- **Aanleiding:** als demo-klant zag Joris alleen ~2 vragen (o.a. vrije groep ja/nee, geen foto’s). De demo-klant moet juist helpen een zo compleet mogelijke opname te maken.
- **Oorzaak:** `PublicDemoSession::shortCustomerQuestionKeys()` + `IntakeWizard` filterde stappen op een allowlist; sessieflag `public_demo_short_customer`.
- **Doel:** publiek demo-klantpad gebruikt dezelfde klantwizard als productie (airco v12): verplichte meterkastfoto, foto’s rondom het huis, ruimtes, kruipruimte, enz. Mail/herinneringen blijven uit; demo-TTL blijft. Geen 2-vragen-stub.
- **Scope:** remove allowlist-filter in wizard; stop zetten van `public_demo_short_customer`; verwijder config `short_customer_question_keys` + `shortCustomerQuestionKeys()`; afronden via normale `CompleteIntake` (mail/PDF blijven demos skippen). Installateurspad ongewijzigd. PDF-op-aanvraag blijft.
- **Niet in scope:** BL-076 banner-copy (done in #83); BL-077 vrije-groep na meterkastfoto (sibling) — niet dupliceren.
- **Acceptatie:** featuretest dat demo-klantpad `fusebox_photo` en `around_house_photos` bevat (niet alleen `free_group_known`); oude “exactly 2 steps”/short-keys-tests bijgewerkt; `composer check` groen.
- **Hypothese (geverifieerd):** allowlist in wizard + sessieflag; geen templatewijziging nodig.
- **Resultaat:** demo-klantpad = productie-wizard; sessieflag/config/allowlist verwijderd; banner zonder “kort”-claim (compatibel met BL-076).

### BL-080 — Create-form: adres zonder chrome + compact prefill + geen demo-mail in UI

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-09-01 · **PR:** #87 · **Epic:** E3/E5 · **Band:** A · product/UX
- **Aanleiding:** producteigenaar op create: Toevoeging + “Handmatig invoeren/ingevoerd” + status/helper zijn ruis; straatregel toonde soms alleen straatnaam; demo prefillde `voorbeeld+…@demo.invalid` zichtbaar; prefill-blok (kruipruimte + L×B×H) te veel ruimte/tekst.
- **Doel:** postcode + huisnummer blijven lookup; daarna alleen *Straat en huisnummer* (volledig, met nummer/toevoeging) en *Plaats*; toevoeging in huisnummer/straatregel (hidden OK); geen `@demo.invalid` in UI (server-side bij lege opslaan); compacte installateur-prefill zonder klant-helpteksten.
- **Scope:** `create.blade.php` + JS, `_prefill-field`, `StoreIntakeRequest`, `PdokAddressService`/`BagAddressAttributes` address_line-schrijfwijze, demo create/store; featuretests; docs.
- **Niet in scope:** klantwizard-labels herschrijven; open PR #85; nieuwe templateversie. (#84/#86 zijn gemerged.)
- **Acceptatie:** create toont geen Toevoeging/Handmatig-chrome; suggestion `address_line` bevat huisnummer; demo create zonder zichtbaar `@demo.invalid`; prefill korte labels + L×B×H-rij + “—”; `composer check` groen.
- **Resultaat:** adresblok vereenvoudigd; `address_line` als `Straat 12A`; demo-e-mail leeg in UI; prefill compact.

### BL-107 — App-huisstijl volgens productmockups + rustiger werkplek

- **Status:** done · **Datum:** 2026-10-03 · **PR:** #125 · **Prioriteit:** high · **Datum:** 2026-09-23 · **Epic:** E5/E6 · **Band:** UX/visueel · **Volgt op:** BL-043, BL-053, BL-099, BL-100
- **Aanleiding:** de ingelogde app zag er generiek uit (Apple/Laravel-stijl, blauw, veel gekleurde randen) en paste niet bij de productmockups op de homepage. Werkplek voelde als veel formulieren; **Vraag de klant** opende een formulier terwijl de app de opdracht al maakt.
- **Doel:** zelfde look & feel als de mockups (salie/bosgroen, oker voor de ene open actie, terracotta eyebrows, Inter, strakke vlakke kaarten) en minder zichtbare formulieren, zonder functionaliteit te wijzigen.
- **Scope:** Tailwind-kleurschalen/hoeken/schaduwen herdefinieerd; globale CSS (koppen, focus, `.eyebrow`); layouts (Inter, loginpagina, merkmark); werkplek **Alle onderdelen** met statusstip, ruimtekaart met uitklapbare formulieren + hash-open; **Vraag de klant** post naar `tasks.quick`; **Uitkomst** en handmatige **Taak voor de klant** standaard verborgen (anchor toont ze); standaard tenantkleur groen + datamigratie voor ongewijzigde oude standaard.
- **Niet in scope:** readiness-/taakregels, routes verwijderen, e-mail-/PDF-opmaak, marketinghomepage.
- **Acceptatie:** desktop en ~390 px: werkplek, nieuwe opname, opnamelijst, klantwizard en login in nieuwe stijl; **Vraag de klant** maakt en verstuurt direct; deep-links openen dichtgeklapte blokken; `composer check` groen.

### BL-105 — Publieke XML-sitemap + robots.txt-verwijzing

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-09-10 · **PR:** #108 · **Epic:** E5 · **Band:** A · SEO/marketing · **Volgt op:** BL-043
- **Aanleiding:** `https://intake-engine.nl/sitemap.xml` gaf 404; Search Console was al geverifieerd. Marketingoppervlak is in de praktijk alleen de homepage; auth/demo/app-routes horen niet geïndexeerd.
- **Doel:** geldige XML-sitemap op `/sitemap.xml` met alleen indexeerbare marketing-URL’s; `robots.txt` verwijst ernaar.
- **Scope:** Laravel-route `sitemap` via `SitemapController` met allowlist van named routes (nu alleen `home`); `public/robots.txt` krijgt `Sitemap: https://intake-engine.nl/sitemap.xml`; featuretests; docs. Geen noindex-wijzigingen.
- **Niet in scope:** `/login`, `/dashboard`, `/health`, demo-sessie-eindpunten, klanttokens; nieuwe marketingpagina’s verzinnen.
- **Acceptatie:** `/sitemap.xml` levert een valide `urlset` met de canonieke homepage-URL (`route('home')`, zonder trailing slash zoals `og:url`); robots verwijst naar de production-sitemap; `composer check` groen.
- **Resultaat:** allowlist-gebaseerde sitemap-route + robots-verwijzing; uitbreiden = named route toevoegen aan `INDEXABLE_ROUTE_NAMES`.

### BL-106 — `public/.user.ini`: `memory_limit=512M` persist in git

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-09-23 · **PR:** #109 · **Epic:** E1 · **Band:** A · hosting/deploy · **Volgt op:** BL-003
- **Aanleiding:** live production had `memory_limit=512M` handmatig gezet; de git-`.user.ini` bevatte die regel niet, dus de volgende deploy zou de lagere host-default terugzetten.
- **Doel:** `memory_limit = 512M` in `public/.user.ini` zodat releases de live limiet behouden.
- **Scope:** één regel in `.user.ini`; docs (`uploads.md`, `DEPLOYMENT.md`, changelog). Geen app-PHP, geen tag, geen production-deploy.
- **Niet in scope:** async-recording app-fixes; andere PHP-ini via MultiPHP.
- **Acceptatie:** `.user.ini` bevat `memory_limit = 512M`; bestaande uploadlimieten en commentaren blijven staan.
- **Resultaat:** limiet in git als vangnet naast de bestaande uploadsettings. **Opgevolgd door BL-141** (256M + CLI).

### BL-141 — PHP `memory_limit` 256M (web + CLI) + 12 MP piektest

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-10-04 · **PR:** #146 · **Epic:** E1 · **Band:** A · hosting · **Volgt op:** BL-106
- **Aanleiding:** Hoasted/LiteSpeed-account heeft 512 MB PMEM; Hoasted adviseert ≈ helft per PHP-proces. Git/`public/.user.ini` stond op 512M (BL-106) terwijl de MultiPHP-selector-standaard voor web al 256M was; CLI op de host stond al op 256M (geen `Allowed memory size exhausted` in 7 dagen).
- **Doel:** web `memory_limit=256M` (git/.user.ini was 512M); CLI-vangnet alleen bij `-1`/te laag; queue-worker blijft `--memory=256`; bewijs dat 12 MP-normalize past (~39 MB piek); geen overlap met client-side resize-PRs.
- **Scope:** `public/.user.ini`; `PhotoUploadNormalizer` Imagick resource limits + downscale vóór clones / GD working-image downscale; minimale `AppServiceProvider` CLI-vangnet; schedule `--memory=256`; unit-test 4032×3024 piek &lt; ~200 MB; docs.
- **Niet in scope:** client-side resize / queue-verplaatsing van zware processing (andere open PR).
- **Acceptatie:** `.user.ini` = 256M; CLI-limiet gezet; worker-memory bekend; 12 MP-test groen of skip met reden zonder image-extensie.
- **Resultaat:** gemeten Imagick-piek ≈ 39 MB (`memory_get_peak_usage`); delta ≈ 11 MB.

### BL-043 — Publieke productfunnel en interesse-CTA

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-07-30 · **PR:** #56 · **Epic:** E5
- **Doel:** maak van de publieke homepage een conversiegerichte route voor airco-installateurs, zonder de productwerking te versimpelen tot een algemene vragenlijst of onbewezen besparingsclaims.
- **Scope:** probleem→oplossing-opbouw; werkwijze; afzonderlijke voordelen voor installateur en klant; fictieve productweergaven uit dezelfde demoset; klant-/installateur-/hybride uitleg; demo-CTA; FAQ; korte pilot-/interesse-CTA.
- **Interesseflow:** valideert naam, bedrijf, e-mail en optionele telefoon/toelichting; honeypot + IP-rate-limit zonder IP-opslag; zelfstandige `product_interests`-opslag; optionele interne queuemail buiten de `log`-mailer; dagelijkse harde purge na standaard 365 dagen.
- **Acceptatie:** demo blijft primair productbewijs; formulier blijft bruikbaar zonder SMTP; fout/succes is toegankelijk en Nederlandstalig; geen technische klantdata of intake wordt aangemaakt; desktop/mobiele staging-smoke staat als `todo` in de teststatus.
- **Resultaat:** volledige funnel, twee responsieve productweergaven met synthetisch bewijs, werkende interesseopslag/notificatie/purge, env-documentatie en featuretests zijn geleverd. Latere fix: homepage-CTAs niet meer één generieke “dashboard”-knop voor elke `@auth`-sessie (inclusief demogebruiker).

### BL-053 — Mobiele werkplek: acties eerst, info dicht

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-09 · **PR:** #70 · **Epic:** E5 · **Band:** O · **Afhankelijk:** BL-037
- **Aanleiding:** de installateurswerkplek is op mobiel één lange kolom; status, AI, woninggegevens en foto’s staan vóór het echte werk.
- **Doel:** zet de volgende actie en open punten bovenaan; houd het werkpad (ruimtes → plekken → opstellingen → afronden) open; klap niet-kritische info standaard dicht.
- **Scope (fase 1):** sticky “Volgende stap” + primaire CTA (telling bij open punten; ook “Plek toevoegen”); alleen `Blocked`/`Review` als open punten (`Unknown` = opbouwen); AI/woninggegevens/foto’s/uitkomst als `<details>` (AI open bij uitzonderingen); sectievolgorde werk vóór info; demobanner, anchors en `<x-demo-guide>` ongemoeid; hash-sprongen openen dichtgeklapte secties.
- **Niet in scope:** tab-IA, desktop-split layout, inhoud schrappen, demomodal-copy.
- **Acceptatie:** op ~390 px zijn sticky CTA en open punten in het eerste scherm; werksecties bereikbaar zonder info-blokken te openen; demo-coach en `#demo-*`-sprongen blijven werken; `composer check` groen.
- **Resultaat:** sticky actiebalk + gefilterde open punten + dichtgeklapte info; democoach en anchors intact; featuretests en BL-052-stringasserts bijgewerkt.

### BL-054 — Sticky CTA = echte handeling

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-09 · **PR:** #71 · **Epic:** E5 · **Band:** O · **Afhankelijk:** BL-053
- **Doel:** de sticky knop scrollt/opent altijd een echte handeling, nooit “bekijk open punten”.
- **Resultaat:** `WorkspacePrimaryActionResolver` kiest ruimte/plek/route/klanttaak/goedkeuren/uitkomst; unit- en featuretests bewaken dat “bekijken” verdwijnt.

### BL-055 — Open punten tikken door naar werkblok

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-09 · **PR:** #71 · **Epic:** E5 · **Band:** O · **Afhankelijk:** BL-054
- **Doel:** elk open punt is een link naar het juiste werkblok (`#workspace-rooms`, `#demo-placements`, `#connection-{id}`, …).
- **Resultaat:** kaarten tonen de concrete handeling + anker; verbindingen hebben `id="connection-{id}"`.

### BL-056 — Sticky/open punten inkorten + mobiele volgorde

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-09 · **PR:** #71 · **Epic:** E5 · **Band:** O · **Afhankelijk:** BL-054
- **Doel:** minder statusruis; klanttaak en afronden in de main-flow na opstellingen.
- **Resultaat:** compacte sticky (samenvatting + knop); max 3 open punten zichtbaar; klanttaak/afronden vóór AI; uitkomst in aside.

### BL-057 — Bewijsfoto’s bij het object

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-08-09 · **PR:** #71 · **Epic:** E5 · **Band:** O · **Afhankelijk:** BL-049/053
- **Doel:** recente foto’s staan bij ruimte/plek/verbinding, niet alleen in de globale galerij.
- **Resultaat:** `_subject-tools` toont tot 4 thumbnails per subject; globale fotolijst blijft dicht.

### BL-058 — Licht afronden na voorstelgoedkeuring

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-08-09 · **PR:** #71 · **Epic:** E5 · **Band:** O · **Afhankelijk:** BL-054
- **Doel:** goedkeuren is één duidelijke knop; na akkoord een korte bevestiging + sprong naar uitkomst.
- **Resultaat:** sectie “Voorstel afronden” met korte copy; sticky na goedkeuring wijst naar uitkomst.

### BL-059 — Ruimtes bewerken na aanmaken

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-10 · **PR:** #73 · **Epic:** E7 · **Band:** O · **Afhankelijk:** BL-037/054
- **Aanleiding:** installateurs kunnen ruimtematen en gebruik alleen bij aanmaken zetten; open punt “Maten invullen” landt op de ruimtesectie zonder bewerkbaar formulier.
- **Doel:** naam, gebruik en maten van een bestaande ruimte bijwerken; beslisgereedheid herberekent; deep link `#room-{id}` naar de eerste incomplete ruimte.
- **Scope:** `AircoSurveyService::updateRoom`, workspace-route/formulier, resolver-capacity-anchor. Geen verwijderen van ruimtes.
- **Acceptatie:** maten wijzigen werkt; readiness volgt; open punt capacity springt naar `#room-{id}` wanneer maten missen.
- **Resultaat:** bewerkformulier per ruimte; capacity-CTA deep-linkt naar eerste incomplete `#room-{id}`.

### BL-060 — Plaatsingen bewerken na aanmaken

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-10 · **PR:** #73 · **Epic:** E8 · **Band:** O · **Afhankelijk:** BL-039/054
- **Aanleiding:** plaatsingsopties zijn na create read-only; correcties vereisen een nieuwe kandidaat.
- **Doel:** label, type, ruimte-koppeling en beschrijving van een bestaande plaatsing bijwerken.
- **Scope:** `AircoSurveyService::updatePlacement`, workspace-route/formulier, `#placement-{id}`. Geen verwijderen.
- **Acceptatie:** bijwerken herberekent readiness; subjectlabel blijft synchroon.
- **Resultaat:** bewerkformulier per plek; dossier-subjectlabel/meta blijft synchroon.

### BL-061 — AI-uitzondering → 1-klik klanttaak

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-10 · **PR:** #73 · **Epic:** E7 · **Band:** O · **Afhankelijk:** BL-038/041
- **Aanleiding:** AI-uitzonderingen zijn alleen tekst; de installateur moet handmatig een klanttaakformulier vullen.
- **Doel:** per uitzondering één knop die direct een klanttaak aanmaakt en (waar mogelijk) mailt.
- **Scope:** snelle `customer-tasks/quick`-route op basis van exception-label + decision_area; hergebruik `CreateCustomerContributionRequest` + mailpad.
- **Acceptatie:** één tik vanaf uitzondering → open klantronde; openstaande ronde blokkeert netjes.
- **Resultaat:** knop “Vraag de klant” per AI-uitzondering.

### BL-062 — Open punt / foto → vraag klant

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-08-10 · **PR:** #73 · **Epic:** E7 · **Band:** O · **Afhankelijk:** BL-054/049
- **Aanleiding:** open punten zijn alleen deep links; bij AI-fotovoorstellen ontbreekt “vraag nieuwe foto aan de klant”.
- **Doel:** bij open punten met `RequestContribution` en bij foto-voorstellen één-klik “Vraag de klant”.
- **Scope:** zelfde quick-contribution endpoint; knoppen in open-puntenlijst en `_subject-tools`.
- **Acceptatie:** prompt komt uit blocker/voorsteltekst; type photo waar relevant.
- **Resultaat:** “Vraag de klant” bij open punten; “Vraag nieuwe foto” bij AI-fotovoorstellen.

### BL-052 — Gecontroleerd eenvoudig Nederlands in de app-UI

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-08-09 · **PR:** #69 · **Epic:** E5 · **Band:** A
- **Aanleiding:** na BL-045 was de homepage eenvoudiger, maar klantwizard, installateurswerkplek, demo-coach, mails en templatevragen bevatten nog jargon en lange zinnen.
- **Doel:** schrijf alle gebruikersgerichte app-teksten in gecontroleerd, eenvoudig Nederlands volgens ASD-STE100 en NEN-ISO 24495-1.
- **Scope:** klantwizard/follow-up, installateursschermen, demo-coach, auth, e-mails, enum-/beslislabels, flashmeldingen en airco-template **v11** (alleen labels/help/foto-instructies). Nieuwe bron: [docs/language.md](language.md). Dev-admin en productdocs buiten scope.
- **Acceptatie:** korte zinnen en gewone woorden; vaste termen uit de woordenlijst; nieuwe intakes gebruiken v10+vragen met v11-taal; bestaande gepinde templates blijven ongewijzigd; `composer check` groen.
- **Niet in scope:** homepage-copy (BL-045/046), code-identifiers, ADR’s, interne comments.
- **Resultaat:** UI/mails/enums herschreven; airco v11 gepubliceerd via seeder; schrijfregels in `docs/language.md`; featuretests bijgewerkt; `composer check` groen.

### BL-045 — Eenvoudige installateurstaal op de productfunnel

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-07-30 · **PR:** deze PR · **Epic:** E5
- **Aanleiding:** de eerste funnelversie was volledig maar te lang en te technisch voor een installateur die snel wil weten wat het product hem oplevert.
- **Doel:** maak de homepage in enkele seconden begrijpelijk en scanbaar, zonder werking te verbergen of besparingen te verzinnen.
- **Scope:** één herkenbare hoofdbelofte; het praktijkprobleem in gewone taal; drie stappen; korte voordelen voor installateur en klant; productbeelden als bewijs; vier kernvragen; één lage-drempelige pilot-CTA. De dubbele workflowsectie vervalt en de keuze klant/zelf/combineren staat voortaan bij de werkwijze.
- **Resultaat:** de funnel gebruikt korte zinnen en dagelijkse installateurstaal, met de herkadering dat een onnodig voorbezoek soms vooral een dure manier is om één ontbrekende foto te krijgen. Demo, interesseformulier, beveiliging en productgedrag blijven ongewijzigd.

### BL-046 — Brede productbelofte op de productfunnel

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-07-30 · **PR:** deze PR · **Epic:** E5
- **Aanleiding:** de vereenvoudigde funnel gebruikte de ontbrekende foto zo vaak als voorbeeld dat de Digitale Opname smaller leek dan het product is.
- **Doel:** positioneer de app als complete opname- en beslisondersteuning tussen aanvraag en offerte, zonder terug te vallen op technische producttaal.
- **Scope:** bredere hero, probleemschets, drie stappen, voordelen, productuitleg, demotekst, FAQ en metadata. Foto’s blijven zichtbaar als één invoervorm naast bestaande woninggegevens, klantaanvullingen, installateurswaarnemingen, opstellingen, routes en open punten.
- **Resultaat:** de hoofdlijn is nu aanvraag → complete opname → installateursbesluit. De pagina blijft kort en scanbaar, terwijl foto’s weer één middel zijn in plaats van de volledige productbelofte.

### BL-050 — Productfunnel in JPWebcreation-huisstijl

- **Status:** done · **Prioriteit:** medium · **Datum:** 2026-08-05 · **PR:** #64 · **Epic:** E5 · **Band:** A
- **Aanleiding:** de publieke productfunnel gebruikte nog de cool-grijze Apple-achtige marketingstyling, terwijl jpwebcreation.nl de gewenste warmere huisstijl (groen/amber/paper) al heeft.
- **Doel:** laat kleuren, typografie en knop-/oppervlaktestijl van `/` aansluiten op jpwebcreation.nl, zonder de ingelogde app (BL-032 `brand.*` / tenantkleuren) te wijzigen.
- **Scope:** aparte `marketing.*`-tokens; Inter alleen op de homepage; hero-gradient, amber-CTA’s, coral eyebrows, paper/mist-vlakken en productmocks in dezelfde huisstijl. Copy, sectiestructuur, demo en interesseflow blijven functioneel gelijk.
- **Acceptatie:** desktop/~390 px leesbaar zonder overflow; bestaande demo- en interesse-featuretests groen; ingelogde schermen blijven Apple/tenant-styling gebruiken.

### BL-044 — Hervatbare MySQL-dossiermigratie

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-30 · **PR:** deze PR · **Epic:** E5
- **Aanleiding:** de dossiermigration bestond uit meerdere MySQL-DDL-stappen. MySQL legde de eerste kolommen en tabellen direct vast, maar Laravel registreerde de migration niet nadat een automatisch gegenereerde foreign-keynaam boven de limiet van 64 tekens faalde. Een herstart stopte daardoor al op de bestaande kolom `workflow_mode`.
- **Doel:** herstel staging uitsluitend via reproduceerbare code en voorkom dat dezelfde fout bij een nieuwe database of latere onderbreking terugkomt.
- **Resultaat:** alle kolom- en tabelstappen van de dossiermigration zijn hervatbaar; de bewijsbackfill is idempotent; de twee lange foreign keys hebben expliciete korte namen. Een regressietest voert dezelfde migration tweemaal uit en CI draait iedere PR ook met een verse MySQL 8.4-database, verwijdert daarna bewust alleen de migrationregistratie en bewijst dat hervatten slaagt.

### BL-009 — Purge-job voor soft-deleted intakes

- **Status:** done · **Prioriteit:** low · **Datum:** 2026-07-18 · **PR:** #26 · **Ref:** `docs/database.md` (bewaartermijn)
- **Doel:** bewaartermijn bekrachtigen en implementeren: 30 dagen na soft delete hard purge van dossier inclusief storage (foto's). Scheduled job + tests.
- **Resultaat:** daily `intakes:purge-deleted`; `INTAKE_SOFT_DELETE_RETENTION_DAYS` (default 30); `HardDeleteIntake` verwijdert uploads (incl. soft-deleted) + PDF + `forceDelete`. Soft-delete-UI voor intakes ontbreekt nog (purge is klaar voor wanneer die er is).

### BL-024 — Leesbaar dossier: vraaglabels i.p.v. keys in installateursweergave

- **Status:** done · **Prioriteit:** low · **Datum:** 2026-07-18 · **PR:** #28
- **Parallel:** band **K** (done) — raakte alleen installer-views + lichte presentatiebouwsteen.
- **Doel:** de foto-galerij op de intake-detailpagina toont als bijschrift nu de rauwe `question_key` en `section_instance_key` (bv. `room_photos · room-2`). Toon het vraaglabel uit de templateversie plus een leesbare instantienaam ("Foto's van de ruimte · Ruimte 2") en groepeer foto's per sectie/ruimte, zoals het HTML-rapport dat al doet.
- **Resultaat:** `InstallerPhotoGalleryBuilder` groepeert uploads per sectie/instantie (koppen zoals `Ruimtes 2`, zelfde patroon als de wizard) en toont vraaglabels uit de gepinde templateversie als bijschrift; geen datamodelwijziging.
- **Waarom (hoofddoel):** het dossier is pas bruikbaar als de installateur het zonder vertaalslag leest; nu decodeert hij bij elke beoordeling zelf keys naar betekenis — leeswerk dat het dossier zelf kan wegnemen.
- **Kaders:** labels komen uit de gepinde templateversie van de intake (geen hardcoded airco-teksten — de engine blijft data-gedreven); geen datamodelwijziging.
- **Afhankelijkheden:** geen — presentatie in `resources/views/installer/intakes/show.blade.php` + `InstallerPhotoGalleryBuilder`.

### BL-010 — Production-deployworkflow

- **Status:** done · **Prioriteit:** low · **Datum:** 2026-07-21 · **Ref:** `docs/DEPLOYMENT.md`, `.github/workflows/deploy-production.yml`
- **Parallel:** band **I** (done).
- **Doel:** `deploy-production.yml` getriggerd op tags (`v*`), `PRODUCTION_*`-secrets, eigen `apps/intake-engine-production`-boom en database. Eerste release taggen als `v0.x` en CHANGELOG `[Unreleased]` afsluiten.
- **Resultaat:** `main` blijft automatisch naar `staging.intake-engine.nl` deployen; `v*` of een bewuste handmatige dispatch gebruikt GitHub environment `production` en `PRODUCTION_*`-secrets voor `intake-engine.nl`. Beide omgevingen hebben eigen `.env`, app-key, sessiecookie, database, private storage, cronjobs en releaseboom. Deploypaden en `APP_ENV` worden vóór migraties gecontroleerd; stale runtimecaches worden vóór de eerste Artisan-boot verwijderd. De bestaande stagingdata/media zijn eenmalig naar production gekopieerd en runtimecaches, sessies en queuejobs niet.

### BL-012 — Multi-accountplatform voor installatiebedrijven

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-25 · **PR:** (deze PR) · **Ref:** ADR-0010
- **Parallel:** band **I**, kettingkop vóór BL-030 en BL-031; raakt users, intakes, policies, registratie, queries en storage.
- **Doel:** ieder installatiebedrijf wordt een tenant (`companies`). Een gebruiker hoort bij precies één bedrijf; meerdere medewerkers per bedrijf worden door het model ondersteund. Iedere intake is rechtstreeks aan een bedrijf gekoppeld en alle installateursroutes, metrics, rapporten en private bestanden zijn tenantgebonden.
- **Migratie:** bestaande gebruikers krijgen ieder een eigen bedrijf; hun bestaande intakes worden via `created_by` aan dat bedrijf gekoppeld. Nieuwe registraties maken atomair een bedrijf en eigenaaraccount aan.
- **Kaders:** route-modelbinding is nooit autorisatie; policies én tenantgescope queries blijven verplicht. Klanttokens geven uitsluitend toegang tot één intake en daarmee één bedrijfsstijl. Platformbeheer over tenants heen valt buiten deze slice.
- **Acceptatie:** tests bewijzen dat bedrijf A geen intake, upload, rapport of metrics van bedrijf B kan lezen of wijzigen; medewerkers van hetzelfde bedrijf delen de bedrijfsintakes.

### BL-031 — White-label branding uit installateurslogo

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-25 · **PR:** (deze PR) · **Ref:** BL-012, ADR-0010
- **Parallel:** band **I**, na BL-012.
- **Doel:** een installateur beheert bedrijfsnaam en logo. Na een gevalideerde JPEG/PNG/WebP-upload bepaalt de server een representatieve primaire kleur en leidt daaruit toegankelijke accent-, tekst- en oppervlaktekleuren af.
- **Kaders:** logo en kleuren staan op de tenant en worden privé opgeslagen; transparante/witte achtergrondpixels tellen niet als merkkleur. WCAG-leesbaarheid, veilige standaardkleur en handmatige kleurcorrectie zijn verplicht. Geen externe beeld- of AI-provider.
- **Acceptatie:** installateursapp, klantintake en aanvraag-/dossierweergaven tonen uitsluitend logo en kleuren van de juiste tenant; foutieve of kleurloze logo's vallen veilig terug.

### BL-032 — Modern, strak en Apple-achtig productdesign

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-25 · **PR:** (deze PR) · **Ref:** BL-031
- **Parallel:** band **I**, na BL-031.
- **Doel:** gedeelde layouts, navigatie, formulieren, dashboard en klantwizard krijgen één rustig premium designsysteem: systeemfont, sterke typografische hiërarchie, veel witruimte, neutrale oppervlakken, subtiele scheiding en duidelijke tenantkleur voor acties.
- **Kaders:** nadrukkelijk géén Liquid Glass: geen backdrop blur, translucente kaarten, glanzende gradients of decoratieve glaslagen. Mobiel eerst, 44px touch targets, zichtbare focusringen en voldoende contrast.
- **Acceptatie:** kernschermen zijn responsive en visueel consistent; dynamische tenantbranding overschrijft alleen de gecontroleerde design tokens, niet willekeurige component-CSS.

### BL-029 — Begeleide leidingroute (foto-voor-foto + routesynthese)

- **Status:** dropped · **Prioriteit:** high · **Datum:** 2026-07-30 · **Vervangen door:** ADR-0012 + BL-040
- **Reden:** de resterende UI-scope ging uit van één globale leidingroute vanaf een al gekozen binnenunitpositie. Het besloten model vereist eerst plaatsings-/installatieopties en daarna afzonderlijke koel-, condens- en stroomverbindingen. De oude UI zou de verkeerde productstructuur verharden.
- **Behouden backend-slice:** `pipe_route_sessions`/`pipe_route_segments`, float-confidence-contracten, `StartPipeRouteSession`, `AddPipeRoutePhoto`, `SynthesizePipeRoute`, `ApprovePipeRoute`, Terra/Sol-modeltiering, gating en tests blijven bruikbare bouwstenen.
- **Opvolging:** BL-040 heeft de routesessie aan één concrete verbinding binnen één installatieoptie gekoppeld en de gerichte werkplekflow gebouwd. Er komt geen generieke BL-029-klantwizard.

### BL-030 — Foto-varianten: dossier + AI-analyse (JPEG, tokens/storage)

- **Status:** done · **Prioriteit:** high · **Datum:** 2026-07-30 · **PR:** deze PR · **Epic:** E9 · **Band:** H · **Ref:** `docs/uploads.md`, `docs/ai.md`, ADR-0012
- **Doel:** per upload geen telefoon-posterresolutie op disk; wel genoeg dossierkwaliteit én een aparte, kleinere AI-kopie. Bespaart storage én vision-tokens (~86% op beeldtokens t.o.v. 4k-phone) zonder dossiermateriaal te verliezen.
- **Beslissing (vast):**

  | Variant | Lange zijde | Formaat | Kwaliteit | Gebruik |
  |---------|-------------|---------|-----------|---------|
  | **Dossier** | **2048 px** | JPEG | **82** | Preview, galerij, HTML/PDF, installateur-zoom |
  | **AI-analyse** | **1536 px** | JPEG | **80** | Alleen vision-calls (Terra e.d.) |

  Beide: auto-orient, EXIF/metadata strippen, HEIC/PNG/WebP → JPEG. Uploadlimiet blijft gelden op het binnenkomende bestand vóór conversie. WebP als opslagformaat bewust niet (JPEG = minder foutgevoelig voor Imagick/Dompdf/OpenAI). Uitgewerkt implementatieplan: [`docs/plans/bl-030-dossier-ai-image-variants.md`](plans/bl-030-dossier-ai-image-variants.md).
- **Scope AI:** alle vision-paden via gedeelde `AiImageResolver` — `AnalyzeRoutePhoto`, `SynthesizePipeRoute`-escalatie (Sol alleen relevante analysekopieën), `AssessFuseboxPhotos`, `DerivePhotoAnswers`. Lokale `AssessPhotoUsability` gebruikt de dossiervariant.
- **Datamodel:** `intake_uploads.analysis_path` (+ mime/size/checksum); `path` blijft dossier. `HardDeleteIntake` verwijdert beide bestanden.
- **Config:** `INTAKE_DOSSIER_MAX_LONG_EDGE` / `INTAKE_DOSSIER_JPEG_QUALITY` / `INTAKE_ANALYSIS_MAX_LONG_EDGE` / `INTAKE_ANALYSIS_JPEG_QUALITY` (defaults 2048/82/1536/80); vervangt oude `max_long_edge` / `heic_to_jpeg_quality`.
- **Uitvolgorde:** (1) config + migratie + normalizer twee JPEG’s · (2) Store/FollowUp + HardDelete + tests · (3) `AiImageResolver` + vision-actions · (4) docs/CHANGELOG · (5) latere slice: bij onleesbaar detail één crop/hogere-res van die foto, nooit alle originelen opnieuw.
- **Niet in scope:** client-side resize; backfill-job (lazy op eerste AI-gebruik of dossier-fallback); UI behalve dat previews op 2048 i.p.v. 4k kunnen ogen.
- **Waarom (hoofddoel):** multi-foto verbindingsanalyse (BL-040/041) en overige vision moeten betaalbaar en privacyvriendelijker (geen EXIF) blijven zonder dat de installateur detail in het dossier verliest.
- **Resultaat:** alle nieuwe klant-, vervolg- en installateursfoto's worden twee metadata-vrije JPEG's; beide opslagpaden hebben transactionele cleanup, verwijdering en hard purge. `AiImageResolver` bedient alle vision-acties; de Sol-routeherbeoordeling krijgt alleen maximaal vier relevante analysekopieën. Tests bewaken afmetingen, bytesbron en dubbele verwijdering.

### BL-028 — Dev-admin: staging-inzage in dienststatus en opname-data

- **Status:** done · **Prioriteit:** medium · **Epic:** E5 · **Band:** I
- **Waarom:** op staging moet controleerbaar zijn of de externe APIs werken en welke data er bij een opname binnenkwam, zonder de installateursflow te vervuilen. Dat spaart de producteigenaar handmatig speurwerk via logs/DB bij het verifiëren van de vele staging-todo's in `docs/functional-test-status.md`.
- **Opgeleverd:** routegroep `/dev` met vier panelen — dienststatus (passief, uit `intake_external_facts`/`ai_runs`, geen live calls), opname-inspector (ruwe feiten/AI-runs/antwoorden/uploads/events per intake), AI-runs & activiteitenlog, en een uitgebreid systeem/health-paneel. Omgevings-gated: aan op local/staging, hard 404 op production via `EnsureDevAccess` (`config('devadmin.enabled')`); navigatielink alleen zichtbaar wanneer aan. Beslissing en privacy-afweging: **ADR-0008** (in lijn met ADR-0002/0007). Verificatie: zie `docs/functional-test-status.md`.

### BL-013 — S3 als mediadisk

- **Status:** done · **Prioriteit:** low · **Datum:** 2026-08-24 · **PR:** #78 · **Ref:** `docs/uploads.md`
- **Parallel:** band **I** — parallel met A/D–H; afgestemd met afgeronde BL-008 mediapipeline.
- **Doel:** `MEDIA_DISK=s3` + AWS-vars; bestaande rijen behouden `disk`+`path`. Pas nodig bij storagegroei of vertrek van cPanel.
- **Resultaat:** `league/flysystem-aws-s3-v3` toegevoegd; `s3`-disk privé (visibility); schrijven blijft via `config('filesystems.media')` met disknaam op de rij; lezen/verwijderen/purge gebruiken de opgeslagen disk. Env-sjablonen en DEPLOYMENT/uploads documenteren de AWS-vars zonder secrets. Tests met fake disks bewijzen nieuwe uploads op `MEDIA_DISK` en onaangetaste legacy-rijen.

## Afgerond / vervallen

`done`- en `dropped`-items blijven in de overzichtstabel en detailsecties hierboven staan als geheugen (met datum + PR).

| ID | Datum | Resultaat / PR |
|----|-------|----------------|
| BL-072 | 2026-10-02 | #112 — `v1.1.0` vastgelegd en `v1.2.0` (BL-105–115) naar production |
| BL-110–115 | 2026-10-02 | demo-kritiek 24 sep: maten-persist, AI-foutstijl, je/u, NL-foutpagina’s, sticky clicks, klantlink 410 |
| BL-109 | 2026-09-25 | #111 — dossiersynthese enum-normalisatie + volledige validatiefouten in ai_runs |
| BL-108 | 2026-09-25 | #110 — DPIA-procespoort voor AI verwijderd; activering alleen via env |
| BL-106 | 2026-09-23 | #109 — `memory_limit=512M` in `public/.user.ini` |
| BL-148 | 2026-10-09 | #173 — tekstinterpretatie terug naar het model (ADR-0016); lokale parser alleen fallback |
| BL-141 | 2026-10-04 | #146 — `memory_limit=256M` web (.user.ini 512→256), CLI-vangnet, queue `--memory=256`, 12 MP ≈39 MB |
| BL-098 | 2026-09-04 | #101 — herhaalde kamers naar catalogus-AI; naam per type |
| BL-097 | 2026-09-04 | #100 — autofill breekt adreslookup-status niet meer |
| BL-096 | 2026-09-04 | #99 — visueel browser-speelboek (`docs/browser-test-flow.md`) |
| BL-013 | 2026-08-24 | #78 — `MEDIA_DISK=s3` + AWS-env; legacy disk+path intact |
| BL-049 | 2026-07-31 | deze PR — contextgebonden foto’s/notities en bevestigbare fotoconstateringen |
| BL-047 | 2026-07-30 | #60 — gestructureerde adresregistratie, BAG-ketentest en herstelactie |
| BL-044 | 2026-07-30 | deze PR — hervatbare dossiermigration + MySQL-migratiesmoke |
| BL-045 | 2026-07-30 | deze PR — kortere, scanbare funnelcopy voor airco-installateurs |
| BL-030/035–042 | 2026-07-30 | deze PR — dossierkern, beeldvarianten, drie workflows, airco-opstellingen/verbindingen, AI-synthese en uitkomstmetrics |
| BL-029 | 2026-07-30 | oorspronkelijke globale route-UI vervallen; backend behouden en vervolg onder BL-040 |
| BL-010 | 2026-07-21 | deze wijziging — gescheiden staging/production + productionworkflow |
| BL-020 | 2026-07-20 | (deze PR) — bevestigbare meterkastfoto-afleiding + airco v5; externe activering via env |
| BL-025 | 2026-07-18 | #34 — wizard request-caching (herstel van gesloten #32) |
| BL-007 | 2026-07-18 | (deze PR) — heuristische aandachtspunten + accept/verwijder + fotokwaliteit |
| BL-006 | 2026-07-18 | (deze PR) — `OpenAiClient` + redactie achter `AiClientInterface` (activering via env + key) |
| BL-024 | 2026-07-18 | #28 — vraaglabels + groepering foto-galerij installateur |
| BL-014 | 2026-07-18 | #26 — afrondingsmail + dashboard “Nieuw afgerond” |
| BL-015 | 2026-07-18 | #26 — `intakes:send-reminders` + `reminder_sent_at` |
| BL-005 | 2026-07-18 | #26 — Dompdf PDF-export + download |
| BL-009 | 2026-07-18 | #26 — `intakes:purge-deleted` + `HardDeleteIntake` |
| BL-004 | 2026-07-18 | #25 — klantlink-mail + Opnieuw mailen; SMTP op staging nog te zetten |
| BL-008 | 2026-07-18 | #24 — HEIC/HEIF → JPEG (Imagick) |
| BL-016 | 2026-07-18 | #22 — prefill (installateur + repeatable), airco v3 |
| BL-002 | 2026-07-18 | #14 (fixes) + hertest na deploy |
| BL-017 | 2026-07-18 | #21 |
| BL-018 | 2026-07-18 | #18 |
| BL-003 | 2026-07-18 | #12 (+ staging-verificatie via `/health`, docs #13) |
