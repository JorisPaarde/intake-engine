<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Je Google-profiel · JP Web Creation</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">
    {{-- customer.js: geen Alpine.start — Livewire 3 levert de enige Alpine-instance (BL-183 r9). --}}
    @vite(['resources/css/app.css', 'resources/js/customer.js'])
    @livewireStyles
    <style>
        #profielbeheer-page {
            --help-bar-h: 0px;
            padding-bottom: calc(var(--help-bar-h) + 16px);
        }
        [x-cloak] { display: none !important; }
        ol[data-testid="verification-video-steps"] {
            list-style-type: lower-alpha;
        }
    </style>
</head>
<body class="min-h-[100svh] bg-[#eef1ec] font-sans text-[#18201d] antialiased" style="--tenant-primary: #1f6b4a; --tenant-accent: #c45c26; --tenant-on-primary: #ffffff;">
    <div
        id="profielbeheer-page"
        class="mx-auto flex min-h-[100svh] w-full max-w-lg flex-col px-4 pt-6"
        data-testid="profielbeheer-page"
    >
        <header class="mb-5">
            <p class="text-lg font-semibold tracking-tight text-[#18201d]">Je Google-profiel</p>
            <p class="mt-1 text-sm text-[#5e6862]">JP Web Creation</p>
        </header>
        {{ $slot }}
    </div>
    @livewireScripts
</body>
</html>
