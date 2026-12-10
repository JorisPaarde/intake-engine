Hoi {{ $case->intake?->customer_name ? \Illuminate\Support\Str::of($case->intake->customer_name)->before(' ')->toString() : '' }},

Je Google-profiel staat klaar. Je hebt een uitnodiging van Google gekregen: tik op Accepteren.

Daarna kan ik je profiel bijhouden. Heb je hulp nodig? Bel {{ config('profielbeheer.phone') }} of open je link:
{{ $case->profielbeheerUrl() }}?stap=toegang

Groet,
Joris
