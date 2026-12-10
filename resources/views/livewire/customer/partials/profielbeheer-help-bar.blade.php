@php
    $helpBtn = 'inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-[#18201d] bg-white px-4 text-base font-semibold text-[#18201d]';
    $helpPrimary = 'inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-[var(--tenant-primary)] px-4 text-base font-semibold text-[var(--tenant-on-primary)]';
    $beltConfirm = 'Ik bel je zo snel mogelijk terug. Ga er dan even bij je computer zitten, dan lopen we het samen door.';
@endphp

@if ($helpOpen)
    <div
        class="fixed inset-x-0 bottom-0 z-50 max-h-[40vh] overflow-y-auto border-t border-[#dde2da] bg-white shadow-[0_-8px_24px_rgba(24,32,29,0.12)]"
        data-testid="help-panel"
        data-help-screen="{{ $screen }}"
        role="region"
        aria-label="Hulp"
        id="profielbeheer-help-bar"
    >
        <div class="mx-auto w-full max-w-lg space-y-3 px-4 py-4 sm:px-5">
            <p class="text-base font-semibold text-[#18201d]" data-testid="help-heading">
                Lukt het niet? Ik help je graag.
            </p>

            @if ($callbackConfirmed)
                <p class="flex min-h-11 items-center text-sm leading-relaxed text-[#414b45]" data-testid="bel-mij-terug-confirm">
                    {{ $beltConfirm }}
                </p>
            @else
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
                            >Bel me terug</button>
                        </div>
                        @error('callback')
                            <p class="text-sm text-[#8a1f1f]" role="alert" data-testid="callback-error">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                    <button
                        type="button"
                        wire:click="toggleCallback"
                        class="{{ $helpPrimary }}"
                        data-testid="bel-me-terug"
                    >Bel me terug</button>
                @endif

                <a
                    href="{{ $helpMailto }}"
                    class="{{ $helpBtn }}"
                    data-testid="help-mailto"
                >Stuur me een mailtje</a>

                <p class="flex min-h-11 items-center text-sm text-[#5e6862]" data-testid="help-phone-line">
                    Of bel
                    <a
                        href="tel:{{ $phoneTel }}"
                        class="ml-1 inline-flex min-h-11 items-center font-semibold text-[var(--tenant-primary)] underline underline-offset-2"
                        data-testid="help-phone"
                    >{{ $phone }}</a>
                </p>
            @endif
        </div>
    </div>
@endif
