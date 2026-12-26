<?php

declare(strict_types=1);

namespace App\Http\Controllers\Demo;

use App\Domains\Intake\Actions\StartDemoIntake;
use App\Domains\Intake\Services\PublicDemoWorkspaceProvisioner;
use App\Domains\Intake\Support\SurveyTemplates;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class StartDemoController extends Controller
{
    public function __invoke(
        Request $request,
        StartDemoIntake $startDemoIntake,
        PublicDemoWorkspaceProvisioner $workspaceProvisioner,
    ): RedirectResponse {
        if (! (bool) config('intake.demo.enabled', true)) {
            throw new NotFoundHttpException;
        }

        $current = $request->user();

        if ($current instanceof User && ! $workspaceProvisioner->isEphemeralUser($current)) {
            return redirect()->route('dashboard');
        }

        if ($current instanceof User) {
            Auth::logout();
        }

        $templateKey = $this->resolveTemplateKey($request);

        $creator = $startDemoIntake->handle();

        Auth::login($creator);
        $request->session()->regenerate();

        $ttlHours = max(1, (int) config('intake.demo.ttl_hours', 2));

        $request->session()->put([
            'public_demo_mode' => true,
            'public_demo_company_id' => $creator->company_id,
            'public_demo_expires_at' => now()->addHours($ttlHours)->toIso8601String(),
            'public_demo_guide_step' => 'welcome',
            'public_demo_intake_id' => null,
            'public_demo_intake_ids' => [],
            'public_demo_path_chosen' => null,
            'public_demo_scenario_loaded' => false,
            'public_demo_template_key' => $templateKey,
        ]);

        $welcome = SurveyTemplates::isSchilders($templateKey)
            ? 'Welkom in de schildersdemo. Alles is fictief en wordt na '.$ttlHours.' uur verwijderd.'
            : 'Welkom in de interactieve demo. Alles is fictief en wordt na '.$ttlHours.' uur verwijderd.';

        return redirect()
            ->route('dashboard')
            ->with('status', $welcome)
            ->with('demo_coachmark', 'welcome');
    }

    private function resolveTemplateKey(Request $request): string
    {
        $candidate = $request->input('template', $request->query('template'));
        if (is_string($candidate) && SurveyTemplates::isSurvey($candidate)) {
            return $candidate;
        }

        $fallback = config('intake.demo.default_template_key', SurveyTemplates::AIRCO);

        return is_string($fallback) && SurveyTemplates::isSurvey($fallback)
            ? $fallback
            : SurveyTemplates::defaultKey();
    }
}
