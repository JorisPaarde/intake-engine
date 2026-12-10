<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

/**
 * UX B: drie blokken op «Klopt dit?» — klant ziet alleen twee-woordenbronlabel.
 * URL + quote blijven intern (confirmed_fields / extraction_sources / status).
 *
 * @phpstan-type BlockField array{key: string, label: string, value: string|null, empty: bool, skippable: bool}
 * @phpstan-type Block array{id: string, title: string, source_label: string, fields: list<BlockField>, decision: string|null}
 */
final class ReviewBlocks
{
    /**
     * @return list<Block>
     */
    public static function forCase(ProfielbeheerCase $case): array
    {
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $decisions = is_array($fields['_decisions'] ?? null) ? $fields['_decisions'] : [];

        $get = static function (string $key) use ($fields): ?string {
            $value = $fields[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }

            return null;
        };

        $field = static function (string $key, string $label, ?string $value, bool $skippable = true): array {
            return [
                'key' => $key,
                'label' => $label,
                'value' => $value,
                'empty' => $value === null || $value === '',
                'skippable' => $skippable,
            ];
        };

        return [
            [
                'id' => 'company',
                'title' => 'Je bedrijf',
                'source_label' => 'van Google',
                'fields' => [
                    $field('company_name', 'Naam', $get('company_name'), false),
                    $field('address', 'Adres', $get('address')),
                    $field('phone', 'Telefoon', $get('phone')),
                    $field('website', 'Website', $get('website')),
                    $field('kvk', 'KvK', $get('kvk')),
                ],
                'decision' => is_string($decisions['company'] ?? null) ? $decisions['company'] : null,
            ],
            [
                'id' => 'work',
                'title' => 'Wat je doet',
                'source_label' => 'van je website',
                'fields' => [
                    $field('services', 'Diensten', $get('services')),
                    $field('brands', 'Merken', $get('brands')),
                ],
                'decision' => is_string($decisions['work'] ?? null) ? $decisions['work'] : null,
            ],
            [
                'id' => 'where_when',
                'title' => 'Waar en wanneer',
                'source_label' => 'van Google',
                'fields' => [
                    $field('work_area', 'Waar je werkt', $get('work_area')),
                    $field('opening_hours', 'Openingstijden', $get('opening_hours')),
                ],
                'decision' => is_string($decisions['where_when'] ?? null) ? $decisions['where_when'] : null,
            ],
        ];
    }

    /**
     * @param  list<Block>  $blocks
     */
    public static function allDecided(array $blocks): bool
    {
        foreach ($blocks as $block) {
            if (($block['decision'] ?? null) !== 'ok' && ($block['decision'] ?? null) !== 'edited' && ($block['decision'] ?? null) !== 'skipped') {
                return false;
            }
        }

        return true;
    }
}
