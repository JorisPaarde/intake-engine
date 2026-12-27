<?php

declare(strict_types=1);

namespace App\Domains\Intake\Support;

use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\IntakeAnswer;
use App\Domains\Intake\Models\IntakeQuestion;
use App\Domains\Intake\Models\IntakeTemplateVersion;
use App\Domains\Intake\Models\IntakeUpload;
use App\Domains\Intake\Services\IntakeStepBuilder;
use App\Enums\QuestionType;

/**
 * Antwoorden en foto’s per wizardstap in gewone taal, voor het controle-overzicht vóór versturen
 * (met Wijzigen per blok, M3) en het volledige bedankoverzicht. Werkt op de zichtbare stappen van de
 * opname, dus verborgen binnen-/buitenvragen komen niet voor. Geen interne keys of enums.
 *
 * @phpstan-type OverviewItem array{label: string, value: string}
 * @phpstan-type OverviewBlock array{
 *     key: string,
 *     title: string,
 *     edit_question_key: string,
 *     edit_instance_key: string|null,
 *     items: list<OverviewItem>,
 *     photos: list<IntakeUpload>
 * }
 */
final class CustomerAnswerOverview
{
    /**
     * @param  list<array<string, mixed>>|null  $steps  reeds berekende wizardstappen; anders opnieuw gebouwd
     * @return list<OverviewBlock>
     */
    public static function forIntake(Intake $intake, ?array $steps = null): array
    {
        $intake->loadMissing([
            'answers',
            'uploads',
            'templateVersion.sections.questions.options',
            'templateVersion.sections.questions.rules',
        ]);

        $version = $intake->templateVersion;
        if (! $version instanceof IntakeTemplateVersion) {
            return [];
        }

        $steps ??= app(IntakeStepBuilder::class)->build($intake, $version);
        $builder = app(IntakeStepBuilder::class);
        $blocks = [];

        foreach ($steps as $step) {
            $kind = (string) ($step['kind'] ?? 'question');
            if (! in_array($kind, ['question', 'question_group'], true)) {
                continue;
            }

            if (($step['review_page'] ?? false) === true) {
                continue;
            }

            $sectionKey = (string) ($step['section_key'] ?? '');
            $instanceKey = isset($step['section_instance_key']) && is_string($step['section_instance_key'])
                ? $step['section_instance_key']
                : null;
            $questionKeys = $kind === 'question_group'
                ? array_values(array_filter(
                    is_array($step['group_question_keys'] ?? null) ? $step['group_question_keys'] : [],
                    'is_string',
                ))
                : [(string) ($step['question_key'] ?? '')];

            $items = [];
            $photos = [];
            foreach ($questionKeys as $questionKey) {
                $question = $builder->questionForStep($version, $sectionKey, $questionKey);
                if (! $question instanceof IntakeQuestion
                    || InternalCustomerQuestions::hidesFromCustomer($question)
                    || MustAcceptQuestions::requiresAcceptance($question)) {
                    continue;
                }

                if ($question->type === QuestionType::Photo) {
                    $uploads = self::uploadsFor($intake, $question->key, $instanceKey);
                    if ($uploads === []) {
                        continue;
                    }
                    $count = count($uploads);
                    $items[] = [
                        'label' => $question->label,
                        'value' => $count === 1 ? '1 foto' : $count.' foto’s',
                    ];
                    array_push($photos, ...$uploads);

                    continue;
                }

                $answer = $intake->answers->first(
                    static fn (IntakeAnswer $row): bool => $row->question_key === $question->key
                        && ($row->section_instance_key ?? null) === $instanceKey,
                );
                if (! $answer instanceof IntakeAnswer) {
                    continue;
                }

                $display = CustomerCompletionSummary::displayValue($question, $answer);
                if ($display === null) {
                    continue;
                }

                $items[] = ['label' => $question->label, 'value' => $display];
            }

            if ($items === []) {
                continue;
            }

            $title = $kind === 'question_group'
                ? (string) ($step['title'] ?? '')
                : (string) ($step['section_title'] ?? '');

            $blocks[] = [
                'key' => (string) ($step['key'] ?? $sectionKey),
                'title' => $title !== '' ? $title : (string) ($step['section_title'] ?? ''),
                'edit_question_key' => (string) ($step['question_key'] ?? ''),
                'edit_instance_key' => $instanceKey,
                'items' => $items,
                'photos' => $photos,
            ];
        }

        return $blocks;
    }

    /**
     * @return list<IntakeUpload>
     */
    private static function uploadsFor(Intake $intake, string $questionKey, ?string $instanceKey): array
    {
        return $intake->uploads
            ->filter(static fn (IntakeUpload $upload): bool => $upload->question_key === $questionKey
                && ($upload->section_instance_key ?? null) === $instanceKey
                && $upload->purged_at === null
                && $upload->intake_follow_up_item_id === null)
            ->sortBy('id')
            ->values()
            ->all();
    }
}
