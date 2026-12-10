Hoi {{ $case->intake?->customer_name ? \Illuminate\Support\Str::of($case->intake->customer_name)->before(' ')->toString() : '' }},

Ik blijf beheerder, zodat ik het bij kan houden.

Je doet twee dingen:
1. Accepteer de uitnodiging van Google om eigenaar te worden. Tik in de mail van Google op Accepteren.
2. Maak de verificatievideo.

Zo maak je de verificatievideo:
a) Open je bedrijfsprofiel op je telefoon en tik op ‘Nu laten verifiëren’. Kies ‘Zakelijke video’. Neem de video live op in Google; een video die je eerder hebt gemaakt, mag niet.
b) Minstens 30 seconden, in één keer, zonder te stoppen.
c) Laat drie dingen zien: waar je werkt (een straatnaambord of huisnummer), dat je bedrijf bestaat (je busje met je bedrijfsnaam, je gereedschap) en dat jij het beheert (bijvoorbeeld een factuur op jouw naam).
d) Geen gezichten van anderen, geen bank- of ID-nummers in beeld.

Klaar met de video? Dan hoef je niets meer te doen. Google kijkt je video na. Ik houd het voor je in de gaten en laat het je weten.

Uitleg van Google:
https://support.google.com/business/answer/14271705

Laat zien hoe:
{{ $case->profielbeheerUrl() }}?stap=toegang

Heb je hulp nodig? Bel {{ config('profielbeheer.phone') }}.

Groet,
Joris
