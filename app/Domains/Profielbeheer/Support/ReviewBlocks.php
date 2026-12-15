<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

use App\Domains\Profielbeheer\Enums\EntryChannel;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

/**
 * UX B: drie blokken op «Klopt dit?» — klant ziet alleen een kort bronlabel.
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
                'source_label' => self::sourceLabel($case, 'company', $companyFields, $decisions),
                'fields' => $companyFields,
                'decision' => is_string($decisions['company'] ?? null) ? $decisions['company'] : null,
                'all_empty' => $allEmpty($companyFields),
            ],
            [
                'id' => 'work',
                'title' => 'Wat je doet',
                'source_label' => self::sourceLabel($case, 'work', $workFields, $decisions),
                'fields' => $workFields,
                'decision' => is_string($decisions['work'] ?? null) ? $decisions['work'] : null,
                'all_empty' => $allEmpty($workFields),
            ],
            [
                'id' => 'where_when',
                'title' => 'Waar en wanneer',
                'source_label' => self::sourceLabel($case, 'where_when', $whereFields, $decisions),
                'fields' => $whereFields,
                'decision' => is_string($decisions['where_when'] ?? null) ? $decisions['where_when'] : null,
                'all_empty' => $allEmpty($whereFields),
            ],
        ];
    }

    /**
     * @param  list<BlockField>  $blockFields
     * @param  array<string, mixed>  $decisions
     */
    private static function sourceLabel(ProfielbeheerCase $case, string $blockId, array $blockFields, array $decisions): string
    {
        if (($decisions[$blockId] ?? null) === 'edited') {
            return 'van jou';
        }

        $shownFields = array_filter($blockFields, static fn (array $field): bool => ! $field['empty']);
        if ($shownFields === []) {
            return '';
        }

        $fields = $case->confirmed_fields ?? [];
        $sheet = $case->fact_sheet ?? [];
        if ($sheet !== [] || ($fields['_from_fact_sheet'] ?? false)) {
            $sheetKeys = [
                'company_name' => 'naam',
                'address' => 'adres',
                'phone' => 'telefoon',
                'website' => 'website',
                'services' => 'hoofdcategorie',
                'work_area' => 'plaats',
                'opening_hours' => 'openingstijden_aanwezig',
            ];
            foreach ($shownFields as $field) {
                $sheetField = $sheet[$sheetKeys[$field['key']] ?? ''] ?? [];
                // Website sheets store the profile URL's origin separately from the HTTPS check.
                $source = $sheetField['bron'] ?? ($field['key'] === 'website' ? ($sheetField['bron_profiel'] ?? null) : null);
                if (! self::isGoogleSource($source)) {
                    return '';
                }
                if ($field['key'] === 'phone'
                    && CustomerFacingText::dutchPhone($sheetField['nummer'] ?? null) !== $field['value']) {
                    return '';
                }
            }

            return 'van Google';
        }

        if ($case->entry === EntryChannel::Website || ($fields['_from_website_start'] ?? false)) {
            return 'van jou';
        }

        return '';
    }

    private static function isGoogleSource(mixed $source): bool
    {
        if (! is_string($source)) {
            return false;
        }

        // A mention in fictitious data or a denial is not evidence of Google provenance.
        if (preg_match('/\b(internal|fictie\w*|fiction\w*|fake|geen\s+(?:echt\w*\s+)?(?:google|maps|my_business)|niet\s+(?:van\s+|uit\s+)?(?:google|maps|my_business)|no\s+(?:real\s+)?google|not\s+(?:from\s+)?google)\b/iu', $source) === 1) {
            return false;
        }

        return preg_match('/google|maps|my_business/iu', $source) === 1;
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
