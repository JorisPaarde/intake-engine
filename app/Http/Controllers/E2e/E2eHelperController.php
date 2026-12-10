<?php

declare(strict_types=1);

namespace App\Http\Controllers\E2e;

use App\Domains\AI\Support\E2eAiScenario;
use App\Domains\Intake\Actions\PrepareEmbedStagingTest;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Support\E2eEmbedAddressStub;
use App\Domains\Profielbeheer\Actions\AcceptProfielbeheerAgreement;
use App\Domains\Profielbeheer\Actions\CreateProfielbeheerPilotCase;
use App\Domains\Profielbeheer\Actions\ImportFactSheet;
use App\Models\User;
use App\Support\E2e\E2eScenarioFactory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class E2eHelperController
{
    public function health(): JsonResponse
    {
        $this->guard();

        return response()->json([
            'ok' => true,
            'ai_provider' => config('ai.provider'),
            'ai_scenario' => E2eAiScenario::get(),
            'queue' => config('queue.default'),
        ]);
    }

    public function createScenario(Request $request, E2eScenarioFactory $factory, string $scenario): JsonResponse
    {
        $this->guard();

        return response()->json($factory->create($scenario));
    }

    public function setAiScenario(Request $request): JsonResponse
    {
        $this->guard();

        $scenario = (string) $request->input('scenario', E2eAiScenario::GOOD_PHOTO);
        E2eAiScenario::set($scenario);

        return response()->json(['ai_scenario' => E2eAiScenario::get()]);
    }

    public function uploads(int $intakeId, E2eScenarioFactory $factory): JsonResponse
    {
        $this->guard();

        $intake = Intake::query()->findOrFail($intakeId);

        return response()->json([
            'intake_id' => $intake->id,
            'uploads' => $factory->uploadSummaries($intake),
        ]);
    }

    public function answers(int $intakeId): JsonResponse
    {
        $this->guard();

        $intake = Intake::query()->findOrFail($intakeId);
        $intake->loadMissing('answers');

        return response()->json([
            'intake_id' => $intake->id,
            'answers' => $intake->answers
                ->map(static fn ($answer): array => [
                    'question_key' => $answer->question_key,
                    'section_instance_key' => $answer->section_instance_key,
                    'value' => $answer->value,
                    'prefill_source' => $answer->prefill_source,
                ])
                ->values()
                ->all(),
        ]);
    }

    public function prepareEmbed(PrepareEmbedStagingTest $prepare): JsonResponse
    {
        $this->guard();

        $result = $prepare->handle();
        E2eEmbedAddressStub::enableDefault();

        return response()->json([
            'ok' => true,
            'public_key' => $result['company']->embed_public_key,
            'embed_test_path' => '/embed-test',
            'address_stub' => true,
        ]);
    }

    public function enableEmbedAddressStub(): JsonResponse
    {
        $this->guard();
        E2eEmbedAddressStub::enableDefault();

        return response()->json(['ok' => true, 'address_stub' => true]);
    }

    public function prepareProfielbeheer(
        CreateProfielbeheerPilotCase $createPilot,
        ImportFactSheet $import,
        AcceptProfielbeheerAgreement $acceptAgreement,
    ): JsonResponse {
        $this->guard();

        try {
            $email = (string) config('profielbeheer.pilot_creator_email', 'installateur@example.com');
            $user = User::query()->where('email', $email)->first()
                ?? User::factory()->create(['email' => $email]);

            config(['profielbeheer.pilot_creator_email' => $user->email]);

            $jamie = $createPilot->handle('jamie', $user, 2);
            $sheetPath = base_path('tests/fixtures/profielbeheer/feitenbladen/01-mc-van-galen-heemstede.json');
            $sheet = json_decode((string) file_get_contents($sheetPath), true, 512, JSON_THROW_ON_ERROR);
            $mc = $import->handle($sheet, [
                'entry' => 'brief',
                'aanvraag_naam' => 'Mark van Galen',
                'aanvraag_telefoon' => '06 38113397',
                'aanvraag_keuze' => 'kennismaken',
                'aanvraag_at' => '2026-12-01T10:00:00+01:00',
                'trial_months' => 0,
            ], $user);

            $jamieCase = $jamie['case'];
            $mcCase = $mc['case'];

            // Round 9: verse load ?stap=toegang — geen_profiel consent + heeft_profiel hulp.
            $consentCase = $createPilot->handle('de-kwast', $user, 0)['case'];
            $consentCase = $acceptAgreement->handle($consentCase);
            $consentCase->agency_create_consent_at = null;
            $consentCase->agency_create_consent_text = null;
            $consentCase->save();
            $consentCase = $consentCase->fresh() ?? $consentCase;

            $heeftAccess = $createPilot->handle('jamie', $user, 2)['case'];
            $heeftAccess->access_status = null;
            $fields = is_array($heeftAccess->confirmed_fields) ? $heeftAccess->confirmed_fields : [];
            unset($fields['_manager_confirmed']);
            $heeftAccess->confirmed_fields = $fields;
            $heeftAccess->save();
            $heeftAccess = $acceptAgreement->handle($heeftAccess->fresh() ?? $heeftAccess);
            $heeftAccess->access_status = null;
            $heeftAccess->save();
            $heeftAccess = $heeftAccess->fresh() ?? $heeftAccess;

            return response()->json([
                'ok' => true,
                'jamie' => [
                    'code' => $jamieCase->code,
                    'url' => $jamieCase->profielbeheerUrl(),
                    'entry' => 'mail',
                    'trial_months' => $jamieCase->trialMonths(),
                ],
                'mc_van_galen' => [
                    'code' => $mcCase->code,
                    'url' => $mcCase->profielbeheerUrl(),
                    'entry' => 'brief',
                    'trial_months' => $mcCase->trialMonths(),
                    'accepted_via' => $mcCase->accepted_via?->value,
                ],
                'geen_profiel_consent' => [
                    'code' => $consentCase->code,
                    'url' => $consentCase->accessStepUrl(),
                    'profile_presence' => $consentCase->profile_presence->value,
                ],
                'heeft_profiel_access' => [
                    'code' => $heeftAccess->code,
                    'url' => $heeftAccess->accessStepUrl(),
                    'profile_presence' => $heeftAccess->profile_presence->value,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'error' => $e->getMessage(),
                'fixtures_path' => config('profielbeheer.fixtures_path'),
            ], 500);
        }
    }

    private function guard(): void
    {
        if (! (bool) config('ai.e2e_helpers_enabled', false)) {
            throw new NotFoundHttpException;
        }
    }
}
