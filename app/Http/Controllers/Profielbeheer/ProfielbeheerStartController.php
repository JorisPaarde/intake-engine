<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profielbeheer;

use App\Domains\Profielbeheer\Actions\CreateProfielbeheerWebsiteCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProfielbeheerStartRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ProfielbeheerStartController extends Controller
{
    public function create(Request $request): View
    {
        $branche = $this->normalizeBranche($request->query('branche'));

        return view('profielbeheer.start', [
            'branche' => $branche,
            'phone' => (string) config('profielbeheer.phone'),
            'phoneTel' => (string) config('profielbeheer.phone_tel'),
            'monthlyPrice' => (int) config('profielbeheer.offer.monthly_price_excl_btw', 79),
        ]);
    }

    public function store(
        StoreProfielbeheerStartRequest $request,
        CreateProfielbeheerWebsiteCase $createWebsiteCase,
    ): RedirectResponse {
        $data = $request->validated();
        $case = $createWebsiteCase->handle([
            'company_name' => (string) $data['company_name'],
            'place_or_address' => (string) $data['place_or_address'],
            'contact_name' => (string) $data['contact_name'],
            'email' => (string) $data['email'],
            'phone' => (string) $data['phone'],
            'branche' => isset($data['branche']) ? (string) $data['branche'] : null,
        ]);

        return redirect()->to('/profielbeheer/'.$case->code);
    }

    private function normalizeBranche(mixed $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }
        $value = strtolower(trim($raw));
        if ($value === '' || strlen($value) > 40 || preg_match('/^[a-z0-9_\-]+$/', $value) !== 1) {
            return null;
        }

        return $value;
    }
}
