@php
    // K3: schildersklanten lezen de bedrijfsnaam / “je schilder”; airco houdt “je installateur”.
    $linkIntake = ($intake ?? null) instanceof \App\Domains\Intake\Models\Intake ? $intake : null;
    $linkTemplateKey = $linkIntake !== null ? $linkIntake->templateKey() : '';
    $isSchildersLink = $linkTemplateKey !== '' && ! \App\Domains\Intake\Support\SurveyTemplates::isAirco($linkTemplateKey);
    $partner = $isSchildersLink
        ? \Illuminate\Support\Str::ucfirst(\App\Domains\Intake\Support\SurveyTemplates::customerPartnerName($linkIntake?->company?->name, $linkTemplateKey))
        : null;
    // Midden in een zin: bedrijfsnamen houden hun hoofdletter, “Je schilder” wordt “je schilder”.
    $partnerInline = $partner === 'Je schilder' ? 'je schilder' : $partner;
    $demoReplacedSchilders = ($reason ?? '') === 'replaced'
        && $linkIntake !== null
        && $linkIntake->is_demo
        && \App\Domains\Intake\Support\SurveyTemplates::isSchilders($linkTemplateKey);
    $copy = $demoReplacedSchilders ? [
        'title' => 'Deze link werkt niet meer',
        'body' => ! empty($demoDossierUrl)
            ? 'Dit is een oudere demolink. In de demo wordt geen nieuwere link verstuurd. Ga verder via het dossier.'
            : 'Dit is een oudere demolink. In de demo wordt geen nieuwere link verstuurd.',
    ] : ($isSchildersLink ? match ($reason ?? 'unavailable') {
        'used' => [
            'title' => 'Deze link is al gebruikt',
            'body' => 'Je hebt deze opname al afgerond. '.$partner.' bekijkt de gegevens. Je hoeft niets meer te doen.',
        ],
        'replaced' => [
            'title' => 'Deze link werkt niet meer',
            'body' => $partner.' heeft je een nieuwere link gestuurd. Gebruik de link uit het laatste bericht.',
        ],
        'revoked', 'disabled' => [
            'title' => 'Deze link werkt niet meer',
            'body' => $partner.' heeft deze link uitgeschakeld. Vraag om een nieuwe link als er nog iets openstaat.',
        ],
        'expired' => [
            'title' => 'Deze link is verlopen',
            'body' => 'De geldigheid van deze link is voorbij. Vraag '.$partnerInline.' om een nieuwe link.',
        ],
        default => [
            'title' => 'Deze link is niet meer geldig',
            'body' => 'Je kunt deze pagina niet meer openen. Vraag '.$partnerInline.' om een nieuwe link als dat nodig is.',
        ],
    } : match ($reason ?? 'unavailable') {
        'used' => [
            'title' => 'Deze link is al gebruikt',
            'body' => 'Je hebt deze opname al afgerond. Je installateur bekijkt de gegevens. Je hoeft niets meer te doen.',
        ],
        'replaced' => [
            'title' => 'Deze link werkt niet meer',
            'body' => 'Je installateur heeft je een nieuwere link gestuurd. Gebruik de link uit het laatste bericht.',
        ],
        'revoked', 'disabled' => [
            'title' => 'Deze link werkt niet meer',
            'body' => 'De installateur heeft deze link uitgeschakeld. Vraag om een nieuwe link als er nog iets openstaat.',
        ],
        'expired' => [
            'title' => 'Deze link is verlopen',
            'body' => 'De geldigheid van deze link is voorbij. Vraag je installateur om een nieuwe link.',
        ],
        default => [
            'title' => 'Deze link is niet meer geldig',
            'body' => 'Je kunt deze pagina niet meer openen. Vraag je installateur om een nieuwe link als dat nodig is.',
        ],
    });
@endphp
<!DOCTYPE html>
<html lang="nl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $copy['title'] }} — Digitale Opname</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#eef1ec] font-sans text-[#18201d] antialiased">
        <main class="mx-auto flex min-h-screen max-w-lg flex-col justify-center px-5 py-12">
            <p class="eyebrow">Digitale Opname</p>
            <h1 class="mt-3 text-3xl font-semibold tracking-tight text-gray-950">{{ $copy['title'] }}</h1>
            <p class="mt-3 text-base leading-relaxed text-gray-600">
                {{ $copy['body'] }}
            </p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                @if (! empty($demoDossierUrl))
                    <a
                        href="{{ $demoDossierUrl }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-marketing-green-dark px-5 text-sm font-semibold text-white hover:bg-marketing-green"
                        data-testid="demo-view-dossier-as-painter"
                    >
                        Bekijk dit dossier als schilder
                    </a>
                    @if (! empty($demoProposalUrl))
                        <a
                            href="{{ $demoProposalUrl }}"
                            rel="noopener"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#cfd6cb] bg-white px-5 text-sm font-semibold text-[#18201d]"
                            data-testid="demo-proposal-cta"
                        >
                            Vraag mijn voorstel aan
                        </a>
                    @endif
                @else
                    <a
                        href="{{ url('/') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-marketing-green-dark px-5 text-sm font-semibold text-white hover:bg-marketing-green"
                    >
                        Naar de homepage
                    </a>
                @endif
            </div>
        </main>
    </body>
</html>
