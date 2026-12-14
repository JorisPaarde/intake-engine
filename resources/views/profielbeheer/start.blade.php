<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Start met je Google-bedrijfsprofiel · JP Web Creation</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/customer.js'])
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-[100svh] bg-[#eef1ec] font-sans text-[#18201d] antialiased" style="--tenant-primary: #1f6b4a; --tenant-accent: #c45c26; --tenant-on-primary: #ffffff;">
    <div
        id="profielbeheer-page"
        class="mx-auto flex min-h-[100svh] w-full max-w-lg flex-col px-4 pt-6 pb-10"
        data-testid="profielbeheer-start-page"
    >
        <header class="mb-5">
            <p class="text-lg font-semibold tracking-tight text-[#18201d]">Je Google-profiel</p>
            <p class="mt-1 text-sm text-[#5e6862]">JP Web Creation</p>
        </header>

        <section class="rounded-2xl border border-[#dde2da] bg-white p-5 shadow-sm" data-testid="screen-start">
            <h1 class="text-xl font-bold tracking-tight">Start met je Google-bedrijfsprofiel</h1>
            <p class="mt-3 text-sm leading-relaxed text-[#414b45]" data-testid="start-lead">
                €{{ $monthlyPrice }} per maand excl. btw: de oprichtersprijs voor de eerste {{ $founderLimit }} schilders (wie later instapt betaalt €{{ $regularMonthlyPrice }} per maand excl. btw). All-in, geen opstartkosten en maandelijks opzegbaar. Vul hieronder je gegevens in, dan controleer je direct je profiel.
            </p>

            <form method="POST" action="{{ route('profielbeheer.start.store') }}" class="mt-5 space-y-4" data-testid="start-form" novalidate>
                @csrf
                @if ($branche)
                    <input type="hidden" name="branche" value="{{ $branche }}">
                @endif

                <div>
                    <label class="block text-sm font-medium" for="company_name">Bedrijfsnaam</label>
                    <input
                        id="company_name"
                        name="company_name"
                        type="text"
                        value="{{ old('company_name') }}"
                        autocomplete="organization"
                        required
                        class="mt-1 block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm focus:border-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                        data-testid="start-company-name"
                    >
                    @error('company_name')
                        <p class="mt-2 text-sm text-[#9b2c2c]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium" for="place_or_address">Plaats of adres</label>
                    <input
                        id="place_or_address"
                        name="place_or_address"
                        type="text"
                        value="{{ old('place_or_address') }}"
                        autocomplete="address-level2"
                        required
                        placeholder="Bijvoorbeeld Haarlem of Straat 12, Haarlem"
                        class="mt-1 block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm focus:border-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                        data-testid="start-place"
                    >
                    @error('place_or_address')
                        <p class="mt-2 text-sm text-[#9b2c2c]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium" for="contact_name">Jouw naam</label>
                    <input
                        id="contact_name"
                        name="contact_name"
                        type="text"
                        value="{{ old('contact_name') }}"
                        autocomplete="name"
                        required
                        class="mt-1 block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm focus:border-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                        data-testid="start-contact-name"
                    >
                    @error('contact_name')
                        <p class="mt-2 text-sm text-[#9b2c2c]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium" for="email">E-mailadres</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        autocomplete="email"
                        required
                        class="mt-1 block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm focus:border-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                        data-testid="start-email"
                    >
                    @error('email')
                        <p class="mt-2 text-sm text-[#9b2c2c]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium" for="phone">Telefoonnummer</label>
                    <input
                        id="phone"
                        name="phone"
                        type="tel"
                        value="{{ old('phone') }}"
                        autocomplete="tel"
                        required
                        inputmode="tel"
                        class="mt-1 block min-h-11 w-full rounded-xl border-[#dde2da] shadow-sm focus:border-[var(--tenant-primary)] focus:ring-[var(--tenant-primary)]"
                        data-testid="start-phone"
                    >
                    @error('phone')
                        <p class="mt-2 text-sm text-[#9b2c2c]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-[var(--tenant-primary)] px-4 text-base font-semibold text-[var(--tenant-on-primary)]"
                    data-testid="start-submit"
                >
                    Verder
                </button>
            </form>
        </section>

        <p class="mt-6 text-center text-sm text-[#5e6862]" data-testid="start-contact">
            Vragen?
            <a href="tel:{{ $phoneTel }}" class="inline-flex min-h-11 items-center font-medium text-[var(--tenant-primary)] underline decoration-[var(--tenant-primary)]/40 underline-offset-2">
                Bel Joris op {{ $phone }}
            </a>
        </p>
    </div>
</body>
</html>
