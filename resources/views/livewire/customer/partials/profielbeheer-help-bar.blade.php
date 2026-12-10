@php
    $helpBtn = 'inline-flex min-h-11 flex-1 items-center justify-center rounded-xl border border-[#18201d] bg-white px-3 text-sm font-semibold text-[#18201d]';
    $helpPrimary = 'inline-flex min-h-11 flex-1 items-center justify-center rounded-xl bg-[var(--tenant-primary)] px-3 text-sm font-semibold text-[var(--tenant-on-primary)]';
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
        x-data="{ inputFocused: false }"
        x-on:focusin.window="inputFocused = Boolean($event.target.closest('input, textarea, select'))"
        x-on:focusout.window="
            queueMicrotask(() => {
                inputFocused = Boolean(document.activeElement && document.activeElement.closest('input, textarea, select'));
            })
        "
        x-show="! inputFocused"
        x-bind:style="inputFocused ? 'display: none' : ''"
        x-effect="
            const page = document.getElementById('profielbeheer-page');
            if (! page) return;
            if (inputFocused) {
                page.style.setProperty('--help-bar-h', '0px');
                return;
            }
            const el = document.getElementById('profielbeheer-help-bar');
            if (! el) return;
            const apply = () => {
                const h = Math.max(0, Math.ceil(el.getBoundingClientRect().height));
                page.style.setProperty('--help-bar-h', h + 'px');
            };
            apply();
            const ro = new ResizeObserver(apply);
            ro.observe(el);
            return () => {
                ro.disconnect();
                page.style.setProperty('--help-bar-h', '0px');
            };
        "
    >
        <div class="mx-auto w-full max-w-lg px-4 py-2.5 sm:px-5">
            <div class="flex items-center justify-between gap-2">
                <p class="flex-1 text-sm font-semibold leading-snug text-[#18201d]" data-testid="help-heading">
                    Lukt het niet? Ik help je graag.
                </p>
                <button
                    type="button"
                    wire:click="toggleHelp"
                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-2xl leading-none text-[#5e6862] hover:bg-[#f7f8f6]"
                    data-testid="help-close"
                    aria-label="Hulp sluiten"
                >×</button>
            </div>

            @if ($callbackConfirmed)
                <p class="mt-1.5 text-sm leading-relaxed text-[#414b45]" data-testid="bel-mij-terug-confirm">
                    {{ $beltConfirm }}
                </p>
            @else
                @if ($showCallback)
                    <div class="mt-2 space-y-2" data-testid="callback-panel">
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
                                class="{{ $helpPrimary }} w-full"
                                data-testid="submit-callback"
                            >Bel me terug</button>
                        </div>
                        @error('callback')
                            <p class="text-sm text-[#8a1f1f]" role="alert" data-testid="callback-error">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                    <div class="mt-1.5 flex gap-2" data-testid="help-actions">
                        <button
                            type="button"
                            wire:click="toggleCallback"
                            class="{{ $helpPrimary }}"
                            data-testid="bel-me-terug"
                        >Bel me terug</button>
                        <a
                            href="{{ $helpMailto }}"
                            class="{{ $helpBtn }}"
                            data-testid="help-mailto"
                        >Stuur me een mailtje</a>
                    </div>
                @endif

                <p class="mt-1.5 text-sm leading-snug text-[#5e6862]" data-testid="help-phone-line">
                    Of bel
                    <a
                        href="tel:{{ $phoneTel }}"
                        class="font-semibold text-[var(--tenant-primary)] underline underline-offset-2"
                        data-testid="help-phone"
                    >{{ $phone }}</a>
                </p>
            @endif
        </div>
    </div>
@endif
