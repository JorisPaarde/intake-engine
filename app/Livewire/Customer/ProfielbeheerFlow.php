<?php

declare(strict_types=1);

namespace App\Livewire\Customer;

use App\Domains\Intake\Exceptions\CustomerLinkUnavailableException;
use App\Domains\Profielbeheer\Actions\AcceptAgreement;
use App\Domains\Profielbeheer\Actions\AcceptProfielbeheerAgreement;
use App\Domains\Profielbeheer\Actions\ConfirmProfielbeheerTerms;
use App\Domains\Profielbeheer\Actions\OverrideProfilePresence;
use App\Domains\Profielbeheer\Actions\RequestCallback;
use App\Domains\Profielbeheer\Actions\SendClaimAccessMail;
use App\Domains\Profielbeheer\Enums\CaseStatus;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Services\AccessInstructionBuilder;
use App\Domains\Profielbeheer\Services\StatusPresenter;
use App\Domains\Profielbeheer\Support\AccessMailGate;
use App\Domains\Profielbeheer\Support\AgencyCreateConsent;
use App\Domains\Profielbeheer\Support\CalmHelpLinks;
use App\Domains\Profielbeheer\Support\CaseTasks;
use App\Domains\Profielbeheer\Support\DutchPhone;
use App\Domains\Profielbeheer\Support\HelpPanel;
use App\Domains\Profielbeheer\Support\ReviewBlocks;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * UX: Klopt dit? → Bijna klaar → Gelukt → Laat zien hoe → Foto's.
 * Help: bottom «Lukt het niet?» + auto-open triggers; belverzoek; onbekend-vraag.
 */
final class ProfielbeheerFlow extends Component
{
    use WithFileUploads;

    public string $code = '';

    /** website | no_website | profile_question | claim_question | review | agreement | done | access | photos */
    public string $screen = 'review';

    public bool $hasWebsite = true;

    public string $websiteUrl = '';

    public string $servicesText = '';

    public string $workAreaText = '';

    public string $specialitiesText = '';

    /** @var array<string, string|null> */
    public array $blockDecisions = [];

    public ?string $editingBlock = null;

    /** @var array<string, string> */
    public array $editValues = [];

    public bool $termsAccepted = false;

    /** Consent to create Google profile (geen_profiel only). */
    public bool $agencyCreateConsent = false;

    public bool $helpOpen = false;

    public bool $showCallback = false;

    public bool $callbackConfirmed = false;

    public string $callbackName = '';

    public string $callbackPhone = '';

    /** Optional note for belverzoek (bijv. samen_regelen). */
    public string $callbackNote = '';

    public string $copyFlash = '';

    /** Soft note after «Weet ik niet» (review). */
    public string $routeUnknownNote = '';

    /** Confirmation after «Dit profiel is nog niet van mij». */
    public string $routeSwitchStatus = '';

    /** Unix ms; ignore clear from the same tap that set the status. */
    public int $routeSwitchStatusSetAt = 0;

    public int $validationFailCount = 0;

    /** @var list<TemporaryUploadedFile> */
    public array $photoUploads = [];

    public bool $photosSent = false;

    public int $helpStuckMs = 90_000;

    public function mount(string $code): void
    {
        $this->code = $code;
        $case = ProfielbeheerCase::query()->where('code', $code)->with('intake')->first();
        if ($case === null) {
            throw new NotFoundHttpException('Deze link is ongeldig.');
        }
        if ($case->case_status === CaseStatus::Terugbellen || ! $case->formIsAvailable()) {
            throw new CustomerLinkUnavailableException(
                reason: 'revoked',
                intake: $case->intake,
                message: 'Ik bel je terug. Er is geen formulier nodig.',
            );
        }
        if ($case->intake === null || ! $case->intake->isTokenValid()) {
            throw new CustomerLinkUnavailableException(
                reason: $case->intake?->token_revoked_at !== null ? 'revoked' : 'expired',
                intake: $case->intake,
                message: 'Deze link is niet meer geldig.',
            );
        }

        $this->callbackName = trim((string) ($case->intake->customer_name ?? ''));
        $this->callbackPhone = trim((string) ($case->intake->customer_phone ?? ''));
        $this->helpStuckMs = HelpPanel::stuckSecondsForScreen('review') * 1000;

        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $decisions = is_array($fields['_decisions'] ?? null) ? $fields['_decisions'] : [];
        foreach (['company', 'work', 'where_when'] as $id) {
            $this->blockDecisions[$id] = is_string($decisions[$id] ?? null) ? $decisions[$id] : null;
        }

        $this->websiteUrl = (string) ($case->website_url ?? '');
        $this->hasWebsite = $this->websiteUrl !== '';
        $this->servicesText = (string) ($fields['services'] ?? '');
        $this->workAreaText = (string) ($fields['work_area'] ?? '');

        $stap = (string) request()->query('stap', '');
        if ($case->terms_confirmed_at !== null || ($case->accepted_at !== null && ! $case->needsTermsOnlyConfirmation())) {
            $initial = match ($stap) {
                'fotos' => 'photos',
                'toegang' => AccessMailGate::accessStepDone($case) ? 'photos' : 'access',
                'bedankt' => 'done',
                default => AccessMailGate::accessStepDone($case) ? 'photos' : 'done',
            };
            $this->enterScreen($initial);

            return;
        }

        if ($case->profile_presence === ProfilePresence::Onbekend
            && ! (bool) ($fields['_profile_presence_answered'] ?? false)) {
            $this->enterScreen('profile_question');

            return;
        }

        if ($case->profile_presence === ProfilePresence::HeeftProfiel
            && $case->is_claimed === null
            && ! (bool) ($fields['_profile_presence_answered'] ?? false)) {
            $this->enterScreen('claim_question');

            return;
        }

        if ($this->websiteUrl !== '') {
            if (! ($fields['_website_confirmed'] ?? false)) {
                $fields['_website_confirmed'] = true;
                $case->confirmed_fields = $fields;
                $case->save();
            }
        } elseif (! ($fields['_website_confirmed'] ?? false) || ! ($fields['_no_website_done'] ?? false)) {
            $fields['_website_confirmed'] = true;
            $fields['_no_website_done'] = true;
            $case->confirmed_fields = $fields;
            $case->save();
        }
        $this->enterScreen('review');
    }

    public function confirmWebsite(): void
    {
        $case = $this->case();
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $fields['website'] = trim($this->websiteUrl) !== '' ? trim($this->websiteUrl) : ($fields['website'] ?? null);
        $fields['_website_confirmed'] = true;
        $case->website_url = trim($this->websiteUrl) !== '' ? trim($this->websiteUrl) : $case->website_url;
        $case->confirmed_fields = $fields;
        $case->save();
        $this->hasWebsite = true;
        $this->enterScreen($this->nextAfterWebsite($case->fresh() ?? $case));
    }

    public function skipWebsite(): void
    {
        $this->hasWebsite = false;
        $this->websiteUrl = '';
        $case = $this->case();
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $fields['_website_confirmed'] = true;
        $fields['website'] = null;
        $case->website_url = null;
        $case->confirmed_fields = $fields;
        $case->save();
        $this->enterScreen('no_website');
    }

    public function saveNoWebsite(): void
    {
        $case = $this->case();
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        if (trim($this->servicesText) !== '') {
            $fields['services'] = trim($this->servicesText);
        }
        if (trim($this->workAreaText) !== '') {
            $fields['work_area'] = trim($this->workAreaText);
        }
        if (trim($this->specialitiesText) !== '') {
            $fields['specialities'] = trim($this->specialitiesText);
        }
        $fields['_no_website_done'] = true;
        $case->confirmed_fields = $fields;
        $case->save();
        $this->enterScreen($this->nextAfterWebsite($case->fresh() ?? $case));
    }

    public function skipNoWebsite(): void
    {
        $case = $this->case();
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $fields['_no_website_done'] = true;
        $case->confirmed_fields = $fields;
        $case->save();
        $this->enterScreen($this->nextAfterWebsite($case->fresh() ?? $case));
    }

    public function answerHasProfile(): void
    {
        $this->recordCustomerTick();
        $case = $this->case();
        $lookup = is_array($case->profile_lookup_raw) ? $case->profile_lookup_raw : [];
        $claimed = $lookup['is_claimed'] ?? null;

        app(OverrideProfilePresence::class)->handle(
            $case,
            ProfilePresence::HeeftProfiel,
            is_bool($claimed) ? $claimed : null,
        );

        if ($claimed === null) {
            // Claimvraag volgt; nog niet «beantwoord» tot Ja/Nee/Weet ik niet daar.
            $this->enterScreen('claim_question');

            return;
        }

        $this->markProfileAnswered($this->case());
        $this->enterScreen('review');
    }

    public function answerNoProfile(): void
    {
        $this->recordCustomerTick();
        app(OverrideProfilePresence::class)->handle($this->case(), ProfilePresence::GeenProfiel, null);
        $this->markProfileAnswered($this->case());
        $this->enterScreen('review');
    }

    public function answerUnknownProfile(): void
    {
        $this->recordCustomerTick();
        $this->markProfileAnswered($this->case(), answered: true);
        CaseTasks::ensureRouteUnknownTask($this->case());
        $this->routeUnknownNote = 'Geen probleem. Ik zoek het voor je uit. Jij kunt gewoon verder.';
        $this->helpOpen = false;
        $this->enterScreen('review', skipAutoHelp: true);
        $this->helpOpen = false;
    }

    public function answerClaimedYes(): void
    {
        $this->recordCustomerTick();
        app(OverrideProfilePresence::class)->handle($this->case(), ProfilePresence::HeeftProfiel, true);
        $this->markProfileAnswered($this->case());
        $this->enterScreen('review');
    }

    public function answerClaimedNo(): void
    {
        $this->recordCustomerTick();
        app(OverrideProfilePresence::class)->handle($this->case(), ProfilePresence::NietGeclaimd, false);
        $this->markProfileAnswered($this->case());
        $this->enterScreen('review');
    }

    public function answerUnknownClaim(): void
    {
        $this->recordCustomerTick();
        $this->markProfileAnswered($this->case(), answered: true);
        CaseTasks::ensureRouteUnknownTask($this->case());
        $this->routeUnknownNote = 'Geen probleem. Ik zoek het voor je uit. Jij kunt gewoon verder.';
        $this->helpOpen = false;
        $this->enterScreen('review', skipAutoHelp: true);
        $this->helpOpen = false;
    }

    public function markBlockOk(string $blockId): void
    {
        $this->setDecision($blockId, 'ok');
        $this->editingBlock = null;
    }

    public function startEdit(string $blockId): void
    {
        $this->editingBlock = $blockId;
        $this->editValues = [];
        foreach (ReviewBlocks::forCase($this->case()) as $block) {
            if ($block['id'] !== $blockId) {
                continue;
            }
            foreach ($block['fields'] as $field) {
                $this->editValues[$field['key']] = (string) ($field['value'] ?? '');
            }
        }
    }

    public function saveEdit(string $blockId): void
    {
        $case = $this->case();
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        foreach ($this->editValues as $key => $value) {
            $fields[$key] = trim((string) $value) === '' ? null : trim((string) $value);
        }
        $case->confirmed_fields = $fields;
        $case->save();
        $this->setDecision($blockId, 'edited');
        $this->editingBlock = null;
    }

    public function skipBlock(string $blockId): void
    {
        $this->setDecision($blockId, 'skipped');
        $this->editingBlock = null;
    }

    public function markProfileNotMine(): void
    {
        $this->recordCustomerTick();
        $case = $this->case();
        $wasHeeftProfiel = $case->profile_presence === ProfilePresence::HeeftProfiel;
        $accessMailAlreadySent = $wasHeeftProfiel && (
            $case->terms_confirmed_at !== null
            || ($case->accepted_at !== null && ! $case->needsTermsOnlyConfirmation())
        );

        app(OverrideProfilePresence::class)->handle($case, ProfilePresence::NietGeclaimd, false);
        $this->routeSwitchStatus = 'Duidelijk. Dan claim je het eerst. Ik heb de stappen voor je aangepast.';
        $this->routeSwitchStatusSetAt = (int) floor(microtime(true) * 1000);
        $this->routeUnknownNote = '';

        if ($accessMailAlreadySent) {
            try {
                app(SendClaimAccessMail::class)->handle($this->case());
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $case = $this->case();
        if ($case->terms_confirmed_at !== null || ($case->accepted_at !== null && ! $case->needsTermsOnlyConfirmation())) {
            $this->enterScreen('access');
        }
    }

    public function goAgreement(): void
    {
        $this->recordCustomerTick();
        $case = $this->persistDecisions();
        $blocks = ReviewBlocks::forCase($case);
        if (! ReviewBlocks::allDecided($blocks)) {
            $this->addError('blocks', 'Tik eerst bij elk blok op Klopt, Aanpassen of Overslaan.');
            $this->openHelpForValidation(onlyOnSecondAttempt: true);

            return;
        }
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $fields['_review_complete'] = true;
        $case->confirmed_fields = $fields;
        $case->save();
        $this->enterScreen('agreement');
    }

    public function acceptOffer(): void
    {
        $this->recordCustomerTick();
        if (! $this->termsAccepted) {
            $this->addError('termsAccepted', 'Vink dit aan om te starten.');
            $this->openHelpForValidation(onlyOnSecondAttempt: true);

            return;
        }

        $case = $this->case();
        if ($case->needsTermsOnlyConfirmation()) {
            app(ConfirmProfielbeheerTerms::class)->handle($case);
        } elseif (class_exists(AcceptProfielbeheerAgreement::class)) {
            app(AcceptProfielbeheerAgreement::class)->handle($case);
        } else {
            app(AcceptAgreement::class)->handle($case);
        }
        $case = $this->case();
        $this->enterScreen(AccessMailGate::accessStepDone($case) ? 'photos' : 'done');
    }

    public function openAccess(): void
    {
        if (AccessMailGate::accessStepDone($this->case())) {
            $this->enterScreen('photos');

            return;
        }
        $this->enterScreen('access');
    }

    public function openPhotos(): void
    {
        $this->enterScreen('photos');
    }

    public function copyManagerEmail(): void
    {
        $this->copyFlash = (string) config('profielbeheer.manager_email');
    }

    public function updatedAgencyCreateConsent(bool $value): void
    {
        if ($value) {
            $this->resetErrorBag('agencyCreateConsent');
        }
    }

    public function confirmAgencyCreate(): void
    {
        $this->recordCustomerTick();
        $case = $this->case();
        if ($case->profile_presence !== ProfilePresence::GeenProfiel) {
            return;
        }

        if (! $this->agencyCreateConsent) {
            $this->addError('agencyCreateConsent', AgencyCreateConsent::ERROR);
            $this->dispatch('focus-agency-create-consent');

            return;
        }

        if ($case->agency_create_consent_at === null) {
            $case->agency_create_consent_at = now();
            $case->agency_create_consent_text = AgencyCreateConsent::TEXT;
            $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
            $fields['_agency_create_ok'] = true;
            $fields['_agency_create_consent_version'] = AgencyCreateConsent::VERSION;
            $case->confirmed_fields = $fields;
            $case->save();
            CaseTasks::ensureCreateProfileTask($case->fresh() ?? $case);
        }

        $this->resetErrorBag('agencyCreateConsent');
        $this->enterScreen('access');
    }

    public function toggleHelp(): void
    {
        $this->recordCustomerTick();
        if ($this->helpOpen) {
            $this->helpOpen = false;
            $this->showCallback = false;
            HelpPanel::markDismissed($this->case(), $this->screen);

            return;
        }
        $this->callbackConfirmed = false;
        $this->helpOpen = true;
    }

    public function openHelpFromTimer(): void
    {
        $case = $this->case();
        if (! HelpPanel::timerAllowed($case, $this->screen)) {
            return;
        }
        if (HelpPanel::isDismissed($case, $this->screen)) {
            return;
        }
        if ($this->helpOpen) {
            return;
        }
        if (! HelpPanel::stepUnfinished($case, $this->screen)) {
            return;
        }
        $this->helpOpen = true;
        HelpPanel::markDismissed($case, $this->screen);
    }

    public function recordCustomerTick(): void
    {
        HelpPanel::recordTick($this->case(), $this->screen);
        if ($this->routeSwitchStatus === '') {
            return;
        }
        $now = (int) floor(microtime(true) * 1000);
        // Same tap that set the status also fires the document tick listener.
        if ($this->routeSwitchStatusSetAt > 0 && ($now - $this->routeSwitchStatusSetAt) < 1500) {
            return;
        }
        $this->routeSwitchStatus = '';
        $this->routeSwitchStatusSetAt = 0;
    }

    public function toggleCallback(): void
    {
        $this->recordCustomerTick();
        $this->callbackConfirmed = false;
        $this->callbackNote = '';
        $this->showCallback = ! $this->showCallback;
        if ($this->showCallback) {
            $this->helpOpen = true;
        }
    }

    /**
     * Opens the bestaande terugbel-formulier vanaf «Samen regelen» op de toegangsstap.
     */
    public function openSamenRegelenCallback(): void
    {
        $this->recordCustomerTick();
        $this->callbackConfirmed = false;
        $this->callbackNote = 'samen_regelen';
        $this->showCallback = true;
        $this->helpOpen = true;
    }

    public function submitCallback(): void
    {
        $key = 'profielbeheer-callback:'.$this->code;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('callback', 'Je hebt net al een belverzoek gestuurd. Probeer het later nog eens.');

            return;
        }

        $this->callbackName = trim($this->callbackName);
        $this->callbackPhone = trim($this->callbackPhone);
        if ($this->callbackName === '') {
            $this->addError('callbackName', 'Vul je naam in.');

            return;
        }
        if (! DutchPhone::isValid($this->callbackPhone)) {
            $this->addError('callbackPhone', 'Vul een geldig Nederlands telefoonnummer in.');

            return;
        }

        RateLimiter::hit($key, 3600);

        $case = $this->case();
        $note = trim($this->callbackNote);
        app(RequestCallback::class)->handle($case, [
            'name' => $this->callbackName,
            'phone' => $this->callbackPhone,
            'screen' => $this->screen,
            'note' => $note !== '' ? $note : null,
        ]);
        $this->showCallback = false;
        $this->callbackConfirmed = true;
        $this->callbackNote = '';
        $this->helpOpen = true;
        $this->dispatch(
            'notify',
            message: 'Ik bel je zo snel mogelijk terug. Ga er dan even bij je computer zitten, dan lopen we het samen door.',
        );
    }

    public function sendPhotos(): void
    {
        try {
            $this->validate([
                'photoUploads' => ['array', 'max:12'],
                'photoUploads.*' => ['image', 'max:10240'],
            ]);
        } catch (ValidationException $e) {
            $this->openHelpForValidation();
            throw $e;
        }

        $case = $this->case();
        $status = is_array($case->access_status) ? $case->access_status : [];
        $status['photos'] = [
            'received' => true,
            'received_at' => now()->toIso8601String(),
            'count' => count($this->photoUploads),
        ];
        $case->access_status = $status;
        $case->save();
        $this->photosSent = true;
        $this->photoUploads = [];
    }

    /**
     * @return array<string, mixed>
     */
    public function pollAccess(): array
    {
        return app(StatusPresenter::class)->present($this->case()->fresh() ?? $this->case());
    }

    /**
     * @return array<string, array{received: bool, received_at: string|null, label: string, type_label: string}>
     */
    public function getAccessStatusProperty(): array
    {
        return ($this->case()->fresh() ?? $this->case())->accessStatusMap();
    }

    public function render(): View
    {
        $case = $this->case();
        $blocks = ReviewBlocks::forCase($this->persistDecisions(false));
        foreach ($blocks as $i => $block) {
            $blocks[$i]['decision'] = $this->blockDecisions[$block['id']] ?? $block['decision'];
        }

        $trialMonths = $case->trialMonths();
        $accessDone = AccessMailGate::accessStepDone($case);
        $doneCopy = match (true) {
            $case->profile_presence === ProfilePresence::GeenProfiel => 'Ik heb je gegevens. De volgende stap is je Google-profiel.',
            $case->profile_presence === ProfilePresence::Onbekend => 'Ik zoek uit hoe jouw Google-profiel ervoor staat en bel je daarover. Je hoeft nu niets te doen.',
            $accessDone => 'Ik heb je gegevens. Stuur me nu foto’s van je werk.',
            default => 'Ik heb je gegevens. De volgende stap is mij toegang geven tot je Google-profiel.',
        };

        return view('livewire.customer.profielbeheer-flow', [
            'case' => $case,
            'blocks' => $blocks,
            'allDecided' => ReviewBlocks::allDecided($blocks),
            'instructions' => app(AccessInstructionBuilder::class)->forCase($case),
            'managerEmail' => (string) config('profielbeheer.manager_email'),
            'phone' => (string) config('profielbeheer.phone'),
            'phoneTel' => (string) config('profielbeheer.phone_tel'),
            'whatsappUrl' => (string) config('profielbeheer.whatsapp_url'),
            'samenRegelenWhatsappUrl' => CalmHelpLinks::samenRegelenWhatsapp($case),
            'termsUrl' => (string) config('profielbeheer.terms_url'),
            'offer' => config('profielbeheer.offer'),
            'trialMonths' => $trialMonths,
            'hasTrial' => $trialMonths > 0,
            'termsOnly' => $case->needsTermsOnlyConfirmation(),
            'gbpReceived' => (bool) (($case->accessStatusMap()['gbp']['received'] ?? false)),
            'accessDone' => $accessDone,
            'doneCopy' => $doneCopy,
            'helpMailto' => CalmHelpLinks::helpEmail($case),
            'profileCreated' => CaseTasks::isProfileCreated($case),
            'createProfileOpen' => CaseTasks::hasOpen($case, CaseTasks::TYPE_CREATE_PROFILE),
        ])->layout('layouts.profielbeheer');
    }

    private function enterScreen(string $screen, bool $skipAutoHelp = false): void
    {
        $this->screen = $screen;
        $this->showCallback = false;
        $this->validationFailCount = 0;
        $this->helpStuckMs = HelpPanel::stuckSecondsForScreen($screen) * 1000;
        if (! $this->callbackConfirmed) {
            // keep confirmation visible across screens until dismissed via toggle
        }

        $case = $this->case();
        if ($screen === 'access') {
            $case = HelpPanel::ensureAccessRequestedAt($case);
        }

        // Page load alone does not mark seen; first customer tick does.
        $shouldOpen = ! $skipAutoHelp && HelpPanel::shouldAutoOpenOnEnter($case, $screen);

        if ($shouldOpen) {
            $this->helpOpen = true;
            HelpPanel::markDismissed($this->case(), $screen);
        } elseif (! $skipAutoHelp) {
            $this->helpOpen = false;
        }
    }

    private function openHelpForValidation(bool $onlyOnSecondAttempt = false): void
    {
        $this->validationFailCount++;
        if ($onlyOnSecondAttempt && $this->validationFailCount < 2) {
            return;
        }

        $case = $this->case();
        $this->helpOpen = true;
        HelpPanel::markDismissed($case, $this->screen);
    }

    private function nextAfterWebsite(ProfielbeheerCase $case): string
    {
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        if ($case->profile_presence === ProfilePresence::Onbekend
            && ! (bool) ($fields['_profile_presence_answered'] ?? false)) {
            return 'profile_question';
        }

        return 'review';
    }

    private function markProfileAnswered(ProfielbeheerCase $case, bool $answered = true): ProfielbeheerCase
    {
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $fields['_profile_presence_answered'] = $answered;
        $case->confirmed_fields = $fields;
        $case->save();

        return $case->fresh() ?? $case;
    }

    private function case(): ProfielbeheerCase
    {
        return ProfielbeheerCase::query()
            ->where('code', $this->code)
            ->with('intake')
            ->firstOrFail();
    }

    private function setDecision(string $blockId, string $decision): void
    {
        $this->blockDecisions[$blockId] = $decision;
        $this->persistDecisions();
        $this->resetErrorBag('blocks');
    }

    private function persistDecisions(bool $write = true): ProfielbeheerCase
    {
        $case = $this->case();
        if (! $write) {
            return $case;
        }

        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $fields['_decisions'] = $this->blockDecisions;
        $case->confirmed_fields = $fields;
        $case->save();

        return $case;
    }
}
