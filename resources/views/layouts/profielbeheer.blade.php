<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Profielbeheer · JP Web Creation</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-[100svh] bg-[#eef1ec] font-sans text-[#18201d] antialiased" style="--tenant-primary: #1f6b4a; --tenant-accent: #c45c26; --tenant-on-primary: #ffffff;">
    <div class="mx-auto flex min-h-[100svh] w-full max-w-lg flex-col px-4 pb-10 pt-6">
        <header class="mb-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-[var(--tenant-accent)]">Profielbeheer</p>
            <p class="mt-1 text-sm text-[#5e6862]">JP Web Creation</p>
        </header>
        {{ $slot }}
    </div>
    @livewireScripts
</body>
</html>
