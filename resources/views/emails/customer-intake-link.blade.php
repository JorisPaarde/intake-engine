<x-mail::message>
# Je opname staat klaar

Hallo {{ $customerName }},

@if (! ($isAirco ?? true))
Met jouw hulp heeft {{ $partnerName }} sneller een goed beeld van het werk. Via de knop hieronder beantwoord je de vragen voor je opname. Dat kan op je telefoon. Je kunt later gewoon verdergaan.
@elseif ($hasKnownHousingFacts)
Met jouw hulp kunnen we sneller je airco plaatsen. Bekende {{ $knownPropertyFactsNoun }} hebben we al toegevoegd. Via de knop hieronder vraag je alleen wat we nog nodig hebben. Dat kan op je telefoon. Je kunt later gewoon verdergaan.
@else
Met jouw hulp kunnen we sneller je airco plaatsen. Via de knop hieronder beantwoord je de vragen voor je opname. Dat kan op je telefoon. Je kunt later gewoon verdergaan.
@endif

<x-mail::button :url="$customerUrl">
Open je opname
</x-mail::button>

@if ($expiresAt)
Deze link is geldig tot {{ $expiresAt->timezone(config('app.timezone'))->format('d-m-Y') }}.
@endif

Werkt de knop niet? Kopieer dan deze link in je browser:

{{ $customerUrl }}

Met vriendelijke groet,  
{{ $appName }}
</x-mail::message>
