<?php

declare(strict_types=1);

namespace App\Domains\Intake\Support;

use Illuminate\Support\Carbon;

/**
 * Teruglink van de schildersdemo naar de landingspagina (H5).
 *
 * De `return`-parameter is onbetrouwbare invoer. Hij wordt alleen geaccepteerd als
 * hij exact overeenkomt met een pad uit de allowlist (`intake.demo.return_paths`),
 * optioneel gevolgd door een eenvoudig ankerfragment. De uitvoer wordt altijd op het
 * VASTE doeldomein (`intake.demo.return_base_url`) gebouwd — er is nooit een open redirect.
 * UTM-parameters worden gefilterd op een vaste lijst en vóór het `#` teruggezet.
 *
 * Optionele advertentie-click-ID's (`jpwc_demo_*`) gaan apart de demosessie in en worden
 * alleen aan teruglinks toegevoegd zolang die sessie actief is — nooit cookies, storage,
 * logs of ad-platform-calls.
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

    /**
     * Queryparameters die jpweb meestuurt bij demostart (consent-compliant click-ID-brug).
     *
     * @var list<string>
     */
    public const CLICK_ID_KEYS = [
        'jpwc_demo_gclid',
        'jpwc_demo_gbraid',
        'jpwc_demo_wbraid',
        'jpwc_demo_fbclid',
    ];

    public const CLICK_TS_KEY = 'jpwc_demo_click_ts';

    public const DEFAULT_BASE_URL = 'https://jpwebcreation.nl';

    public const FALLBACK_PATH = '/schilders/voor-niets-rijden/';

    public const FALLBACK_FRAGMENT = '#voorstel';

    private const MAX_RETURN_LENGTH = 200;

    private const MAX_UTM_LENGTH = 100;

    private const MAX_CLICK_ID_LENGTH = 200;

    private const CLICK_ID_PATTERN = '/^[A-Za-z0-9._-]{1,200}\z/';

    /** Toekomstmarge voor klokverschil bij click_ts (seconden). */
    private const CLICK_TS_FUTURE_SKEW_SECONDS = 300;

    /** Maximale leeftijd van een click_ts (dagen). */
    private const CLICK_TS_MAX_AGE_DAYS = 90;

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
     * Valideert optionele click-ID's en click_ts uit demostart-query/body.
     * Ongeldige waarden worden weggelaten; lege uitkomst = niets opslaan.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    public static function clickParameters(array $input): array
    {
        $params = [];

        foreach (self::CLICK_ID_KEYS as $key) {
            $value = $input[$key] ?? null;

            if (! is_string($value)) {
                continue;
            }

            if (strlen($value) < 1 || strlen($value) > self::MAX_CLICK_ID_LENGTH) {
                continue;
            }

            if (preg_match(self::CLICK_ID_PATTERN, $value) !== 1) {
                continue;
            }

            $params[$key] = $value;
        }

        $clickTs = self::sanitizeClickTimestamp($input[self::CLICK_TS_KEY] ?? null);

        if ($clickTs !== null) {
            $params[self::CLICK_TS_KEY] = $clickTs;
        }

        return $params;
    }

    /**
     * Voegt gevalideerde click-parameters toe aan een trusted teruglink, vóór het anker.
     * Bestaande query (UTM) blijft behouden. Lege params → URL ongewijzigd.
     *
     * @param  array<string, string>  $clickParams
     */
    public static function withClickParameters(string $url, array $clickParams): string
    {
        if ($clickParams === [] || ! self::isTrustedUrl($url)) {
            return $url;
        }

        $fragment = '';
        $hashPosition = strpos($url, '#');

        if ($hashPosition !== false) {
            $fragment = substr($url, $hashPosition);
            $url = substr($url, 0, $hashPosition);
        }

        $query = [];
        $questionPosition = strpos($url, '?');

        if ($questionPosition !== false) {
            parse_str(substr($url, $questionPosition + 1), $parsed);

            foreach ($parsed as $key => $value) {
                // parse_str kan geneste arrays geven; alleen platte stringparen meenemen.
                if (is_string($key) && is_string($value) && $key !== '' && $value !== '') {
                    $query[$key] = $value;
                }
            }

            $url = substr($url, 0, $questionPosition);
        }

        foreach ($clickParams as $key => $value) {
            if ($key === '' || $value === '') {
                continue;
            }

            // Alleen bekende sleutels opnieuw uitgeven.
            if ($key !== self::CLICK_TS_KEY && ! in_array($key, self::CLICK_ID_KEYS, true)) {
                continue;
            }

            $query[$key] = $value;
        }

        $suffix = $query === []
            ? ''
            : '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);

        return $url.$suffix.$fragment;
    }

    /**
     * ISO 8601-achtige tijd: geldig, niet ver in de toekomst, max 90 dagen oud.
     */
    public static function sanitizeClickTimestamp(mixed $raw): ?string
    {
        if (! is_string($raw) || $raw === '' || strlen($raw) > 64) {
            return null;
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $raw) === 1) {
            return null;
        }

        try {
            $parsed = Carbon::parse($raw);
        } catch (\Throwable) {
            return null;
        }

        $now = Carbon::now();

        if ($parsed->greaterThan($now->copy()->addSeconds(self::CLICK_TS_FUTURE_SKEW_SECONDS))) {
            return null;
        }

        if ($parsed->lessThan($now->copy()->subDays(self::CLICK_TS_MAX_AGE_DAYS))) {
            return null;
        }

        return $raw;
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
