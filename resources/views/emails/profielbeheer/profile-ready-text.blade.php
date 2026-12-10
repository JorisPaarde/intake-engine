Hoi {{ $case->intake?->customer_name ? \Illuminate\Support\Str::of($case->intake->customer_name)->before(' ')->toString() : '' }},

Je Google-profiel staat klaar. Je hebt een uitnodiging van Google gekregen om eigenaar te worden: tik op Accepteren.

Ik blijf beheerder, zodat ik je profiel bij kan houden.

Zo maak je de verificatievideo:
1. Google vraagt om een korte video om te laten zien dat je bedrijf echt bestaat. Die neem jij zelf op in de Google-app op je telefoon.
2. Minstens 30 seconden, in één keer, zonder te stoppen.
3. Laat zien dat je bedrijf bestaat: bijvoorbeeld je busje met de bedrijfsnaam, je gereedschap, of een factuur op jouw naam.
4. Geen gezichten van anderen, geen bank- of ID-nummers in beeld.

Uitleg van Google:
https://support.google.com/business/answer/14271705

Laat zien hoe:
{{ $case->profielbeheerUrl() }}?stap=toegang

Heb je hulp nodig? Bel {{ config('profielbeheer.phone') }}.

Groet,
Joris
