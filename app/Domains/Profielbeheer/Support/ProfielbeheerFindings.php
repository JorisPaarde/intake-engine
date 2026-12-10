<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

/**
 * Groepen voor de controlepagina “Dit hebben we gevonden”, met bron-URL en citaat.
 *
 * @phpstan-type Finding array{
 *     key: string,
 *     label: string,
 *     value: string,
 *     source_url: string|null,
 *     quote: string|null
 * }
 * @phpstan-type FindingGroup array{title: string, items: list<Finding>}
 */
final class ProfielbeheerFindings
{
    private const GROUP_ORDER = [
        'company' => 'Je bedrijf',
        'contact' => 'Contact',
        'services' => 'Diensten en merken',
        'work_area' => 'Werkgebied',
        'extras' => 'Opvallend op je site',
    ];

    /**
     * @return array{groups: list<FindingGroup>, pending: bool}
     */
    public static function forCase(ProfielbeheerCase $case): array
    {
        $case->loadMissing('intake');

        $confirmed = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $extraction = is_array($case->extraction_sources) ? $case->extraction_sources : [];
        $fields = is_array($extraction['fields'] ?? null) ? $extraction['fields'] : [];

        $groups = [];

        $companyItems = array_values(array_filter([
            self::companyRow('company_name', 'Bedrijfsnaam', (string) $case->company_name, 'intake'),
            self::companyRow('kvk_number', 'KvK-nummer', is_string($case->kvk_number) ? $case->kvk_number : null, 'intake'),
            self::companyRow('website_url', 'Website', is_string($case->website_url) ? $case->website_url : null, 'website'),
            self::addressRow($case),
            self::googleRow($case),
        ]));

        $groups[] = ['title' => self::GROUP_ORDER['company'], 'items' => $companyItems];

        $contactItems = self::fieldItems($fields, $confirmed, [
            'phones' => 'Telefoon',
            'emails' => 'E-mail',
        ]);
        if ($contactItems !== []) {
            $groups[] = ['title' => self::GROUP_ORDER['contact'], 'items' => $contactItems];
        }

        $serviceItems = self::fieldItems($fields, $confirmed, [
            'brands' => 'Merken',
            'services' => 'Diensten',
        ]);
        if ($serviceItems !== []) {
            $groups[] = ['title' => self::GROUP_ORDER['services'], 'items' => $serviceItems];
        }

        $areaItems = self::fieldItems($fields, $confirmed, [
            'work_area_cities' => 'Plaatsen',
        ]);
        if ($areaItems !== []) {
            $groups[] = ['title' => self::GROUP_ORDER['work_area'], 'items' => $areaItems];
        }

        $extraItems = self::fieldItems($fields, $confirmed, [
            'guarantee_snippets' => 'Garantie of service',
        ]);
        if ($extraItems !== []) {
            $groups[] = ['title' => self::GROUP_ORDER['extras'], 'items' => $extraItems];
        }

        $pending = $case->website_url !== null
            && $case->website_url !== ''
            && ($case->website_pages === null || $case->website_pages === [])
            && $case->extraction_sources === null;

        return [
            'groups' => $groups,
            'pending' => $pending,
        ];
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, mixed>  $confirmed
     * @param  array<string, string>  $map
     * @return list<Finding>
     */
    private static function fieldItems(array $fields, array $confirmed, array $map): array
    {
        $items = [];
        foreach ($map as $key => $label) {
            $override = $confirmed[$key] ?? null;
            if (is_string($override) && trim($override) !== '') {
                $items[] = [
                    'key' => $key,
                    'label' => $label,
                    'value' => trim($override),
                    'source_url' => null,
                    'quote' => 'door mij bevestigd',
                ];

                continue;
            }

            $field = $fields[$key] ?? null;
            if (! is_array($field)) {
                continue;
            }

            $values = [];
            $sourceUrl = null;
            $quote = null;

            if (array_key_exists('value', $field)) {
                $rawValues = $field['value'] ?? [];
                $values = is_array($rawValues)
                    ? array_values(array_filter(array_map(static fn ($v): string => is_string($v) ? trim($v) : '', $rawValues)))
                    : (is_string($rawValues) && trim($rawValues) !== '' ? [trim($rawValues)] : []);

                $sources = is_array($field['sources'] ?? null) ? $field['sources'] : [];
                $first = is_array($sources[0] ?? null) ? $sources[0] : [];
                $sourceUrl = is_string($first['url'] ?? null) && $first['url'] !== '' ? $first['url'] : null;
                $quote = is_string($first['quote'] ?? null) ? $first['quote'] : (
                    is_string($first['page'] ?? null) ? 'pagina '.$first['page'] : null
                );
            } else {
                foreach ($field as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $value = is_string($row['value'] ?? null) ? trim($row['value']) : '';
                    if ($value === '') {
                        continue;
                    }
                    $values[] = $value;

                    $sources = is_array($row['sources'] ?? null) ? $row['sources'] : [];
                    $first = is_array($sources[0] ?? null) ? $sources[0] : [];
                    $sourceUrl ??= is_string($first['url'] ?? null) ? $first['url'] : null;
                    $quote ??= is_string($first['quote'] ?? null) ? $first['quote'] : null;
                }
            }

            if ($values === []) {
                continue;
            }

            $items[] = [
                'key' => $key,
                'label' => $label,
                'value' => implode(', ', array_slice(array_values(array_unique($values)), 0, 8)),
                'source_url' => $sourceUrl,
                'quote' => $quote,
            ];
        }

        return $items;
    }

    /**
     * @return Finding|null
     */
    private static function companyRow(string $key, string $label, ?string $value, string $source): ?array
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return [
            'key' => $key,
            'label' => $label,
            'value' => trim($value),
            'source_url' => $source === 'website' ? trim($value) : null,
            'quote' => match ($source) {
                'intake' => 'uit je aanvraag',
                'website' => 'je website',
                default => null,
            },
        ];
    }

    /**
     * @return Finding|null
     */
    private static function addressRow(ProfielbeheerCase $case): ?array
    {
        $intake = $case->intake;
        $parts = array_filter([
            $intake->address_line,
            trim(implode(' ', array_filter([
                $intake->address_postal_code,
                $intake->address_city,
            ]))),
        ]);

        if ($parts === []) {
            return null;
        }

        return [
            'key' => 'address',
            'label' => 'Adres',
            'value' => implode(', ', $parts),
            'source_url' => null,
            'quote' => 'uit je aanvraag',
        ];
    }

    /**
     * @return Finding
     */
    private static function googleRow(ProfielbeheerCase $case): array
    {
        $raw = is_array($case->profile_lookup_raw) ? $case->profile_lookup_raw : [];
        $name = is_string($raw['display_name'] ?? null) ? $raw['display_name'] : null;
        $address = is_string($raw['formatted_address'] ?? null) ? $raw['formatted_address'] : null;

        if ($name === null && $address === null) {
            return [
                'key' => 'google_profile',
                'label' => 'Google Bedrijfsprofiel',
                'value' => $case->profile_presence->label(),
                'source_url' => 'https://www.google.com/maps',
                'quote' => 'nog niet gekoppeld',
            ];
        }

        $value = trim(implode(' · ', array_filter([$name, $address])));

        return [
            'key' => 'google_profile',
            'label' => 'Google Bedrijfsprofiel',
            'value' => $value,
            'source_url' => 'https://www.google.com/maps',
            'quote' => 'gevonden via Google Places',
        ];
    }
}
