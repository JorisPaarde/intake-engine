<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

/**
 * Handmatig ingevoerd maandoverzicht voor een schilderscase.
 * Werk komt uit het maanddossier of uit handmatige regels.
 * Cijfers alleen uit Prestaties, met periode.
 */
final class SchildersMaandoverzicht
{
    public const FIELD = '_schilders_maandoverzicht';

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalize(array $input): array
    {
        $werk = [];
        $berichten = $input['berichten'] ?? null;
        $onderwerpen = [];
        if (is_array($berichten)) {
            foreach ($berichten as $bericht) {
                if (is_string($bericht) && trim($bericht) !== '') {
                    $onderwerpen[] = trim($bericht);
                } elseif (is_array($bericht)) {
                    $status = is_string($bericht['status'] ?? null) ? $bericht['status'] : '';
                    $label = $bericht['onderwerp'] ?? $bericht['invalshoek'] ?? null;
                    if (in_array($status, ['geplaatst', 'gecontroleerd'], true) && is_string($label) && trim($label) !== '') {
                        $onderwerpen[] = trim($label);
                    }
                }
            }
        }
        if ($onderwerpen !== []) {
            $aantal = count($onderwerpen);
            $werk[] = '- '.$aantal.' '.($aantal === 1 ? 'bericht' : 'berichten').' geplaatst: '.implode(', ', $onderwerpen);
        }

        $diensten = self::text($input['diensten_bijgewerkt'] ?? null);
        if ($diensten !== '') {
            $werk[] = '- Diensten bijgewerkt: '.$diensten;
        }
        $fotos = self::text($input['fotos_toegevoegd'] ?? null);
        if ($fotos !== '') {
            $werk[] = "- Foto's toegevoegd: ".$fotos;
        }
        if (isset($input['werk']) && is_array($input['werk'])) {
            foreach ($input['werk'] as $regel) {
                if (is_string($regel) && trim($regel) !== '') {
                    $werk[] = '- '.ltrim(trim($regel), '- ');
                }
            }
        }

        $cijfers = [];
        $periodes = [];
        $bronnen = is_array($input['cijfers'] ?? null) ? $input['cijfers'] : [];
        $labels = [
            'keer_gevonden' => 'keer gevonden',
            'keer_gebeld' => 'keer gebeld via je profiel',
            'routeaanvragen' => 'routeaanvragen',
        ];
        foreach ($labels as $key => $label) {
            $entry = $bronnen[$key] ?? null;
            if (! is_array($entry)) {
                continue;
            }
            $waarde = self::text($entry['waarde'] ?? null);
            $bron = mb_strtolower(self::text($entry['bron'] ?? null));
            $periode = self::text($entry['periode'] ?? null) ?: self::text($input['periode'] ?? null);
            if ($waarde === '' || ! str_contains($bron, 'prestaties') || str_contains($bron, 'schatting') || $periode === '') {
                continue;
            }
            $cijfers[] = '- '.$waarde.' '.$label;
            if (! in_array($periode, $periodes, true)) {
                $periodes[] = $periode;
            }
        }

        return [
            'maand' => self::text($input['maand'] ?? null),
            'werk_regels' => implode("\n", $werk),
            'heeft_werk' => $werk !== [],
            'cijfer_regels' => implode("\n", $cijfers),
            'heeft_cijfers' => $cijfers !== [],
            'periode' => implode('; ', $periodes),
        ];
    }

    public static function isValidMonth(mixed $maand): bool
    {
        if (! is_string($maand) && ! is_numeric($maand)) {
            return false;
        }
        $maand = trim((string) $maand);
        if (preg_match('/^(\d{4})-(\d{2})$/', $maand, $parts) !== 1) {
            return false;
        }
        $month = (int) $parts[2];

        return $month >= 1 && $month <= 12;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function stored(ProfielbeheerCase $case): ?array
    {
        $confirmed = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $stored = $confirmed[self::FIELD] ?? null;

        return is_array($stored) ? $stored : null;
    }

    /**
     * @param  array<string, mixed>  $normalized
     */
    public static function store(ProfielbeheerCase $case, array $normalized): void
    {
        $confirmed = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $confirmed[self::FIELD] = $normalized;
        $case->confirmed_fields = $confirmed;
        $case->save();
    }

    private static function text(mixed $value): string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return '';
        }

        return trim((string) $value);
    }
}
