<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bearer-token voor interne Profielbeheer-endpoints (import + status.json).
 * Token nooit loggen.
 */
final class EnsureProfielbeheerInternalToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('profielbeheer.internal_token', '');
        $provided = (string) $request->bearerToken();

        if ($expected === '' || $provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
