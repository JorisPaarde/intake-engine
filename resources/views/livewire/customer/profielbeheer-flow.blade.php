<div
    class="space-y-5"
    data-testid="profielbeheer-flow"
    data-screen="{{ $screen }}"
    data-help-open="{{ $helpOpen ? '1' : '0' }}"
    data-help-stuck-ms="{{ (int) $helpStuckMs }}"
>
    @php
        $btnPrimary = 'inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-[var(--tenant-primary)] px-4 text-base font-semibold text-[var(--tenant-on-primary)] disabled:cursor-not-allowed disabled:opacity-40';
        $btnOutline = 'inline-flex min-h-11 items-center justify-center rounded-xl border border-[#18201d] bg-white px-4 text-sm font-semibold text-[#18201d]';
        $btnOutlineBlock = 'inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-[#18201d] bg-white px-4 text-sm font-semibold text-[#18201d]';
        $btnYes = 'inline-flex min-h-11 items-center justify-center rounded-xl bg-[var(--tenant-primary)] px-4 text-sm font-semibold text-[var(--tenant-on-primary)]';
        $link = 'inline-flex min-h-11 items-center text-sm font-medium text-[var(--tenant-primary)] underline decoration-[var(--tenant-primary)]/40 underline-offset-2';
    @endphp

    @if ($routeSwitchStatus !== '')
        <p
            class="flex min-h-11 items-center gap-2 rounded-xl border border-[#cfe8da] bg-[#eef8f2] px-3 text-sm font-medium text-[#1f6b4a]"
            role="status"
            aria-live="polite"
            data-testid="route-switch-status"
        >
            <span aria-hidden="true">✓</span>
            <span>{{ $routeSwitchStatus }}</span>
        </p>
    @endif

    @if ($screen === 'website')
        <section class="rounded-2xl border border-[#dde2da] bg-white p-5 shadow-sm" data-testid="screen-website">
            <h1 class="text-xl font-bold tracking-tight">Heb je een website?</h1>
            <p class="mt-3 text-sm text-[#5e6862]">Ik heb dit adres gevonden. Klopt het?</p>
            <label class="mt-4 block text-sm font-medium" for="websiteUrl">Website</label>
            <input id="websiteUrl" type="url" wire:model="websiteUrl" class="mt-1 block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm focus:border-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]" data-testid="website-url">
            <button type="button" wire:click="confirmWebsite" class="{{ $btnPrimary }} mt-4" data-testid="confirm-website">Ja, dit is mijn website</button>
            <button type="button" wire:click="skipWebsite" class="{{ $link }} mt-2" data-testid="skip-website">Ik heb geen website</button>
            @include('livewire.customer.partials.profielbeheer-calm-help')
        </section>
    @endif

    @if ($screen === 'profile_question')
        <section class="rounded-2xl border border-[#dde2da] bg-white p-5 shadow-sm" data-testid="screen-profile-question">
            <h1 class="text-xl font-bold tracking-tight">Heb je al een Google-bedrijfsprofiel?</h1>
            <p class="mt-3 text-sm leading-relaxed text-[#414b45]" data-testid="profile-question-help">
                Dat is het kaartje met je bedrijf, je adres en je telefoonnummer dat je ziet als je je bedrijfsnaam opzoekt in Google of Google Maps.
            </p>
            <div class="mt-4 space-y-3">
                <button type="button" wire:click="answerHasProfile" class="{{ $btnPrimary }}" data-testid="profile-yes">Ja</button>
                <button type="button" wire:click="answerNoProfile" class="{{ $btnOutlineBlock }}" data-testid="profile-no">Nee</button>
                <button type="button" wire:click="answerUnknownProfile" class="{{ $btnOutlineBlock }}" data-testid="profile-unknown">Weet ik niet</button>
            </div>
            @include('livewire.customer.partials.profielbeheer-calm-help')
        </section>
    @endif

    @if ($screen === 'claim_question')
        <section class="rounded-2xl border border-[#dde2da] bg-white p-5 shadow-sm" data-testid="screen-claim-question">
            <h1 class="text-xl font-bold tracking-tight">Beheer jij dit profiel al zelf?</h1>
            <p class="mt-3 text-sm leading-relaxed text-[#414b45]" data-testid="claim-question-help">
                Beheren betekent: jij kunt inloggen en de gegevens van je bedrijf aanpassen.
            </p>
            <div class="mt-4 space-y-3">
                <button type="button" wire:click="answerClaimedYes" class="{{ $btnPrimary }}" data-testid="claimed-yes">Ja, ik beheer het</button>
                <button type="button" wire:click="answerClaimedNo" class="{{ $btnOutlineBlock }}" data-testid="claimed-no">Nee, nog niet van mij</button>
                <button type="button" wire:click="answerUnknownClaim" class="{{ $btnOutlineBlock }}" data-testid="claimed-unknown">Weet ik niet</button>
            </div>
            @include('livewire.customer.partials.profielbeheer-calm-help')
        </section>
    @endif

    @if ($screen === 'review')
        <section data-testid="screen-review">
            <h1 class="text-xl font-bold tracking-tight">Klopt dit?</h1>
            @if ($routeUnknownNote !== '')
                <p class="mt-3 text-sm leading-relaxed text-[#414b45]" data-testid="route-unknown-note">{{ $routeUnknownNote }}</p>
            @endif
            <p class="mt-3 text-sm text-[#5e6862]">Dit heb ik gevonden. Tik per blok op Klopt, Aanpassen of Overslaan.</p>

            @error('blocks')
                <p class="mt-3 flex min-h-11 items-center gap-2 rounded-xl border border-[#d7c48a] bg-[#fff8e1] px-3 text-sm text-[#3d3420]" role="alert" data-testid="review-error">
                    <span aria-hidden="true">!</span>
                    <span>{{ $message }}</span>
                </p>
            @enderror

            <div class="mt-4 space-y-3">
                @foreach ($blocks as $block)
                    @php
                        $decision = $blockDecisions[$block['id']] ?? $block['decision'] ?? null;
                        $allEmpty = (bool) ($block['all_empty'] ?? false);
                        $title = $allEmpty ? 'Niet gevonden' : $block['title'];
                    @endphp
                    <article class="rounded-2xl border border-[#dde2da] bg-white p-4 shadow-sm" data-testid="block-{{ $block['id'] }}" wire:key="block-{{ $block['id'] }}">
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="text-base font-semibold">{{ $title }}</h2>
                            @if ($block['source_label'] !== '')
                                <span class="shrink-0 text-xs text-[#5e6862]">{{ $block['source_label'] }}</span>
                            @endif
                        </div>

                        @if ($editingBlock === $block['id'])
                            <div class="mt-3 space-y-3">
                                @foreach ($block['fields'] as $field)
                                    <div>
                                        <label class="text-sm text-[#5e6862]" for="edit-{{ $field['key'] }}">{{ $field['label'] }}</label>
                                        @if (! empty($field['multiline']))
                                            <textarea id="edit-{{ $field['key'] }}" rows="4" wire:model="editValues.{{ $field['key'] }}" class="mt-1 block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm"></textarea>
                                        @else
                                            <input id="edit-{{ $field['key'] }}" type="text" wire:model="editValues.{{ $field['key'] }}" class="mt-1 block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm">
                                        @endif
                                        @if ($field['skippable'])
                                            <button type="button" class="{{ $link }} mt-1 text-xs" wire:click="$set('editValues.{{ $field['key'] }}', '')">Overslaan</button>
                                        @endif
                                    </div>
                                @endforeach
                                <button type="button" class="{{ $btnPrimary }}" wire:click="saveEdit('{{ $block['id'] }}')" data-testid="save-{{ $block['id'] }}">Opslaan</button>
                            </div>
                        @else
                            <dl class="mt-2 space-y-2">
                                @foreach ($block['fields'] as $field)
                                    <div>
                                        <dt class="text-xs text-[#5e6862]">{{ $field['label'] }}</dt>
                                        <dd class="text-sm font-medium {{ $field['empty'] ? 'text-[#5e6862]' : 'text-[#18201d]' }}">
                                            @if ($field['empty'])
                                                {{ $field['empty_hint'] ?? 'Niet gevonden. Weet je het? Tik op Aanpassen. Anders tik je op Overslaan.' }}
                                            @elseif (! empty($field['multiline']))
                                                {!! nl2br(e($field['value'])) !!}
                                            @else
                                                {{ $field['value'] }}
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>

                            @if ($decision === 'ok' || $decision === 'edited' || $decision === 'skipped')
                                <p class="mt-3 flex min-h-11 items-center gap-2 text-sm font-medium text-[#1f6b4a]" data-testid="decision-{{ $block['id'] }}">
                                    <span aria-hidden="true">✓</span>
                                    <span>
                                        @if ($decision === 'skipped')
                                            Overgeslagen
                                        @elseif ($decision === 'edited')
                                            Aangepast
                                        @else
                                            Klopt
                                        @endif
                                    </span>
                                </p>
                            @endif

                            <div class="mt-3 flex flex-wrap items-center gap-2" data-testid="block-actions-{{ $block['id'] }}">
                                @unless ($allEmpty)
                                    <button type="button" class="{{ $btnYes }}" wire:click="markBlockOk('{{ $block['id'] }}')" data-testid="ok-{{ $block['id'] }}">Klopt</button>
                                @endunless
                                <button type="button" class="{{ $allEmpty ? $btnYes : $btnOutline }}" wire:click="startEdit('{{ $block['id'] }}')" data-testid="edit-{{ $block['id'] }}">Aanpassen</button>
                            </div>
                            <div class="mt-1">
                                <button type="button" class="{{ $link }}" wire:click="skipBlock('{{ $block['id'] }}')" data-testid="skip-{{ $block['id'] }}">Overslaan</button>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            @if ($case->profile_presence->value === 'heeft_profiel' && $case->is_claimed === null)
                <button type="button" class="{{ $link }} mt-3" wire:click="markProfileNotMine" data-testid="profile-not-mine">Dit profiel is nog niet van mij</button>
            @elseif ($case->profile_presence->value === 'heeft_profiel')
                <button type="button" class="{{ $link }} mt-3" wire:click="markProfileNotMine" data-testid="profile-not-mine">Dit profiel is nog niet van mij</button>
            @endif

            <button
                type="button"
                wire:click="goAgreement"
                @disabled(! $allDecided)
                class="{{ $btnPrimary }} mt-5"
                data-testid="review-ready"
            >Klaar</button>
            @unless ($allDecided)
                <p class="mt-2 text-sm text-[#5e6862]" data-testid="review-ready-hint">Tik eerst bij elk blok op Klopt, Aanpassen of Overslaan.</p>
            @endunless
            @include('livewire.customer.partials.profielbeheer-calm-help')
        </section>
    @endif

    @if ($screen === 'agreement')
        <section class="rounded-2xl border border-[#dde2da] bg-white p-5 shadow-sm" data-testid="screen-agreement" data-trial-months="{{ $trialMonths }}" data-terms-only="{{ $termsOnly ? '1' : '0' }}">
            <h1 class="text-xl font-bold tracking-tight">Bijna klaar</h1>
            @if ($termsOnly)
                <p class="mt-3 text-sm leading-relaxed text-[#414b45]" data-testid="agreement-copy-terms-only">
                    Het is €{{ $offer['monthly_price_excl_btw'] }} per maand excl. btw: de oprichtersprijs voor de eerste {{ $offer['founder_limit'] }} {{ $case->entry === \App\Domains\Profielbeheer\Enums\EntryChannel::Website ? 'bedrijven' : 'schilders' }} (wie later instapt betaalt €{{ $offer['regular_monthly_price_excl_btw'] }} per maand excl. btw). Je krijgt elke maand een factuur per mail. Opzeggen kan per maand.
                </p>
            @elseif ($hasTrial)
                <p class="mt-3 text-sm leading-relaxed text-[#414b45]" data-testid="agreement-copy-trial">
                    Je krijgt {{ $trialMonths }} {{ $trialMonths === 1 ? 'maand' : 'maanden' }} gratis. Daarna kies jij of je doorgaat voor €{{ $offer['monthly_price_excl_btw'] }} per maand excl. btw: de oprichtersprijs voor de eerste {{ $offer['founder_limit'] }} {{ $case->entry === \App\Domains\Profielbeheer\Enums\EntryChannel::Website ? 'bedrijven' : 'schilders' }} (wie later instapt betaalt €{{ $offer['regular_monthly_price_excl_btw'] }} per maand excl. btw). Je krijgt dan elke maand een factuur per mail. Doe je niets, dan stopt het en betaal je niets. Opzeggen kan per maand.
                </p>
            @else
                <p class="mt-3 text-sm leading-relaxed text-[#414b45]" data-testid="agreement-copy-no-trial">
                    Het is €{{ $offer['monthly_price_excl_btw'] }} per maand excl. btw: de oprichtersprijs voor de eerste {{ $offer['founder_limit'] }} {{ $case->entry === \App\Domains\Profielbeheer\Enums\EntryChannel::Website ? 'bedrijven' : 'schilders' }} (wie later instapt betaalt €{{ $offer['regular_monthly_price_excl_btw'] }} per maand excl. btw). Je krijgt elke maand een factuur per mail. Opzeggen kan per maand.
                </p>
            @endif
            <label class="mt-4 flex min-h-11 items-start gap-3 text-sm">
                <input type="checkbox" wire:model.live="termsAccepted" class="mt-1 rounded border-[#dde2da] text-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]" data-testid="terms-checkbox">
                <span>Ik ga akkoord met de <a href="{{ $termsUrl }}" target="_blank" rel="noopener" class="underline">algemene voorwaarden</a>.</span>
            </label>
            @error('termsAccepted')
                <p class="mt-2 flex min-h-11 items-center gap-2 text-sm text-[#8a1f1f]" role="alert" data-testid="terms-error">
                    <span aria-hidden="true">!</span>
                    <span>{{ $message }}</span>
                </p>
            @enderror
            @if ($hasTrial && ! $termsOnly)
                <button type="button" wire:click="acceptOffer" class="{{ $btnPrimary }} mt-4" data-testid="accept-offer">
                    @if ($trialMonths === 2)
                        Ja, start mijn twee gratis maanden
                    @elseif ($trialMonths === 1)
                        Ja, start mijn gratis maand
                    @else
                        Ja, start mijn {{ $trialMonths }} gratis maanden
                    @endif
                </button>
            @else
                <button type="button" wire:click="acceptOffer" class="{{ $btnPrimary }} mt-4" data-testid="accept-offer">Ja, start mijn abonnement</button>
            @endif
            @include('livewire.customer.partials.profielbeheer-calm-help')
        </section>
    @endif

    @if ($screen === 'done')
        <section class="rounded-2xl border border-[#dde2da] bg-white p-5 shadow-sm" data-testid="screen-done">
            <h1 class="text-xl font-bold tracking-tight">Gelukt, bedankt</h1>
            <p class="mt-3 text-sm leading-relaxed text-[#414b45]" data-testid="done-copy">
                {{ $doneCopy }}
            </p>
            @if ($accessDone)
                <button type="button" wire:click="openPhotos" class="{{ $btnPrimary }} mt-4" data-testid="goto-photos">Verder naar foto’s</button>
            @elseif ($case->profile_presence->value !== 'onbekend')
                <button type="button" wire:click="openAccess" class="{{ $btnPrimary }} mt-4" data-testid="goto-access">Laat zien hoe</button>
            @endif
            @include('livewire.customer.partials.profielbeheer-calm-help')
        </section>
    @endif

    @if ($screen === 'access')
        <section
            class="rounded-2xl border border-[#dde2da] bg-white p-5 shadow-sm"
            data-testid="screen-access"
            id="toegang"
            data-presence="{{ $case->profile_presence->value }}"
            data-customer-idle="{{ ! empty($instructions['customer_idle']) ? '1' : '0' }}"
            x-data="{ copiedFlash: '', copiedTimer: null, fallbackOpen: false }"
        >
            <h1 class="text-xl font-bold tracking-tight">{{ $instructions['title'] }}</h1>
            <p class="mt-3 text-base leading-relaxed text-[#414b45]">{{ $instructions['intro'] }}</p>

            @if ($case->profile_presence->value === 'onbekend')
                @include('livewire.customer.partials.profielbeheer-calm-help')
            @else


            @if (! empty($instructions['manager_role_note']))
                <p class="mt-2 text-base leading-relaxed text-[#414b45]" data-testid="manager-role-note">{{ $instructions['manager_role_note'] }}</p>
            @endif

            @if (! empty($instructions['show_create_consent']))
                <div class="mt-4 rounded-xl bg-[#f7f8f6] p-4" data-testid="agency-create-consent">
                    <label class="flex min-h-11 cursor-pointer items-start gap-3 text-base text-[#18201d]" data-testid="agency-create-consent-label">
                        <input
                            type="checkbox"
                            id="agency-create-consent-checkbox"
                            wire:model.live="agencyCreateConsent"
                            class="mt-1 h-5 w-5 shrink-0 rounded border-[#dde2da] text-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                            data-testid="agency-create-consent-checkbox"
                        >
                        <span>{{ $instructions['create_consent_text'] }}</span>
                    </label>
                    @error('agencyCreateConsent')
                        <p class="mt-2 flex min-h-11 items-center gap-2 text-sm text-[#8a1f1f]" role="alert" data-testid="agency-create-consent-error">
                            <span aria-hidden="true">!</span>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                    <button
                        type="button"
                        wire:click="confirmAgencyCreate"
                        class="{{ $btnPrimary }} mt-3"
                        data-testid="confirm-agency-create"
                    >{{ $instructions['create_consent_label'] ?? 'Ja, maak mijn Google-profiel aan' }}</button>
                </div>
            @endif

            @if ($instructions['primary']['title'] !== '' || $instructions['primary']['body'] !== '' || ! empty($instructions['primary']['steps']))
                <div class="mt-4 rounded-xl bg-[#f7f8f6] p-4" data-testid="access-primary">
                    @if ($instructions['primary']['title'] !== '')
                        <h2 class="text-base font-semibold">{{ $instructions['primary']['title'] }}</h2>
                    @endif
                    @if ($instructions['primary']['body'] !== '')
                        <p class="mt-1 text-base text-[#414b45]">{{ $instructions['primary']['body'] }}</p>
                    @endif
                    @if (! empty($instructions['primary']['steps']))
                        <ol class="mt-3 list-decimal space-y-2 pl-5 text-base text-[#18201d]">
                            @foreach ($instructions['primary']['steps'] as $step)
                                <li class="min-h-11 leading-snug">{{ $step }}</li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            @endif

            @if (! empty($instructions['verification_video']))
                <div class="mt-4 rounded-xl bg-[#f7f8f6] p-4" data-testid="verification-video">
                    <h2 class="text-base font-semibold">{{ $instructions['verification_video']['title'] }}</h2>
                    <ol class="mt-3 list-[lower-alpha] space-y-2 pl-5 text-base text-[#18201d]" data-testid="verification-video-steps">
                        @foreach ($instructions['verification_video']['steps'] as $step)
                            <li class="min-h-11 leading-snug">{{ $step }}</li>
                        @endforeach
                    </ol>
                    <p class="mt-3">
                        <a
                            href="{{ $instructions['verification_video']['help_url'] }}"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex min-h-11 items-center text-sm font-medium text-[var(--tenant-primary)] underline decoration-[var(--tenant-primary)]/40 underline-offset-2"
                            data-testid="verification-video-help"
                        >{{ $instructions['verification_video']['help_label'] }}</a>
                    </p>
                </div>
            @endif

            @if ($instructions['fallback'])
                <details
                    class="mt-4 rounded-xl border border-[#dde2da] p-4"
                    data-testid="access-fallback"
                    x-bind:open="fallbackOpen"
                    x-on:toggle="fallbackOpen = $el.open"
                >
                    <summary class="min-h-11 cursor-pointer text-base font-semibold">{{ $instructions['fallback']['title'] }}</summary>
                    <ol class="mt-3 list-decimal space-y-2 pl-5 text-base">
                        @foreach ($instructions['fallback']['steps'] as $step)
                            <li class="min-h-11 leading-snug">{{ $step }}</li>
                        @endforeach
                    </ol>
                    <button
                        type="button"
                        class="{{ $btnOutline }} mt-3"
                        x-on:click.stop="
                            navigator.clipboard.writeText(@js($managerEmail));
                            copiedFlash = '✓ Gekopieerd: ' + @js($managerEmail);
                            clearTimeout(copiedTimer);
                            copiedTimer = setTimeout(() => copiedFlash = '', 3000);
                            fallbackOpen = true;
                        "
                        data-testid="copy-manager-email"
                    >Kopieer e-mailadres</button>
                    <p
                        class="mt-2 flex min-h-11 items-center text-sm font-medium text-[#1f6b4a]"
                        x-show="copiedFlash !== ''"
                        x-cloak
                        x-text="copiedFlash"
                        role="status"
                        aria-live="polite"
                        data-testid="copy-flash"
                    ></p>
                </details>
            @elseif ($case->profile_presence->value !== 'geen_profiel' && $case->profile_presence->value !== 'onbekend')
                <button
                    type="button"
                    class="{{ $btnOutline }} mt-3"
                    x-on:click="
                        navigator.clipboard.writeText(@js($managerEmail));
                        copiedFlash = '✓ Gekopieerd: ' + @js($managerEmail);
                        clearTimeout(copiedTimer);
                        copiedTimer = setTimeout(() => copiedFlash = '', 3000);
                    "
                    data-testid="copy-manager-email"
                >Kopieer e-mailadres</button>
                <p
                    class="mt-2 flex min-h-11 items-center text-sm font-medium text-[#1f6b4a]"
                    x-show="copiedFlash !== ''"
                    x-cloak
                    x-text="copiedFlash"
                    role="status"
                    aria-live="polite"
                    data-testid="copy-flash"
                ></p>
            @endif

            @if (! empty($instructions['show_access_status']) && empty($instructions['show_create_consent']))
                <p class="mt-4 flex min-h-11 items-center gap-2 text-base font-medium {{ $gbpReceived ? 'text-[#1f6b4a]' : 'text-[#5e6862]' }}" data-testid="access-status-gbp">
                    <span aria-hidden="true">{{ $gbpReceived ? '✓' : '○' }}</span>
                    <span>{{ $gbpReceived ? 'Gelukt, ik heb toegang' : ($accessStatus['gbp']['label'] ?? 'Nog niet binnen') }}</span>
                </p>
            @endif

            @if (! $gbpReceived && ! empty($instructions['waiting_message']))
                <p class="mt-2 text-base leading-relaxed text-[#414b45]" data-testid="access-waiting-message">{{ $instructions['waiting_message'] }}</p>
            @endif

            @if ($instructions['success'] !== '')
                <p class="mt-2 text-base text-[#414b45]">{{ $instructions['success'] }}</p>
            @endif

            @if ($instructions['verification_note'])
                <p class="mt-3 text-base text-[#5e6862]" data-testid="verification-note">{{ $instructions['verification_note'] }}</p>
            @endif

            @if (! empty($instructions['closing_message']))
                <p class="mt-4 text-base leading-relaxed text-[#414b45]" data-testid="access-closing-message">{{ $instructions['closing_message'] }}</p>
            @endif

            @if ($case->profile_presence->value === 'heeft_profiel')
                <button type="button" class="{{ $link }} mt-3" wire:click="markProfileNotMine" data-testid="profile-not-mine">Dit profiel is nog niet van mij</button>
            @endif

            @if ($case->profile_presence->value !== 'geen_profiel')
                <div class="mt-4 space-y-2" data-testid="toevoegen-missing">
                    <p class="text-base text-[#414b45]">
                        Zie je ‘Toevoegen’ niet? Tik onderaan op «Lukt het niet?».
                    </p>
                    @if (! empty($instructions['toevoegen_help_url']))
                        <p>
                            <a
                                href="{{ $instructions['toevoegen_help_url'] }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex min-h-11 items-center text-sm font-medium text-[var(--tenant-primary)] underline decoration-[var(--tenant-primary)]/40 underline-offset-2"
                                data-testid="toevoegen-help-link"
                            >{{ $instructions['toevoegen_help_label'] ?? 'Zo voeg je iemand toe' }}</a>
                        </p>
                    @endif
                </div>
            @endif

            @if ($gbpReceived)
                <button type="button" wire:click="openPhotos" class="{{ $btnPrimary }} mt-4" data-testid="goto-photos">Verder naar foto’s</button>
            @endif
            @include('livewire.customer.partials.profielbeheer-calm-help')
            @endif
        </section>
    @endif

    @if ($screen === 'photos')
        <section class="rounded-2xl border border-[#dde2da] bg-white p-5 shadow-sm" data-testid="screen-photos" id="fotos">
            <h1 class="text-xl font-bold tracking-tight">Stuur je foto’s</h1>
            @if ($photosSent)
                <p class="mt-3 flex min-h-11 items-center gap-2 text-sm font-medium text-[#1f6b4a]" data-testid="photos-received">
                    <span aria-hidden="true">✓</span>
                    <span>Ontvangen, bedankt. Ik maak er je eerste bericht van en laat je weten wanneer het op je profiel staat.</span>
                </p>
            @else
                <p class="mt-3 text-sm text-[#414b45]">Kies de foto’s van je telefoon of computer. Je kunt er meerdere tegelijk kiezen.</p>
                @if ($isSchildersProfiel ?? false)
                    <p class="mt-2 text-sm text-[#414b45]" data-testid="photos-optional">Foto’s zijn welkom, maar niet nodig. Zonder foto’s begin ik met berichten zonder foto.</p>
                @endif
                <label class="{{ $btnPrimary }} mt-4 cursor-pointer" data-testid="photo-choose-label">
                    <span>Foto’s kiezen</span>
                    <input type="file" wire:model="photoUploads" multiple accept="image/*" class="sr-only" data-testid="photo-input">
                </label>
                <div wire:loading wire:target="photoUploads" class="mt-2 text-sm text-[#5e6862]">Bezig met laden…</div>
                @if (count($photoUploads) > 0)
                    <p class="mt-2 text-sm text-[#5e6862]">{{ count($photoUploads) }} foto{{ count($photoUploads) === 1 ? '' : '’s' }} gekozen</p>
                    <button type="button" wire:click="sendPhotos" class="{{ $btnPrimary }} mt-3" data-testid="send-photos">Versturen</button>
                @endif
                <a
                    href="{{ $whatsappUrl }}?text={{ urlencode('Hoi Joris, hierbij foto\'s van een klus van '.$case->company_name.'.') }}"
                    class="{{ $link }} mt-3"
                    data-testid="whatsapp-photos"
                    target="_blank"
                    rel="noopener"
                >Liever via WhatsApp?</a>
            @endif
            @include('livewire.customer.partials.profielbeheer-calm-help')
        </section>
    @endif

    <p class="pt-2 text-center text-sm" data-testid="call-footer">
        <a href="tel:{{ $phoneTel }}" class="{{ $link }}" data-testid="footer-phone">{{ $phone }}</a>
    </p>

    @include('livewire.customer.partials.profielbeheer-help-bar')
</div>

@script
<script>
    let helpTimer = null;
    let helpBarObserver = null;

    const readStuckMs = () => {
        const root = document.querySelector('[data-testid=profielbeheer-flow]');
        const fromDom = Number(root?.getAttribute('data-help-stuck-ms') || 0);
        if (fromDom > 0) {
            return fromDom;
        }
        const fromWire = Number($wire.helpStuckMs || 0);

        return fromWire > 0 ? fromWire : 90000;
    };

    const startHelpTimer = () => {
        clearTimeout(helpTimer);
        const ms = readStuckMs();
        helpTimer = setTimeout(() => {
            $wire.openHelpFromTimer();
        }, ms);
    };

    const setHelpBarPadding = (heightPx) => {
        const page = document.getElementById('profielbeheer-page');
        if (! page) {
            return;
        }
        page.style.setProperty('--help-bar-h', `${Math.max(0, Math.ceil(heightPx))}px`);
    };

    const helpBarVisible = (panel) => {
        if (! panel) {
            return false;
        }
        // position:fixed → offsetParent is often null; use computed style instead.
        const style = window.getComputedStyle(panel);
        if (style.display === 'none' || style.visibility === 'hidden') {
            return false;
        }

        return panel.getBoundingClientRect().height > 0;
    };

    const syncHelpBarObserver = () => {
        if (helpBarObserver) {
            helpBarObserver.disconnect();
            helpBarObserver = null;
        }
        const panel = document.getElementById('profielbeheer-help-bar');
        if (! helpBarVisible(panel)) {
            setHelpBarPadding(0);

            return;
        }
        setHelpBarPadding(panel.getBoundingClientRect().height);
        helpBarObserver = new ResizeObserver(() => {
            if (! helpBarVisible(panel)) {
                setHelpBarPadding(0);

                return;
            }
            setHelpBarPadding(panel.getBoundingClientRect().height);
        });
        helpBarObserver.observe(panel);
    };

    const onCustomerTick = () => {
        startHelpTimer();
    };

    startHelpTimer();
    syncHelpBarObserver();
    document.addEventListener('alpine:initialized', () => {
        queueMicrotask(() => {
            requestAnimationFrame(() => syncHelpBarObserver());
        });
    });
    document.addEventListener('pointerdown', onCustomerTick);
    document.addEventListener('keydown', onCustomerTick);

    $wire.$watch('helpOpen', (open) => {
        // Wait for Livewire morph to insert/remove the fixed bar before measuring.
        queueMicrotask(() => {
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    syncHelpBarObserver();
                    if (open) {
                        const panel = document.querySelector('[data-testid=help-panel]');
                        if (panel) {
                            panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        }
                    }
                });
            });
        });
    });

    document.addEventListener('livewire:morph.updated', () => {
        queueMicrotask(() => {
            requestAnimationFrame(() => {
                startHelpTimer();
                syncHelpBarObserver();
            });
        });
    });

    // Re-arm after Livewire morph so access gets 180s (not the previous screen's 90s).
    $wire.$watch('helpStuckMs', () => {
        queueMicrotask(() => {
            requestAnimationFrame(() => startHelpTimer());
        });
    });

    $wire.$watch('screen', () => {
        queueMicrotask(() => {
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    startHelpTimer();
                    syncHelpBarObserver();
                });
            });
        });
    });

    document.addEventListener('focusin', () => queueMicrotask(syncHelpBarObserver));
    document.addEventListener('focusout', () => queueMicrotask(syncHelpBarObserver));

    let accessPoll = null;
    const syncAccessPoll = () => {
        if (accessPoll) {
            clearInterval(accessPoll);
            accessPoll = null;
        }
        if ($wire.screen === 'access') {
            accessPoll = setInterval(() => {
                if (document.visibilityState === 'visible') {
                    $wire.$refresh();
                }
            }, 15000);
        }
    };
    syncAccessPoll();
    $wire.$watch('screen', () => syncAccessPoll());

    $wire.on('focus-agency-create-consent', () => {
        queueMicrotask(() => {
            const el = document.getElementById('agency-create-consent-checkbox')
                || document.querySelector('[data-testid="agency-create-consent-checkbox"]');
            if (! el) {
                return;
            }
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            el.focus({ preventScroll: true });
        });
    });
</script>
@endscript
