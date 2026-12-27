<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $showingDemoIntakes ? 'Demo-opnames' : 'Opnames' }}
            </h2>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                @if ($isPublicDemo ?? false)
                    <button
                        type="button"
                        data-confirm-dialog-open="demo-restart-dialog"
                        data-testid="dashboard-restart-demo"
                        class="inline-flex items-center justify-center px-4 py-2 min-h-11 bg-white border border-gray-300 rounded-md font-semibold text-sm text-gray-800 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                    >
                        Nieuwe demo starten
                    </button>
                @endif
                @if ((! $showingDemoIntakes) || (($isPublicDemo ?? false) && ! ($demoLimitReached ?? false)))
                    <a
                        href="{{ route('intakes.create') }}"
                        data-demo-anchor="dashboard-create"
                        class="inline-flex items-center px-4 py-2 min-h-11 bg-marketing-green-dark border border-transparent rounded-md font-semibold text-sm text-white hover:bg-marketing-green focus:bg-marketing-green focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                    >
                        Nieuwe opname
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 rounded-md bg-green-50 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if (($isPublicDemo ?? false) && ($demoLimitReached ?? false))
                <div class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" data-testid="demo-limit-message" role="status">
                    <p>Je demo heeft al {{ (int) ($demoMaxIntakes ?? 3) }} opnames. Start een nieuwe demo om verder te testen.</p>
                    <button
                        type="button"
                        data-confirm-dialog-open="demo-restart-dialog"
                        class="mt-2 inline-flex items-center justify-center px-4 py-2 min-h-11 bg-marketing-green-dark border border-transparent rounded-md font-semibold text-sm text-white hover:bg-marketing-green focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                    >
                        Nieuwe demo starten
                    </button>
                </div>
            @endif

            @if ($showingDemoIntakes)
                <div class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    @if ($isSchildersDemo ?? false)
                        Demo-overzicht: Je klant vult via een link binnen of buiten, onderdelen, staat, foto's en periode in. Jij kiest daarna: offerte, extra foto of langsgaan. Data is fictief en verdwijnt na {{ max(1, (int) config('intake.demo.ttl_hours', 2)) }} uur.
                    @elseif ($isPublicDemo ?? false)
                        Demo-overzicht: je werkt als tijdelijke installateur. Data is fictief en verdwijnt na {{ max(1, (int) config('intake.demo.ttl_hours', 2)) }} uur.
                    @else
                        Demo-overzicht: je ziet alleen de tijdelijke, fictieve opname uit deze demosessie.
                    @endif
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                {{-- Mobiel: kaarten zodat status en Openen altijd zichtbaar zijn. --}}
                <ul class="divide-y divide-gray-100 sm:hidden" data-testid="dashboard-intake-cards">
                    @forelse ($intakes as $intake)
                        <li @class([
                            'px-4 py-4',
                            'bg-amber-50/70' => $intake->isAwaitingReview(),
                        ])>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-medium text-gray-900">{{ $intake->customer_name }}</p>
                                    <p class="mt-0.5 truncate text-sm text-gray-600">{{ \App\Domains\Intake\Support\DemoReadableEmail::display($intake, $intake->customer_email) }}</p>
                                    <div class="mt-2 flex flex-wrap items-center gap-2">
                                        <span @class([
                                            'inline-flex rounded px-2.5 py-0.5 text-xs font-medium',
                                            'bg-amber-100 text-amber-900' => $intake->isAwaitingReview(),
                                            'bg-gray-100 text-gray-800' => ! $intake->isAwaitingReview(),
                                        ]) data-testid="dashboard-status-badge">
                                            {{ $intake->status->label() }}
                                        </span>
                                        @if ($intake->isAwaitingReview())
                                            <span class="inline-flex rounded bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-900">
                                                Nieuw afgerond
                                            </span>
                                        @endif
                                        @if ($intake->source->dashboardBadgeLabel())
                                            <span class="inline-flex rounded bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-900" data-testid="embed-source-badge">
                                                {{ $intake->source->dashboardBadgeLabel() }}
                                            </span>
                                        @endif
                                        @if ($intake->is_demo)
                                            <span class="inline-flex rounded bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-900">
                                                Demo
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-2 text-xs text-gray-500">
                                        Klanttaak: {{ ($customerTaskStatuses[$intake->id] ?? null)['label'] ?? 'Nog niet gestart' }}
                                    </p>
                                </div>
                                <a
                                    href="{{ route('intakes.show', $intake) }}"
                                    class="inline-flex min-h-11 shrink-0 items-center rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-500"
                                    data-testid="dashboard-open-link"
                                >
                                    Openen
                                </a>
                            </div>
                        </li>
                    @empty
                        <li class="px-4 py-10 text-center text-sm text-gray-500">
                            @if ($isPublicDemo ?? false)
                                Nog geen opname. Start met <a href="{{ route('intakes.create') }}" class="font-medium text-indigo-600 hover:text-indigo-800">Nieuwe opname</a> — net als na een echte aanvraag.
                            @elseif ($showingDemoIntakes)
                                Nog geen demo-opnames. Start eerst de publieke demo vanaf de homepage.
                            @else
                                Nog geen opnames. Maak de eerste aan.
                            @endif
                        </li>
                    @endforelse
                </ul>

                <div class="hidden overflow-x-auto sm:block">
                    <table class="min-w-full divide-y divide-gray-200 text-sm" data-testid="dashboard-intake-table">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Klant</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">E-mail</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Type</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Status</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Klanttaak</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Aangemaakt</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Afgerond</th>
                                <th class="px-4 py-3 text-right font-medium text-gray-600"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($intakes as $intake)
                                <tr @class([
                                    'hover:bg-gray-50',
                                    'bg-amber-50/70' => $intake->isAwaitingReview(),
                                ])>
                                    <td class="px-4 py-3 text-gray-900">
                                        {{ $intake->customer_name }}
                                        @if ($intake->isAwaitingReview())
                                            <span class="ml-2 inline-flex rounded bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-900">
                                                Nieuw afgerond
                                            </span>
                                        @endif
                                        @if ($intake->source->dashboardBadgeLabel())
                                            <span class="ml-2 inline-flex rounded bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-900" data-testid="embed-source-badge">
                                                {{ $intake->source->dashboardBadgeLabel() }}
                                            </span>
                                        @endif
                                        @if ($intake->is_demo)
                                            <span class="ml-2 inline-flex rounded bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-900">
                                                Demo
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ \App\Domains\Intake\Support\DemoReadableEmail::display($intake, $intake->customer_email) }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $intake->templateVersion?->template?->name ?? '—' }}</td>
                                    <td class="px-4 py-3">
                                        <span @class([
                                            'inline-flex rounded px-2.5 py-0.5 text-xs font-medium',
                                            'bg-amber-100 text-amber-900' => $intake->isAwaitingReview(),
                                            'bg-gray-100 text-gray-800' => ! $intake->isAwaitingReview(),
                                        ])>
                                            {{ $intake->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ ($customerTaskStatuses[$intake->id] ?? null)['label'] ?? 'Nog niet gestart' }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $intake->created_at?->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $intake->completed_at?->timezone(config('app.timezone'))->format('d-m-Y H:i') ?? '—' }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('intakes.show', $intake) }}" class="font-medium text-indigo-600 hover:text-indigo-800">
                                            Openen
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-10 text-center text-gray-500">
                                        @if ($isPublicDemo ?? false)
                                            Nog geen opname. Start met <a href="{{ route('intakes.create') }}" class="font-medium text-indigo-600 hover:text-indigo-800">Nieuwe opname</a> — net als na een echte aanvraag.
                                        @elseif ($showingDemoIntakes)
                                            Nog geen demo-opnames. Start eerst de publieke demo vanaf de homepage.
                                        @else
                                            Nog geen opnames. Maak de eerste aan.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($intakes->hasPages())
                    <div class="border-t border-gray-100 px-4 py-3">
                        {{ $intakes->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($isPublicDemo ?? false)
        <x-confirm-dialog
            id="demo-restart-dialog"
            title="Nieuwe demo starten?"
            body="Je huidige demo wordt beëindigd. Demogegevens verdwijnen. Daarna start een schone demo."
            :action="route('demo.start', ['template' => $demoTemplateKey ?? \App\Domains\Intake\Support\SurveyTemplates::AIRCO])"
            confirm-label="Nieuwe demo starten"
        />
        <x-demo-guide
            :step="session('demo_coachmark', session('public_demo_guide_step', 'welcome'))"
            :has-intake="$publicDemoHasIntake ?? false"
        />
    @endif
</x-app-layout>
