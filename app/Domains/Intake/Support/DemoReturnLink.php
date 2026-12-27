<?php

declare(strict_types=1);

namespace App\Domains\Intake\Support;

/**
 * Teruglink van de schildersdemo naar de landingspagina (H5).
 *
 * De `return`-parameter is onbetrouwbare invoer. Hij wordt alleen geaccepteerd als
 * hij exact overeenkomt met een pad uit de allowlist (`intake.demo.return_paths`),
 * optioneel gevolgd door een eenvoudig ankerfragment. De uitvoer wordt altijd op het
 * VASTE doeldomein (`intake.demo.return_base_url`) gebouwd — er is nooit een open redirect.
 * UTM-parameters worden gefilterd op een vaste lijst en vóór het `#` teruggezet.
 */
final class DemoReturnLink
{
    /**
     * @var list<string>
     */
    public const UTM_KEYS = [
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
    ];

    public const DEFAULT_BASE_URL = 'https://jpwebcreation.nl';

    public const FALLBACK_PATH = '/schilders/voor-niets-rijden/';

    public const FALLBACK_FRAGMENT = '#voorstel';

    private const MAX_RETURN_LENGTH = 200;

    private const MAX_UTM_LENGTH = 100;

    private const FRAGMENT_PATTERN = '/^#[A-Za-z][A-Za-z0-9_-]{0,40}\z/';

    /**
     * Complete, gevalideerde teruglink voor een demosessie; null voor niet-schilders.
     *
     * @param  array<string, mixed>  $input  ruwe request-invoer (query/body)
     */
    public static function forTemplate(string $templateKey, mixed $return, array $input): ?string
    {
        if (! SurveyTemplates::isSchilders($templateKey)) {
            return null;
        }

        $target = self::sanitizeReturn($return)
            ?? ['path' => self::FALLBACK_PATH, 'fragment' => self::FALLBACK_FRAGMENT];

        return self::build($target['path'], $target['fragment'], self::utmParameters($input));
    }

    /**
     * Standaard teruglink (zonder geldige `return`): voorstelformulier op de landingspagina.
     */
    public static function fallbackUrl(): string
    {
        return self::build(self::FALLBACK_PATH, self::FALLBACK_FRAGMENT, []);
    }

    /**
     * Valideert een `return`-waarde strikt tegen de pad-allowlist.
     *
     * @return array{path: string, fragment: string}|null null = weigeren (fallback gebruiken)
     */
    public static function sanitizeReturn(mixed $raw): ?array
    {
        if (! is_string($raw) || $raw === '' || strlen($raw) > self::MAX_RETURN_LENGTH) {
            return null;
        }

        // PHP heeft de query al één keer gedecodeerd. Elke resterende `%` is een tweede
        // codering (bijv. %2e%2e of %2F%2F) en wordt geweigerd. Verder: geen backslash,
        // spaties of controletekens, geen querystring en geen dubbele slash.
        if (str_contains($raw, '%')
            || str_contains($raw, '\\')
            || str_contains($raw, '?')
            || str_contains($raw, '//')
            || preg_match('/[\x00-\x20\x7F]/', $raw) === 1) {
            return null;
        }

        $fragment = '';
        $path = $raw;
        $hashPosition = strpos($raw, '#');

        if ($hashPosition !== false) {
            $path = substr($raw, 0, $hashPosition);
            $fragment = substr($raw, $hashPosition);

            if (preg_match(self::FRAGMENT_PATTERN, $fragment) !== 1) {
                return null;
            }
        }

        // Exacte vergelijking, geen prefix-match.
        if (! in_array($path, self::allowedPaths(), true)) {
            return null;
        }

        return ['path' => $path, 'fragment' => $fragment];
    }

    /**
     * Alleen toegestane UTM-sleutels; waarden als korte, schone strings.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    public static function utmParameters(array $input): array
    {
        $utm = [];

        foreach (self::UTM_KEYS as $key) {
            $value = $input[$key] ?? null;

            if (! is_string($value)) {
                continue;
            }

            $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', $value);

            if (! is_string($clean)) {
                continue;
            }

            $clean = trim(mb_substr($clean, 0, self::MAX_UTM_LENGTH));

            if ($clean === '') {
                continue;
            }

            $utm[$key] = $clean;
        }

        return $utm;
    }

    /**
     * Controleert of een opgeslagen URL op het vaste doeldomein staat.
     */
    public static function isTrustedUrl(string $url): bool
    {
        return str_starts_with($url, self::baseUrl().'/');
    }

    /**
     * @return list<string>
     */
    public static function allowedPaths(): array
    {
        $configured = config('intake.demo.return_paths');
        $paths = [];

        if (is_array($configured)) {
            foreach ($configured as $path) {
                if (is_string($path) && str_starts_with($path, '/') && ! str_contains($path, '//')) {
                    $paths[] = $path;
                }
            }
        }

        return $paths;
    }

    /**
     * Vast doeldomein zonder slash aan het eind; ongeldige config valt terug op de standaard.
     */
    public static function baseUrl(): string
    {
        $configured = config('intake.demo.return_base_url', self::DEFAULT_BASE_URL);
        $base = is_string($configured) ? rtrim(trim($configured), '/') : '';

        if (preg_match('#^https?://[A-Za-z0-9.-]+(:[0-9]{1,5})?\z#', $base) !== 1) {
            return self::DEFAULT_BASE_URL;
        }

        return $base;
    }

    /**
     * @param  array<string, string>  $utm
     */
    private static function build(string $path, string $fragment, array $utm): string
    {
        $query = $utm === []
            ? ''
            : '?'.http_build_query($utm, '', '&', PHP_QUERY_RFC3986);

        return self::baseUrl().$path.$query.$fragment;
    }
}
