# Profielbeheer schilders — voorbereiding intake-engine

Stand: 27-12-2026. Alleen voorbereiding. Geen merge, geen deploy, geen mail.
Niet dubbel met scripts: templates `start-brief`, `maandelijks`, `fotos` en posttemplates blijven bij scripts.
PR #342 niet meenemen zonder aparte controle.
PC-5, PC-8 en de toegangskeuze van PC-13 wachten op Joris.

## PC-7 reviewregels

In intake-engine staan nog reviewbeloften:

- `resources/profielbeheer/mail-templates/mail/start-brief.txt`: «ik beantwoord je reviews».
- `resources/profielbeheer/mail-templates/mail/maandelijks.txt`: regel nieuwe reviews en «Je reviewlink om naar klanten te sturen».
- Previews onder `resources/profielbeheer/mail-previews/`, onder meer de-kwast-start-brief en de-kwast-maandelijks.

Voorbereide wijziging, pas na afstemming met scripts zodat de teksten niet uiteenlopen: schildersvariant zonder reviewregels. Bestaande airco/Jamie-teksten niet wijzigen.

## PC-9 maandoverzicht

PR #342 (belklikken, routeverzoeken) blijft open en gaat niet mee.
Tot die aparte controle: cijfers alleen uit Prestaties, met periode. Ontbreekt de bron, dan de cijferregel weglaten. Geen fixture-getallen.
Het paginavoorbeeld op jpweb is van marketing/code, niet van deze voorbereiding.

## PC-12 route van ja naar case

Voorgestelde route, nog niet uitgevoerd:

1. Feitenblad uit het profielcheck-dossier: bedrijf, plaats, CID of place_id, telefoon. Dat blad maakt scripts.
2. Case aanmaken met `entry=brief` en `trial_months=0`.
3. Aanroep: `php artisan profielbeheer:import <feitenblad.json> --entry=brief --trial=0`
   of `POST /internal/profielbeheer/import` met `entry=brief` en `trial_months=0`.
4. `profielbeheer:create-pilot` is voor pilots, niet voor een ja uit de advertentiefunnel.

## PC-13 toegangsroute

Schermen in intake-engine gaan uit van: de klant nodigt info@ uit als Beheerder.
Scripts-runbook en `toegang.txt` noemen ook «Goedkeuren» (request-access).
Geen schermtekst wijzigen tot Joris de route kiest.

## PC-14 maandcyclus

Day-0/2/5/maandelijks zitten niet in de Laravel-scheduler. Geen cPanel-cron.
Voorbereiding: per klant een maandlijst in het dossier, en per maand een dagbordregel «Profielbeheer <klant>: 4 berichten + overzicht».
Bij meer dan één klant is capaciteit en automatisering een besluit, geen bouwstap nu.

## PC-20 fotoscherm

Fotomail vraagt nu foto's alsof ze verplicht zijn.
Voorbereide tekst, uitvoering van het template bij scripts: foto's zijn welkom, zonder foto's beginnen de berichten zonder foto.
Het fotoscherm in intake-engine pas aanpassen als die tekst vaststaat, zonder de mail te versturen.
