<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $intake->customer_name }}</h2>
            <div class="flex items-center gap-3">
                <a href="{{ $workspaceUrl }}{{ $primaryAction['href'] }}" class="inline-flex min-h-10 items-center rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-500">Opname openen</a>
                <a href="{{ route('dashboard') }}" class="text-sm text-gray-600 hover:text-gray-900">← Overzicht</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($errors->any())
                <div id="validation-errors" role="alert" tabindex="-1" x-data x-init="$el.focus()" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" data-testid="validation-error-summary">
                    <p class="font-semibold">Opslaan is niet gelukt. Controleer je invoer.</p>
                    <ul class="mt-2 list-disc pl-5">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                    <a href="{{ ($isAircoDossier ?? true) ? '#intake-review' : '#core-decision' }}" class="mt-2 inline-block font-semibold underline">Ga naar de beoordeling</a>
                </div>
            @endif

            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($intake->is_demo && ! session('public_demo_path_chosen'))
                <div class="rounded-2xl border border-sky-200 bg-sky-50 px-5 py-4 text-sm text-sky-950" data-demo-anchor="branch-panel">
                    <p class="font-semibold">{{ ($intake->is_demo && ! ($isAircoDossier ?? true)) ? 'Kies hoe je verder wilt' : 'Adresgegevens staan al in de opname' }}</p>
                    <p class="mt-1 text-sky-900/80">Doe de opname zelf, of bekijk wat de klant ziet. Er gaat geen e-mail uit in de demo.</p>
                    <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:flex-row-reverse">
                        <form method="POST" action="{{ route('demo.path.choose', $intake) }}" class="flex-1">
                            @csrf
                            <input type="hidden" name="path" value="installer">
                            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-500">
                                Zelf de opname doen
                            </button>
                        </form>
                        <form method="POST" action="{{ route('demo.path.choose', $intake) }}" class="flex-1">
                            @csrf
                            <input type="hidden" name="path" value="customer">
                            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-900 hover:bg-gray-50">
                                Bekijk wat de klant ziet
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            @php
                $openAreas = $dossier['blockers'] ?? collect();
                $isAircoDossier = ($dossier['is_airco_dossier'] ?? true) === true;
                // “installateur” (airco) of “schilder” — teksten volgen het template van de opname.
                $installerRole = \App\Domains\Intake\Support\SurveyTemplates::installerRoleNoun($intake->templateKey());
                $areaTargetResolver = app(\App\Domains\Intake\Services\WorkspacePrimaryActionResolver::class);
                $firstOpenArea = $areaTargetResolver->firstActionableOpenArea($openAreas);
                $firstOpenTarget = $firstOpenArea
                    ? $areaTargetResolver->targetForArea($intake, $firstOpenArea->key)
                    : null;
                $authoritativePoints = \App\Domains\Intake\Support\PhotoContinueAnywayAttention::collapseDuplicateContinueAnywayPoints(
                    $intake,
                    $intake->attentionPoints->filter(
                        function ($p) {
                            if (($p->status !== null && $p->status !== \App\Enums\AttentionPointStatus::Accepted)
                                || $p->is_resolved) {
                                return false;
                            }

                            return true;
                        },
                    ),
                );
                $resolvedPoints = $intake->attentionPoints->filter(
                    fn ($p) => ($p->status === null || $p->status === \App\Enums\AttentionPointStatus::Accepted)
                        && $p->is_resolved,
                );
                $proposedPoints = \App\Domains\Intake\Support\AttentionProposalVisibility::visibleProposed(
                    $intake->attentionPoints,
                );
                $gallerySummaryLine = app(\App\Domains\Intake\Services\InstallerPhotoGalleryBuilder::class)
                    ->summaryLine($intake);
                $showAttentionSection = $authoritativePoints->isNotEmpty()
                    || $proposedPoints->isNotEmpty()
                    || $resolvedPoints->isNotEmpty()
                    || $aiAttentionAvailable;
                $mapQuery = rawurlencode($intake->fullAddress());
                $phoneDigits = $intake->customer_phone
                    ? preg_replace('/[^\d+]/', '', $intake->customer_phone)
                    : null;
                $addressVerification = $intake->externalFacts->first(
                    fn ($fact) => $fact->fact_key === 'address_verification'
                        && $fact->source === \App\Domains\Intake\Services\PdokAddressService::sourceName()
                );
                $addressVerificationStatus = $addressVerification?->value['status'] ?? null;
            @endphp

            <section class="min-w-0 rounded-2xl border border-indigo-100 bg-indigo-50/40 p-6 shadow-sm space-y-4" aria-labelledby="detail-next-action">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 id="detail-next-action" class="text-base font-semibold text-gray-950">Wat nu te doen</h3>
                        <p class="mt-1 text-sm text-gray-700" data-testid="detail-next-action-summary">{{ $primaryAction['summary'] }}</p>
                    </div>
                    <div class="shrink-0 text-right text-sm">
                        @if ($isAircoDossier)
                            <p class="font-semibold tabular-nums text-gray-900" data-testid="quote-readiness-count">Klaar voor offerte: {{ $dossier['ready_count'] }} van {{ $dossier['total_count'] }} onderdelen</p>
                        @else
                            <p class="font-semibold text-gray-900" data-testid="quote-readiness-count">Schildersopname</p>
                        @endif
                    </div>
                </div>

                @if (! $isAircoDossier)
                    @php
                        $coreStatus = $intake->status;
                        $coreReviewable = in_array($coreStatus, [\App\Enums\IntakeStatus::Completed, \App\Enums\IntakeStatus::Reviewed], true);
                        $coreAwaitingCustomer = $coreStatus === \App\Enums\IntakeStatus::AwaitingCustomer;
                        $coreDecision = \App\Domains\Intake\Support\CurrentReviewDecision::for($intake);
                        $coreTaskBlockedReason = $customerTaskBlockedReason ?? null;
                        $coreButtonBase = 'inline-flex min-h-14 w-full items-center justify-center rounded-xl border px-4 py-3 text-center text-base font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2';
                        $coreButtonIdle = 'border-gray-300 bg-white text-gray-900 hover:bg-gray-50';
                        $coreButtonActive = 'border-indigo-700 bg-indigo-700 text-white hover:bg-indigo-600';
                        $coreButtonDisabled = 'cursor-not-allowed border-gray-200 bg-gray-100 text-gray-400';
                        $coreQuotePressed = $coreDecision === \App\Enums\ReviewDecision::PrepareQuote;
                        $coreSiteVisitPressed = $coreDecision === \App\Enums\ReviewDecision::SiteVisitNeeded;
                        $coreNotSuitablePressed = $coreDecision === \App\Enums\ReviewDecision::NotSuitable;
                        $coreExtraPhotoPressed = $coreAwaitingCustomer;
                    @endphp

                    @if ($coreQuotePressed && ($quoteSummaryText ?? null) !== null)
                        <div class="rounded-xl border border-emerald-300 bg-white p-4" data-testid="quote-ready-status" x-data="{ copied: false }">
                            <p class="text-base font-semibold text-emerald-900">Klaar voor offerte</p>
                            <p class="mt-1 text-sm text-gray-700">Kopieer deze samenvatting naar je offerteprogramma. Alle antwoorden van de klant en het aantal foto’s staan erin.</p>
                            <label for="quote-summary-text" class="mt-3 block text-xs font-semibold text-gray-700">Samenvatting voor je offerte</label>
                            <textarea
                                id="quote-summary-text"
                                readonly
                                rows="12"
                                class="mt-1 block w-full rounded-xl border-gray-300 bg-gray-50 text-sm"
                                data-testid="quote-summary-text"
                            >{{ $quoteSummaryText }}</textarea>
                            <button
                                type="button"
                                class="mt-3 inline-flex min-h-11 items-center justify-center rounded-xl bg-marketing-green-dark px-4 text-sm font-semibold text-white hover:bg-marketing-green"
                                data-testid="quote-summary-copy"
                                x-on:click="
                                    const field = document.getElementById('quote-summary-text');
                                    const markCopied = () => { copied = true; setTimeout(() => copied = false, 2000); };
                                    const fallbackCopy = () => { field.focus(); field.select(); try { document.execCommand('copy'); } catch (error) {} markCopied(); };
                                    if (navigator.clipboard && window.isSecureContext) {
                                        navigator.clipboard.writeText(field.value).then(markCopied, fallbackCopy);
                                    } else {
                                        fallbackCopy();
                                    }
                                "
                            >
                                <span x-show="!copied">Kopieer samenvatting</span>
                                <span x-cloak x-show="copied">Gekopieerd</span>
                            </button>
                        </div>
                    @endif

                    <div id="core-decision" class="scroll-mt-6 space-y-3" data-testid="core-decision">
                        <form method="POST" action="{{ route('intakes.review', $intake) }}" class="space-y-3" data-testid="core-decision-form">
                            @csrf
                            <p class="text-sm font-semibold text-gray-950">Wat doe je met deze aanvraag?</p>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <button
                                    type="submit"
                                    name="decision"
                                    value="{{ \App\Enums\ReviewDecision::PrepareQuote->value }}"
                                    aria-pressed="{{ $coreQuotePressed ? 'true' : 'false' }}"
                                    @disabled(! $coreReviewable)
                                    @class([$coreButtonBase, $coreButtonActive => $coreQuotePressed && $coreReviewable, $coreButtonIdle => ! $coreQuotePressed && $coreReviewable, $coreButtonDisabled => ! $coreReviewable])
                                    data-testid="core-decision-prepare-quote"
                                >Offerte voorbereiden</button>

                                @if ($coreTaskBlockedReason !== null)
                                    <button
                                        type="button"
                                        disabled
                                        aria-disabled="true"
                                        aria-pressed="false"
                                        @class([$coreButtonBase, $coreButtonDisabled])
                                        data-testid="core-decision-extra-photo"
                                    >Extra foto vragen</button>
                                @else
                                    <a
                                        href="{{ $workspaceUrl }}#demo-customer-task"
                                        role="button"
                                        aria-pressed="{{ $coreExtraPhotoPressed ? 'true' : 'false' }}"
                                        @class([$coreButtonBase, $coreButtonActive => $coreExtraPhotoPressed && ! ($coreAwaitingCustomer && \App\Domains\Intake\Support\SurveyTemplates::isSchilders($intake->templateKey())), $coreButtonIdle => ! $coreExtraPhotoPressed || ($coreAwaitingCustomer && \App\Domains\Intake\Support\SurveyTemplates::isSchilders($intake->templateKey()))])
                                        data-testid="core-decision-extra-photo"
                                    >Extra foto vragen</a>
                                @endif

                                <button
                                    type="submit"
                                    name="decision"
                                    value="{{ \App\Enums\ReviewDecision::SiteVisitNeeded->value }}"
                                    aria-pressed="{{ $coreSiteVisitPressed ? 'true' : 'false' }}"
                                    @disabled(! $coreReviewable)
                                    @class([$coreButtonBase, $coreButtonActive => $coreSiteVisitPressed && $coreReviewable, $coreButtonIdle => ! $coreSiteVisitPressed && $coreReviewable, $coreButtonDisabled => ! $coreReviewable])
                                    data-testid="core-decision-site-visit"
                                >Langsgaan plannen</button>

                                <button
                                    type="submit"
                                    name="decision"
                                    value="{{ \App\Enums\ReviewDecision::NotSuitable->value }}"
                                    aria-pressed="{{ $coreNotSuitablePressed ? 'true' : 'false' }}"
                                    @disabled(! $coreReviewable)
                                    @class([$coreButtonBase, $coreButtonActive => $coreNotSuitablePressed && $coreReviewable, $coreButtonIdle => ! $coreNotSuitablePressed && $coreReviewable, $coreButtonDisabled => ! $coreReviewable])
                                    data-testid="core-decision-not-suitable"
                                >Aanvraag niet passend</button>
                            </div>

                            @if ($coreTaskBlockedReason !== null)
                                <p class="text-sm text-amber-900" data-testid="core-decision-blocked-note">{{ $coreTaskBlockedReason }}</p>
                            @elseif ($coreAwaitingCustomer)
                                <p class="text-sm text-gray-700" data-testid="core-decision-waiting-note">Je wacht op de aanvulling van de klant. Kies opnieuw zodra die binnen is.</p>
                            @elseif (! $coreReviewable)
                                <p class="text-sm text-gray-700" data-testid="core-decision-not-ready-note">{{ ! ($isAircoDossier ?? true) ? 'Offerte voorbereiden, Langsgaan plannen en Aanvraag niet passend kun je kiezen zodra de opname is verstuurd.' : 'Offerte voorbereiden en Langsgaan plannen kun je kiezen zodra de opname is verstuurd.' }}</p>
                            @endif

                            <div>
                                <label for="core-decision-note" class="block text-xs font-semibold text-gray-700">Notitie bij je keuze (optioneel)</label>
                                <textarea
                                    id="core-decision-note"
                                    name="summary"
                                    rows="2"
                                    maxlength="5000"
                                    class="mt-1 block w-full rounded-xl border-gray-300 text-sm"
                                    data-testid="core-decision-note"
                                >{{ old('summary', $coreDecision !== null ? $intake->review?->summary : null) }}</textarea>
                            </div>
                        </form>
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-2 text-sm">
                    @php
                        $schildersNewSupplement = ! ($isAircoDossier ?? true)
                            && $intake->reviewed_at === null
                            && $intake->review !== null
                            && $intake->review->decision !== \App\Enums\ReviewDecision::Pending;
                    @endphp
                    <span class="inline-flex rounded bg-white px-2.5 py-0.5 text-xs font-medium text-gray-800" data-testid="intake-status-badge">
                        {{ $schildersNewSupplement ? 'Nieuwe aanvulling' : $intake->status->label() }}
                    </span>
                    @if ($intake->source->dashboardBadgeLabel())
                        <span class="inline-flex rounded bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-900" data-testid="embed-source-badge">
                            {{ $intake->source->dashboardBadgeLabel() }}
                        </span>
                    @endif
                    @unless ($intake->is_demo && ! ($isAircoDossier ?? true))
                    <span class="text-gray-500">Klanttaak: {{ ($customerTaskStatus ?? null)['label'] ?? 'Nog niet gestart' }}</span>
                    @if (! $intake->is_demo || session('public_demo_path_chosen') || ($isAircoDossier ?? true))
                        <span class="text-gray-500" data-testid="workflow-mode-label">Werkwijze: {{ $intake->workflow_mode->label() }}</span>
                    @endif
                    @endunless
                </div>

                <p class="text-sm text-gray-600" data-testid="customer-consent-status">
                    {{ ($customerConsent ?? null)['label'] ?? 'Toestemming klant: niet gegeven' }}
                </p>

                @if (($primaryAction['label'] ?? '') !== '')
                    <a
                        href="{{ $workspaceUrl }}{{ $primaryAction['href'] }}"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-500 sm:w-auto"
                        data-testid="detail-next-action-cta"
                    >
                        {{ $primaryAction['label'] }}
                    </a>
                @endif

                @if ($intake->is_demo && ! ($isAircoDossier ?? true))
                    <x-demo-pdf-request :intake="$intake" />
                @endif

                @php
                    $chosePrepareQuote = \App\Domains\Intake\Support\CurrentReviewDecision::isPrepareQuote($intake);
                @endphp

                @if ($isAircoDossier && ($proposalAlreadyApproved ?? false))
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900" data-testid="approval-already-done">
                        Voorstel is goedgekeurd. Leg zo nodig de uitkomst vast in de opname.
                    </div>
                @elseif ($isAircoDossier && ($canApproveProposal ?? false))
                    <div class="rounded-xl border border-emerald-200 bg-white p-4" data-testid="approval-ready">
                        <p class="text-sm font-semibold text-gray-950">Voorstel goedkeuren</p>
                        <p class="mt-1 text-sm text-gray-600">Keurt je keuze en de routes in één keer goed.</p>
                        <a
                            href="{{ $workspaceUrl }}#workspace-complete"
                            class="mt-3 inline-flex min-h-11 items-center justify-center rounded-xl bg-marketing-green-dark px-4 text-sm font-semibold text-white hover:bg-marketing-green"
                            data-testid="approve-proposal-link"
                        >
                            Naar goedkeuren in de opname
                        </a>
                    </div>
                @elseif ($isAircoDossier && (($intake->aircoInstallationOptions->isNotEmpty()) || ($hasOpenAiProposals ?? false)))
                    <div class="rounded-xl border border-amber-200 bg-white p-4" data-testid="approval-blocked-panel">
                        @if ($chosePrepareQuote)
                            <p class="text-sm font-semibold text-amber-950">Je koos ‘Offerte voorbereiden’, maar er staan nog punten open</p>
                            <p class="mt-1 text-sm text-gray-600">Je kunt het voorstel pas goedkeuren als deze punten zijn opgelost. Een locatiebezoek blijft mogelijk. Losse AI-voorstellen kun je hieronder per stuk accepteren of verwijderen.</p>
                        @else
                            <p class="text-sm font-semibold text-amber-950">Voorstel nog niet klaar om goed te keuren</p>
                            <p class="text-sm text-gray-600 mt-1">Open onzekerheden en niet-bedekte ruimtes blijven blokkeren. Een locatiebezoek als uitkomst blijft mogelijk. Losse AI-voorstellen kun je hieronder per stuk accepteren of verwijderen.</p>
                        @endif
                        @if (($approvalBlockers ?? []) !== [])
                            <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-amber-900" data-testid="approval-blockers">
                                @foreach ($approvalBlockers as $blocker)
                                    <li>{{ $blocker }}</li>
                                @endforeach
                            </ul>
                        @endif
                        <a
                            href="{{ $workspaceUrl }}#workspace-complete"
                            class="mt-3 inline-flex min-h-10 items-center text-sm font-semibold text-indigo-700 hover:text-indigo-900"
                        >
                            Open goedkeuring in de opname →
                        </a>
                    </div>
                @endif

                @if ($openAreas->isNotEmpty())
                    <div class="rounded-xl border border-amber-200 bg-white p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-amber-950">Open punten</p>
                            @if ($firstOpenTarget)
                                <a
                                    href="{{ $workspaceUrl }}{{ $firstOpenTarget['href'] }}"
                                    class="text-xs font-semibold text-indigo-700 hover:text-indigo-900"
                                >
                                    Volgende open punt →
                                </a>
                            @endif
                        </div>
                        <ul class="mt-3 space-y-2">
                            @foreach ($openAreas as $area)
                                @php $areaTarget = $areaTargetResolver->targetForArea($intake, $area->key); @endphp
                                <li>
                                    <a
                                        href="{{ $workspaceUrl }}{{ $areaTarget['href'] }}"
                                        class="block rounded-lg border border-amber-100 px-3 py-2 transition hover:border-amber-300 hover:bg-amber-50/60"
                                    >
                                        <span class="text-sm font-medium text-gray-950">{{ $area->label }}</span>
                                        @if ($area->blocker)
                                            <span class="mt-0.5 block text-xs text-gray-600">{{ $area->blocker }}</span>
                                        @endif
                                        <span class="mt-1 block text-xs font-semibold text-indigo-700">{{ $areaTarget['label'] }} →</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @elseif ($dossier['quote']?->next_action)
                    <p class="text-sm text-gray-700">
                        Volgende actie: {{ $dossier['quote']->next_action->label() }}.
                        @if ($dossier['quote']?->blocker)
                            {{ $dossier['quote']->blocker }}
                        @endif
                    </p>
                @endif

                <dl class="grid grid-cols-1 gap-4 border-t border-indigo-100 pt-4 sm:grid-cols-2 text-sm">
                    <div>
                        <dt class="text-gray-500">E-mail</dt>
                        <dd class="break-words text-gray-900">
                            <a href="mailto:{{ $intake->customer_email }}" class="font-medium text-indigo-700 underline decoration-indigo-200 underline-offset-2 hover:text-indigo-900">{{ \App\Domains\Intake\Support\DemoReadableEmail::display($intake, $intake->customer_email) }}</a>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Telefoon</dt>
                        <dd class="text-gray-900">
                            @if ($intake->customer_phone && $phoneDigits)
                                <a href="tel:{{ $phoneDigits }}" class="font-medium text-indigo-700 underline decoration-indigo-200 underline-offset-2 hover:text-indigo-900">{{ $intake->customer_phone }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500">Adres</dt>
                        <dd class="break-words text-gray-900">
                            @if ($intake->fullAddress() !== '')
                                <a href="https://www.google.com/maps/search/?api=1&amp;query={{ $mapQuery }}" target="_blank" rel="noopener" class="font-medium text-indigo-700 underline decoration-indigo-200 underline-offset-2 hover:text-indigo-900">{{ $intake->fullAddress() }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Aangemaakt</dt>
                        <dd class="text-gray-900">{{ $intake->created_at?->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Afgerond</dt>
                        <dd class="text-gray-900">{{ $intake->completed_at?->timezone(config('app.timezone'))->format('d-m-Y H:i') ?? '—' }}</dd>
                    </div>
                    @if ($intake->internal_note)
                        <div class="sm:col-span-2">
                            <dt class="text-gray-500">Interne notitie</dt>
                            <dd class="text-gray-900 whitespace-pre-wrap">{{ $intake->internal_note }}</dd>
                        </div>
                    @endif
                </dl>

                <div class="border-t border-indigo-100 pt-4">
                    <h4 class="text-sm font-semibold text-gray-900">Korte samenvatting</h4>
                    <p class="mt-1 break-words text-sm text-gray-700">{{ $dossierSummary }}</p>
                </div>

                @if ($intake->aircoRooms->isNotEmpty())
                    <div class="border-t border-indigo-100 pt-4" data-testid="show-room-dimensions">
                        <h4 class="text-sm font-semibold text-gray-900">Ruimtematen</h4>
                        <ul class="mt-2 space-y-1 text-sm text-gray-700">
                            @foreach ($intake->aircoRooms as $showRoom)
                                <li>
                                    <span class="font-medium text-gray-900">{{ $showRoom->name }}</span>
                                    —
                                    {{ \App\Domains\Intake\Support\CustomerAnswerBlocks::roomDimensionsLabel(
                                        is_array($showRoom->dimensions) ? $showRoom->dimensions : null,
                                    ) }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @include('installer.intakes.partials.customer-answers', [
                    'intake' => $intake,
                    'wrapperClass' => 'border-t border-indigo-100 pt-4',
                ])
            </section>

            <details class="min-w-0 rounded-2xl border border-gray-200 bg-white shadow-sm">
                <summary class="cursor-pointer list-none px-6 py-4 text-base font-semibold text-gray-900 [&::-webkit-details-marker]:hidden">
                    Woninggegevens
                    @php
                        $housingTemplateKey = (string) ($intake->templateVersion?->template?->key ?? '');
                        $noHousingData = \App\Domains\Intake\Support\SurveyTemplates::isSchilders($housingTemplateKey)
                            && ($externalData['facts'] ?? []) === []
                            && empty($externalData['aerial_image'])
                            && $intake->nonResidentialCustomerNote() === null
                            && $intake->energyLabelCustomerNote() === null;
                    @endphp
                    <span class="mt-1 block text-xs font-normal text-gray-500" data-testid="housing-data-subtitle">{{ $noHousingData ? 'Nog geen woninggegevens gevonden' : 'Automatisch opgehaald · tik om te openen' }}</span>
                </summary>
                <div class="space-y-4 border-t border-gray-100 px-6 pb-6 pt-4">
                    <p class="text-xs text-gray-500">Automatisch opgehaald voor deze opname. Hier staan alleen gegevens die kunnen helpen bij {{ $isAircoDossier ? 'de installatie' : 'de offerte en uitvoering' }}.</p>
                @php
                    $installerNonResidentialNote = $intake->nonResidentialCustomerNote();
                    $installerEnergyLabelNote = $intake->energyLabelCustomerNote();
                @endphp
                @if ($installerNonResidentialNote !== null)
                    <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-950" data-testid="installer-non-residential-note" role="status">
                        {{ $installerNonResidentialNote }}
                    </p>
                @endif
                @if ($installerEnergyLabelNote !== null)
                    <p class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800" data-testid="installer-energy-label-note" role="status">
                        {{ $installerEnergyLabelNote }}
                    </p>
                @endif
                @if ($externalData['facts'] !== [])
                    <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        @foreach ($externalData['facts'] as $fact)
                            <div class="min-w-0">
                                <dt class="text-gray-500">{{ $fact['label'] }}</dt>
                                <dd class="break-words text-gray-900">{{ $fact['display'] }}</dd>
                                <dd class="mt-0.5 break-words text-xs text-gray-400">
                                    @if ($fact['source_url'])
                                        <a href="{{ $fact['source_url'] }}" target="_blank" rel="noopener" class="underline hover:text-gray-600">{{ $fact['source'] }}</a>
                                    @else
                                        {{ $fact['source'] }}
                                    @endif
                                    · {{ $fact['confidence'] }}
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p class="text-sm text-gray-500">Nog geen relevante woninggegevens gevonden.</p>
                @endif

                @if ($externalData['aerial_image'])
                    <details class="group rounded-lg border border-gray-200 bg-gray-50">
                        <summary class="cursor-pointer list-none px-4 py-3 text-sm font-medium text-gray-800">
                            <span class="inline-flex items-center gap-2">
                                <span>Luchtfoto van de omgeving bekijken</span>
                                <span class="text-gray-400 transition group-open:rotate-180" aria-hidden="true">⌄</span>
                            </span>
                        </summary>
                        <figure class="space-y-2 border-t border-gray-200 p-4">
                            <div class="relative aspect-[3/2] max-w-3xl overflow-hidden rounded-md border border-gray-200 bg-gray-100">
                                <img
                                    src="{{ route('intakes.aerial.show', $intake) }}"
                                    alt="Luchtfoto rond de BAG-locatie van deze opname"
                                    class="h-full w-full object-cover"
                                    loading="lazy"
                                >
                                <span class="pointer-events-none absolute left-1/2 top-1/2 h-5 w-5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-red-600 shadow" aria-hidden="true"></span>
                            </div>
                            <figcaption class="text-xs text-gray-500">
                                Omgevingsbeeld met de BAG-locatie rood gemarkeerd
                                @if ($externalData['aerial_image']['ground_width_meters'] && $externalData['aerial_image']['ground_height_meters'])
                                    · circa {{ $externalData['aerial_image']['ground_width_meters'] }} × {{ $externalData['aerial_image']['ground_height_meters'] }} meter
                                @endif
                                ·
                                @if ($externalData['aerial_image']['source_url'])
                                    <a href="{{ $externalData['aerial_image']['source_url'] }}" target="_blank" rel="noopener" class="underline hover:text-gray-700">{{ $externalData['aerial_image']['source'] }}</a>
                                @else
                                    {{ $externalData['aerial_image']['source'] }}
                                @endif
                            </figcaption>
                        </figure>
                    </details>
                @endif

                @if ($externalData['uncertainties'] !== [])
                    <div class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3">
                        <p class="text-sm font-medium text-amber-900">Nog controleren</p>
                        <ul class="mt-1 list-disc space-y-1 pl-5 text-sm text-amber-900">
                            @foreach ($externalData['uncertainties'] as $uncertainty)
                                <li>{{ $uncertainty }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (in_array($addressVerificationStatus, ['not_found', 'unavailable'], true))
                    <form method="POST" action="{{ route('intakes.address-enrichment.retry', $intake) }}">
                        @csrf
                        <x-secondary-button type="submit">Adres opnieuw controleren</x-secondary-button>
                    </form>
                @endif
                </div>
            </details>

            @if ($showAttentionSection || ! $aiAttentionAvailable)
                <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">Aandachtspunten</h3>
                        <p class="text-xs text-gray-500">Overgenomen signalen en AI-voorstellen. Jij beslist wat je overneemt.</p>
                    </div>

                    @if ($authoritativePoints->isNotEmpty())
                        <div>
                            <p class="text-xs font-extrabold uppercase tracking-[0.06em] text-gray-600">Actueel</p>
                            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-gray-800">
                                @foreach ($authoritativePoints as $point)
                                    <li>
                                        @php
                                            $continueAnyway = is_string($point->code)
                                                && \App\Domains\Intake\Support\PhotoContinueAnywayAttention::isContinueAnywayCode($point->code);
                                            $displayLabel = $continueAnyway
                                                ? \App\Domains\Intake\Support\PhotoContinueAnywayAttention::liveLabel($intake, $point->code)
                                                : $point->label;
                                            $continueLink = $continueAnyway
                                                ? \App\Domains\Intake\Support\PhotoContinueAnywayAttention::linkForPoint($intake, $point->code)
                                                : null;
                                        @endphp
                                        {{ $displayLabel }}
                                        @if ($point->source === \App\Enums\AttentionPointSource::Ai)
                                            <span class="text-gray-400">· overgenomen AI-voorstel</span>
                                        @endif
                                        @if (is_array($continueLink))
                                            <div class="mt-1">
                                                <a
                                                    href="#{{ $continueLink['anchor'] }}"
                                                    class="inline-flex min-h-11 items-center text-sm font-medium text-indigo-700 underline-offset-2 hover:underline"
                                                    onclick="(function(id){var d=document.getElementById('photos-files'); if(d){d.open=true;} var t=document.getElementById(id); if(t){t.scrollIntoView({behavior:'smooth',block:'start'});}})('{{ $continueLink['anchor'] }}')"
                                                >{{ $continueLink['link_label'] }}</a>
                                            </div>
                                        @endif
                                        @if (is_array($point->evidence) && $point->evidence !== [])
                                            @php
                                                $authoritativeEvidence = app(\App\Domains\Intake\Support\InstallerEvidencePresenter::class)
                                                    ->presentAttentionEvidence($intake, $point->evidence);
                                            @endphp
                                            <x-evidence-citations :citations="$authoritativeEvidence" class="mt-1 list-none pl-0" />
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($proposedPoints->isNotEmpty())
                        <div>
                            <p class="text-xs font-extrabold uppercase tracking-[0.06em] text-gray-600">AI-voorstel · accepteren of verwijderen</p>
                            <ul class="mt-2 divide-y divide-gray-100">
                                @foreach ($proposedPoints as $point)
                                    <li class="flex flex-col gap-2 py-3 sm:flex-row sm:items-start sm:justify-between">
                                        <div class="min-w-0 text-sm text-gray-800">
                                            <p>{{ $point->label }}</p>
                                            @if ($point->ai_confidence)
                                                <p class="mt-1 text-xs text-gray-500">
                                                    Zekerheid: {{ match ($point->ai_confidence) { 'high' => 'hoog', 'medium' => 'middel', 'low' => 'laag', default => $point->ai_confidence } }}
                                                </p>
                                            @endif
                                            @if (is_array($point->evidence) && $point->evidence !== [])
                                                @php
                                                    $evidenceCitations = app(\App\Domains\Intake\Support\InstallerEvidencePresenter::class)
                                                        ->presentAttentionEvidence($intake, $point->evidence);
                                                @endphp
                                                <x-evidence-citations :citations="$evidenceCitations" class="mt-1" />
                                            @endif
                                        </div>
                                        <span class="flex w-full shrink-0 flex-col gap-2 sm:w-auto sm:flex-row">
                                            @if ($point->hasValidAiProvenance())
                                                <form method="POST" action="{{ route('intakes.attention.accept', [$intake, $point]) }}">
                                                    @csrf
                                                    <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-md border border-emerald-800 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-50 sm:w-auto">Accepteren</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('intakes.attention.dismiss', [$intake, $point]) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 sm:w-auto">Verwijderen</button>
                                            </form>
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @elseif ($aiAttentionAvailable && ! $attentionAiSucceeded)
                        <div class="rounded-md border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-950">
                            <p>AI kan aandachtspunten voorstellen zodra er genoeg dossierinhoud is.</p>
                            <form method="POST" action="{{ route('intakes.attention.suggest', $intake) }}" class="mt-3">
                                @csrf
                                <button type="submit" class="inline-flex items-center rounded-md bg-sky-700 px-3 py-2 text-xs font-semibold text-white hover:bg-sky-800">
                                    AI-aandachtspunten voorstellen
                                </button>
                            </form>
                        </div>
                    @elseif ($aiAttentionAvailable)
                        <p class="text-sm text-gray-500">Geen openstaande AI-voorstellen.</p>
                    @else
                        <p class="text-sm text-gray-500">AI staat uit in deze omgeving. Aandachtspunten worden automatisch voorgesteld zodra AI is geactiveerd.</p>
                    @endif

                    @if ($resolvedPoints->isNotEmpty())
                        <details class="rounded-lg border border-gray-200 bg-gray-50">
                            <summary class="cursor-pointer px-4 py-3 text-sm font-medium text-gray-700">
                                Opgeloste punten ({{ $resolvedPoints->count() }})
                            </summary>
                            <ul class="list-disc space-y-1 border-t border-gray-200 px-4 py-3 pl-9 text-sm text-gray-600">
                                @foreach ($resolvedPoints as $point)
                                    <li>{{ $point->label }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </div>
            @endif

            @if ($intake->customer_access_enabled)
            <details class="rounded-2xl border border-gray-200 bg-white shadow-sm" x-data="{ copied: false }" data-testid="customer-link-block">
                <summary class="cursor-pointer list-none px-6 py-4 text-base font-semibold text-gray-900 [&::-webkit-details-marker]:hidden">
                    Klantlink
                    <span class="mt-1 block text-xs font-normal text-gray-500">
                        @if ($customerTaskStatus['link_active'] ?? false)
                            Actieve klantlink · kopieer of beheer · tik om te openen
                        @else
                            Kopieer of beheer de link · tik om te openen
                        @endif
                    </span>
                </summary>
                <div class="space-y-4 border-t border-gray-100 px-6 pb-6 pt-4">
                    <p class="text-sm text-gray-600">
                        @if ($intake->is_demo)
                            In de demo mailen we de klant niet. Kopieer de link en open hem zelf om te zien wat de klant ziet.
                        @else
                            Bij het aanmaken (en bij een nieuwe link) mailen we de klant automatisch.
                            Je kunt de link ook kopiëren en zelf sturen.
                        @endif
                        @if ($intake->token_expires_at)
                            Geldig tot {{ $intake->token_expires_at->timezone(config('app.timezone'))->format('d-m-Y') }}.
                        @endif
                        @if ($intake->token_revoked_at)
                            <span class="text-red-600 font-medium">Ingetrokken op {{ $intake->token_revoked_at->timezone(config('app.timezone'))->format('d-m-Y H:i') }}.</span>
                        @endif
                    </p>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <input
                        id="customer-link"
                        type="text"
                        readonly
                        value="{{ $intake->customerUrl() }}"
                        class="block w-full rounded-md border-gray-300 bg-gray-50 text-sm shadow-sm"
                    >
                    <button
                        type="button"
                        class="inline-flex items-center justify-center rounded-md bg-marketing-green-dark px-4 py-2 text-sm font-semibold text-white hover:bg-marketing-green"
                        @click="
                            navigator.clipboard.writeText(document.getElementById('customer-link').value);
                            copied = true;
                            setTimeout(() => copied = false, 2000);
                        "
                    >
                        <span x-show="!copied">Kopiëren</span>
                        <span x-cloak x-show="copied">Gekopieerd</span>
                    </button>
                </div>

                <div class="flex flex-wrap gap-3 pt-2">
                    @if ($intake->token_revoked_at === null && $intake->status !== \App\Enums\IntakeStatus::Cancelled && ! $intake->is_demo)
                        <form method="POST" action="{{ route('intakes.send-link', $intake) }}">
                            @csrf
                            <x-primary-button type="submit">Opnieuw mailen</x-primary-button>
                        </form>
                    @endif

                    @if ($intake->token_revoked_at === null && $intake->status !== \App\Enums\IntakeStatus::Cancelled)
                        <form method="POST" action="{{ route('intakes.revoke', $intake) }}" onsubmit="return confirm('Klantlink intrekken en opname annuleren?')">
                            @csrf
                            <x-danger-button>Link intrekken</x-danger-button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('intakes.regenerate-token', $intake) }}" onsubmit="return confirm('Nieuwe link genereren? De oude link werkt daarna niet meer.')">
                        @csrf
                        <x-secondary-button type="submit">Nieuwe link genereren</x-secondary-button>
                    </form>
                </div>
                </div>
            </details>
            @elseif ($intake->followUpRounds->isEmpty() && $intake->contributionTasks->reject(
                static fn ($task): bool => $task->status === \App\Enums\ContributionTaskStatus::Proposed,
            )->isEmpty())
                {{-- Alleen als er echt geen klanttaak of aanvulling is geweest of loopt (L5): anders spreekt dit blok de rondestatus tegen. --}}
                <div class="rounded-lg border border-indigo-100 bg-indigo-50 p-6" data-testid="customer-link-inactive">
                    <h3 class="text-base font-semibold text-indigo-950">Geen klantlink actief</h3>
                    <p class="mt-1 text-sm text-indigo-900">
                        Deze opname wordt door de {{ $installerRole }} uitgevoerd. Vanuit de opname kun je later één of meer concrete klantopdrachten sturen; pas dan wordt de beveiligde link geactiveerd.
                    </p>
                    @if (($primaryAction['label'] ?? '') !== '')
                        <a
                            href="{{ $workspaceUrl }}{{ $primaryAction['href'] }}"
                            class="mt-4 inline-flex min-h-10 items-center rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-500"
                            data-testid="customer-link-inactive-cta"
                        >{{ $primaryAction['label'] }}</a>
                    @endif
                </div>
            @endif

            <details id="photos-files" class="rounded-2xl border border-gray-200 bg-white shadow-sm">
                <summary class="cursor-pointer list-none px-6 py-4 text-base font-semibold text-gray-900 [&::-webkit-details-marker]:hidden">
                    Foto’s en bestanden
                    <span class="mt-1 block text-xs font-normal text-gray-500">{{ $gallerySummaryLine }}</span>
                </summary>
                <div class="space-y-4 border-t border-gray-100 px-6 pb-6 pt-4">
                @if ($photoGroups === [])
                    <p class="text-sm text-gray-500">Nog geen foto’s of bestanden geüpload.</p>
                @else
                    <div class="space-y-6">
                        @foreach ($photoGroups as $group)
                            @php
                                $galleryGroupKey = (string) ($group['anchor'] ?? ('group-'.$loop->index));
                                $galleryImageIndex = 0;
                            @endphp
                            <div class="space-y-3 scroll-mt-36" @if (! empty($group['anchor'])) id="{{ $group['anchor'] }}" @endif>
                                <h4 class="text-sm font-medium text-gray-800">{{ $group['heading'] }}</h4>
                                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                                    @foreach ($group['uploads'] as $item)
                                        @if (str_starts_with($item['upload']->mime_type, 'image/'))
                                            @php
                                                $contentAssessment = $item['upload']->contentAssessment();
                                                $contentInstallerLabel = ($item['superseded'] ?? false) === true
                                                    ? null
                                                    : $contentAssessment?->installerLabel();
                                                $usabilityInstallerLabel = (($item['superseded'] ?? false) !== true
                                                    && $item['upload']->feedbackUsabilityVerdict()
                                                    && $item['upload']->feedbackUsabilityVerdict()->installerLabel())
                                                    ? $item['upload']->feedbackUsabilityVerdict()->installerLabel()
                                                    : null;
                                                $lightboxLabelParts = array_values(array_filter([
                                                    $contentInstallerLabel,
                                                    $usabilityInstallerLabel ? '⚠ '.$usabilityInstallerLabel : null,
                                                ]));
                                                $lightboxLabel = implode(' · ', $lightboxLabelParts);
                                                $uploadShowUrl = route('installer.uploads.show', [$intake, $item['upload']]);
                                                $photoIndexInGroup = $galleryImageIndex;
                                                $galleryImageIndex++;
                                            @endphp
                                            <figure @class(['space-y-2', 'opacity-60' => ($item['superseded'] ?? false) === true]) data-testid="gallery-upload-{{ $item['upload']->id }}" @if (($item['superseded'] ?? false) === true) data-superseded="1" @endif>
                                                <button
                                                    type="button"
                                                    data-photo-lightbox-open
                                                    data-photo-src="{{ $uploadShowUrl }}"
                                                    data-photo-heading="{{ $group['heading'] }}"
                                                    data-photo-caption="{{ $item['caption'] }}"
                                                    data-photo-label="{{ $lightboxLabel }}"
                                                    data-photo-original="{{ $uploadShowUrl }}"
                                                    data-photo-group="{{ $galleryGroupKey }}"
                                                    data-photo-index="{{ $photoIndexInGroup }}"
                                                    aria-label="Foto vergroten: {{ $item['caption'] }}"
                                                    class="block w-full overflow-hidden rounded-md border border-gray-200 bg-gray-100 focus:outline-none focus:ring-2 focus:ring-[var(--tenant-primary)] focus:ring-offset-2"
                                                >
                                                    <img
                                                        src="{{ $uploadShowUrl }}"
                                                        alt="{{ $item['caption'] }}"
                                                        class="aspect-square w-full object-contain"
                                                        loading="lazy"
                                                    >
                                                </button>
                                                <figcaption class="space-y-2 text-xs text-gray-500">
                                                    <p class="break-words">{{ $item['caption'] }}</p>
                                                    <p data-testid="gallery-source">Bron: {{ $item['upload']->sourceLabel($installerRole) }}</p>
                                                    @if (($item['superseded'] ?? false) === true && ! empty($item['supersession_label']))
                                                        <span class="inline-flex items-center rounded bg-gray-200 px-1.5 py-0.5 text-[11px] font-medium text-gray-700" data-testid="gallery-superseded">
                                                            {{ $item['supersession_label'] }}
                                                        </span>
                                                    @endif
                                                    @if ($contentInstallerLabel)
                                                        <span class="inline-flex items-center rounded bg-amber-100 px-1.5 py-0.5 text-[11px] font-medium text-amber-800" title="Automatische inhoudsbeoordeling — niet bindend">
                                                            {{ $contentInstallerLabel }}
                                                        </span>
                                                    @endif
                                                    @if ($usabilityInstallerLabel)
                                                        <div class="space-y-2">
                                                            <span class="inline-flex items-center rounded bg-amber-100 px-1.5 py-0.5 text-[11px] font-medium text-amber-800" title="Automatische indicatie — niet bindend">
                                                                ⚠ {{ $usabilityInstallerLabel }}
                                                            </span>
                                                            @php
                                                                $photoSubjectId = preg_match('/^subject-(\d+)$/', (string) $item['upload']->section_instance_key, $subjectMatches)
                                                                    ? (int) $subjectMatches[1]
                                                                    : null;
                                                                $photoPrompt = \Illuminate\Support\Str::limit(
                                                                    'Maak een scherpere, goed belichte foto: '.$item['caption'],
                                                                    500,
                                                                    '',
                                                                );
                                                            @endphp
                                                            <form method="POST" action="{{ route('intakes.workspace.tasks.quick', $intake) }}">
                                                                @csrf
                                                                <input type="hidden" name="type" value="{{ \App\Enums\FollowUpItemType::Photo->value }}">
                                                                <input type="hidden" name="prompt" value="{{ $photoPrompt }}">
                                                                @if ($photoSubjectId)
                                                                    <input type="hidden" name="dossier_subject_id" value="{{ $photoSubjectId }}">
                                                                @endif
                                                                <button type="submit" class="inline-flex min-h-8 items-center rounded-md border border-amber-300 bg-white px-2 py-1 text-[11px] font-semibold text-amber-900 hover:bg-amber-50">
                                                                    Vraag betere foto
                                                                </button>
                                                            </form>
                                                        </div>
                                                    @endif
                                                </figcaption>
                                            </figure>
                                        @else
                                            <div class="min-w-0 rounded-md border border-gray-200 bg-gray-50 p-4">
                                                <a href="{{ route('installer.uploads.show', [$intake, $item['upload']]) }}" target="_blank" rel="noopener" class="block truncate text-sm font-semibold text-indigo-600 underline decoration-indigo-200 underline-offset-2 hover:text-indigo-800">
                                                    {{ $item['upload']->original_filename }}
                                                </a>
                                                <p class="mt-1 text-xs text-gray-500">{{ $item['caption'] }}</p>
                                                <p class="mt-1 text-xs text-gray-500" data-testid="gallery-source">Bron: {{ $item['upload']->sourceLabel($installerRole) }}</p>
                                                <p class="mt-1 text-xs text-gray-400">PDF · {{ number_format($item['upload']->size_bytes / 1024, 0, ',', '.') }} KB</p>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
                </div>
            </details>

            <dialog
                id="photo-lightbox"
                aria-labelledby="photo-lightbox-title"
                data-photo-lightbox
                class="w-[calc(100%-1.5rem)] max-w-5xl rounded-2xl border border-[#dde2da] bg-white p-0 text-left text-[#18201d] shadow-xl backdrop:bg-[#18201d]/70"
            >
                <div class="flex max-h-[90vh] flex-col">
                    <div class="flex items-start justify-between gap-3 border-b border-[#dde2da] px-4 py-3 sm:px-5">
                        <div class="min-w-0">
                            <h2 id="photo-lightbox-title" class="break-words text-base font-semibold text-[#18201d] line-clamp-2" data-photo-lightbox-heading></h2>
                            <p class="mt-0.5 break-words text-sm text-[#414b45] line-clamp-2" data-photo-lightbox-caption></p>
                            <p class="mt-1 hidden text-xs font-medium text-amber-800" data-photo-lightbox-label></p>
                        </div>
                        <button
                            type="button"
                            data-photo-lightbox-close
                            class="inline-flex min-h-10 shrink-0 items-center rounded-xl border border-[#dde2da] bg-white px-3 text-sm font-semibold text-[#414b45] hover:bg-[#eef1ec] focus:outline-none focus:ring-2 focus:ring-[var(--tenant-primary)] focus:ring-offset-2"
                        >
                            Sluiten
                        </button>
                    </div>
                    <div class="flex min-h-0 flex-1 items-center justify-center bg-[#eef1ec] px-3 py-4 sm:px-5">
                        <img
                            src=""
                            alt=""
                            data-photo-lightbox-image
                            class="max-h-[70vh] max-w-full object-contain"
                        >
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#dde2da] px-4 py-3 sm:px-5">
                        <div class="flex gap-2">
                            <button
                                type="button"
                                data-photo-lightbox-prev
                                class="inline-flex min-h-10 items-center rounded-xl border border-[#dde2da] bg-white px-3 text-sm font-semibold text-[#414b45] hover:bg-[#eef1ec] focus:outline-none focus:ring-2 focus:ring-[var(--tenant-primary)] focus:ring-offset-2 disabled:opacity-40"
                            >
                                Vorige foto
                            </button>
                            <button
                                type="button"
                                data-photo-lightbox-next
                                class="inline-flex min-h-10 items-center rounded-xl border border-[#dde2da] bg-white px-3 text-sm font-semibold text-[#414b45] hover:bg-[#eef1ec] focus:outline-none focus:ring-2 focus:ring-[var(--tenant-primary)] focus:ring-offset-2 disabled:opacity-40"
                            >
                                Volgende foto
                            </button>
                        </div>
                        <a
                            href="#"
                            target="_blank"
                            rel="noopener"
                            data-photo-lightbox-original
                            class="inline-flex min-h-10 items-center text-sm font-semibold text-indigo-700 underline decoration-indigo-200 underline-offset-2 hover:text-indigo-900"
                        >
                            Open origineel
                        </a>
                    </div>
                </div>
            </dialog>

            @if ($intake->is_demo && ($isAircoDossier ?? true))
                <x-demo-pdf-request :intake="$intake" />
            @endif

            @if ($intake->report)
                @php
                    $aiSummary = is_array($intake->report->meta['ai_summary'] ?? null)
                        ? $intake->report->meta['ai_summary']
                        : null;
                    $pdfReady = $intake->report->hasPdf();
                @endphp
                <details class="rounded-2xl border border-gray-200 bg-white shadow-sm">
                    <summary class="cursor-pointer list-none px-6 py-4 [&::-webkit-details-marker]:hidden">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-base font-semibold text-gray-900">Rapport</h3>
                                <p class="text-xs text-gray-500">
                                    Gegenereerd {{ $intake->report->generated_at?->timezone(config('app.timezone'))->format('d-m-Y H:i') }}
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @if ($intake->is_demo)
                                    @if ($pdfReady)
                                        <a
                                            href="{{ route('intakes.pdf', $intake) }}"
                                            class="inline-flex items-center rounded-md bg-marketing-green-dark px-3 py-2 text-sm font-semibold text-white hover:bg-marketing-green"
                                        >
                                            Download PDF
                                        </a>
                                    @elseif ($isAircoDossier ?? true)
                                        <span class="inline-flex items-center rounded-md bg-gray-100 px-3 py-2 text-xs font-medium text-gray-600">
                                            PDF op aanvraag via het formulier hierboven
                                        </span>
                                    @endif
                                @else
                                    @if ($pdfReady)
                                        <a
                                            href="{{ route('intakes.pdf', $intake) }}"
                                            class="inline-flex items-center rounded-md bg-marketing-green-dark px-3 py-2 text-sm font-semibold text-white hover:bg-marketing-green"
                                        >
                                            Download PDF
                                        </a>
                                    @else
                                        <span class="inline-flex items-center rounded-md bg-amber-100 px-3 py-2 text-xs font-medium text-amber-900">
                                            PDF wordt voorbereid…
                                        </span>
                                    @endif
                                    <a
                                        href="{{ route('intakes.show', $intake) }}"
                                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                    >
                                        Status verversen
                                    </a>
                                    <form method="POST" action="{{ route('intakes.pdf.regenerate', $intake) }}">
                                        @csrf
                                        <x-secondary-button type="submit">
                                            {{ $pdfReady ? 'PDF opnieuw genereren' : 'PDF genereren' }}
                                        </x-secondary-button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        @if (! $pdfReady && ! $intake->is_demo)
                            <p class="mt-2 text-xs text-gray-500">Ververs de status over een moment om te controleren of de PDF klaar is.</p>
                        @endif
                    </summary>
                    <div class="space-y-4 border-t border-gray-100 px-6 pb-6 pt-4">
                        @if ($aiSummary)
                            <div class="rounded-md border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-950">
                                <p class="font-semibold">AI-voorstel (niet bindend)</p>
                                @if (! empty($aiSummary['generated_at']))
                                    <p class="mt-0.5 text-xs text-sky-800">Opgesteld op {{ \Illuminate\Support\Carbon::parse($aiSummary['generated_at'])->timezone(config('app.timezone'))->format('d-m-Y H:i') }} op basis van de dossierstand van dat moment.</p>
                                @endif
                                <p class="mt-1">{{ $aiSummary['summary'] ?? '' }}</p>
                                @if (! empty($aiSummary['highlights']) && is_array($aiSummary['highlights']))
                                    <ul class="mt-2 list-disc space-y-1 pl-5">
                                        @foreach ($aiSummary['highlights'] as $highlight)
                                            <li>{{ $highlight }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endif

                        <div class="flex flex-wrap gap-2">
                            <a
                                href="{{ route('intakes.report', $intake) }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-500"
                            >
                                Rapport openen
                            </a>
                        </div>

                        <details class="rounded-lg border border-gray-200">
                            <summary class="cursor-pointer px-4 py-3 text-sm font-medium text-gray-800">
                                Voorbeeld op deze pagina
                            </summary>
                            <iframe
                                title="Opnamerapport"
                                data-lazy-report
                                data-src="{{ route('intakes.report', $intake) }}"
                                sandbox="allow-same-origin"
                                loading="lazy"
                                class="h-[32rem] w-full border-0 bg-white"
                            ></iframe>
                        </details>
                    </div>
                </details>
                <script>
                    document.querySelectorAll('details').forEach(function (details) {
                        details.addEventListener('toggle', function () {
                            if (! details.open) {
                                return;
                            }

                            details.querySelectorAll('iframe[data-lazy-report]').forEach(function (iframe) {
                                if (! iframe.src && iframe.dataset.src) {
                                    iframe.src = iframe.dataset.src;
                                }
                            });
                        });
                    });
                </script>
            @endif

            @if (in_array($intake->status, [\App\Enums\IntakeStatus::Completed, \App\Enums\IntakeStatus::Reviewed, \App\Enums\IntakeStatus::AwaitingCustomer], true))
                <details id="intake-review" @if ($errors->any()) open @endif class="scroll-mt-6 rounded-2xl border border-gray-200 bg-white shadow-sm" data-testid="review-details">
                    <summary class="cursor-pointer list-none px-6 py-4 text-base font-semibold text-gray-900 [&::-webkit-details-marker]:hidden">
                        Beoordeling
                        <span class="mt-1 block text-xs font-normal text-gray-500">Beslissing en aanvullende rondes · tik om te openen</span>
                    </summary>
                    <div class="space-y-4 border-t border-gray-100 px-6 pb-6 pt-4">
                    @php
                        $savedReview = $intake->review;
                        $reviewIsCurrent = $intake->reviewed_at !== null
                            && $savedReview !== null
                            && $savedReview->decision !== \App\Enums\ReviewDecision::Pending;
                        $reviewIsStale = $savedReview !== null
                            && $savedReview->decision !== \App\Enums\ReviewDecision::Pending
                            && $intake->reviewed_at === null;
                        $reviewStaleNotice = null;
                        if ($reviewIsStale && $savedReview->reviewed_at !== null) {
                            $firstRoundAfter = collect($followUpReview['rounds'] ?? [])
                                ->map(static fn (array $presented) => $presented['round'])
                                ->filter(static function ($round) use ($savedReview): bool {
                                    return $round->completed_at !== null
                                        && $round->completed_at->greaterThan($savedReview->reviewed_at);
                                })
                                ->sortBy(static fn ($round): int => (int) $round->round_number)
                                ->first();
                            if ($firstRoundAfter !== null) {
                                $reviewStaleNotice = 'Beoordeeld vóór ronde '.$firstRoundAfter->round_number.'. Bekijk de nieuwe aanvulling en beoordeel opnieuw.';
                            } else {
                                $reviewStaleNotice = 'Eerdere beoordeling — beoordeel opnieuw na de nieuwe aanvulling.';
                            }
                        }
                        $maxFollowUpRounds = (int) config('intake.follow_up.max_rounds', 3);
                        $usedFollowUpRounds = $intake->followUpRounds->count();
                        $followUpRoundsExhausted = $usedFollowUpRounds >= $maxFollowUpRounds;
                    @endphp
                    @if ($savedReview && ($reviewIsCurrent || $reviewIsStale))
                        @if ($reviewStaleNotice)
                            <p class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-950" data-testid="review-stale-before-round">
                                {{ $reviewStaleNotice }}
                            </p>
                        @endif
                        <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2" data-testid="review-summary">
                            <div>
                                <dt class="text-gray-500">{{ $reviewIsStale ? 'Vorige beslissing' : 'Beslissing' }}</dt>
                                <dd class="text-gray-900">{{ \App\Domains\Intake\Support\SurveyTemplates::isSchilders((string) ($intake->templateVersion?->template?->key ?? '')) && $savedReview->decision === \App\Enums\ReviewDecision::SiteVisitNeeded ? 'Langsgaan plannen' : $savedReview->decision->label() }}</dd>
                            </div>
                            <div>
                                <dt class="text-gray-500">Beoordeeld</dt>
                                <dd class="text-gray-900">{{ $savedReview->reviewed_at?->timezone(config('app.timezone'))->format('d-m-Y H:i') ?? '—' }}</dd>
                            </div>
                            {{-- Locatiebezoek niet apart tonen als de beslissing die al is. --}}
                            @if ($isAircoDossier && $savedReview->decision !== \App\Enums\ReviewDecision::SiteVisitNeeded)
                                <div>
                                    <dt class="text-gray-500">Locatiebezoek nodig</dt>
                                    <dd class="text-gray-900">{{ $savedReview->site_visit_needed ? 'Ja' : 'Nee' }}</dd>
                                </div>
                            @endif
                            @if ($isAircoDossier && $savedReview->decision !== \App\Enums\ReviewDecision::NeedMoreInfo)
                                <div>
                                    <dt class="text-gray-500">Voldoende informatie</dt>
                                    <dd class="text-gray-900">{{ $savedReview->enough_information ? 'Ja' : 'Nee' }}</dd>
                                </div>
                            @endif
                            @if ($savedReview->summary)
                                <div class="sm:col-span-2">
                                    <dt class="text-gray-500">Samenvatting</dt>
                                    <dd class="whitespace-pre-wrap text-gray-900">{{ $savedReview->summary }}</dd>
                                </div>
                            @endif
                        </dl>
                    @endif

                    @if (! empty($followUpReview['rounds']))
                        <div class="space-y-4 border-t border-gray-100 pt-4">
                            <h4 class="text-sm font-semibold text-gray-900">Aanvullende informatierondes</h4>
                            @foreach ($followUpReview['rounds'] as $presentedRound)
                                @php
                                    $round = $presentedRound['round'];
                                @endphp
                                <section class="border-l-2 border-indigo-200 pl-4" data-testid="follow-up-round-{{ $round->round_number }}">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h5 class="text-sm font-semibold text-gray-900">Ronde {{ $round->round_number }}</h5>
                                        <span class="text-xs font-medium text-gray-500">
                                            {{ $round->completed_at ? 'Aangevuld '.$round->completed_at->timezone(config('app.timezone'))->format('d-m-Y H:i') : 'Wacht op klant' }}
                                        </span>
                                    </div>
                                    <ol class="mt-3 space-y-4">
                                        @foreach ($presentedRound['items'] as $presentedItem)
                                            @php
                                                $item = $presentedItem['item'];
                                            @endphp
                                            <li class="text-sm">
                                                <p class="font-medium text-gray-900">{{ $item->prompt }}</p>
                                                @if ($item->type === \App\Enums\FollowUpItemType::Text)
                                                    <p class="mt-1 whitespace-pre-wrap text-gray-700">{{ $item->response_text ?: 'Nog niet beantwoord' }}</p>
                                                @elseif ($presentedItem['uploads'] === [])
                                                    <p class="mt-1 text-gray-500">
                                                        {{ $item->type === \App\Enums\FollowUpItemType::Photo ? 'Nog geen foto aangeleverd' : 'Nog geen document aangeleverd' }}
                                                    </p>
                                                @elseif ($item->type === \App\Enums\FollowUpItemType::Photo)
                                                    <ul class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                                                        @foreach ($presentedItem['uploads'] as $presentedUpload)
                                                            @php
                                                                $upload = $presentedUpload['upload'];
                                                            @endphp
                                                            <li class="{{ $presentedUpload['superseded'] ? 'opacity-60' : '' }}" data-testid="follow-up-upload-{{ $upload->id }}">
                                                                <a href="{{ route('installer.uploads.show', [$intake, $upload]) }}" target="_blank" rel="noopener" class="block">
                                                                    <img src="{{ route('installer.uploads.show', [$intake, $upload]) }}" alt="Aanvullende foto" class="aspect-square w-full rounded-md border border-gray-200 bg-gray-100 object-contain" loading="lazy">
                                                                </a>
                                                                @if ($presentedUpload['superseded'])
                                                                    <p class="mt-1 text-xs font-medium text-gray-500" data-testid="follow-up-superseded">
                                                                        {{ $presentedUpload['supersession_label'] }}
                                                                    </p>
                                                                @elseif ($presentedUpload['installer_label'])
                                                                    <p class="mt-1 text-xs font-medium text-amber-800" data-testid="follow-up-verdict">
                                                                        {{ $presentedUpload['installer_label'] }}
                                                                    </p>
                                                                @elseif ($presentedUpload['assessment']?->status() === \App\Domains\AI\Support\PhotoContentAssessment::STATUS_OK)
                                                                    <p class="mt-1 text-xs font-medium text-emerald-700" data-testid="follow-up-verdict">
                                                                        Bruikbaar bewijs
                                                                    </p>
                                                                @endif
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                @else
                                                    <ul class="mt-2 space-y-2">
                                                        @foreach ($presentedItem['uploads'] as $presentedUpload)
                                                            @php
                                                                $upload = $presentedUpload['upload'];
                                                            @endphp
                                                            <li>
                                                                <a href="{{ route('installer.uploads.show', [$intake, $upload]) }}" target="_blank" rel="noopener" class="font-medium text-indigo-600 underline decoration-indigo-200 underline-offset-2 hover:text-indigo-800">
                                                                    {{ $upload->original_filename }}
                                                                </a>
                                                                <span class="text-xs text-gray-500">· PDF · {{ number_format($upload->size_bytes / 1024, 0, ',', '.') }} KB</span>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ol>
                                </section>
                            @endforeach
                        </div>
                    @endif

                    {{-- Schilders kiezen via de drie kernknoppen bovenaan (core-decision); dit uitgebreide formulier is airco-only. --}}
                    @if ($isAircoDossier && $intake->status !== \App\Enums\IntakeStatus::AwaitingCustomer)
                    @php
                        // Alleen actuele beoordeling voorinvullen — na een vervolgronde opnieuw kiezen.
                        $formReviewDefaults = $reviewIsCurrent ? $savedReview : null;
                        $initialDecision = old('decision', $formReviewDefaults?->decision?->value ?? '');
                        if ($followUpRoundsExhausted && $initialDecision === \App\Enums\ReviewDecision::NeedMoreInfo->value) {
                            $initialDecision = '';
                        }
                        $oldFollowUpItems = array_values(old('follow_up_items', [['type' => 'text', 'prompt' => '']]));
                        $followUpCount = max(1, count($oldFollowUpItems));
                        $followUpRows = array_pad($oldFollowUpItems, (int) config('intake.follow_up.max_items_per_round', 5), ['type' => 'text', 'prompt' => '']);
                        $enoughInformationChecked = old(
                            'enough_information',
                            $formReviewDefaults?->enough_information,
                        );
                        // Geen stille default op "voldoende" — installateur kiest bewust.
                        $enoughInformationChecked = $enoughInformationChecked === null
                            ? false
                            : (bool) $enoughInformationChecked;
                        $siteVisitChecked = (bool) old(
                            'site_visit_needed',
                            $formReviewDefaults?->site_visit_needed ?? false,
                        );
                    @endphp
                    <form
                        method="POST"
                        action="{{ route('intakes.review', $intake) }}"
                        class="space-y-4 border-t border-gray-100 pt-4"
                        x-data="{ decision: {{ \Illuminate\Support\Js::from($initialDecision) }}, followUpCount: {{ $followUpCount }} }"
                        data-testid="review-form"
                    >
                        @csrf
                        <div>
                            <x-input-label for="decision" value="Beslissing" />
                            <select id="decision" name="decision" x-model="decision" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                <option value="">Kies een beoordeling…</option>
                                @foreach ($reviewDecisions as $decision)
                                    <option value="{{ $decision->value }}" @selected($initialDecision === $decision->value) @disabled($followUpRoundsExhausted && $decision === \App\Enums\ReviewDecision::NeedMoreInfo)>
                                        {{ $decision->label() }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($followUpRoundsExhausted)
                                <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-950" data-testid="review-follow-up-round-exhausted">
                                    {{ $usedFollowUpRounds }} van {{ $maxFollowUpRounds }} aanvullende rondes gebruikt. Nog meer info nodig is niet meer beschikbaar. Kies gericht contact of een locatiebezoek.
                                </p>
                            @endif
                            <x-input-error :messages="$errors->get('decision')" class="mt-2" />
                        </div>

                        <div class="flex flex-wrap gap-6 text-sm">
                            {{-- Beslissing “Locatiebezoek nodig” dekt dit al — geen tweede label. --}}
                            <template x-if="decision === '{{ \App\Enums\ReviewDecision::SiteVisitNeeded->value }}'">
                                <input type="hidden" name="site_visit_needed" value="1">
                            </template>
                            <label
                                class="inline-flex items-center gap-2"
                                x-show="decision !== '{{ \App\Enums\ReviewDecision::SiteVisitNeeded->value }}'"
                                data-testid="review-site-visit-needed"
                            >
                                <input type="checkbox" name="site_visit_needed" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" @checked($siteVisitChecked) :disabled="decision === '{{ \App\Enums\ReviewDecision::SiteVisitNeeded->value }}'">
                                <span>Locatiebezoek nodig</span>
                            </label>
                            <label
                                class="inline-flex items-center gap-2"
                                x-show="decision !== '{{ \App\Enums\ReviewDecision::NeedMoreInfo->value }}'"
                                data-testid="review-enough-information"
                            >
                                <input type="checkbox" name="enough_information" value="1" :disabled="decision === '{{ \App\Enums\ReviewDecision::NeedMoreInfo->value }}'" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" @checked($enoughInformationChecked)>
                                <span>Voldoende informatie</span>
                            </label>
                        </div>

                        <div>
                            <x-input-label for="summary" value="Samenvatting (optioneel)" />
                            <textarea id="summary" name="summary" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('summary', $formReviewDefaults?->summary) }}</textarea>
                            <x-input-error :messages="$errors->get('summary')" class="mt-2" />
                        </div>

                        <div x-cloak x-show="decision === '{{ \App\Enums\ReviewDecision::NeedMoreInfo->value }}'" class="space-y-3 border-l-2 border-indigo-200 pl-4">
                            <div>
                                <h4 class="text-sm font-semibold text-gray-900">Wat ontbreekt nog?</h4>
                                <p class="mt-1 text-xs text-gray-500" data-testid="review-follow-up-round-limit">
                                    Maximaal {{ $maxFollowUpRounds }} aanvullende rondes
                                    ({{ $usedFollowUpRounds }} van {{ $maxFollowUpRounds }} gebruikt).
                                </p>
                            </div>

                            @foreach ($followUpRows as $index => $item)
                                <div x-show="followUpCount > {{ $index }}" class="grid gap-2 sm:grid-cols-[10rem_1fr]">
                                    <select
                                        name="follow_up_items[{{ $index }}][type]"
                                        class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        :required="decision === '{{ \App\Enums\ReviewDecision::NeedMoreInfo->value }}' && followUpCount > {{ $index }}"
                                    >
                                        @foreach (\App\Enums\FollowUpItemType::cases() as $type)
                                            <option value="{{ $type->value }}" @selected(($item['type'] ?? 'text') === $type->value)>{{ $type->label() }}</option>
                                        @endforeach
                                    </select>
                                    <textarea
                                        name="follow_up_items[{{ $index }}][prompt]"
                                        rows="2"
                                        maxlength="500"
                                        placeholder="Concrete vraag, foto- of documentopdracht"
                                        class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        :required="decision === '{{ \App\Enums\ReviewDecision::NeedMoreInfo->value }}' && followUpCount > {{ $index }}"
                                    >{{ $item['prompt'] ?? '' }}</textarea>
                                </div>
                            @endforeach

                            <button
                                type="button"
                                x-show="followUpCount < {{ (int) config('intake.follow_up.max_items_per_round', 5) }}"
                                x-on:click="followUpCount++"
                                class="text-sm font-semibold text-indigo-700 hover:text-indigo-900"
                            >
                                Vraag toevoegen
                            </button>
                            <x-input-error :messages="$errors->get('follow_up_items')" class="mt-2" />
                            <x-input-error :messages="$errors->get('follow_up_items.*.type')" class="mt-2" />
                            <x-input-error :messages="$errors->get('follow_up_items.*.prompt')" class="mt-2" />
                        </div>

                        <x-primary-button>
                            {{ $reviewIsCurrent ? 'Beoordeling bijwerken' : 'Beoordeling opslaan' }}
                        </x-primary-button>
                    </form>
                    @endif
                    </div>
                </details>
            @endif
        </div>
    </div>

    @if ($intake->is_demo && (bool) session('public_demo_mode', false))
        <x-demo-guide
            :step="session('demo_coachmark', session('public_demo_path_chosen') ? null : 'branch')"
            :has-intake="true"
            :intake="$intake"
        />
    @endif
</x-app-layout>
