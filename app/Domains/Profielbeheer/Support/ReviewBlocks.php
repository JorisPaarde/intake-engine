<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

/**
 * UX B: drie blokken op «Klopt dit?» — klant ziet alleen twee-woordenbronlabel.
 * URL + quote blijven intern (confirmed_fields / extraction_sources / status).
 *
 * @phpstan-type BlockField array{key: string, label: string, value: string|null, empty: bool, skippable: bool, multiline?: bool, empty_hint?: string}
 * @phpstan-type Block array{id: string, title: string, source_label: string, fields: list<BlockField>, decision: string|null, all_empty: bool}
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
        $hasWebsite = filled($case->website_url) || filled($fields['website'] ?? null);

        $get = static function (string $key) use ($fields): ?string {
            $value = $fields[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }

            return null;
        };

        $field = static function (
            string $key,
            string $label,
            ?string $value,
            bool $skippable = true,
            bool $multiline = false,
            ?string $emptyHint = null,
        ): array {
            return [
                'key' => $key,
                'label' => $label,
                'value' => $value,
                'empty' => $value === null || $value === '',
                'skippable' => $skippable,
                'multiline' => $multiline,
                'empty_hint' => $emptyHint ?? 'Niet gevonden. Weet je het? Tik op Aanpassen. Anders tik je op Overslaan.',
            ];
        };

        $phone = CustomerFacingText::dutchPhone($get('phone'));
        $services = CustomerFacingText::servicesDisplay($get('services'));
        $hours = CustomerFacingText::openingHours($get('opening_hours'));
        $website = $get('website');
        $websiteEmptyHint = 'Geen website? Dat is prima. Heb je er een, vul hem dan in.';

        $workSource = $hasWebsite ? 'van je website' : 'van Google';
        if (! $hasWebsite && $services === null && $get('brands') === null) {
            $workSource = 'van jou';
        }

        $companyFields = [
            $field('company_name', 'Naam', $get('company_name'), false),
            $field('address', 'Adres', $get('address')),
            $field('phone', 'Telefoon', $phone),
            $field('website', 'Website', $website, true, false, $websiteEmptyHint),
            $field('kvk', 'KvK', $get('kvk')),
        ];
        $workFields = [
            $field('services', 'Diensten', $services, true, true),
            $field('brands', 'Merken', $get('brands')),
        ];
        $whereFields = [
            $field('work_area', 'Waar je werkt', $get('work_area')),
            $field('opening_hours', 'Openingstijden', $hours),
        ];

        $allEmpty = static function (array $blockFields): bool {
            foreach ($blockFields as $f) {
                if (! ($f['empty'] ?? true)) {
                    return false;
                }
            }

            return true;
        };

        return [
            [
                'id' => 'company',
                'title' => 'Je bedrijf',
                'source_label' => 'van Google',
                'fields' => $companyFields,
                'decision' => is_string($decisions['company'] ?? null) ? $decisions['company'] : null,
                'all_empty' => $allEmpty($companyFields),
            ],
            [
                'id' => 'work',
                'title' => 'Wat je doet',
                'source_label' => $workSource,
                'fields' => $workFields,
                'decision' => is_string($decisions['work'] ?? null) ? $decisions['work'] : null,
                'all_empty' => $allEmpty($workFields),
            ],
            [
                'id' => 'where_when',
                'title' => 'Waar en wanneer',
                'source_label' => 'van Google',
                'fields' => $whereFields,
                'decision' => is_string($decisions['where_when'] ?? null) ? $decisions['where_when'] : null,
                'all_empty' => $allEmpty($whereFields),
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
