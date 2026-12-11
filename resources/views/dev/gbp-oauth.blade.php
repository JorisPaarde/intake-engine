<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GBP OAuth — Dev</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 40rem; margin: 2rem auto; padding: 0 1rem; color: #18201d; }
        .card { border: 1px solid #dde2da; border-radius: 12px; padding: 1.25rem; background: #fff; }
        .ok { color: #1f6b4a; }
        .warn { color: #8a5a00; }
        .btn { display: inline-block; margin-top: 1rem; padding: .75rem 1.25rem; background: #1f6b4a; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600; }
        code { background: #f0f2ef; padding: .1rem .35rem; border-radius: 4px; }
        .flash { background: #eef6f1; border: 1px solid #c6e0d2; padding: .75rem 1rem; border-radius: 8px; margin-bottom: 1rem; }
        ul { padding-left: 1.2rem; }
    </style>
</head>
<body>
    <p><a href="{{ route('dev.dashboard') }}">← Dev</a></p>
    <h1>Google Bedrijfsprofiel koppelen</h1>

    @if (session('status'))
        <p class="flash">{{ session('status') }}</p>
    @endif

    <div class="card">
        <p>
            Status API:
            @if ($enabled)
                <span class="ok">aan</span>
            @else
                <span class="warn">uit</span> (<code>GBP_ENABLED=true</code>)
            @endif
        </p>
        <p>
            OAuth-config:
            @if ($configured)
                <span class="ok">ok</span>
            @else
                <span class="warn">ontbreekt</span>
            @endif
        </p>
        <p>
            Koppeling:
            @if ($connected)
                <span class="ok">verbonden</span>
                @if ($email) — {{ $email }} @endif
                @if ($connectedAt) (sinds {{ $connectedAt->timezone(config('app.timezone'))->format('d-m-Y H:i') }}) @endif
            @else
                <span class="warn">nog niet gekoppeld</span>
            @endif
        </p>
        @if ($expiresAt)
            <p>Access token verloopt: {{ $expiresAt->timezone(config('app.timezone'))->format('d-m-Y H:i') }} (wordt automatisch ververst).</p>
        @endif
        @if ($redirectUri !== '')
            <p>Redirect URI: <code>{{ $redirectUri }}</code></p>
        @endif

        @if ($configured)
            <a class="btn" href="{{ route('dev.gbp-oauth.redirect') }}">
                {{ $connected ? 'Opnieuw koppelen' : 'Koppel Google-account' }}
            </a>
        @else
            <p class="warn">Zet eerst <code>GBP_OAUTH_CLIENT_ID</code>, <code>GBP_OAUTH_CLIENT_SECRET</code> en <code>GBP_OAUTH_REDIRECT_URI</code> in de omgeving.</p>
        @endif
    </div>

    <h2>Checklist</h2>
    <ul>
        <li>Google Cloud: Business Profile Performance API + Account Management + Business Information aanzetten</li>
        <li>OAuth-client (web) met redirect URI hierboven</li>
        <li>Inloggen met <code>info@jpwebcreation.nl</code> (beheerder op de klantlocaties)</li>
        <li>Per case: <code>php artisan profielbeheer:gbp-set-location {code} {locationId}</code></li>
    </ul>
</body>
</html>
