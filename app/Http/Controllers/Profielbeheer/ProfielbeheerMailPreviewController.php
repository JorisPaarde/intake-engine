<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profielbeheer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Serves committed mail-preview HTML behind the internal Bearer token.
 */
final class ProfielbeheerMailPreviewController extends Controller
{
    public function index(): Response
    {
        $indexPath = resource_path('profielbeheer/mail-previews/index.json');
        if (! is_file($indexPath)) {
            return response('Mail-previews ontbreken.', 404)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        return response((string) file_get_contents($indexPath), 200)
            ->header('Content-Type', 'application/json; charset=UTF-8');
    }

    public function show(Request $request, string $file): Response
    {
        if (preg_match('/^[a-z0-9._-]+\.(html|txt)$/i', $file) !== 1) {
            return response('Ongeldige bestandsnaam.', 404)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        $path = resource_path('profielbeheer/mail-previews/'.$file);
        $realBase = realpath(resource_path('profielbeheer/mail-previews'));
        $realFile = realpath($path);
        if ($realBase === false || $realFile === false || ! str_starts_with($realFile, $realBase) || ! is_file($realFile)) {
            return response('Preview niet gevonden.', 404)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        $contentType = str_ends_with(strtolower($file), '.txt')
            ? 'text/plain; charset=UTF-8'
            : 'text/html; charset=UTF-8';

        return response((string) file_get_contents($realFile), 200, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
