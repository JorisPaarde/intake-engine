<?php

declare(strict_types=1);

namespace App\Domains\Intake\Support;

use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\IntakeQuestion;
use App\Domains\Intake\Services\AnswerValueReader;
use App\Enums\QuestionType;

/**
 * Boolean questions that must be accepted (true), not merely answered.
 *
 * Keys come from config/intake.php; templates may also set meta.must_accept.
 * No template version bump required — applies to all pinned versions.
 * Prefill never counts as acceptance (customer must tick explicitly).
 */
final class MustAcceptQuestions
{
    public static function requiresAcceptance(IntakeQuestion $question): bool
    {
        if ($question->type !== QuestionType::Boolean) {
            return false;
        }

        if (($question->meta['must_accept'] ?? false) === true) {
            return true;
        }

        /** @var list<string> $keys */
        $keys = config('intake.must_accept_question_keys', []);

        return in_array($question->key, $keys, true);
    }

    /**
     * @param  array<string, mixed>|null  $value
     */
    public static function isAccepted(?array $value, ?string $prefillSource = null): bool
    {
        if ($prefillSource !== null && $prefillSource !== '') {
            return false;
        }

        if ($value === null || ! array_key_exists('bool', $value)) {
            return false;
        }

        $comparable = app(AnswerValueReader::class)->readComparable($value, QuestionType::Boolean);

        return $comparable === true;
    }

    /**
     * @param  string|null  $partnerName  bedrijfsnaam of “je schilder” voor niet-airco opnames;
     *                                    zonder naam blijft de vaste airco-tekst staan
     */
    public static function refusalMessage(?string $questionKey = null, ?string $partnerName = null): string
    {
        if ($questionKey === 'truth_confirmation') {
            return 'Vink dit aan om te versturen.';
        }

        if ($partnerName !== null && trim($partnerName) !== '') {
            return 'Zonder je toestemming kan '.trim($partnerName).' je gegevens niet gebruiken.';
        }

        return 'Zonder je toestemming kunnen we je gegevens niet gebruiken. Neem contact op met je installateur.';
    }

    /**
     * Weigertekst voor een concrete opname: airco houdt de vaste tekst, andere templates
     * (schilders) noemen de bedrijfsnaam of “je schilder” (L2/K3).
     */
    public static function refusalMessageForIntake(Intake $intake, ?string $questionKey = null): string
    {
        $intake->loadMissing(['company', 'templateVersion.template']);
        $templateKey = (string) ($intake->templateVersion?->template?->key ?? '');

        if ($templateKey === '' || SurveyTemplates::isAirco($templateKey)) {
            return self::refusalMessage($questionKey);
        }

        return self::refusalMessage(
            $questionKey,
            SurveyTemplates::customerPartnerName($intake->company?->name, $templateKey),
        );
    }

    public static function missingRequirementHint(?string $questionKey = null): string
    {
        return match ($questionKey) {
            'truth_confirmation' => 'bevestiging vereist',
            default => 'toestemming vereist',
        };
    }

    public static function checkboxLabel(IntakeQuestion $question): string
    {
        // L4: een template kan de volledige toestemmingszin bij het vinkje zetten.
        $custom = $question->meta['checkbox_label'] ?? null;
        if (is_string($custom) && trim($custom) !== '') {
            return trim($custom);
        }

        return match ($question->key) {
            'privacy_consent' => 'Ik geef toestemming',
            'truth_confirmation' => 'Ik heb alles naar waarheid ingevuld.',
            default => 'Ik ga akkoord',
        };
    }
}
