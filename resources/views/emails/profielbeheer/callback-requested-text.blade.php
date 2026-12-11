Belverzoek Profielbeheer

Bedrijf: {{ $case->company_name }}
Naam: {{ $payload['name'] ?? '—' }}
Telefoon: {{ $payload['phone'] ?? '—' }}
Stap: {{ $payload['screen'] ?? '—' }}
@if (! empty($payload['note']))
Bron: {{ $payload['note'] === 'samen_regelen' ? 'Samen regelen (toegang)' : $payload['note'] }}
@endif
Tijd: {{ $payload['requested_at'] ?? '—' }}

Case: {{ $case->profielbeheerUrl() }}
Status: {{ $case->statusJsonUrl() }}
