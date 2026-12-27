<?php

declare(strict_types=1);

namespace App\Domains\AI\Actions;

use App\Domains\AI\Exceptions\AiClientException;
use App\Domains\AI\Models\AiRun;
use App\Domains\AI\Services\AiGateway;
use App\Domains\AI\Services\AiTraceHandle;
use App\Domains\AI\Services\AiTraceRecorder;
use App\Domains\AI\Services\IntakeAttentionContextBuilder;
use App\Domains\AI\Services\PromptVersionRepository;
use App\Domains\AI\Support\AiFailureLogContext;
use App\Domains\AI\Support\DerivedClaimConfidenceGuard;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\IntakeAttentionPoint;
use App\Enums\AiRunStatus;
use App\Enums\AiRunType;
use App\Enums\AiTraceCallType;
use App\Enums\AttentionPointSource;
use App\Enums\AttentionPointStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Proposes non-binding attention points for an intake (BL-007). AI is supporting,
 * never source of truth (ADR-0005): points land as `proposed` and the installer
 * accepts or dismisses them. Soft-fail: any failure leaves existing points
 * untouched; an already-created run is marked failed.
 */
final class SuggestAttentionPoints
{
    public function __construct(
        private readonly AiGateway $aiGateway,
        private readonly PromptVersionRepository $promptVersions,
        private readonly IntakeAttentionContextBuilder $contextBuilder,
        private readonly AiTraceRecorder $traceRecorder,
        private readonly DerivedClaimConfidenceGuard $claimGuard,
    ) {}

    public function handle(Intake $intake): ?AiRun
    {
        $run = null;
        $trace = null;
        $model = (string) config('ai.model', 'gpt-4o-mini');
        $temperature = (float) config('ai.temperature', 0.2);
        $timeoutSeconds = max(1, (int) config('ai.timeout_seconds', 20));

        try {
            $promptName = (string) config('ai.attention_points_prompt', 'attention_points');
            $promptVersion = $this->promptVersions->version($promptName);
            $promptBody = $this->promptVersions->body($promptName);
            $provider = (string) config('ai.provider', 'null');
            $payload = $this->contextBuilder->build($intake);
            $inputHash = $this->payloadHash($payload);
            $modelParameters = [
                'model' => $model,
                'temperature' => $temperature,
                'timeout_seconds' => $timeoutSeconds,
                'response_format_type' => 'json_object',
                'schema' => $promptVersion,
            ];

            $run = AiRun::query()->create([
                'intake_id' => $intake->id,
                'type' => AiRunType::AttentionPoints,
                'provider' => $provider,
                'model' => $model,
                'prompt_version' => $promptVersion,
                'input_hash' => $inputHash,
                'output' => null,
                'status' => AiRunStatus::Pending,
                'started_at' => now(),
            ]);

            $trace = $this->traceRecorder->start($intake, AiTraceCallType::AttentionPoints, [
                'ai_run_id' => $run->id,
                'provider' => $provider,
                'model' => $model,
                'prompt_version' => $promptVersion,
                'model_parameters' => $modelParameters,
            ]);

            $trace->recordRequest(
                systemAndUser: [
                    'system' => $promptBody,
                    'user' => $payload,
                ],
                promptVersion: $promptVersion,
                modelParameters: $modelParameters,
            );

            $result = $this->aiGateway->complete(
                prompt: $promptBody,
                input: $payload,
                promptVersion: $promptVersion,
                model: $model,
                temperature: $temperature,
                timeoutSeconds: $timeoutSeconds,
            );
            $trace->recordProviderResult($result);

            try {
                $points = $this->validateOutput($result->output, $payload);
                $trace->recordParsed(['points' => $points]);
            } catch (ValidationException $exception) {
                $trace->recordParsed([], $exception->errors());
                throw $exception;
            }

            $completionAttributes = $run->completionResultAttributes($result, $model) + [
                'status' => AiRunStatus::Succeeded,
                'output' => ['points' => $points],
                'finished_at' => now(),
                'error_message' => null,
            ];
            try {
                $this->persistProposals($intake, $points, $inputHash, $run, $completionAttributes, $trace);
                $trace->flushBuffer();
            } catch (Throwable $transactionException) {
                $trace->discardBuffer();
                throw $transactionException;
            }
            $trace->linkAiRun($run->fresh() ?? $run);
            $trace->stopProcessTimer();
            $trace->succeed();

            return $run->fresh() ?? $run;
        } catch (Throwable $e) {
            $errorClass = $e instanceof AiClientException
                ? ($e->errorClass ?? class_basename($e))
                : ($e instanceof ValidationException ? 'validation' : class_basename($e));

            Log::warning('AI attention points failed', [
                'intake_id' => $intake->id,
                'ai_run_id' => $run?->id,
                'ai_trace_id' => $trace?->traceId(),
                'error_class' => $errorClass,
                ...AiFailureLogContext::from($e),
            ]);

            if ($run !== null) {
                $failAttributes = [
                    'status' => AiRunStatus::Failed,
                    'model' => $model,
                    'error_message' => Str::limit($e->getMessage(), 1000, ''),
                    'finished_at' => now(),
                ];
                if ($e instanceof AiClientException) {
                    if (is_string($e->model) && $e->model !== '') {
                        $failAttributes['model'] = $e->model;
                    }
                    if (is_array($e->usage)) {
                        $failAttributes['input_tokens'] = $e->usage['input_tokens'] ?? null;
                        $failAttributes['output_tokens'] = $e->usage['output_tokens'] ?? null;
                        $failAttributes['total_tokens'] = $e->usage['total_tokens'] ?? null;
                    }
                }
                $run->update($failAttributes);
                $trace?->linkAiRun($run->fresh() ?? $run);
                $trace?->discardBuffer();
                $trace?->fail($e->getMessage(), $e);

                return $run->fresh() ?? $run;
            }

            $trace?->fail($e->getMessage(), $e);

            return null;
        }
    }

    /**
     * Same validation + DerivedClaimConfidenceGuard path as handle() (eval reuse).
     * Behaviour-identical to the private validate step; does not persist.
     *
     * @param  array<string, mixed>  $output
     * @param  array<string, mixed>  $payload
     * @return list<array{code: string, label: string, confidence: string|null, evidence: list<array{source_type: string, reference: string}>}>
     */
    public function applyPipelineToOutput(array $output, array $payload): array
    {
        return $this->validateOutput($output, $payload);
    }

    /**
     * @param  array<string, mixed>  $output
     * @param  array<string, mixed>  $payload
     * @return list<array{code: string, label: string, confidence: string|null, evidence: list<array{source_type: string, reference: string}>}>
     */
    private function validateOutput(array $output, array $payload): array
    {
        $validator = Validator::make($output, [
            'points' => ['present', 'array', 'max:20'],
            'points.*.code' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_]+$/'],
            'points.*.label' => ['required', 'string', 'max:500'],
            'points.*.confidence' => ['required', 'string', 'in:low,medium,high'],
            'points.*.evidence' => ['required', 'array', 'min:1', 'max:10'],
            'points.*.evidence.*.source_type' => ['required', 'string', 'in:answer,external_fact,upload,follow_up,installer_review,pipe_route,system_attention_point'],
            'points.*.evidence.*.reference' => ['required', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->toArray());
        }

        /** @var array{points: list<array{code: string, label: string, confidence: string, evidence: list<array{source_type: string, reference: string}>}>} $validated */
        $validated = $validator->validated();
        $availableEvidence = $this->availableEvidenceReferences($payload);

        $points = [];
        $seen = [];
        foreach ($validated['points'] as $point) {
            $code = $point['code'];
            if (isset($seen[$code])) {
                continue;
            }
            $seen[$code] = true;

            foreach ($point['evidence'] as $evidence) {
                if (! in_array($evidence['reference'], $availableEvidence[$evidence['source_type']] ?? [], true)) {
                    throw ValidationException::withMessages([
                        'points' => 'AI-bewijs verwijst niet naar de verzonden dossiercontext.',
                    ]);
                }
            }

            $ceiling = $this->claimGuard->ceilingFromAttentionEvidence($point['evidence'], $payload);
            // Soft observation wording in the claim itself also caps confidence.
            if ($this->claimGuard->textLooksHedged($point['label']) || $this->claimGuard->claimsOverconfidentFact($point['label'])) {
                $ceiling = $this->claimGuard->mergeCeilings($ceiling, 'medium');
            }
            $normalized = $this->claimGuard->normalizeDerivedText(trim($point['label']), $ceiling);

            $points[] = [
                'code' => $code,
                'label' => $normalized['text'],
                'confidence' => $this->claimGuard->capConfidence($point['confidence'], $ceiling),
                'evidence' => $point['evidence'],
            ];
        }

        return $this->rejectContradictedMissingPhotoClaims($points, $payload);
    }

    /**
     * Drop AI points that claim missing overview/photos when uploads already exist.
     *
     * @param  list<array{code: string, label: string, confidence: string|null, evidence: list<array{source_type: string, reference: string}>}>  $points
     * @param  array<string, mixed>  $payload
     * @return list<array{code: string, label: string, confidence: string|null, evidence: list<array{source_type: string, reference: string}>}>
     */
    private function rejectContradictedMissingPhotoClaims(array $points, array $payload): array
    {
        $uploads = is_array($payload['uploads'] ?? null) ? $payload['uploads'] : [];
        if ($uploads === []) {
            return $points;
        }

        $hasOverviewUpload = false;
        foreach ($uploads as $upload) {
            if (! is_array($upload)) {
                continue;
            }
            $questionKey = (string) ($upload['question_key'] ?? '');
            $questionLabel = mb_strtolower((string) ($upload['question_label'] ?? ''));
            if ($questionKey === 'overview_photos'
                || str_contains($questionLabel, 'overzicht')) {
                $hasOverviewUpload = true;
                break;
            }
        }

        if (! $hasOverviewUpload) {
            // Schilders e.d.: enige foto is de overzichtsfoto.
            $templateKey = (string) ($payload['template_key'] ?? '');
            if ($templateKey !== '' && $templateKey !== 'airco') {
                $hasOverviewUpload = true;
            }
        }

        if (! $hasOverviewUpload) {
            return $points;
        }

        $filtered = [];
        foreach ($points as $point) {
            $label = mb_strtolower($point['label']);
            $code = mb_strtolower($point['code']);
            $claimsMissingOverview = str_contains($label, 'geen overzichtsfoto')
                || str_contains($code, 'missing_overview')
                || str_contains($code, 'no_overview')
                || (
                    str_contains($label, 'overzichtsfoto')
                    && (
                        str_contains($label, 'niet geüpload')
                        || str_contains($label, 'niet geupload')
                        || str_contains($label, 'ontbreekt')
                        || str_contains($label, 'nog niet')
                    )
                );

            if ($claimsMissingOverview) {
                continue;
            }

            $filtered[] = $point;
        }

        return $filtered;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, list<string>>
     */
    private function availableEvidenceReferences(array $payload): array
    {
        $references = [
            'answer' => [],
            'external_fact' => [],
            'upload' => [],
            'follow_up' => [],
            'installer_review' => [],
            'pipe_route' => [],
            'system_attention_point' => [],
        ];

        foreach (is_array($payload['answer_context'] ?? null) ? $payload['answer_context'] : [] as $answer) {
            $this->addEvidenceReference($references['answer'], $answer, 'reference');
        }

        foreach (is_array($payload['external_fact_context'] ?? null) ? $payload['external_fact_context'] : [] as $fact) {
            $this->addEvidenceReference($references['external_fact'], $fact, 'reference');
        }

        foreach (is_array($payload['uploads'] ?? null) ? $payload['uploads'] : [] as $upload) {
            $this->addEvidenceReference($references['upload'], $upload, 'reference');
        }

        foreach (is_array($payload['follow_up'] ?? null) ? $payload['follow_up'] : [] as $round) {
            foreach (is_array($round) && is_array($round['items'] ?? null) ? $round['items'] : [] as $item) {
                $this->addEvidenceReference($references['follow_up'], $item, 'reference');
            }
        }

        if (is_array($payload['installer_review'] ?? null)) {
            $this->addEvidenceReference($references['installer_review'], $payload['installer_review'], 'reference');
        }

        foreach (is_array($payload['pipe_routes'] ?? null) ? $payload['pipe_routes'] : [] as $route) {
            $this->addEvidenceReference($references['pipe_route'], $route, 'reference');
        }

        foreach (is_array($payload['system_attention_points'] ?? null) ? $payload['system_attention_points'] : [] as $point) {
            $this->addEvidenceReference($references['system_attention_point'], $point, 'reference');
        }

        return array_map(
            static fn (array $values): array => array_values(array_unique($values)),
            $references,
        );
    }

    /** @param list<string> $references */
    private function addEvidenceReference(array &$references, mixed $context, string $key): void
    {
        if (is_array($context) && is_string($context[$key] ?? null) && $context[$key] !== '') {
            $references[] = $context[$key];
        }
    }

    /**
     * Idempotent on (intake, code): never duplicates, and respects a prior
     * accept/dismiss decision. Stale still-proposed points that no longer apply
     * are removed; accepted/dismissed ones are kept.
     *
     * @param  list<array{code: string, label: string, confidence: string|null, evidence: list<array{source_type: string, reference: string}>}>  $points
     * @param  array<string, mixed>  $completionAttributes
     */
    private function persistProposals(
        Intake $intake,
        array $points,
        string $inputHash,
        AiRun $run,
        array $completionAttributes,
        AiTraceHandle $trace,
    ): void {
        DB::transaction(function () use ($intake, $points, $inputHash, $run, $completionAttributes, $trace): void {
            $trace->beginBuffer();
            $lockedIntake = Intake::query()->whereKey($intake->id)->lockForUpdate()->firstOrFail();

            if (! hash_equals($inputHash, $this->payloadHash($this->contextBuilder->build($lockedIntake)))) {
                throw new \RuntimeException('Intakecontext gewijzigd tijdens AI-analyse; resultaat niet toegepast.');
            }

            $codes = array_column($points, 'code');

            $intake->attentionPoints()
                ->where('source', AttentionPointSource::Ai)
                ->where('status', AttentionPointStatus::Proposed)
                ->when($codes !== [], fn ($query) => $query->whereNotIn('code', $codes))
                ->delete();

            foreach ($points as $point) {
                $existing = $intake->attentionPoints()
                    ->where('source', AttentionPointSource::Ai)
                    ->where('code', $point['code'])
                    ->lockForUpdate()
                    ->first();

                if ($existing === null) {
                    IntakeAttentionPoint::query()->create([
                        'intake_id' => $intake->id,
                        'source' => AttentionPointSource::Ai,
                        'code' => $point['code'],
                        'label' => $point['label'],
                        'status' => AttentionPointStatus::Proposed,
                        'ai_confidence' => $point['confidence'],
                        'evidence' => $point['evidence'],
                    ]);

                    continue;
                }

                // Keep an accepted/dismissed decision; refresh only a still-proposed point.
                if ($existing->status === AttentionPointStatus::Proposed) {
                    $existing->update([
                        'label' => $point['label'],
                        'ai_confidence' => $point['confidence'],
                        'evidence' => $point['evidence'],
                    ]);
                }
            }

            AiRun::query()->whereKey($run->id)->update($completionAttributes);
            $trace->step('apply', ['point_count' => count($points)]);
            $trace->recordFieldOutcomes(array_map(
                static fn (array $point): array => [
                    'question_key' => $point['code'],
                    'disposition' => 'accepted',
                    'confidence' => $point['confidence'],
                    'source' => 'ai',
                    'reason' => 'proposed_attention_point',
                    'has_value' => true,
                ],
                $points,
            ));
        }, 3);
    }

    /** @param array<string, mixed> $payload */
    private function payloadHash(array $payload): string
    {
        return hash('sha256', (string) json_encode($payload, JSON_THROW_ON_ERROR));
    }
}
