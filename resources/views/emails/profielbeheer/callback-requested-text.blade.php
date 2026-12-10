Belverzoek Profielbeheer

Bedrijf: {{ $case->company_name }}
Naam: {{ $payload['name'] ?? '—' }}
Telefoon: {{ $payload['phone'] ?? '—' }}
Stap: {{ $payload['screen'] ?? '—' }}
Tijd: {{ $payload['requested_at'] ?? '—' }}

Case: {{ $case->profielbeheerUrl() }}
Status: {{ $case->statusJsonUrl() }}
