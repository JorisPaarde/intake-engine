<?php

declare(strict_types=1);

namespace App\Http\Controllers\Dev;

use App\Domains\Profielbeheer\Models\GbpOAuthCredential;
use App\Domains\Profielbeheer\Services\Gbp\GbpOAuthService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * One-time Google Business Profile OAuth connect for the agency account (dev-admin).
 */
final class DevGbpOAuthController extends Controller
{
    public function show(GbpOAuthService $oauth): View
    {
        $credential = GbpOAuthCredential::agency();

        return view('dev.gbp-oauth', [
            'configured' => $oauth->isConfigured(),
            'connected' => $oauth->isConnected(),
            'email' => $credential?->google_account_email,
            'connectedAt' => $credential?->connected_at,
            'expiresAt' => $credential?->access_token_expires_at,
            'redirectUri' => (string) config('services.google_business_profile.redirect_uri', ''),
            'enabled' => (bool) config('services.google_business_profile.enabled', false),
        ]);
    }

    public function redirect(Request $request, GbpOAuthService $oauth): RedirectResponse
    {
        if (! $oauth->isConfigured()) {
            return redirect()
                ->route('dev.gbp-oauth')
                ->with('status', 'GBP OAuth is nog niet geconfigureerd (client id/secret/redirect).');
        }

        $state = $oauth->makeState();
        $request->session()->put('gbp_oauth_state', $state);

        return redirect()->away($oauth->authorizationUrl($state));
    }

    public function callback(Request $request, GbpOAuthService $oauth): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()
                ->route('dev.gbp-oauth')
                ->with('status', 'Google weigerde de koppeling ('.(string) $request->string('error').').');
        }

        $expected = (string) $request->session()->pull('gbp_oauth_state', '');
        $state = (string) $request->string('state');
        if ($expected === '' || ! hash_equals($expected, $state)) {
            return redirect()
                ->route('dev.gbp-oauth')
                ->with('status', 'Ongeldige OAuth-state. Probeer opnieuw te koppelen.');
        }

        $code = trim((string) $request->string('code'));
        if ($code === '') {
            return redirect()
                ->route('dev.gbp-oauth')
                ->with('status', 'Geen autorisatiecode ontvangen.');
        }

        try {
            $row = $oauth->handleCallback($code, (string) config('profielbeheer.manager_email'));
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('dev.gbp-oauth')
                ->with('status', 'Koppelen mislukt. Controleer de Google Cloud OAuth-instellingen.');
        }

        return redirect()
            ->route('dev.gbp-oauth')
            ->with('status', 'Google-account gekoppeld'.($row->google_account_email ? ' ('.$row->google_account_email.')' : '').'.');
    }
}
