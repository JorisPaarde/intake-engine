<?php

declare(strict_types=1);

namespace App\Http\Controllers\Demo;

use App\Domains\Intake\Actions\ChooseDemoContributionPath;
use App\Domains\Intake\Actions\CreateDemoCustomerIntake;
use App\Domains\Intake\Actions\StartDemoIntake;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Services\PublicDemoSession;
use App\Domains\Intake\Services\PublicDemoWorkspaceProvisioner;
use App\Domains\Intake\Support\DemoReturnLink;
use App\Domains\Intake\Support\SurveyTemplates;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

final class StartDemoController extends Controller
{
    public function __invoke(
        Request $request,
        StartDemoIntake $startDemoIntake,
        PublicDemoWorkspaceProvisioner $workspaceProvisioner,
        PublicDemoSession $publicDemoSession,
        CreateDemoCustomerIntake $createDemoCustomerIntake,
        ChooseDemoContributionPath $chooseDemoContributionPath,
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

        $creator = $startDemoIntake->handle($templateKey);

        // H1: schildersdemo als klant — direct een fictieve opname met vaste testgegevens.
        // Aangemaakt vóór het inloggen; bij een fout ruimen we de net gemaakte tenant op.
        $customerIntake = null;
        if ($this->wantsCustomerView($request, $templateKey)) {
            try {
                $customerIntake = $createDemoCustomerIntake->handle($creator, $templateKey);
            } catch (Throwable $exception) {
                $workspaceProvisioner->cleanupIfOrphaned((int) $creator->id, (int) $creator->company_id);

                throw $exception;
            }
        }

        // Eerste sessie-id van deze browser: sleutel voor de limiet per sessie (blijft gelijk
        // na regenerate, zie RateLimiter `demo-start`).
        if (! is_string($request->session()->get('demo_start_fingerprint'))) {
            $request->session()->put('demo_start_fingerprint', $request->session()->getId());
        }

        Auth::login($creator);
        $request->session()->regenerate();

        $ttlHours = max(1, (int) config('intake.demo.ttl_hours', 2));

        // Schilders: optionele click-ID's naast de teruglink; nieuwe start zonder params wist ze.
        $clickParams = SurveyTemplates::isSchilders($templateKey)
            ? DemoReturnLink::clickParameters($request->all())
            : [];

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
            // H5: alleen de gevalideerde teruglink (incl. UTM) — nooit ruwe invoer.
            'public_demo_return_url' => DemoReturnLink::forTemplate(
                $templateKey,
                $request->input('return'),
                $request->all(),
            ),
            'public_demo_click_params' => $clickParams === [] ? null : $clickParams,
        ]);

        if ($customerIntake instanceof Intake) {
            return $this->redirectToCustomerView(
                $request,
                $customerIntake,
                $creator,
                $publicDemoSession,
                $chooseDemoContributionPath,
            );
        }

        $welcome = SurveyTemplates::isSchilders($templateKey)
            ? 'Welkom in de schildersdemo. Alles is fictief en wordt na '.$ttlHours.' uur verwijderd.'
            : 'Welkom in de interactieve demo. Alles is fictief en wordt na '.$ttlHours.' uur verwijderd.';

        return redirect()
            ->route('dashboard')
            ->with('status', $welcome)
            ->with('demo_coachmark', 'welcome');
    }

    /**
     * Zet het klantpad als gekozen (geen modal "Hoe wil je verder?") en stuurt de bezoeker
     * direct naar de klantweergave `/o/{token}`. `/o/{token}` valt buiten `public.demo.scope`.
     */
    private function redirectToCustomerView(
        Request $request,
        Intake $intake,
        User $creator,
        PublicDemoSession $publicDemoSession,
        ChooseDemoContributionPath $chooseDemoContributionPath,
    ): RedirectResponse {
        $intake = $chooseDemoContributionPath->handle($intake, $creator, 'customer');

        $publicDemoSession->rememberIntake($request, (int) $intake->id, setActive: true);
        $request->session()->put([
            'public_demo_path_chosen' => 'customer',
            'public_demo_guide_step' => null,
        ]);

        return redirect()->to($intake->customerUrl());
    }

    /**
     * `rol=klant` werkt alleen voor de schildersdemo; voor airco blijft het gedrag ongewijzigd.
     */
    private function wantsCustomerView(Request $request, string $templateKey): bool
    {
        return SurveyTemplates::isSchilders($templateKey)
            && $request->input('rol') === 'klant';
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
