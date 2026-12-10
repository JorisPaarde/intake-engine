@php
    $helpLink = 'inline-flex min-h-11 items-center text-sm font-medium text-[var(--tenant-primary)] underline decoration-[var(--tenant-primary)]/40 underline-offset-2';
    $helpBtn = 'inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-[#18201d] bg-white px-4 text-base font-semibold text-[#18201d]';
    $helpPrimary = 'inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-[var(--tenant-primary)] px-4 text-base font-semibold text-[var(--tenant-on-primary)]';
    $beltHint = 'Ik bel je zo snel mogelijk. Ga er dan even bij je computer zitten, dan lopen we het samen door.';
    $beltConfirm = 'Ik bel je zo snel mogelijk terug. Ga er dan even bij je computer zitten, dan lopen we het samen door.';
@endphp

<div
    class="mt-4"
    data-testid="calm-help"
    data-help-open="{{ $helpOpen ? '1' : '0' }}"
    data-help-screen="{{ $screen }}"
    x-data="{ stuckMs: {{ (int) $helpStuckMs }} }"
    x-init="
        const handle = setTimeout(() => { $wire.openHelpFromTimer() }, stuckMs);
        $cleanup(() => clearTimeout(handle));
    "
>
    <button
        type="button"
        wire:click="toggleHelp"
        class="{{ $helpLink }}"
        data-testid="lukt-het-niet"
        aria-expanded="{{ $helpOpen ? 'true' : 'false' }}"
    >Lukt het niet?</button>

    @if ($helpOpen)
        <div
            class="mt-3 space-y-3 rounded-xl border border-[#dde2da] bg-white p-4"
            data-testid="help-panel"
            role="region"
            aria-label="Hulp"
        >
            @if ($callbackConfirmed)
                <p class="text-sm leading-relaxed text-[#414b45]" data-testid="bel-mij-terug-confirm">
                    {{ $beltConfirm }}
                </p>
            @else
                <a
                    href="{{ $helpMailto }}"
                    class="{{ $helpPrimary }}"
                    data-testid="help-mailto"
                >Stuur me een mailtje</a>

                @if ($showCallback)
                    <div class="space-y-2" data-testid="callback-panel">
                        <label class="block text-sm font-medium" for="callbackName">Naam</label>
                        <input
                            id="callbackName"
                            type="text"
                            wire:model="callbackName"
                            class="mt-1 block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm"
                            data-testid="callback-name"
                            autocomplete="name"
                        >
                        @error('callbackName')
                            <p class="text-sm text-[#8a1f1f]" role="alert">{{ $message }}</p>
                        @enderror

                        <label class="mt-2 block text-sm font-medium" for="callbackPhone">Telefoonnummer</label>
                        <input
                            id="callbackPhone"
                            type="tel"
                            wire:model="callbackPhone"
                            class="mt-1 block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm"
                            data-testid="callback-phone"
                            autocomplete="tel"
                            inputmode="tel"
                        >
                        @error('callbackPhone')
                            <p class="text-sm text-[#8a1f1f]" role="alert" data-testid="callback-phone-error">{{ $message }}</p>
                        @enderror

                        <div class="pt-1">
                            <button
                                type="button"
                                wire:click="submitCallback"
                                class="{{ $helpPrimary }}"
                                data-testid="submit-callback"
                            >Bel mij terug</button>
                            <p class="mt-2 text-sm leading-relaxed text-[#414b45]" data-testid="bel-mij-terug-hint">
                                {{ $beltHint }}
                            </p>
                        </div>
                        @error('callback')
                            <p class="text-sm text-[#8a1f1f]" role="alert" data-testid="callback-error">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                    <div>
                        <button
                            type="button"
                            wire:click="toggleCallback"
                            class="{{ $helpBtn }}"
                            data-testid="bel-me-terug"
                        >Bel me terug</button>
                        <p class="mt-2 text-sm leading-relaxed text-[#414b45]" data-testid="bel-mij-terug-hint">
                            {{ $beltHint }}
                        </p>
                    </div>
                @endif

                <p class="text-sm text-[#5e6862]" data-testid="help-phone-line">
                    Of bel
                    <a
                        href="tel:{{ $phoneTel }}"
                        class="font-semibold text-[var(--tenant-primary)] underline underline-offset-2"
                        data-testid="help-phone"
                    >{{ $phone }}</a>
                </p>
            @endif
        </div>
    @endif
</div>
