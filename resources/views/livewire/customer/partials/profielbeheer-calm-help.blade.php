@php
    $helpLink = 'inline-flex min-h-11 items-center text-sm font-medium text-[var(--tenant-primary)] underline decoration-[var(--tenant-primary)]/40 underline-offset-2';
@endphp

<button
    type="button"
    wire:click="toggleHelp"
    class="{{ $helpLink }} mt-4"
    data-testid="lukt-het-niet"
    aria-expanded="{{ $helpOpen ? 'true' : 'false' }}"
>Lukt het niet?</button>
