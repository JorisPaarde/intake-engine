<?php

declare(strict_types=1);

namespace App\Domains\Intake\Actions;

use App\Domains\AI\Jobs\PrefillFromCustomerWishesJob;
use App\Domains\AI\Jobs\SuggestAttentionPointsJob;
use App\Domains\AI\Jobs\SummarizeIntakeJob;
use App\Domains\AI\Jobs\SynthesizeSurveyDossierJob;
use App\Domains\Intake\Jobs\GenerateIntakePdfJob;
use App\Domains\Intake\Models\GeneratedReport;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\IntakeActivityEvent;
use App\Domains\Intake\Models\IntakeAnswer;
use App\Domains\Intake\Models\IntakeAttentionPoint;
use App\Domains\Intake\Services\CompletenessChecker;
use App\Domains\Intake\Services\DecisionReadinessService;
use App\Domains\Intake\Services\DossierManager;
use App\Domains\Intake\Services\GenerateIntakeReportHtml;
use App\Domains\Intake\Support\MustAcceptQuestions;
use App\Domains\Intake\Support\SimpleCustomerFlow;
use App\Domains\Intake\Support\SurveyTemplates;
use App\Enums\AttentionPointSource;
use App\Enums\IntakeStatus;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CompleteIntake
{
    public function __construct(
        private readonly CompletenessChecker $completenessChecker,
        private readonly DossierManager $dossierManager,
        private readonly DecisionReadinessService $decisionReadiness,
        private readonly GenerateIntakeReportHtml $generateIntakeReportHtml,
    ) {}

    public function handle(Intake $intake): Intake
    {
        $version = $intake->templateVersion()
            ->with(['sections.questions.options', 'sections.questions.rules', 'template'])
            ->firstOrFail();

        $completed = DB::transaction(function () use ($intake, $version): Intake {
            $intake = Intake::query()->whereKey($intake->id)->lockForUpdate()->firstOrFail();

            if (! in_array($intake->status, [IntakeStatus::Sent, IntakeStatus::InProgress], true)) {
                throw ValidationException::withMessages([
                    'intake' => 'Deze opname kan niet meer worden afgerond.',
                ]);
            }

            $check = $this->completenessChecker->check($intake, $version);

            if (! $check['is_complete']) {
                $mustAcceptMissing = collect($check['missing'])
                    ->first(static fn (array $item): bool => $item['reason'] === 'must_accept');

                throw ValidationException::withMessages([
                    'completeness' => is_array($mustAcceptMissing)
                        ? MustAcceptQuestions::refusalMessageForIntake($intake, $mustAcceptMissing['question_key'])
                        : 'Nog niet alles is ingevuld. Controleer de ontbrekende onderdelen.',
                ]);
            }

            $snapshot = [
                'is_complete' => true,
                'missing' => [],
                'attention_points' => $check['attention_points'],
                'checked_at' => now()->toIso8601String(),
                'template_version' => $version->version,
                'template_key' => $version->template?->key,
            ];

            if ($version->template !== null && SurveyTemplates::isSchilders((string) $version->template->key)) {
                $this->syncSchildersContactCorrections($intake);
            }

            $html = $this->generateIntakeReportHtml->handle(
                $intake,
                $version,
                $check['attention_points'],
            );

            $intake->update([
                'status' => IntakeStatus::Completed,
                'completed_at' => now(),
                'progress_percent' => 100,
                'completeness_snapshot' => $snapshot,
            ]);

            IntakeAttentionPoint::query()
                ->where('intake_id', $intake->id)
                ->where('source', AttentionPointSource::System)
                ->delete();

            foreach ($check['attention_points'] as $point) {
                IntakeAttentionPoint::query()->create([
                    'intake_id' => $intake->id,
                    'source' => AttentionPointSource::System,
                    'code' => $point['code'],
                    'label' => $point['label'],
                    'is_resolved' => false,
                ]);
            }

            GeneratedReport::query()->updateOrCreate(
                ['intake_id' => $intake->id],
                [
                    'html' => $html,
                    'meta' => [
                        'attention_point_codes' => array_column($check['attention_points'], 'code'),
                        'template_version' => $version->version,
                    ],
                    'generated_at' => now(),
                ],
            );

            IntakeActivityEvent::query()->create([
                'intake_id' => $intake->id,
                'actor_type' => 'customer',
                'actor_id' => null,
                'event' => 'intake_completed',
                'properties' => [
                    'attention_points' => array_column($check['attention_points'], 'code'),
                ],
                'created_at' => now(),
            ]);

            return $intake->fresh(['report', 'attentionPoints']) ?? $intake;
        }, 3);

        $this->dossierManager->initialize($completed);
        $this->decisionReadiness->recalculate($completed);

        // Demo mag dezelfde AI-jobs draaien als productie zodat prospects foto-/tekst-AI zien.
        // Mail en PDF blijven uit.
        // Chain: summary → attention → synthesis so the apply-hash runs on a stable
        // post-attention context (parallel dispatch raced on staging intakes 86/87).
        // BL-172: wensentekst eerst door de catalogus-prefill, zodat samenvatting en
        // synthese de nieuwe feiten al zien.
        $chain = [];
        if ($this->hasCustomerWishes($completed)) {
            $chain[] = new PrefillFromCustomerWishesJob($completed->id);
        }
        $chain[] = new SummarizeIntakeJob($completed->id);
        $chain[] = new SuggestAttentionPointsJob($completed->id);
        $chain[] = new SynthesizeSurveyDossierJob($completed->id);
        Bus::chain($chain)->dispatch();

        if (! $completed->is_demo) {
            GenerateIntakePdfJob::dispatch($completed->id);
            app(SendInstallerIntakeCompleted::class)->handle($completed);
        }

        return $completed;
    }

    private function hasCustomerWishes(Intake $intake): bool
    {
        // Wensen (BL-172) of correcties op de controlepagina (BL-174).
        return IntakeAnswer::query()
            ->where('intake_id', $intake->id)
            ->whereIn('question_key', [SimpleCustomerFlow::WISH_QUESTION_KEY, 'customer_corrections'])
            ->whereNull('section_instance_key')
            ->whereNull('prefill_source')
            ->get()
            ->contains(static function (IntakeAnswer $answer): bool {
                $text = is_array($answer->value) ? ($answer->value['text'] ?? null) : null;

                return is_string($text) && mb_strlen(trim($text)) >= 3;
            });
    }

    /**
     * Schildersopname: gecorrigeerde contact-/adresantwoorden worden de hoofdgegevens van de intake.
     * Lege antwoorden overschrijven niets.
     */
    private function syncSchildersContactCorrections(Intake $intake): void
    {
        $map = [
            'contact_name' => 'customer_name',
            'contact_email' => 'customer_email',
            'contact_phone' => 'customer_phone',
            'site_postal_code' => 'address_postal_code',
            'site_address' => 'address_line',
        ];

        $answers = IntakeAnswer::query()
            ->where('intake_id', $intake->id)
            ->whereIn('question_key', array_keys($map))
            ->whereNull('section_instance_key')
            ->get()
            ->keyBy('question_key');

        $updates = [];
        foreach ($map as $questionKey => $column) {
            $value = $answers->get($questionKey)?->value;
            $text = is_array($value) ? ($value['text'] ?? null) : null;
            $text = is_string($text) ? trim($text) : '';

            if ($text !== '' && $text !== $intake->{$column}) {
                $updates[$column] = $text;
            }
        }

        // Geen plaatsveld in de klantflow: bij een andere postcode is de oude plaats niet meer betrouwbaar.
        if (isset($updates['address_postal_code'])) {
            $before = strtoupper((string) preg_replace('/\s+/', '', (string) $intake->address_postal_code));
            $after = strtoupper((string) preg_replace('/\s+/', '', $updates['address_postal_code']));
            if ($before !== $after && filled($intake->address_city)) {
                $updates['address_city'] = null;
            }
        }

        if ($updates !== []) {
            $intake->update($updates);
        }
    }
}
