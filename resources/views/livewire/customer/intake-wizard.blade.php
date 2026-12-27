@php
    $company = $intake->company;
@endphp

{{-- Actieve wizard: viewport-kolom; kop+vraag scrollen samen, voettekst blijft buiten de scroll (geen overlap).
     Demobanner/kop zitten IN de scroll — anders blijft op lage landscape (~390 px) bijna geen ruimte voor de vraag. --}}
@php
    $wizardChromeActive = ! ($completed || ($waitingForPrefill ?? false));
@endphp
{{-- Korte viewport / toetsenbord (≤500px hoog): document-scroll i.p.v. vaste 100dvh, zodat invoer+knoppen bruikbaar blijven. --}}
<div
    class="mx-auto flex max-w-lg flex-col px-4 pt-4 sm:px-6 {{ $wizardChromeActive ? 'h-[100dvh] max-h-[100dvh] [@media(max-height:500px)]:h-auto [@media(max-height:500px)]:max-h-none' : 'min-h-[100dvh] pb-8' }}"
    data-testid="customer-wizard-shell"
>
    @if ($wizardChromeActive)
        <div
            class="min-h-0 flex-1 overflow-y-auto overscroll-contain pb-3 [@media(max-height:500px)]:flex-none [@media(max-height:500px)]:overflow-visible"
            data-testid="customer-wizard-scroll"
            data-wizard-step="{{ $activeStepKey }}"
            @if ($intake->is_demo && ! ($isAircoIntake ?? true))
                data-keep-heading-on-error="1"
            @endif
        >
    @endif

    <div data-testid="customer-wizard-chrome">
        {{-- BL-169: demobanner alleen op stap 1. --}}
        @if (($showWizardIntro ?? false) && $intake->is_demo && ! $completed)
            <x-demo-scope-notice variant="banner" :short-customer="$demoShortCustomer ?? false" :is-schilders="! ($isAircoIntake ?? true)" data-testid="demo-scope-banner" />
        @endif

        <header class="{{ $wizardChromeActive ? 'mb-4' : 'mb-6' }}">
            <span class="sr-only">Digitale Opname</span>
            <div class="flex items-center gap-3">
                @if ($company?->hasLogo())
                    <img src="{{ route('customer.company-logo.show', ['token' => $token]) }}" alt="{{ $company->name }}" class="h-11 w-11 rounded-xl border border-[#dde2da] bg-white object-contain">
                @else
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl border border-[#dde2da] bg-white text-sm font-semibold text-[var(--tenant-primary)]">
                        {{ mb_strtoupper(mb_substr($company?->name ?? 'D', 0, 1)) }}
                    </div>
                @endif
                <div class="min-w-0">
                    <p class="truncate text-lg font-semibold text-[#18201d]">{{ $company?->name ?? 'Digitale Opname' }}</p>
                    <p class="text-sm leading-snug text-[#5e6862] break-words whitespace-normal">{{ $intake->customer_name }} · {{ $intake->fullAddress() }}</p>
                </div>
            </div>

            <div class="mt-4">
                {{-- BL-169: één pandregel boven de vraag op stap 1; geen woonfunctie-/energielabel-meldingen. --}}
                @if ($showWizardIntro ?? false)
                    @php
                        $propertySummaryLine = $intake->customerPropertySummaryLine();
                    @endphp
                    @if ($propertySummaryLine !== null)
                        <p class="mb-4 text-sm leading-relaxed text-[#5e6862]" data-testid="wizard-intro" data-property-summary="1">
                            <span data-testid="known-property-intro">{{ $propertySummaryLine }}</span>
                        </p>
                    @endif
                @endif
                <div class="flex items-center justify-between gap-3 text-sm text-[#5e6862]">
                    <span>Voortgang</span>
                    {{-- gap-3 (12px) + scheidingsteken: gap-2.5 zit niet in de gebouwde CSS (#320/#322). --}}
                    <div class="flex items-center gap-3" data-testid="progress-status">
                        @if ($saveMessage !== '')
                            <span
                                class="inline-flex items-center gap-1 text-xs font-medium text-[#5e6862]"
                                wire:key="save-{{ $saveMessage }}-{{ now()->timestamp }}"
                                aria-live="polite"
                                data-testid="save-message"
                            >
                                <svg class="h-3.5 w-3.5 shrink-0 text-[#5e6862]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.25 7.333a1 1 0 0 1-1.432.012l-3.25-3.167a1 1 0 1 1 1.394-1.434l2.53 2.465 6.538-6.617a1 1 0 0 1 1.464-.006Z" clip-rule="evenodd" />
                                </svg>
                                {{ \App\Domains\Intake\Support\SurveyTemplates::customerWording($saveMessage, (string) ($customerTemplateKey ?? '')) }}
                            </span>
                            <span class="text-xs text-[#5e6862]" aria-hidden="true">·</span>
                        @endif
                        <span class="font-medium text-[#18201d]" data-testid="progress-percent">{{ $progressPercent }}%</span>
                    </div>
                </div>
                <div class="mt-2 h-1.5 overflow-hidden bg-[#dde2da]" role="progressbar" aria-valuenow="{{ $progressPercent }}" aria-valuemin="0" aria-valuemax="100" aria-label="Voortgang op basis van wizardstappen">
                    <div class="h-full bg-[var(--tenant-primary)] transition-all duration-300" style="width: {{ $progressPercent }}%"></div>
                </div>
                {{-- N56: geen tweede teller ("X van N vragen") naast "Vraag Y van N"; beide tellen anders en spraken elkaar tegen. --}}
                @if (! empty($progressExtraNote))
                    <p class="mt-2 rounded-lg border border-[#dde2da] bg-white px-3 py-2 text-sm text-[#414b45]" role="status" data-testid="progress-extra-note">
                        {{ $progressExtraNote }}
                    </p>
                @endif
                {{-- N73: "Jouw deel is compleet…" staat alleen in het bedankblok, niet ook in de kop. --}}
            </div>
        </header>
    </div>

    @if ($waitingForPrefill ?? false)
        <div
            class="flex flex-1 flex-col justify-center rounded-xl border border-[#dde2da] bg-white p-6 shadow-sm"
            data-testid="prefill-wait"
            wire:poll.2s="pollPrefillWait"
        >
            <h1 class="text-2xl font-extrabold tracking-tight text-[#18201d]">
                Even geduld, we zetten je vragen klaar
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-[#5e6862]">
                We nemen even de aanvraaggegevens door. Dit duurt meestal maar een paar seconden.
            </p>
            <div class="mt-6 h-1.5 w-full overflow-hidden rounded-full bg-[#dde2da]" aria-hidden="true">
                <div class="h-full w-1/3 animate-pulse rounded-full bg-[var(--tenant-primary)]"></div>
            </div>
        </div>
    @elseif ($completed)
        @php
            $completionSummary = \App\Domains\Intake\Support\CustomerCompletionSummary::forIntake($intake);
        @endphp
        @php
            $partnerNoun = \App\Domains\Intake\Support\SurveyTemplates::customerPartnerNoun(
                (string) ($intake->templateVersion?->template?->key ?? ''),
            );
        @endphp
        <div class="flex flex-1 flex-col justify-center rounded-xl border border-[#dde2da] bg-white p-6 shadow-sm" data-testid="customer-thank-you">
            <h1 class="text-2xl font-extrabold tracking-tight text-[#18201d]">Bedankt</h1>
            <p class="mt-3 text-sm leading-relaxed text-[#5e6862]" data-testid="thank-you-timeline">
                @if ($isAircoIntake ?? true)
                    Jouw deel is compleet. We hebben je gegevens doorgestuurd naar je {{ $partnerNoun }}. Die reageert meestal {{ $completionSummary['response_within'] }}. Als er nog iets nodig is, neemt de {{ $partnerNoun }} contact met je op.
                @else
                    Jouw deel is compleet. Je gegevens zijn doorgestuurd naar {{ $partnerName }}. {{ $partnerName }} reageert meestal {{ $completionSummary['response_within'] }}. Als er nog iets nodig is, neemt {{ $partnerName }} contact met je op.
                @endif
            </p>

            <div class="mt-5 rounded-xl border border-[#dde2da] bg-[#f7f8f6] px-4 py-4" data-testid="thank-you-summary">
                <p class="text-sm font-semibold text-[#18201d]">Dit heb je doorgegeven</p>
                <dl class="mt-3 space-y-2 text-sm">
                    @if ($completionSummary['address'] !== null)
                        <div class="flex items-start justify-between gap-3">
                            <dt class="shrink-0 text-[#5e6862]">Adres</dt>
                            <dd class="min-w-0 max-w-[70%] text-right font-medium text-[#18201d]" data-testid="thank-you-address">
                                @php
                                    $thankYouStreet = trim((string) ($intake->address_line ?? ''));
                                    $thankYouPostalCity = trim($intake->formattedPostalCode().' '.($intake->address_city ?? ''));
                                @endphp
                                @if ($thankYouStreet !== '' && $thankYouPostalCity !== '')
                                    <span class="break-words">{{ $thankYouStreet }},</span>
                                    {{-- Houd postcode + plaats bij elkaar (geen afbreuk na “2037 GR”). --}}
                                    <span class="whitespace-nowrap">{{ $thankYouPostalCity }}</span>
                                @else
                                    {{ $completionSummary['address'] }}
                                @endif
                            </dd>
                        </div>
                    @endif
                    @if ($completionSummary['room_count'] > 0)
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-[#5e6862]">Ruimtes</dt>
                            <dd class="font-medium text-[#18201d]">{{ $completionSummary['room_count'] }}</dd>
                        </div>
                    @endif
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-[#5e6862]">Foto’s</dt>
                        <dd class="font-medium text-[#18201d]">{{ $completionSummary['photo_count'] }}</dd>
                    </div>
                    @if (($completionSummary['answer_groups'] ?? []) === [])
                        @foreach ($completionSummary['highlights'] as $highlight)
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-[#5e6862]">{{ $highlight['label'] }}</dt>
                                <dd class="max-w-[60%] text-right font-medium text-[#18201d]">{{ $highlight['value'] }}</dd>
                            </div>
                        @endforeach
                    @endif
                </dl>
                {{-- M3: alle antwoorden en het foto-overzicht, per blok. --}}
                @if (($completionSummary['answer_groups'] ?? []) !== [])
                    <div class="mt-4 space-y-4 border-t border-[#dde2da] pt-4" data-testid="thank-you-answers">
                        @foreach ($completionSummary['answer_groups'] as $answerGroup)
                            <section data-testid="thank-you-answer-group">
                                <p class="text-xs font-semibold uppercase tracking-wide text-[#5e6862]">{{ $answerGroup['title'] }}</p>
                                <dl class="mt-1 space-y-1.5 text-sm">
                                    @foreach ($answerGroup['items'] as $answerItem)
                                        <div class="flex items-start justify-between gap-3">
                                            <dt class="text-[#5e6862]">{{ $answerItem['label'] }}</dt>
                                            <dd class="max-w-[60%] break-words text-right font-medium text-[#18201d]">{{ \App\Domains\Intake\Support\DemoReadableEmail::display($intake, $answerItem['value']) }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </section>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($intake->is_demo)
                @if ($isAircoIntake ?? true)
                <p class="mt-3 text-sm leading-relaxed text-[#5e6862]">
                    Dit was een demo. Er wordt geen echte offerte gemaakt en de gegevens verdwijnen automatisch.
                </p>
                @endif
                <x-demo-scope-notice
                    variant="complete"
                    :short-customer="$demoShortCustomer ?? false"
                    :installer-return-url="$demoInstallerReturnUrl"
                    :is-schilders="! ($isAircoIntake ?? true)"
                    :proposal-url="$demoProposalUrl ?? null"
                />
            @else
                <p class="mt-3 text-sm leading-relaxed text-[#5e6862]" data-testid="customer-close-hint">
                    Je kunt dit venster nu sluiten.
                </p>
            @endif
        </div>
    @elseif (($step['kind'] ?? 'question') === 'known_summary')
        <div class="mb-4" wire:key="step-heading-{{ $step['key'] }}" data-testid="wizard-step-heading">
            <p class="eyebrow">
                {{ $step['section_title'] }}
                {{-- BL-163: nooit “Vraag N” / “X van Y” — alleen balk/%. --}}
                <span data-testid="step-counter" class="sr-only">Voortgang via balk</span>
            </p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[#18201d]">
                {{ $step['title'] }}
            </h1>
            @if ($step['description'])
                <p class="mt-2 text-sm leading-relaxed text-[#5e6862]">{{ $step['description'] }}</p>
            @endif
        </div>

        {{-- Geen flex-1: kaart sluit om de inhoud (geen leeg wit vlak tot de sticky footer). --}}
        <div class="rounded-xl border border-[#dde2da] bg-white p-4 shadow-sm" data-testid="known-summary-card">
            <ul class="divide-y divide-[#dde2da]" data-testid="known-summary-list">
                @foreach ($step['known_items'] ?? [] as $item)
                    <li class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0" data-testid="known-summary-item">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-[#18201d]">{{ $item['label'] }}</p>
                            @if (($item['display_value'] ?? '') !== '')
                                <p class="mt-0.5 text-sm text-[#414b45]">{{ $item['display_value'] }}</p>
                            @endif
                        </div>
                        <button
                            type="button"
                            wire:click="editKnownAnswer({{ \Illuminate\Support\Js::from($item['question_key']) }}, {{ \Illuminate\Support\Js::from($item['section_instance_key'] ?? null) }})"
                            class="inline-flex min-h-11 shrink-0 items-center px-2 text-sm font-medium text-[var(--tenant-primary)] underline decoration-[var(--tenant-primary)]/40 underline-offset-2"
                            data-testid="known-summary-edit"
                        >
                            Wijzigen
                        </button>
                    </li>
                @endforeach
            </ul>
            @if ($step['help_text'])
                <p class="mt-3 text-xs leading-relaxed text-[#5e6862]" data-testid="known-summary-help">{{ $step['help_text'] }}</p>
            @endif
        </div>
    @elseif (($step['kind'] ?? 'question') === 'closing_wishes')
        <div class="mb-4" wire:key="step-heading-{{ $step['key'] }}" data-testid="wizard-step-heading">
            <p class="eyebrow">
                {{ $step['section_title'] }}
                {{-- BL-163: nooit “Vraag N” / “X van Y” — alleen balk/%. --}}
                <span data-testid="step-counter" class="sr-only">Voortgang via balk</span>
            </p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[#18201d]">
                {{ $step['title'] }}
            </h1>
            @if ($step['description'])
                <p class="mt-2 text-sm leading-relaxed text-[#5e6862]">{{ $step['description'] }}</p>
            @endif
        </div>

        <div class="flex-1 space-y-4">
            @if (($step['wish_prompts'] ?? []) !== [])
                <div class="rounded-xl border border-[#dde2da] bg-[#f7f8f6] px-4 py-3" data-testid="wish-prompts">
                    <p class="text-sm font-semibold text-[#18201d]">Denk bijvoorbeeld aan:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm leading-relaxed text-[#414b45]">
                        @foreach ($step['wish_prompts'] as $wishPrompt)
                            <li>{{ $wishPrompt }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @foreach ($bundleQuestions ?? [] as $bundleQuestion)
                @php
                    $bundleComposite = \App\Domains\Intake\Services\VisibilityResolver::compositeKey($bundleQuestion->key, null);
                @endphp
                <div class="rounded-xl border border-[#dde2da] bg-white p-4 shadow-sm" wire:key="bundle-{{ $bundleQuestion->key }}">
                    @if ($bundleQuestion->label !== $step['title'])
                        <h2 class="text-sm font-semibold text-[#18201d]">{{ $bundleQuestion->label }}</h2>
                    @endif
                    @if ($bundleQuestion->help_text)
                        <p class="mt-1 text-xs leading-relaxed text-[#5e6862]">{{ $bundleQuestion->help_text }}</p>
                    @endif
                    <div class="mt-3">
                        @switch ($bundleQuestion->type->value)
                            @case('long_text')
                                <textarea
                                    id="field-{{ $bundleComposite }}"
                                    rows="{{ ($step['dictation_hint'] ?? false) === true ? 6 : 3 }}"
                                    wire:model.blur="form.{{ $bundleComposite }}.text"
                                    class="block w-full rounded-xl border-[#dde2da] shadow-sm focus:border-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                    aria-label="{{ $bundleQuestion->label }}"
                                    data-testid="bundle-textarea-{{ $bundleQuestion->key }}"
                                ></textarea>
                                @if (($step['dictation_hint'] ?? false) === true)
                                    <p class="mt-2 text-xs leading-relaxed text-[#5e6862]" data-testid="dictation-hint">
                                        Tip: je kunt ook inspreken met de microfoon op je toetsenbord.
                                    </p>
                                @endif
                                @break
                            @case('multi_choice')
                                @if ($bundleQuestion->key === 'brand_preference')
                                    @php
                                        $brandValues = is_array(data_get($this->form, $bundleComposite.'.values'))
                                            ? data_get($this->form, $bundleComposite.'.values')
                                            : [];
                                        $brandSpecific = collect($brandValues)
                                            ->filter(static fn ($value): bool => is_string($value) && $value !== '' && $value !== 'no_preference')
                                            ->values()
                                            ->all();
                                        $brandMode = ($this->brandPreferenceChoice ?? 'auto') === 'prefer'
                                            || (($this->brandPreferenceChoice ?? 'auto') === 'auto' && $brandSpecific !== [])
                                            ? 'prefer'
                                            : 'none';
                                        $brandOptions = $bundleQuestion->options->filter(
                                            static fn ($option): bool => $option->value !== 'no_preference'
                                        );
                                        $selectedBrand = $brandSpecific[0] ?? '';
                                    @endphp
                                    <div class="space-y-2" role="radiogroup" aria-label="Merkvoorkeur" data-testid="brand-preference-mode">
                                        <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border border-[#dde2da] px-3 py-2 has-[:checked]:border-[var(--tenant-primary)] has-[:checked]:bg-[#eef1ec]">
                                            <input
                                                type="radio"
                                                name="brand-preference-mode"
                                                value="none"
                                                @checked($brandMode === 'none')
                                                wire:click="setBrandPreferenceMode('none')"
                                                class="border-[#dde2da] text-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                                data-testid="brand-mode-none"
                                            >
                                            <span class="text-sm font-medium">Geen voorkeur (installateur kiest)</span>
                                        </label>
                                        <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border border-[#dde2da] px-3 py-2 has-[:checked]:border-[var(--tenant-primary)] has-[:checked]:bg-[#eef1ec]">
                                            <input
                                                type="radio"
                                                name="brand-preference-mode"
                                                value="prefer"
                                                @checked($brandMode === 'prefer')
                                                wire:click="setBrandPreferenceMode('prefer')"
                                                class="border-[#dde2da] text-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                                data-testid="brand-mode-prefer"
                                            >
                                            <span class="text-sm font-medium">Ik heb een voorkeur</span>
                                        </label>
                                    </div>
                                    @if ($brandMode === 'prefer')
                                        <label class="mt-3 block text-sm font-medium text-[#18201d]" for="field-{{ $bundleComposite }}-brand">
                                            Welk merk?
                                        </label>
                                        <select
                                            id="field-{{ $bundleComposite }}-brand"
                                            class="mt-1 block min-h-12 w-full rounded-xl border-[#dde2da] shadow-sm focus:border-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                            wire:change="setBrandPreferenceBrand($event.target.value)"
                                            data-testid="brand-preference-select"
                                        >
                                            <option value="" @selected($selectedBrand === '')>Kies een merk</option>
                                            @foreach ($brandOptions as $option)
                                                <option value="{{ $option->value }}" @selected($selectedBrand === $option->value)>{{ $option->label }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                @else
                                    <div class="space-y-2">
                                        @foreach ($bundleQuestion->options as $option)
                                            <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border border-[#dde2da] px-3 py-2 has-[:checked]:border-[var(--tenant-primary)] has-[:checked]:bg-[#eef1ec]">
                                                <input
                                                    type="checkbox"
                                                    wire:model.live="form.{{ $bundleComposite }}.values"
                                                    value="{{ $option->value }}"
                                                    class="rounded border-[#dde2da] text-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                                >
                                                <span class="text-sm font-medium">{{ $option->label }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                                @break
                            @case('single_choice')
                                <div class="space-y-2" role="radiogroup">
                                    @foreach ($bundleQuestion->options as $option)
                                        <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border border-[#dde2da] px-3 py-2 has-[:checked]:border-[var(--tenant-primary)] has-[:checked]:bg-[#eef1ec]">
                                            <input
                                                type="radio"
                                                wire:model.live="form.{{ $bundleComposite }}.value"
                                                value="{{ $option->value }}"
                                                class="border-[#dde2da] text-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                            >
                                            <span class="text-sm font-medium">{{ $option->label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @break
                        @endswitch
                    </div>
                </div>
            @endforeach
            @if ($step['help_text'])
                <p class="text-xs leading-relaxed text-[#5e6862]">{{ $step['help_text'] }}</p>
            @endif
        </div>
    @elseif ($step === null || $question === null)
        <p class="rounded-xl border border-[#dde2da] bg-white p-4 text-sm text-[#414b45] shadow-sm">
            Er zijn nog geen vragen. Vul eerst in hoeveel ruimtes je wilt koelen of verwarmen.
        </p>
    @else
        @php
            $composite = \App\Domains\Intake\Services\VisibilityResolver::compositeKey($question->key, $step['section_instance_key']);
            $state = $visibility[$composite] ?? ['visible' => false, 'required' => false];
        @endphp

        <div class="mb-4" wire:key="step-heading-{{ $step['key'] }}" data-testid="wizard-step-heading">
            <p class="eyebrow">
                {{ $step['section_title'] }}
                {{-- BL-163: nooit “Vraag N” / “X van Y” — alleen balk/%. --}}
                <span data-testid="step-counter" class="sr-only">Voortgang via balk</span>
            </p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[#18201d]">
                {{ $step['title'] ?? $question->label }}
                @if (($state['required'] || (($step['kind'] ?? '') === 'question_group' && ($step['is_required'] ?? false))) && ($step['review_page'] ?? false) !== true)
                    <span class="text-[#a84832]">*</span>
                @endif
            </h1>
            @if (! empty($step['help_text']))
                <p class="mt-2 text-sm leading-relaxed text-[#5e6862]">{{ $step['help_text'] }}</p>
            @elseif ($question->help_text)
                <p class="mt-2 text-sm leading-relaxed text-[#5e6862]">{{ $question->help_text }}</p>
            @elseif ($step['description'])
                <p class="mt-2 text-sm leading-relaxed text-[#5e6862]">{{ $step['description'] }}</p>
            @endif
        </div>

        @php
            $isMustAcceptStep = $question !== null
                && \App\Domains\Intake\Support\MustAcceptQuestions::requiresAcceptance($question);
            // H6: een groep met tekstvelden (schilders: adres en contact) toont óók de topmelding.
            $isTextFieldGroup = ($step['kind'] ?? 'question') === 'question_group'
                && ! ($isAircoIntake ?? true);
            $showTopRequiredAlert = $showMissing
                && empty($photoNeedsOverride)
                && ! $isMustAcceptStep
                && ($isTextFieldGroup || ! in_array($question?->type->value ?? '', ['long_text', 'short_text'], true));
        @endphp
        {{-- Afronden-lijst of gewone validatiefout. Must-accept/tekst: alleen veldmelding (geen dubbele). --}}
        @if ($showMissing && $completionMissing !== [])
            <div class="mb-4 rounded-xl border border-[#eac3b4] bg-white px-4 py-3 text-sm text-[#a84832]" role="alert" aria-live="assertive" data-testid="step-missing-alert">
                <p class="font-medium">Nog niet alles is klaar.</p>
                <ul class="mt-2 list-none space-y-1.5 pl-0 text-[#414b45]">
                    @foreach ($completionMissing as $item)
                        <li>
                            <button
                                type="button"
                                wire:click="goToMissing({{ \Illuminate\Support\Js::from($item['question_key']) }}, {{ \Illuminate\Support\Js::from($item['section_instance_key'] ?? null) }})"
                                class="text-left text-sm font-medium text-[var(--tenant-primary)] underline decoration-[var(--tenant-primary)]/40 underline-offset-2 hover:decoration-[var(--tenant-primary)]"
                            >
                                {{ $item['label'] ?? $item['question_key'] }}
                                @if (! empty($item['instance_label']))
                                    <span class="font-normal text-[#5e6862]">({{ $item['instance_label'] }})</span>
                                @endif
                                @if (($item['reason'] ?? '') === 'required_photo_not_good')
                                    <span class="font-normal text-[#5e6862]"> — foto nog niet goed</span>
                                @elseif (($item['reason'] ?? '') === 'required_photo')
                                    <span class="font-normal text-[#5e6862]"> — nog geen foto</span>
                                @elseif (($item['reason'] ?? '') === 'invalid_format')
                                    <span class="font-normal text-[#5e6862]"> — controleer dit</span>
                                @elseif (($item['reason'] ?? '') === 'must_accept')
                                    <span class="font-normal text-[#5e6862]"> — {{ \App\Domains\Intake\Support\MustAcceptQuestions::missingRequirementHint($item['question_key'] ?? null) }}</span>
                                @endif
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>
        @elseif ($showTopRequiredAlert)
            <div class="mb-4 rounded-xl border border-[#eac3b4] bg-white px-4 py-3 text-sm text-[#a84832]" role="alert" aria-live="assertive" data-testid="step-missing-alert">
                @if ($intake->is_demo && ! ($isAircoIntake ?? true) && collect($groupQuestions ?? [])->contains(fn ($q) => (is_array($q) ? ($q['type'] ?? '') : ($q->type->value ?? '')) === 'photo'))
                    Voeg een overzichtsfoto toe of gebruik de voorbeeldfoto.
                @else
                    {{ ($topRequiredMessage ?? null) ?: 'Beantwoord eerst deze verplichte vraag.' }}
                @endif
            </div>
        @elseif (! $showMissing && ($distantPhotoIssues ?? []) !== [] && empty($isLastStep))
            @php
                $distantCount = count($distantPhotoIssues);
                $firstDistant = $distantPhotoIssues[0];
                $distantRoom = $firstDistant['room_label'] ?? null;
                $distantLabel = $firstDistant['label'] ?? '';
                if (is_string($distantRoom) && $distantRoom !== '') {
                    $distantLabel .= ' ('.$distantRoom.')';
                }
            @endphp
            <div
                class="mb-4 rounded-xl border border-[#eac3b4] bg-white px-4 py-3 text-sm text-[#414b45]"
                role="status"
                aria-live="polite"
                data-testid="distant-photo-banner"
            >
                @if ($distantCount === 1)
                    <p>
                        Je foto bij ‘{{ $distantLabel }}’ is nog niet goed.
                        <button
                            type="button"
                            wire:click="goToMissing({{ \Illuminate\Support\Js::from($firstDistant['question_key']) }}, {{ \Illuminate\Support\Js::from($firstDistant['section_instance_key'] ?? null) }})"
                            class="ml-1 font-medium text-[var(--tenant-primary)] underline decoration-[var(--tenant-primary)]/40 underline-offset-2"
                            data-testid="distant-photo-link"
                        >
                            Bekijk de foto
                        </button>
                    </p>
                @else
                    <p>
                        Bij {{ $distantCount }} vragen is een foto nog niet goed.
                        <button
                            type="button"
                            wire:click="goToMissing({{ \Illuminate\Support\Js::from($firstDistant['question_key']) }}, {{ \Illuminate\Support\Js::from($firstDistant['section_instance_key'] ?? null) }})"
                            class="ml-1 font-medium text-[var(--tenant-primary)] underline decoration-[var(--tenant-primary)]/40 underline-offset-2"
                            data-testid="distant-photo-link"
                        >
                            Bekijk de eerste
                        </button>
                    </p>
                @endif
            </div>
        @endif

        @error('completeness')
            <div class="mb-4 rounded-xl border border-[#eac3b4] bg-white px-4 py-3 text-sm text-[#a84832]" role="alert">
                {{ $message }}
            </div>
        @enderror

        <div class="flex-1" wire:key="q-{{ $composite }}">
            @if ($state['visible'])
                @if (! empty($prefillNotice[$composite]))
                    <div class="mb-3 flex items-start gap-2 rounded-xl border border-[#dde2da] bg-white px-3 py-2 text-sm text-[#414b45]" role="status">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-[var(--tenant-primary)]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                        </svg>
                        <span>{{ \App\Domains\Intake\Support\SurveyTemplates::customerWording((string) $prefillNotice[$composite], (string) ($customerTemplateKey ?? '')) }}</span>
                    </div>
                @endif
                <div class="rounded-xl border border-[#dde2da] bg-white p-4 shadow-sm">
                    <div>
                        @if (($step['kind'] ?? 'question') === 'question_group' && ($groupQuestions ?? []) !== [])
                            @php
                                $groupKeyName = $step['group_key'] ?? 'group';
                                $isDrainNearbyGroup = $groupKeyName === 'drain_nearby';
                                $isDimensionsGroup = $groupKeyName === 'room_dimensions';
                            @endphp
                            @php
                                $lengthQuestion = collect($groupQuestions)->firstWhere('key', 'room_length_m');
                                $widthQuestion = collect($groupQuestions)->firstWhere('key', 'room_width_m');
                                $areaQuestion = collect($groupQuestions)->firstWhere('key', 'room_area_m2');
                                $lengthComposite = $lengthQuestion
                                    ? \App\Domains\Intake\Services\VisibilityResolver::compositeKey($lengthQuestion->key, $step['section_instance_key'])
                                    : null;
                                $widthComposite = $widthQuestion
                                    ? \App\Domains\Intake\Services\VisibilityResolver::compositeKey($widthQuestion->key, $step['section_instance_key'])
                                    : null;
                                $areaComposite = $areaQuestion
                                    ? \App\Domains\Intake\Services\VisibilityResolver::compositeKey($areaQuestion->key, $step['section_instance_key'])
                                    : null;
                                $lengthNumber = $lengthComposite ? data_get($this->form, $lengthComposite.'.number') : null;
                                $widthNumber = $widthComposite ? data_get($this->form, $widthComposite.'.number') : null;
                                $areaNumber = $areaComposite ? data_get($this->form, $areaComposite.'.number') : null;
                                $hasLxB = is_numeric($lengthNumber) && (float) $lengthNumber > 0
                                    && is_numeric($widthNumber) && (float) $widthNumber > 0;
                                $hasTypedArea = is_numeric($areaNumber) && (float) $areaNumber > 0;
                                $showAreaField = $areaQuestion
                                    && ! $hasLxB
                                    && ($this->showAreaOnlyField || $hasTypedArea);
                            @endphp
                            <div
                                class="{{ $isDimensionsGroup ? 'space-y-4' : ($isDrainNearbyGroup ? 'space-y-5' : 'space-y-5') }}"
                                data-testid="{{ $isDrainNearbyGroup ? 'drain-nearby-group' : ($isDimensionsGroup ? 'dimensions-group' : 'question-group') }}"
                                @if ($isDimensionsGroup)
                                    x-data="{
                                        length: {{ \Illuminate\Support\Js::from($lengthNumber) }},
                                        width: {{ \Illuminate\Support\Js::from($widthNumber) }},
                                        format(value) {
                                            const rounded = Math.round(Number(value) * 10) / 10;
                                            if (! Number.isFinite(rounded)) {
                                                return '';
                                            }
                                            const formatted = rounded.toFixed(1).replace('.', ',');
                                            return formatted.endsWith(',0') ? formatted.slice(0, -2) : formatted;
                                        },
                                        get areaLabel() {
                                            const length = parseFloat(this.length);
                                            const width = parseFloat(this.width);
                                            if (! (length > 0) || ! (width > 0)) {
                                                return '';
                                            }
                                            return 'Oppervlak: ' + this.format(length * width) + ' m²';
                                        }
                                    }"
                                @endif
                            >
                                @if ($isDimensionsGroup)
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        @foreach ([$lengthQuestion, $widthQuestion] as $dimQuestion)
                                            @continue(! $dimQuestion)
                                            @php
                                                $groupComposite = \App\Domains\Intake\Services\VisibilityResolver::compositeKey($dimQuestion->key, $step['section_instance_key']);
                                                $groupState = $visibility[$groupComposite] ?? ['visible' => false, 'required' => false];
                                                $alpineModel = $dimQuestion->key === 'room_length_m' ? 'length' : 'width';
                                            @endphp
                                            <div wire:key="group-field-{{ $groupComposite }}">
                                                <label for="field-{{ $groupComposite }}" class="mb-1 block text-sm font-medium text-[#18201d]">
                                                    {{ $dimQuestion->label }}
                                                    @if ($groupState['required'] || ($step['is_required'] ?? false))
                                                        <span class="text-[#a84832]">*</span>
                                                    @endif
                                                </label>
                                                <input
                                                    id="field-{{ $groupComposite }}"
                                                    type="number"
                                                    inputmode="decimal"
                                                    wire:model.blur="form.{{ $groupComposite }}.number"
                                                    x-model="{{ $alpineModel }}"
                                                    class="block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm focus:border-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                                    @if ($groupState['required']) required @endif
                                                >
                                            </div>
                                        @endforeach
                                    </div>
                                    <p
                                        class="text-sm font-medium text-[#18201d]"
                                        data-testid="live-room-area"
                                        x-show="areaLabel !== ''"
                                        x-text="areaLabel"
                                        x-cloak
                                    ></p>
                                    @if ($areaQuestion && $areaComposite)
                                        @if ($showAreaField)
                                            <div wire:key="group-field-{{ $areaComposite }}" data-testid="area-only-field">
                                                <label for="field-{{ $areaComposite }}" class="mb-1 block text-sm font-medium text-[#18201d]">
                                                    {{ $areaQuestion->label }}
                                                </label>
                                                <input
                                                    id="field-{{ $areaComposite }}"
                                                    type="number"
                                                    inputmode="decimal"
                                                    wire:model.blur="form.{{ $areaComposite }}.number"
                                                    class="block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm focus:border-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                                >
                                                @if ($areaQuestion->help_text)
                                                    <p class="mt-1 text-xs text-[#5e6862]">{{ $areaQuestion->help_text }}</p>
                                                @endif
                                            </div>
                                        @elseif (! $hasLxB)
                                            <button
                                                type="button"
                                                wire:click="revealAreaOnlyField"
                                                class="text-sm font-semibold text-[var(--tenant-primary)] underline decoration-[var(--tenant-primary)]/40 underline-offset-2 hover:decoration-[var(--tenant-primary)]"
                                                data-testid="reveal-area-only"
                                            >
                                                Weet je alleen het oppervlak in m²?
                                            </button>
                                        @endif
                                    @endif
                                    @if (! $hasLxB && ! $hasTypedArea)
                                        <button
                                            type="button"
                                            wire:click="skipOptionalPhoto"
                                            wire:loading.attr="disabled"
                                            wire:target="skipOptionalPhoto,next"
                                            class="min-h-11 w-full rounded-xl border border-[#dde2da] bg-white px-4 text-sm font-semibold text-[#18201d] disabled:opacity-60"
                                            data-testid="dimensions-skip"
                                        >
                                            Weet ik niet / sla over
                                        </button>
                                    @endif
                                @else
                                @foreach ($groupQuestions as $groupQuestion)
                                    @php
                                        $groupComposite = \App\Domains\Intake\Services\VisibilityResolver::compositeKey($groupQuestion->key, $step['section_instance_key']);
                                        $groupState = $visibility[$groupComposite] ?? ['visible' => false, 'required' => false];
                                        $groupType = $groupQuestion->type->value;
                                        $groupFieldRequired = $groupState['required'] || ($step['is_required'] ?? false);
                                    @endphp
                                    <div wire:key="group-field-{{ $groupComposite }}" data-testid="group-field-{{ $groupQuestion->key }}">
                                        @if ($groupType === 'number')
                                            <label for="field-{{ $groupComposite }}" class="mb-1 block text-sm font-medium text-[#18201d]">
                                                {{ $groupQuestion->label }}
                                                @if ($groupFieldRequired)
                                                    <span class="text-[#a84832]">*</span>
                                                @endif
                                            </label>
                                            <input
                                                id="field-{{ $groupComposite }}"
                                                type="number"
                                                inputmode="decimal"
                                                wire:model.blur="form.{{ $groupComposite }}.number"
                                                class="block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm focus:border-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                                @if ($groupState['required']) required @endif
                                            >
                                            @if ($groupQuestion->help_text && ! $isDrainNearbyGroup)
                                                <p class="mt-1 text-xs text-[#5e6862]">{{ $groupQuestion->help_text }}</p>
                                            @endif
                                        @elseif ($groupType === 'short_text')
                                            <label for="field-{{ $groupComposite }}" class="mb-1 block text-sm font-medium text-[#18201d]">
                                                {{ $groupQuestion->label }}
                                                @if ($groupFieldRequired)
                                                    <span class="text-[#a84832]">*</span>
                                                @endif
                                            </label>
                                            @php
                                                $groupFieldError = ($groupFieldErrors ?? [])[$groupComposite] ?? null;
                                            @endphp
                                            @php
                                                $groupInputType = 'text';
                                                $groupAutocomplete = null;
                                                $groupInputMode = null;
                                                if (($groupQuestion->key ?? '') === 'contact_email') {
                                                    $groupInputType = 'email';
                                                    $groupAutocomplete = 'email';
                                                    $groupInputMode = 'email';
                                                } elseif (($groupQuestion->key ?? '') === 'contact_phone') {
                                                    $groupInputType = 'tel';
                                                    $groupAutocomplete = 'tel';
                                                    $groupInputMode = 'tel';
                                                } elseif (($groupQuestion->key ?? '') === 'contact_name') {
                                                    $groupAutocomplete = 'name';
                                                }
                                            @endphp
                                            <input
                                                id="field-{{ $groupComposite }}"
                                                type="{{ $groupInputType }}"
                                                @if ($groupAutocomplete) autocomplete="{{ $groupAutocomplete }}" @endif
                                                @if ($groupInputMode) inputmode="{{ $groupInputMode }}" @endif
                                                wire:model.blur="form.{{ $groupComposite }}.text"
                                                class="block min-h-11 w-full rounded-xl shadow-sm focus:border-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)] {{ $groupFieldError !== null ? 'border-[#a84832]' : 'border-[#dde2da]' }}"
                                                @if ($groupState['required']) required @endif
                                                @if ($groupFieldError !== null) aria-invalid="true" aria-describedby="error-{{ $groupComposite }}" @endif
                                            >
                                            @if ($groupFieldError !== null)
                                                <p id="error-{{ $groupComposite }}" class="mt-1 text-sm text-[#a84832]" role="alert" data-testid="field-error-{{ $groupQuestion->key }}">{{ $groupFieldError }}</p>
                                            @endif
                                            @if ($groupQuestion->help_text)
                                                <p class="mt-1 text-xs text-[#5e6862]">{{ $groupQuestion->help_text }}</p>
                                            @endif
                                        @elseif ($groupType === 'single_choice')
                                            @unless ($isDrainNearbyGroup)
                                                <p class="mb-2 text-sm font-medium text-[#18201d]">
                                                    {{ $groupQuestion->label }}
                                                    @if ($groupFieldRequired)
                                                        <span class="text-[#a84832]">*</span>
                                                    @endif
                                                </p>
                                            @endunless
                                            <div class="space-y-2" role="radiogroup" aria-label="{{ $groupQuestion->label }}">
                                                @foreach ($groupQuestion->options as $option)
                                                    <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border border-[#dde2da] px-3 py-2 has-[:checked]:border-[var(--tenant-primary)] has-[:checked]:bg-[#eef1ec]">
                                                        <input
                                                            type="radio"
                                                            wire:model.live="form.{{ $groupComposite }}.value"
                                                            value="{{ $option->value }}"
                                                            class="border-[#dde2da] text-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                                        >
                                                        <span class="text-sm font-medium">{{ $option->label }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            @if ($groupQuestion->help_text && ! $isDrainNearbyGroup)
                                                <p class="mt-1 text-xs text-[#5e6862]">{{ $groupQuestion->help_text }}</p>
                                            @endif
                                        @elseif ($groupType === 'multi_choice')
                                            <p class="mb-2 text-sm font-medium text-[#18201d]">
                                                {{ $groupQuestion->label }}
                                                @if ($groupFieldRequired)
                                                    <span class="text-[#a84832]">*</span>
                                                @endif
                                            </p>
                                            @if ($groupQuestion->help_text)
                                                <p class="mb-2 text-xs text-[#5e6862]">{{ $groupQuestion->help_text }}</p>
                                            @endif
                                            <div class="space-y-2" data-testid="group-multi-choice-{{ $groupQuestion->key }}">
                                                @foreach ($groupQuestion->options as $option)
                                                    <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border border-[#dde2da] px-3 py-2 has-[:checked]:border-[var(--tenant-primary)] has-[:checked]:bg-[#eef1ec]">
                                                        <input
                                                            type="checkbox"
                                                            wire:model.live="form.{{ $groupComposite }}.values"
                                                            value="{{ $option->value }}"
                                                            class="rounded border-[#dde2da] text-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                                        >
                                                        <span class="text-sm font-medium">{{ $option->label }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        @elseif ($groupType === 'photo')
                                            @php
                                                // M1: bij een voorwaardelijk verplichte foto noemt de helptekst waarom.
                                                $requiredPhotoHelp = ($groupState['required'] && ! $groupQuestion->is_required)
                                                    ? \App\Domains\Intake\Support\ConditionalRequiredCopy::helpText($groupQuestion)
                                                    : null;
                                            @endphp
                                            @if ($requiredPhotoHelp !== null)
                                                <p class="mb-2 text-sm font-medium text-[#414b45]" data-testid="photo-required-help">{{ $requiredPhotoHelp }}</p>
                                            @endif
                                            @include('livewire.customer.partials.photo-question-field', [
                                                'question' => $groupQuestion,
                                                'composite' => $groupComposite,
                                                'fieldRequired' => $groupFieldRequired,
                                                'showQuestionLabel' => true,
                                                'wrapperTestId' => 'group-photo-field',
                                            ])
                                        @endif
                                    </div>
                                @endforeach
                                @endif
                            </div>
                        @else
                        @switch ($question->type->value)
                            @case('short_text')
                                <input
                                    id="field-{{ $composite }}"
                                    type="text"
                                    wire:model.blur="form.{{ $composite }}.text"
                                    wire:keydown.enter.prevent="advanceFromEnter('{{ $composite }}', 'text', $event.target.value)"
                                    class="block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm focus:border-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                    @if ($state['required']) required @endif
                                >
                                @if (
                                    ($question->meta['allow_skip'] ?? false) === true
                                    && trim((string) data_get($this->form, $composite.'.text', '')) === ''
                                )
                                    <div class="mt-3">
                                        <button
                                            type="button"
                                            wire:click="skipOptionalPhoto"
                                            wire:loading.attr="disabled"
                                            wire:target="skipOptionalPhoto,next"
                                            class="min-h-11 w-full rounded-xl border border-[#dde2da] bg-white px-4 text-sm font-semibold text-[#18201d] disabled:opacity-60"
                                            data-testid="text-skip"
                                        >
                                            {{ $question->meta['skip_label'] ?? 'Weet ik niet / sla over' }}
                                        </button>
                                    </div>
                                @endif
                                @break

                            @case('long_text')
                                <textarea
                                    id="field-{{ $composite }}"
                                    rows="4"
                                    wire:model.blur="form.{{ $composite }}.text"
                                    class="block w-full rounded-xl border-[#dde2da] shadow-sm focus:border-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                    @if ($question->key === 'request_reason')
                                        placeholder="{{ is_string($question->meta['placeholder'] ?? null) ? $question->meta['placeholder'] : 'Bijv. airco in woonkamer en slaapkamer, alleen koelen' }}"
                                        data-testid="request-reason-field"
                                    @endif
                                    @if ($state['required']) required @endif
                                ></textarea>
                                @if (($step['dictation_hint'] ?? false) === true)
                                    <p class="mt-2 text-xs leading-relaxed text-[#5e6862]" data-testid="dictation-hint">
                                        Tip: je kunt ook inspreken met de microfoon op je toetsenbord.
                                    </p>
                                @endif
                                @if ($showMissing && ($state['required'] ?? false) && ! \App\Domains\Intake\Support\MustAcceptQuestions::requiresAcceptance($question))
                                    <p class="mt-2 text-sm text-[#a84832]" role="alert" data-testid="field-required-error">
                                        Beantwoord eerst deze verplichte vraag.
                                    </p>
                                @endif
                                @break

                            @case('number')
                                <input
                                    id="field-{{ $composite }}"
                                    type="number"
                                    inputmode="decimal"
                                    wire:model.blur="form.{{ $composite }}.number"
                                    wire:keydown.enter.prevent="advanceFromEnter('{{ $composite }}', 'number', $event.target.value)"
                                    class="block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm focus:border-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                    @if ($state['required']) required @endif
                                >
                                @if (! empty($step['shared_scope']))
                                    <p class="mt-3">
                                        <button
                                            type="button"
                                            wire:click="chooseSharedDiffers"
                                            wire:loading.attr="disabled"
                                            wire:target="chooseSharedDiffers,next"
                                            class="text-sm font-medium text-[var(--tenant-primary)] underline decoration-[var(--tenant-primary)]/40 underline-offset-2 hover:decoration-[var(--tenant-primary)] disabled:opacity-60"
                                            data-testid="shared-differs"
                                        >
                                            {{ $step['share_differs_label'] ?? \App\Domains\Intake\Support\SharedRoomAnswers::DIFFERS_LABEL }}
                                        </button>
                                    </p>
                                @endif
                                @break

                            @case('single_choice')
                                <div class="space-y-2" role="radiogroup" aria-labelledby="field-{{ $composite }}">
                                    @foreach ($question->options as $option)
                                        <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border border-[#dde2da] px-3 py-2 has-[:checked]:border-[var(--tenant-primary)] has-[:checked]:bg-[#eef1ec]">
                                            <input
                                                type="radio"
                                                wire:model.live="form.{{ $composite }}.value"
                                                value="{{ $option->value }}"
                                                class="border-[#dde2da] text-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                            >
                                            <span class="text-sm font-medium">{{ $option->label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @if (! empty($step['shared_scope']))
                                    <p class="mt-3">
                                        <button
                                            type="button"
                                            wire:click="chooseSharedDiffers"
                                            wire:loading.attr="disabled"
                                            wire:target="chooseSharedDiffers,next"
                                            class="text-sm font-medium text-[var(--tenant-primary)] underline decoration-[var(--tenant-primary)]/40 underline-offset-2 hover:decoration-[var(--tenant-primary)] disabled:opacity-60"
                                            data-testid="shared-differs"
                                        >
                                            {{ $step['share_differs_label'] ?? \App\Domains\Intake\Support\SharedRoomAnswers::DIFFERS_LABEL }}
                                        </button>
                                    </p>
                                @endif
                                @break

                            @case('multi_choice')
                                <div class="space-y-2">
                                    @foreach ($question->options as $option)
                                        <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border border-[#dde2da] px-3 py-2 has-[:checked]:border-[var(--tenant-primary)] has-[:checked]:bg-[#eef1ec]">
                                            <input
                                                type="checkbox"
                                                wire:model.live="form.{{ $composite }}.values"
                                                value="{{ $option->value }}"
                                                class="rounded border-[#dde2da] text-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                            >
                                            <span class="text-sm font-medium">{{ $option->label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @break

                            @case('boolean')
                                @if (($step['review_page'] ?? false) === true && is_array($reviewFindings ?? null))
                                    @include('livewire.customer.partials.review-findings')
                                @elseif (($step['review_page'] ?? false) === true && is_array($reviewAnswers ?? null))
                                    @include('livewire.customer.partials.review-answers')
                                @endif
                                @if (\App\Domains\Intake\Support\MustAcceptQuestions::requiresAcceptance($question))
                                    <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border border-[#dde2da] px-4 py-3 has-[:checked]:border-[var(--tenant-primary)] has-[:checked]:bg-[#eef1ec]" data-testid="must-accept-checkbox">
                                        <input
                                            type="checkbox"
                                            wire:model.live="form.{{ $composite }}.bool"
                                            class="rounded border-[#dde2da] text-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                        >
                                        <span class="text-sm font-semibold">{{ \App\Domains\Intake\Support\MustAcceptQuestions::checkboxLabel($question) }}</span>
                                    </label>
                                    @if ($showMissing && ! \App\Domains\Intake\Support\MustAcceptQuestions::isAccepted($form[$composite] ?? null))
                                        <p class="mt-2 text-sm text-[#a84832]" data-testid="must-accept-refusal">
                                            {{ ($isAircoIntake ?? true)
                                                ? \App\Domains\Intake\Support\MustAcceptQuestions::refusalMessage($question->key)
                                                : \App\Domains\Intake\Support\MustAcceptQuestions::refusalMessage($question->key, $partnerName ?? null) }}
                                        </p>
                                    @endif
                                @else
                                    <div class="grid grid-cols-2 gap-2">
                                        <label class="flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-xl border border-[#dde2da] px-3 py-2 has-[:checked]:border-[var(--tenant-primary)] has-[:checked]:bg-[#eef1ec]">
                                            <input type="radio" wire:model.live="form.{{ $composite }}.bool" value="1" class="border-[#dde2da] text-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]">
                                            <span class="text-sm font-semibold">Ja</span>
                                        </label>
                                        <label class="flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-xl border border-[#dde2da] px-3 py-2 has-[:checked]:border-[var(--tenant-primary)] has-[:checked]:bg-[#eef1ec]">
                                            <input type="radio" wire:model.live="form.{{ $composite }}.bool" value="0" class="border-[#dde2da] text-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]">
                                            <span class="text-sm font-semibold">Nee</span>
                                        </label>
                                    </div>
                                @endif
                                @break

                            @case('photo')
                                @include('livewire.customer.partials.photo-question-field', [
                                    'question' => $question,
                                    'composite' => $composite,
                                    'fieldRequired' => $state['required'] ?? false,
                                    'showQuestionLabel' => false,
                                ])
                                {{-- BL-172: optionele meevraag op hetzelfde scherm (bijv. gevelkant). --}}
                                @foreach ($companionQuestions ?? [] as $companionQuestion)
                                    @php
                                        $companionComposite = \App\Domains\Intake\Services\VisibilityResolver::compositeKey($companionQuestion->key, $step['section_instance_key']);
                                    @endphp
                                    <fieldset class="mt-5" wire:key="companion-{{ $companionComposite }}" data-testid="companion-{{ $companionQuestion->key }}">
                                        <legend class="mb-2 text-sm font-semibold text-[#18201d]">{{ $companionQuestion->label }}</legend>
                                        @if ($companionQuestion->help_text)
                                            <p class="mb-2 text-xs leading-relaxed text-[#5e6862]">{{ $companionQuestion->help_text }}</p>
                                        @endif
                                        <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="{{ $companionQuestion->label }}">
                                            @foreach ($companionQuestion->options as $option)
                                                <label class="flex min-h-12 cursor-pointer items-center gap-2 rounded-xl border border-[#dde2da] px-3 py-2 has-[:checked]:border-[var(--tenant-primary)] has-[:checked]:bg-[#eef1ec]">
                                                    <input
                                                        type="radio"
                                                        wire:model.live="form.{{ $companionComposite }}.value"
                                                        value="{{ $option->value }}"
                                                        class="border-[#dde2da] text-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                                                    >
                                                    <span class="text-sm font-medium">{{ $option->label }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @endforeach
                                @break
                        @endswitch
                        @endif
                    </div>

                    @error('value')
                        <p class="mt-2 text-sm text-[#a84832]">{{ $message }}</p>
                    @enderror
                </div>
            @endif
        </div>
    @endif

    @unless ($completed || ($waitingForPrefill ?? false))
        {{-- Stille poll voor foto’s op ándere stappen (huidige stap polt via photo-question-field). --}}
        @foreach (($pendingAssessUploadIds ?? []) as $pendingComposite => $pendingIds)
            @if (! empty($pendingIds) && ! in_array((string) $pendingComposite, $currentStepPhotoComposites ?? [], true))
                @php
                    $bgQuiet = in_array($pendingComposite, $assessmentUiReleased ?? [], true);
                    $bgInterval = $bgQuiet ? '5s' : '2s';
                @endphp
                <div
                    wire:key="bg-assessment-poll-{{ $pendingComposite }}-{{ $bgInterval }}"
                    wire:poll.{{ $bgInterval }}='pollPendingAssessments(@json((string) $pendingComposite))'
                    class="hidden"
                    data-testid="bg-assessment-poll"
                    data-poll-composite="{{ $pendingComposite }}"
                    aria-hidden="true"
                ></div>
            @endif
        @endforeach
    @endunless

    @if ($wizardChromeActive)
        </div><!-- /customer-wizard-scroll -->
    @endif

    @unless ($completed || ($waitingForPrefill ?? false))
        <footer
            class="shrink-0 border-t border-[#dde2da] bg-[#eef1ec]"
            data-testid="customer-wizard-footer"
        >
            <div class="py-4">
            @if (! empty($photoNeedsOverride))
                {{-- BL-157 polish: één bevestiging in de footer; Vorige als tekstlink; knoppen zonder afbreken. --}}
                <div class="flex flex-col gap-3" data-testid="footer-photo-override">
                    <p
                        class="text-center text-sm font-medium leading-snug text-[#a84832]"
                        data-testid="footer-mismatch-warning"
                    >
                        {{ \App\Domains\Intake\Support\PhotoOverridePolicy::OVERRIDE_MESSAGE }}
                    </p>
                    <div class="flex gap-3">
                        <button
                            type="button"
                            wire:click="replaceMismatchedPhoto"
                            wire:loading.attr="disabled"
                            wire:target="replaceMismatchedPhoto,acceptPhotoMismatch,advanceAfterPhotoOverride"
                            class="flex min-h-12 min-w-0 flex-1 items-center justify-center whitespace-nowrap rounded-xl border border-[#dde2da] bg-white px-3 text-sm font-semibold text-[#18201d] disabled:opacity-60"
                            data-testid="footer-replace-photos"
                        >
                            <span wire:loading.remove wire:target="replaceMismatchedPhoto">Opnieuw maken</span>
                            <span wire:loading wire:target="replaceMismatchedPhoto" class="inline-flex items-center gap-2">
                                <span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-r-transparent" aria-hidden="true"></span>
                                Bezig…
                            </span>
                        </button>
                        <button
                            type="button"
                            wire:click="acceptPhotoMismatch"
                            wire:loading.attr="disabled"
                            wire:target="acceptPhotoMismatch,advanceAfterPhotoOverride,replaceMismatchedPhoto"
                            class="flex min-h-12 min-w-0 flex-1 items-center justify-center whitespace-nowrap rounded-xl bg-[var(--tenant-primary)] px-3 text-sm font-semibold text-[var(--tenant-on-primary)] disabled:opacity-60"
                            data-testid="footer-accept-mismatch"
                        >
                            <span wire:loading.remove wire:target="acceptPhotoMismatch,advanceAfterPhotoOverride">Toch doorgaan</span>
                            <span wire:loading wire:target="acceptPhotoMismatch,advanceAfterPhotoOverride" class="inline-flex items-center gap-2">
                                <span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-r-transparent" aria-hidden="true"></span>
                                Bezig…
                            </span>
                        </button>
                    </div>
                    @if (! ($stepIndex === 0))
                        <button
                            type="button"
                            wire:click="previous"
                            wire:loading.attr="disabled"
                            wire:target="previous,acceptPhotoMismatch,replaceMismatchedPhoto"
                            class="mx-auto min-h-11 px-3 text-sm font-semibold text-[#5e6862] underline decoration-[#dde2da] underline-offset-4 disabled:opacity-40"
                            data-testid="footer-previous-link"
                        >
                            <span wire:loading.remove wire:target="previous">Vorige</span>
                            <span wire:loading wire:target="previous">Even geduld…</span>
                        </button>
                    @endif
                </div>
            @else
                <div class="flex gap-3">
                    {{-- N86: geen Vorige op de eerste stap (had geen doel) --}}
                    @if (! ($stepIndex === 0))
                    <button
                        type="button"
                        wire:click="previous"
                        wire:loading.attr="disabled"
                        wire:target="previous,next,complete"
                        class="min-h-12 flex-1 rounded-xl border border-[#dde2da] bg-white px-4 text-sm font-semibold text-[#18201d] disabled:opacity-40"
                        data-testid="footer-previous"
                    >
                        <span wire:loading.remove wire:target="previous">Vorige</span>
                        <span wire:loading wire:target="previous" class="inline-flex items-center gap-2">
                            <span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-r-transparent" aria-hidden="true"></span>
                            Even geduld…
                        </span>
                    </button>
                    @endif

                    @if ($isLastStep)
                        <button
                            type="button"
                            wire:click="complete"
                            wire:loading.attr="disabled"
                            wire:target="complete,next,previous"
                            class="min-h-12 flex-[1.4] rounded-xl bg-[var(--tenant-primary)] px-4 text-sm font-semibold text-[var(--tenant-on-primary)] disabled:opacity-60"
                            data-testid="complete-button"
                        >
                            <span wire:loading.remove wire:target="complete">Versturen naar {{ $company?->name ?? ('je '.\App\Domains\Intake\Support\SurveyTemplates::customerPartnerNoun((string) ($intake->templateVersion?->template?->key ?? ''))) }}</span>
                            <span wire:loading wire:target="complete" class="inline-flex items-center justify-center gap-2">
                                <span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-r-transparent" aria-hidden="true"></span>
                                Even geduld…
                            </span>
                        </button>
                    @elseif (! empty($photoNextBlockedByAssessment))
                        <button
                            type="button"
                            aria-disabled="true"
                            data-testid="next-blocked-assessing"
                            class="min-h-12 flex-[1.4] rounded-xl bg-[var(--tenant-primary)] px-4 text-sm font-semibold text-[var(--tenant-on-primary)] opacity-60"
                            x-on:click.prevent="
                                const tile = document.querySelector('[data-photo-looking=&quot;1&quot;]');
                                if (tile) {
                                    tile.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                }
                            "
                        >
                            {{ ! empty($isKnownSummary) ? 'Klopt, verder' : 'Volgende' }}
                        </button>
                    @else
                        <button
                            type="button"
                            wire:click="next(@js($activeStepKey))"
                            wire:loading.attr="disabled"
                            wire:target="next,complete,previous"
                            data-testid="next-button"
                            class="min-h-12 flex-[1.4] rounded-xl bg-[var(--tenant-primary)] px-4 text-sm font-semibold text-[var(--tenant-on-primary)] disabled:opacity-60"
                        >
                            <span wire:loading.remove wire:target="next">
                                {{ ! empty($isKnownSummary) ? 'Klopt, verder' : 'Volgende' }}
                            </span>
                            <span wire:loading wire:target="next" class="inline-flex items-center justify-center gap-2" data-testid="next-loading">
                                <span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-r-transparent" aria-hidden="true"></span>
                                Even geduld…
                            </span>
                        </button>
                    @endif
                </div>
            @endif
            <p class="mt-3 text-center text-xs text-[#5e6862]" data-testid="wizard-autosave-hint">
                @if ($intake->source === \App\Enums\IntakeSource::Embed)
                    Je antwoorden worden automatisch bewaard.
                @else
                    Je voortgang blijft bewaard via deze link tot je afrondt.
                @endif
            </p>
            </div>
        </footer>
    @endunless
</div>

@script
<script>
    $wire.on('scroll-to-photo-mismatch', () => {
        const scrollToMismatch = () => {
            const panel = document.querySelector('[data-testid="photo-mismatch-panel"]')
                || document.querySelector('[data-testid="footer-photo-override"]');
            if (! panel) {
                return false;
            }
            if (typeof window.__intakeWizardScrollIntoView === 'function') {
                window.__intakeWizardScrollIntoView(panel, { behavior: 'smooth', block: 'center' });
            } else {
                panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            return true;
        };

        queueMicrotask(() => {
            if (scrollToMismatch()) {
                return;
            }
            // Livewire morph kan net na de event nog DOM bijwerken.
            setTimeout(() => { scrollToMismatch(); }, 50);
            setTimeout(() => { scrollToMismatch(); }, 200);
        });
    });

    $wire.on('wizard-scroll-top', () => {
        queueMicrotask(() => {
            if (typeof window.__intakeWizardScrollTop === 'function') {
                window.__intakeWizardScrollTop();
            }
        });
    });

    $wire.on('wizard-scroll-to-error', () => {
        const scrollToError = () => {
            if (typeof window.__intakeWizardScrollToError !== 'function') {
                return false;
            }
            return window.__intakeWizardScrollToError();
        };
        queueMicrotask(() => {
            if (scrollToError()) {
                return;
            }
            setTimeout(() => { scrollToError(); }, 50);
            setTimeout(() => { scrollToError(); }, 200);
        });
    });
</script>
@endscript
