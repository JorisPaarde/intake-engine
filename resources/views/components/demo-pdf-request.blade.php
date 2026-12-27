@props([
    'intake',
])

@php
    $hasPdf = (bool) ($intake->report?->hasPdf());
    // Schildersdemo: geen PDF-formulier maar een weg terug naar het voorstel (H5).
    $proposalUrl = app(\App\Domains\Intake\Services\PublicDemoSession::class)->proposalUrl(request());
@endphp

@if ($proposalUrl !== null)
<section
    id="demo-pdf-request"
    {{ $attributes->merge(['class' => 'rounded-3xl border border-sky-200 bg-sky-50 p-5 shadow-sm sm:p-6']) }}
    data-demo-anchor="proposal-cta"
>
    <p class="eyebrow">Afronden · demo</p>
    <p class="mt-2 max-w-2xl text-xl font-semibold leading-snug text-gray-950">
        Wil je dit voor je eigen schildersbedrijf? Ik stuur je mijn schriftelijke voorstel met kosten.
    </p>
    <div class="mt-4">
        <a
            href="{{ $proposalUrl }}"
            rel="noopener"
            data-testid="demo-proposal-cta"
            class="inline-flex min-h-11 items-center justify-center whitespace-nowrap rounded-md border border-transparent bg-marketing-green-dark px-5 py-2 text-sm font-semibold text-white transition hover:bg-marketing-green focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
        >
            Vraag mijn voorstel aan
        </a>
    </div>
</section>
@else
<section
    id="demo-pdf-request"
    {{ $attributes->merge(['class' => 'rounded-3xl border border-sky-200 bg-sky-50 p-5 shadow-sm sm:p-6']) }}
    data-demo-anchor="pdf-request"
>
    <p class="eyebrow">Afronden · demorapport</p>
    <h3 class="mt-2 text-xl font-semibold text-gray-950">Wil je het demorapport als PDF?</h3>
    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-gray-700">
        Vul je e-mailadres in. Ik stuur je het rapport van deze demo. Ik noteer dit adres ook als
        kennismakingsaanvraag — zonder klantgegevens uit de demo.
    </p>

    <form method="POST" action="{{ route('demo.report-pdf', $intake) }}" class="mt-4 space-y-3">
        @csrf
        <div class="grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
            <div>
                <x-input-label for="demo_pdf_email" value="E-mailadres" />
                <x-text-input
                    id="demo_pdf_email"
                    name="email"
                    type="email"
                    class="mt-1 block w-full"
                    :value="old('email')"
                    required
                    autocomplete="email"
                    placeholder="jij@bedrijf.nl"
                />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>
            <x-primary-button class="min-h-11 justify-center whitespace-nowrap">
                Stuur demorapport
            </x-primary-button>
        </div>
        <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true">
            <label for="demo_pdf_website">Website</label>
            <input id="demo_pdf_website" type="text" name="website" tabindex="-1" autocomplete="off">
        </div>
    </form>

    @if ($hasPdf)
        <p class="mt-4 text-sm text-gray-700">
            <a href="{{ route('intakes.pdf', $intake) }}" class="font-semibold text-sky-800 underline hover:text-sky-950">
                Download het demorapport nu
            </a>
        </p>
    @endif
</section>
@endif
