<?php

declare(strict_types=1);

namespace App\Livewire\Customer;

use App\Domains\Intake\Exceptions\CustomerLinkUnavailableException;
use App\Domains\Profielbeheer\Actions\AcceptAgreement;
use App\Domains\Profielbeheer\Actions\AcceptProfielbeheerAgreement;
use App\Domains\Profielbeheer\Actions\ConfirmProfielbeheerTerms;
use App\Domains\Profielbeheer\Actions\OverrideProfilePresence;
use App\Domains\Profielbeheer\Actions\RequestCallback;
use App\Domains\Profielbeheer\Enums\CaseStatus;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Services\AccessInstructionBuilder;
use App\Domains\Profielbeheer\Services\StatusPresenter;
use App\Domains\Profielbeheer\Support\AccessMailGate;
use App\Domains\Profielbeheer\Support\ReviewBlocks;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * UX B/C/D/E/G: Klopt dit? → Bijna klaar → Gelukt → Laat zien hoe → Foto's.
 */
final class ProfielbeheerFlow extends Component
{
    use WithFileUploads;

    public string $code = '';

    /** website | no_website | review | agreement | done | access | photos */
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

    public bool $showCallback = false;

    public string $callbackSlot = '';

    public string $callbackNote = '';

    public string $copyFlash = '';

    /** @var list<TemporaryUploadedFile> */
    public array $photoUploads = [];

    public bool $photosSent = false;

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
            $this->screen = match ($stap) {
                'fotos' => 'photos',
                'toegang' => AccessMailGate::accessStepDone($case) ? 'photos' : 'access',
                'bedankt' => 'done',
                default => AccessMailGate::accessStepDone($case) ? 'photos' : 'done',
            };

            return;
        }

        // Geen apart «Vertel kort wat je doet»-scherm: altijd direct «Klopt dit?».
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
        $this->screen = 'review';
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
        $this->screen = 'review';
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
        $this->screen = 'no_website';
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
        $this->screen = 'review';
    }

    public function skipNoWebsite(): void
    {
        $case = $this->case();
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $fields['_no_website_done'] = true;
        $case->confirmed_fields = $fields;
        $case->save();
        $this->screen = 'review';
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
        app(OverrideProfilePresence::class)->handle($this->case(), ProfilePresence::NietGeclaimd->value);
        $this->dispatch('notify', message: 'Ik pas de stappen aan: eerst claimen, daarna toegang.');
    }

    public function goAgreement(): void
    {
        $case = $this->persistDecisions();
        $blocks = ReviewBlocks::forCase($case);
        if (! ReviewBlocks::allDecided($blocks)) {
            $this->addError('blocks', 'Tik eerst bij elk blok op Klopt, Aanpassen of Overslaan.');

            return;
        }
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $fields['_review_complete'] = true;
        $case->confirmed_fields = $fields;
        $case->save();
        $this->screen = 'agreement';
    }

    public function acceptOffer(): void
    {
        if (! $this->termsAccepted) {
            $this->addError('termsAccepted', 'Vink dit aan om te starten.');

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
        $this->screen = AccessMailGate::accessStepDone($case) ? 'photos' : 'done';
    }

    public function openAccess(): void
    {
        if (AccessMailGate::accessStepDone($this->case())) {
            $this->screen = 'photos';

            return;
        }
        $this->screen = 'access';
    }

    public function openPhotos(): void
    {
        $this->screen = 'photos';
    }

    public function copyManagerEmail(): void
    {
        $this->copyFlash = (string) config('profielbeheer.manager_email');
    }

    public function confirmAgencyCreate(): void
    {
        $case = $this->case();
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $fields['_agency_create_ok'] = true;
        $case->confirmed_fields = $fields;
        $case->save();
        $this->screen = 'access';
    }

    public function toggleCallback(): void
    {
        $this->showCallback = ! $this->showCallback;
    }

    public function submitCallback(): void
    {
        $case = $this->case();
        app(RequestCallback::class)->handle($case, [
            'name' => $case->intake?->customer_name,
            'phone' => $case->intake?->customer_phone,
            'slot' => $this->callbackSlot !== '' ? $this->callbackSlot : 'zo snel mogelijk',
            'note' => $this->callbackNote,
        ]);
        $this->showCallback = false;
        $this->dispatch('notify', message: 'Ik bel je terug.');
    }

    public function sendPhotos(): void
    {
        // Upload opslaan is optioneel in deze MVP: markeer photos access + lokale melding.
        // Echte opslag via IntakeUpload kan later; UX eist geen verplichte bijschriften.
        $this->validate([
            'photoUploads' => ['array', 'max:12'],
            'photoUploads.*' => ['image', 'max:10240'],
        ]);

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
            'termsUrl' => (string) config('profielbeheer.terms_url'),
            'offer' => config('profielbeheer.offer'),
            'trialMonths' => $trialMonths,
            'hasTrial' => $trialMonths > 0,
            'termsOnly' => $case->needsTermsOnlyConfirmation(),
            'gbpReceived' => (bool) (($case->accessStatusMap()['gbp']['received'] ?? false)),
            'accessDone' => $accessDone,
            'doneCopy' => $doneCopy,
        ])->layout('layouts.profielbeheer');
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
