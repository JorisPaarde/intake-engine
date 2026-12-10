<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profielbeheer;

use App\Domains\Intake\Exceptions\CustomerLinkUnavailableException;
use App\Domains\Profielbeheer\Actions\ResolveProfielbeheerCaseByCode;
use App\Http\Controllers\Controller;
use App\Livewire\Customer\ProfielbeheerFlow;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Valideert de code vóór de Livewire-flow (404 / 410).
 * De route rendert {@see ProfielbeheerFlow}.
 */
final class ProfielbeheerEntryController extends Controller
{
    public function __invoke(string $code, ResolveProfielbeheerCaseByCode $resolveByCode): void
    {
        $case = $resolveByCode->handle($code);
        if ($case === null) {
            throw new NotFoundHttpException('Deze link is ongeldig.');
        }

        $case->loadMissing('intake');
        $intake = $case->intake;
        if ($intake === null || ! $intake->isTokenValid()) {
            throw new CustomerLinkUnavailableException(
                reason: $intake?->token_revoked_at !== null ? 'revoked' : 'expired',
                intake: $intake,
                message: 'Deze link is niet meer geldig.',
            );
        }
    }
}
