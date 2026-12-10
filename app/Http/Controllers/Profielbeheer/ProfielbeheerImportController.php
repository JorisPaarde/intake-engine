<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profielbeheer;

use App\Domains\Profielbeheer\Actions\ImportFactSheet;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

final class ProfielbeheerImportController extends Controller
{
    public function __invoke(Request $request, ImportFactSheet $import): JsonResponse
    {
        /** @var array<string, mixed>|null $nested */
        $nested = $request->input('fact_sheet');
        /** @var array<string, mixed> $sheet */
        $sheet = is_array($nested) ? $nested : [];
        if ($sheet === [] && is_string($request->input('slug'))) {
            /** @var array<string, mixed> $sheet */
            $sheet = $request->except([
                'entry',
                'aanvraag_naam',
                'aanvraag_telefoon',
                'aanvraag_keuze',
                'aanvraag_at',
                'trial_months',
            ]);
        }

        if ($sheet === [] || ! isset($sheet['slug'])) {
            return response()->json(['message' => 'fact_sheet ontbreekt of is ongeldig.'], 422);
        }

        $trial = $request->input('trial_months');
        $trialMonths = is_numeric($trial) ? max(0, (int) $trial) : null;

        try {
            $result = $import->handle($sheet, [
                'entry' => (string) $request->input('entry', 'brief'),
                'aanvraag_naam' => $request->input('aanvraag_naam'),
                'aanvraag_telefoon' => $request->input('aanvraag_telefoon'),
                'aanvraag_keuze' => $request->input('aanvraag_keuze'),
                'aanvraag_at' => $request->input('aanvraag_at'),
                'trial_months' => $trialMonths,
                'fresh' => $request->boolean('fresh'),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (Throwable) {
            return response()->json(['message' => 'Import mislukt.'], 500);
        }

        $case = $result['case'];

        return response()->json([
            'created' => $result['created'],
            'code' => $case->code,
            'url' => $result['url'],
            'case_status' => $case->case_status->value,
            'entry' => $case->entry->value,
            'profile_presence' => $case->profile_presence->value,
            'trial_months' => $case->trialMonths(),
            'status_json_url' => $case->statusJsonUrl(),
        ], $result['created'] ? 201 : 200);
    }
}
