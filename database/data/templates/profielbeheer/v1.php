<?php

declare(strict_types=1);

/**
 * Profielbeheer intake template v1 — dynamische pilot-intake (Google Bedrijfsprofiel).
 *
 * @return array<string, mixed>
 */
return [
    'key' => 'profielbeheer',
    'name' => 'Profielbeheer',
    'description' => 'Bevestiging en aanvulling voor Google Bedrijfsprofiel-beheer.',
    'version' => 1,
    'change_notes' => 'Eerste profielbeheer-template: aanbod, website, controlepagina en toegang.',
    'sections' => [
        [
            'key' => 'offer',
            'title' => 'Aanbod',
            'description' => 'Wat ik afspreek voordat ik start.',
            'sort_order' => 1,
            'is_repeatable' => false,
            'questions' => [
                [
                    'key' => 'service_offer_ack',
                    'type' => 'boolean',
                    'label' => 'Ik ga akkoord met het aanbod',
                    'help_text' => '€79 per maand (excl. btw), 4 posts per maand, maandelijks opzegbaar. Of er gratis maanden bij zitten, staat op je persoonlijke pagina.',
                    'is_required' => true,
                    'sort_order' => 1,
                ],
                [
                    'key' => 'terms_ack',
                    'type' => 'boolean',
                    'label' => 'Ik accepteer de algemene voorwaarden',
                    'help_text' => 'De link naar de voorwaarden staat op mijn persoonlijke pagina.',
                    'is_required' => true,
                    'sort_order' => 2,
                ],
            ],
        ],
        [
            'key' => 'website',
            'title' => 'Website',
            'description' => 'Waar ik mijn bedrijf online laat zien.',
            'sort_order' => 2,
            'is_repeatable' => false,
            'questions' => [
                [
                    'key' => 'has_website',
                    'type' => 'boolean',
                    'label' => 'Ik heb een website',
                    'is_required' => true,
                    'sort_order' => 1,
                ],
                [
                    'key' => 'website_url',
                    'type' => 'short_text',
                    'label' => 'Mijn website',
                    'help_text' => 'Bijvoorbeeld https://mijnbedrijf.nl — ik laat het staan als het al klopt.',
                    'is_required' => false,
                    'sort_order' => 2,
                ],
            ],
        ],
        [
            'key' => 'profile',
            'title' => 'Google Bedrijfsprofiel',
            'description' => 'Hoe mijn profiel op Google er nu voor staat.',
            'sort_order' => 3,
            'is_repeatable' => false,
            'questions' => [
                [
                    'key' => 'profile_presence_confirm',
                    'type' => 'single_choice',
                    'label' => 'Herken ik dit beeld van mijn profiel?',
                    'help_text' => 'Ik kies “Nee” als het profiel nog niet van mij is of als ik nog geen profiel heb.',
                    'is_required' => true,
                    'sort_order' => 1,
                    'options' => [
                        ['value' => 'yes', 'label' => 'Ja, dit klopt', 'sort_order' => 1],
                        ['value' => 'not_mine', 'label' => 'Nee, dit profiel is nog niet van mij', 'sort_order' => 2],
                        ['value' => 'no_profile', 'label' => 'Ik heb nog geen Bedrijfsprofiel', 'sort_order' => 3],
                    ],
                ],
            ],
        ],
        [
            'key' => 'details',
            'title' => 'Aanvullen',
            'description' => 'Alleen wat ik nog mis of wil corrigeren.',
            'sort_order' => 4,
            'is_repeatable' => false,
            'questions' => [
                [
                    'key' => 'services_summary',
                    'type' => 'long_text',
                    'label' => 'Wat doe ik vooral?',
                    'help_text' => 'Ik noem mijn belangrijkste diensten als die nog niet goed stonden.',
                    'is_required' => false,
                    'sort_order' => 1,
                ],
                [
                    'key' => 'work_area',
                    'type' => 'long_text',
                    'label' => 'In welke plaatsen werk ik?',
                    'is_required' => false,
                    'sort_order' => 2,
                ],
                [
                    'key' => 'brands',
                    'type' => 'long_text',
                    'label' => 'Welke merken plaats of gebruik ik?',
                    'is_required' => false,
                    'sort_order' => 3,
                ],
                [
                    'key' => 'opening_hours_confirm',
                    'type' => 'single_choice',
                    'label' => 'Kloppen mijn openingstijden?',
                    'is_required' => false,
                    'sort_order' => 4,
                    'options' => [
                        ['value' => 'yes', 'label' => 'Ja, die kloppen', 'sort_order' => 1],
                        ['value' => 'adjust', 'label' => 'Nee, ik pas ze aan', 'sort_order' => 2],
                    ],
                ],
                [
                    'key' => 'opening_hours_text',
                    'type' => 'long_text',
                    'label' => 'Mijn openingstijden',
                    'help_text' => 'Alleen invullen als ik ze wil corrigeren.',
                    'is_required' => false,
                    'sort_order' => 5,
                ],
                [
                    'key' => 'work_photos',
                    'type' => 'photo',
                    'label' => 'Foto’s van mijn werk',
                    'help_text' => 'Ik upload foto’s die mijn bedrijf goed laten zien als ik die nog niet heb gedeeld.',
                    'photo_instructions' => 'Landschap of portret; scherp en representatief.',
                    'is_required' => false,
                    'sort_order' => 6,
                ],
            ],
        ],
        [
            'key' => 'access',
            'title' => 'Toegang',
            'description' => 'Wat ik nog moet delen zodat mijn profiel kan worden bijgehouden.',
            'sort_order' => 5,
            'is_repeatable' => false,
            'questions' => [
                [
                    'key' => 'has_search_console',
                    'type' => 'boolean',
                    'label' => 'Ik heb al toegang tot Google Search Console voor mijn website',
                    'is_required' => false,
                    'sort_order' => 1,
                ],
                [
                    'key' => 'has_analytics',
                    'type' => 'boolean',
                    'label' => 'Ik heb al toegang tot Google Analytics voor mijn website',
                    'is_required' => false,
                    'sort_order' => 2,
                ],
                [
                    'key' => 'access_help_ack',
                    'type' => 'boolean',
                    'label' => 'Ik heb de stappen voor beheerderstoegang gelezen',
                    'help_text' => 'De uitleg staat op mijn pagina onder Toegang.',
                    'is_required' => true,
                    'sort_order' => 3,
                    'meta' => [
                        'anchor' => 'toegang',
                    ],
                ],
            ],
        ],
        [
            'key' => 'closing',
            'title' => 'Afronden',
            'description' => 'Controle en versturen.',
            'sort_order' => 6,
            'is_repeatable' => false,
            'questions' => [
                [
                    'key' => 'privacy_consent',
                    'type' => 'boolean',
                    'label' => 'Ik geef toestemming om mijn gegevens en foto’s te gebruiken voor mijn Bedrijfsprofiel',
                    'is_required' => true,
                    'sort_order' => 1,
                ],
                [
                    'key' => 'customer_corrections',
                    'type' => 'long_text',
                    'label' => 'Wat klopt er niet?',
                    'help_text' => 'Ik zet hier kort wat volgens mij niet goed staat.',
                    'is_required' => false,
                    'sort_order' => 2,
                    'meta' => [
                        'companion_of' => 'truth_confirmation',
                    ],
                ],
                [
                    'key' => 'truth_confirmation',
                    'type' => 'boolean',
                    'label' => 'Klaar om te versturen?',
                    'help_text' => 'Ik controleer hier wat we hebben gevonden en wat ik heb aangevuld.',
                    'is_required' => true,
                    'sort_order' => 3,
                    'meta' => [
                        'review_page' => true,
                    ],
                ],
                [
                    'key' => 'callback_request',
                    'type' => 'boolean',
                    'label' => 'Ik wil liever even gebeld worden',
                    'is_required' => false,
                    'sort_order' => 4,
                ],
            ],
        ],
    ],
];
