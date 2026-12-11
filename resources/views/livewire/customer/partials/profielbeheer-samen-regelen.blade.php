{{-- Rustige hulpoptie naast zelf-doen (Google-toegang). --}}
@php
    $samenBtn = 'inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-[#18201d] bg-white px-4 text-sm font-semibold text-[#18201d]';
    $samenPrimary = 'inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-[var(--tenant-primary)] px-4 text-sm font-semibold text-[var(--tenant-on-primary)]';
@endphp

<div
    class="mt-5 rounded-xl border border-[#dde2da] bg-[#f7f8f6] p-4"
    data-testid="samen-regelen"
    id="samen-regelen"
>
    <h2 class="text-base font-semibold leading-snug text-[#18201d]" data-testid="samen-regelen-heading">
        Liever samen regelen? In 10 minuten aan de telefoon of ik kom even langs
    </h2>
    <p class="mt-2 text-sm leading-relaxed text-[#414b45]">
        Geen haast. Kies wat voor jou fijn is; ik help je graag.
    </p>

    <div class="mt-3 grid gap-2 sm:grid-cols-3" data-testid="samen-regelen-actions">
        <a
            href="tel:{{ $phoneTel }}"
            class="{{ $samenPrimary }}"
            data-testid="samen-regelen-bel"
        >Bel {{ $phone }}</a>

        <a
            href="{{ $samenRegelenWhatsappUrl }}"
            class="{{ $samenBtn }}"
            target="_blank"
            rel="noopener"
            data-testid="samen-regelen-whatsapp"
        >WhatsApp</a>

        <button
            type="button"
            wire:click="openSamenRegelenCallback"
            class="{{ $samenBtn }}"
            data-testid="samen-regelen-terugbel"
        >Bel me terug</button>
    </div>
</div>
