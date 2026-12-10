<div
    class="space-y-5"
    data-testid="profielbeheer-flow"
    data-screen="{{ $screen }}"
    @if ($screen === 'access')
        wire:poll.5s="$refresh"
    @endif
>
    @php
        $btnPrimary = 'inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-[var(--tenant-primary)] px-4 text-base font-semibold text-[var(--tenant-on-primary)] disabled:cursor-not-allowed disabled:opacity-40';
        $btnOutline = 'inline-flex min-h-11 items-center justify-center rounded-xl border border-[#18201d] bg-white px-4 text-sm font-semibold text-[#18201d]';
        $btnFilled = 'inline-flex min-h-11 items-center justify-center rounded-xl bg-[#18201d] px-4 text-sm font-semibold text-white';
        $link = 'inline-flex min-h-11 items-center text-sm font-medium text-[var(--tenant-primary)] underline decoration-[var(--tenant-primary)]/40 underline-offset-2';
    @endphp

    @if ($screen === 'website')
        <section class="rounded-2xl border border-[#dde2da] bg-white p-5 shadow-sm" data-testid="screen-website">
            <h1 class="text-xl font-bold tracking-tight">Heb je een website?</h1>
            <p class="mt-2 text-sm text-[#5e6862]">Ik heb dit adres gevonden. Klopt het?</p>
            <label class="mt-4 block text-sm font-medium" for="websiteUrl">Website</label>
            <input id="websiteUrl" type="url" wire:model="websiteUrl" class="mt-1 block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm focus:border-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]" data-testid="website-url">
            <button type="button" wire:click="confirmWebsite" class="{{ $btnPrimary }} mt-4" data-testid="confirm-website">Ja, dit is mijn website</button>
            <button type="button" wire:click="skipWebsite" class="{{ $link }} mt-2" data-testid="skip-website">Ik heb geen website</button>
            <button type="button" wire:click="toggleCallback" class="{{ $link }} mt-3" data-testid="lukt-het-niet">Lukt het niet?</button>
        </section>
    @endif

    @if ($screen === 'no_website')
        <section class="rounded-2xl border border-[#dde2da] bg-white p-5 shadow-sm" data-testid="screen-no-website">
            <h1 class="text-xl font-bold tracking-tight">Vertel kort wat je doet</h1>
            <p class="mt-2 text-sm text-[#5e6862]">Alles mag je overslaan. Ik vul het later aan.</p>
            <label class="mt-4 block text-sm font-medium" for="servicesText">Wat je doet</label>
            <textarea id="servicesText" rows="3" wire:model="servicesText" class="mt-1 block w-full rounded-xl border-[#dde2da] shadow-sm" data-testid="services-text"></textarea>
            <label class="mt-3 block text-sm font-medium" for="workAreaText">Waar je werkt</label>
            <input id="workAreaText" type="text" wire:model="workAreaText" class="mt-1 block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm">
            <label class="mt-3 block text-sm font-medium" for="specialitiesText">Specialiteiten (mag leeg)</label>
            <input id="specialitiesText" type="text" wire:model="specialitiesText" class="mt-1 block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm">
            <button type="button" wire:click="saveNoWebsite" class="{{ $btnPrimary }} mt-4" data-testid="save-no-website">Verder</button>
            <button type="button" wire:click="skipNoWebsite" class="{{ $link }} mt-2" data-testid="skip-no-website">Overslaan, dat vul ik later aan</button>
            <button type="button" wire:click="toggleCallback" class="{{ $link }} mt-3" data-testid="lukt-het-niet">Lukt het niet?</button>
        </section>
    @endif

    @if ($screen === 'review')
        <section data-testid="screen-review">
            <h1 class="text-xl font-bold tracking-tight">Klopt dit?</h1>
            <p class="mt-2 text-sm text-[#5e6862]">Dit heb ik gevonden. Tik per blok op Klopt of Aanpassen.</p>

            @error('blocks')
                <p class="mt-3 flex min-h-11 items-center gap-2 rounded-xl border border-[#d7c48a] bg-[#fff8e1] px-3 text-sm text-[#3d3420]" role="alert" data-testid="review-error">
                    <span aria-hidden="true">!</span>
                    <span>{{ $message }}</span>
                </p>
            @enderror

            <div class="mt-4 space-y-3">
                @foreach ($blocks as $block)
                    <article class="rounded-2xl border border-[#dde2da] bg-white p-4 shadow-sm" data-testid="block-{{ $block['id'] }}" wire:key="block-{{ $block['id'] }}">
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="text-base font-semibold">{{ $block['title'] }}</h2>
                            <span class="shrink-0 text-xs text-[#5e6862]">{{ $block['source_label'] }}</span>
                        </div>

                        @if ($editingBlock === $block['id'])
                            <div class="mt-3 space-y-3">
                                @foreach ($block['fields'] as $field)
                                    <div>
                                        <label class="text-sm text-[#5e6862]" for="edit-{{ $field['key'] }}">{{ $field['label'] }}</label>
                                        <input id="edit-{{ $field['key'] }}" type="text" wire:model="editValues.{{ $field['key'] }}" class="mt-1 block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm">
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
                                                Dit kon ik niet vinden. Vul het in, of sla het over.
                                            @else
                                                {{ $field['value'] }}
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>

                            @if (($blockDecisions[$block['id']] ?? null) === 'ok' || ($blockDecisions[$block['id']] ?? null) === 'edited' || ($blockDecisions[$block['id']] ?? null) === 'skipped')
                                <p class="mt-3 flex min-h-11 items-center gap-2 text-sm font-medium text-[#1f6b4a]" data-testid="decision-{{ $block['id'] }}">
                                    <span aria-hidden="true">✓</span>
                                    <span>
                                        @if (($blockDecisions[$block['id']] ?? null) === 'skipped')
                                            Overgeslagen
                                        @elseif (($blockDecisions[$block['id']] ?? null) === 'edited')
                                            Aangepast
                                        @else
                                            Klopt
                                        @endif
                                    </span>
                                </p>
                            @endif

                            <div class="mt-3 flex flex-wrap gap-2">
                                <button type="button" class="{{ $btnFilled }}" wire:click="markBlockOk('{{ $block['id'] }}')" data-testid="ok-{{ $block['id'] }}">Klopt</button>
                                <button type="button" class="{{ $btnOutline }}" wire:click="startEdit('{{ $block['id'] }}')" data-testid="edit-{{ $block['id'] }}">Aanpassen</button>
                            </div>
                            @if (collect($block['fields'])->contains(fn ($f) => $f['empty']))
                                <button type="button" class="{{ $link }} mt-1" wire:click="skipBlock('{{ $block['id'] }}')" data-testid="skip-{{ $block['id'] }}">Overslaan</button>
                            @endif
                        @endif
                    </article>
                @endforeach
            </div>

            @if ($case->profile_presence->value === 'heeft_profiel' && $case->is_claimed === null)
                <button type="button" class="{{ $link }} mt-3" wire:click="markProfileNotMine" data-testid="profile-not-mine">Dit profiel is nog niet van mij</button>
            @endif

            <button
                type="button"
                wire:click="goAgreement"
                @disabled(! $allDecided)
                class="{{ $btnPrimary }} mt-5"
                data-testid="review-ready"
            >Klaar</button>
            <button type="button" wire:click="toggleCallback" class="{{ $link }} mt-3" data-testid="lukt-het-niet">Lukt het niet?</button>
        </section>
    @endif

    @if ($screen === 'agreement')
        <section class="rounded-2xl border border-[#dde2da] bg-white p-5 shadow-sm" data-testid="screen-agreement" data-trial-months="{{ $trialMonths }}" data-terms-only="{{ $termsOnly ? '1' : '0' }}">
            <h1 class="text-xl font-bold tracking-tight">Bijna klaar</h1>
            @if ($termsOnly)
                <p class="mt-3 text-sm leading-relaxed text-[#414b45]" data-testid="agreement-copy-terms-only">
                    Het is €{{ $offer['monthly_price_excl_btw'] }} per maand excl. btw. Je krijgt elke maand een factuur. Opzeggen kan per maand.
                </p>
            @elseif ($hasTrial)
                <p class="mt-3 text-sm leading-relaxed text-[#414b45]" data-testid="agreement-copy-trial">
                    Je krijgt {{ $trialMonths }} {{ $trialMonths === 1 ? 'maand' : 'maanden' }} gratis. Daarna kies jij of je doorgaat voor €{{ $offer['monthly_price_excl_btw'] }} per maand excl. btw. Je krijgt dan elke maand een factuur. Doe je niets, dan stopt het en betaal je niets. Opzeggen kan per maand.
                </p>
            @else
                <p class="mt-3 text-sm leading-relaxed text-[#414b45]" data-testid="agreement-copy-no-trial">
                    Het is €{{ $offer['monthly_price_excl_btw'] }} per maand excl. btw. Je krijgt elke maand een factuur. Opzeggen kan per maand.
                </p>
            @endif
            <label class="mt-4 flex min-h-11 items-start gap-3 text-sm">
                <input type="checkbox" wire:model.live="termsAccepted" class="mt-1 rounded border-[#dde2da] text-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]" data-testid="terms-checkbox">
                <span>Ik ga akkoord met de <a href="{{ $termsUrl }}" target="_blank" rel="noopener" class="underline">algemene voorwaarden</a>.</span>
            </label>
            @error('termsAccepted')
                <p class="mt-2 text-sm text-[#8a1f1f]" role="alert">{{ $message }}</p>
            @enderror
            @if ($termsOnly)
                <button type="button" wire:click="acceptOffer" class="{{ $btnPrimary }} mt-4" data-testid="accept-offer">Klopt, ga verder</button>
            @elseif ($hasTrial)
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
                <button type="button" wire:click="acceptOffer" class="{{ $btnPrimary }} mt-4" data-testid="accept-offer">Ja, ik doe mee</button>
            @endif
            <button type="button" wire:click="toggleCallback" class="{{ $link }} mt-3" data-testid="lukt-het-niet">Lukt het niet?</button>
        </section>
    @endif

    @if ($screen === 'done')
        <section class="rounded-2xl border border-[#dde2da] bg-white p-5 shadow-sm" data-testid="screen-done">
            <h1 class="text-xl font-bold tracking-tight">Gelukt, bedankt</h1>
            <p class="mt-3 text-sm leading-relaxed text-[#414b45]" data-testid="done-copy">
                Ik heb je gegevens. De volgende stap is mij toegang geven tot je Google-profiel.
            </p>
            <button type="button" wire:click="openAccess" class="{{ $btnPrimary }} mt-4" data-testid="goto-access">Laat zien hoe</button>
            <button type="button" wire:click="toggleCallback" class="{{ $link }} mt-3" data-testid="lukt-het-niet">Lukt het niet?</button>
        </section>
    @endif

    @if ($screen === 'access')
        <section
            class="rounded-2xl border border-[#dde2da] bg-white p-5 shadow-sm"
            data-testid="screen-access"
            id="toegang"
            x-data="{ copiedFlash: '', copiedTimer: null }"
        >
            <h1 class="text-xl font-bold tracking-tight">{{ $instructions['title'] }}</h1>
            <p class="mt-3 text-base leading-relaxed text-[#414b45]">{{ $instructions['intro'] }}</p>

            @if (! empty($instructions['manager_role_note']))
                <p class="mt-2 text-base leading-relaxed text-[#414b45]" data-testid="manager-role-note">{{ $instructions['manager_role_note'] }}</p>
            @endif

            @if (! empty($instructions['show_top_callback']))
                <div class="mt-4 rounded-xl border border-[#dde2da] p-4" data-testid="access-top-callback">
                    <p class="text-base font-semibold text-[#18201d]">Liever dat ik het met je doe?</p>
                    <button
                        type="button"
                        wire:click="toggleCallback"
                        class="{{ $btnOutline }} mt-3 w-full sm:w-auto"
                        data-testid="bel-mij-terug-top"
                    >Bel mij terug</button>
                    <p class="mt-2 text-base text-[#414b45]">
                        of bel direct:
                        <a href="tel:{{ $phoneTel }}" class="font-semibold text-[var(--tenant-primary)] underline underline-offset-2" data-testid="access-top-phone">{{ $phone }}</a>
                    </p>
                </div>
            @endif

            @if (! empty($instructions['show_create_consent']))
                <button
                    type="button"
                    wire:click="confirmAgencyCreate"
                    class="{{ $btnPrimary }} mt-4"
                    data-testid="confirm-agency-create"
                >{{ $instructions['create_consent_label'] ?? 'Ja, maak mijn profiel aan' }}</button>
            @endif

            <div class="mt-4 rounded-xl bg-[#f7f8f6] p-4" data-testid="access-primary">
                <h2 class="text-base font-semibold">{{ $instructions['primary']['title'] }}</h2>
                <p class="mt-1 text-base text-[#414b45]">{{ $instructions['primary']['body'] }}</p>
                @if (! empty($instructions['primary']['steps']))
                    <ol class="mt-3 list-decimal space-y-2 pl-5 text-base text-[#18201d]">
                        @foreach ($instructions['primary']['steps'] as $step)
                            <li class="min-h-11 leading-snug">{{ $step }}</li>
                        @endforeach
                    </ol>
                @endif
            </div>

            @if ($instructions['fallback'])
                <details class="mt-4 rounded-xl border border-[#dde2da] p-4" data-testid="access-fallback">
                    <summary class="min-h-11 cursor-pointer text-base font-semibold">{{ $instructions['fallback']['title'] }}</summary>
                    <ol class="mt-3 list-decimal space-y-2 pl-5 text-base">
                        @foreach ($instructions['fallback']['steps'] as $step)
                            <li class="min-h-11 leading-snug">{{ $step }}</li>
                        @endforeach
                    </ol>
                    <button
                        type="button"
                        class="{{ $btnOutline }} mt-3"
                        x-on:click="
                            navigator.clipboard.writeText(@js($managerEmail));
                            copiedFlash = '✓ Gekopieerd: ' + @js($managerEmail);
                            clearTimeout(copiedTimer);
                            copiedTimer = setTimeout(() => copiedFlash = '', 3000);
                            $wire.copyManagerEmail()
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
            @else
                <button
                    type="button"
                    class="{{ $btnOutline }} mt-3"
                    x-on:click="
                        navigator.clipboard.writeText(@js($managerEmail));
                        copiedFlash = '✓ Gekopieerd: ' + @js($managerEmail);
                        clearTimeout(copiedTimer);
                        copiedTimer = setTimeout(() => copiedFlash = '', 3000);
                        $wire.copyManagerEmail()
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

            <p class="mt-4 flex min-h-11 items-center gap-2 text-base font-medium {{ $gbpReceived ? 'text-[#1f6b4a]' : 'text-[#5e6862]' }}" data-testid="access-status-gbp">
                <span aria-hidden="true">{{ $gbpReceived ? '✓' : '○' }}</span>
                <span>{{ $gbpReceived ? 'Gelukt, ik heb toegang' : ($accessStatus['gbp']['label'] ?? 'Nog niet binnen') }}</span>
            </p>

            @if (! $gbpReceived && ! empty($instructions['waiting_message']))
                <p class="mt-2 text-base leading-relaxed text-[#414b45]" data-testid="access-waiting-message">{{ $instructions['waiting_message'] }}</p>
            @endif

            <p class="mt-2 text-base text-[#414b45]">{{ $instructions['success'] }}</p>

            @if ($instructions['verification_note'])
                <p class="mt-3 text-base text-[#5e6862]" data-testid="verification-note">{{ $instructions['verification_note'] }}</p>
            @endif

            @php
                $visibleShots = collect($instructions['screenshots'] ?? [])
                    ->filter(fn ($shot) => is_array($shot) && filled($shot['asset_url'] ?? null))
                    ->values();
            @endphp
            @if ($visibleShots->isNotEmpty())
                <ul class="mt-4 space-y-2" data-testid="access-screenshots">
                    @foreach ($visibleShots as $shot)
                        <li wire:key="shot-{{ $shot['key'] }}">
                            <img
                                src="{{ $shot['asset_url'] }}"
                                alt="{{ $shot['label'] }}"
                                class="w-full rounded-lg border border-[#dde2da]"
                                data-access-screenshot="{{ $shot['key'] }}"
                            >
                        </li>
                    @endforeach
                </ul>
            @endif

            @if (! empty($instructions['help_url']))
                <p class="mt-3">
                    <a
                        href="{{ $instructions['help_url'] }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex min-h-11 items-center text-sm font-medium text-[var(--tenant-primary)] underline decoration-[var(--tenant-primary)]/40 underline-offset-2"
                        data-testid="google-help-link"
                    >{{ $instructions['help_label'] ?? 'Uitleg van Google' }}</a>
                </p>
            @endif

            <div class="mt-4 space-y-2" data-testid="toevoegen-missing">
                <p class="text-base text-[#414b45]">
                    Zie je ‘Toevoegen’ niet? Dan ben je misschien geen eigenaar van dit profiel. Geen probleem:
                </p>
                <button
                    type="button"
                    wire:click="toggleCallback"
                    class="{{ $btnOutline }}"
                    data-testid="toevoegen-callback"
                >Bel mij terug</button>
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

            @if ($gbpReceived)
                <button type="button" wire:click="openPhotos" class="{{ $btnPrimary }} mt-4" data-testid="goto-photos">Verder naar foto’s</button>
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
            <button type="button" wire:click="toggleCallback" class="{{ $link }} mt-3" data-testid="lukt-het-niet">Lukt het niet?</button>
        </section>
    @endif

    @if ($showCallback)
        <section class="rounded-2xl border border-[#dde2da] bg-white p-5 shadow-sm" data-testid="callback-panel">
            <h2 class="text-base font-semibold">Bel mij terug</h2>
            <p class="mt-1 text-sm text-[#5e6862]">Ik gebruik je naam en nummer uit dit formulier.</p>
            <label class="mt-3 block text-sm" for="callbackSlot">Wanneer mag ik bellen?</label>
            <select id="callbackSlot" wire:model="callbackSlot" class="mt-1 block min-h-11 w-full rounded-xl border-[#dde2da]">
                <option value="">Kies een moment</option>
                <option value="vandaag">Vandaag</option>
                <option value="morgen_ochtend">Morgen ochtend</option>
                <option value="morgen_middag">Morgen middag</option>
            </select>
            <label class="mt-3 block text-sm" for="callbackNote">Wil je iets meegeven?</label>
            <textarea id="callbackNote" wire:model="callbackNote" rows="2" class="mt-1 w-full rounded-xl border-[#dde2da]"></textarea>
            <button type="button" wire:click="submitCallback" class="{{ $btnPrimary }} mt-3" data-testid="submit-callback">Stuur belverzoek</button>
            <button type="button" wire:click="toggleCallback" class="{{ $link }} mt-1">Annuleren</button>
        </section>
    @endif

    @if ($screen !== 'access')
        <p class="pt-2 text-center text-sm" data-testid="call-footer">
            <button type="button" wire:click="toggleCallback" class="{{ $link }}" data-testid="bel-me-liever">Bel me liever</button>
            <span class="mx-2 text-[#c5ccc4]">·</span>
            <a href="tel:{{ $phoneTel }}" class="{{ $link }}" data-testid="footer-phone">{{ $phone }}</a>
        </p>
    @else
        <p class="pt-2 text-center text-sm" data-testid="call-footer">
            <a href="tel:{{ $phoneTel }}" class="{{ $link }}" data-testid="footer-phone">{{ $phone }}</a>
        </p>
    @endif
</div>
