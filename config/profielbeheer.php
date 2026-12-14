<?php

declare(strict_types=1);

return [

    'template_key' => 'profielbeheer',

    'manager_email' => env('PROFIELBEHEER_MANAGER_EMAIL', 'info@jpwebcreation.nl'),

    /*
    | Interne bearer voor POST /internal/profielbeheer/import. Nooit loggen.
    */
    'internal_token' => env('PROFIELBEHEER_INTERNAL_TOKEN', ''),

    'phone' => env('PROFIELBEHEER_PHONE', '06 21 22 88 84'),

    'phone_tel' => env('PROFIELBEHEER_PHONE_TEL', '+31621228884'),

    /*
    | Publieke website-start (/profielbeheer/start): rate limit per IP.
    */
    'start' => [
        'throttle_per_minute' => (int) env('PROFIELBEHEER_START_THROTTLE_PER_MINUTE', 10),
    ],

    'whatsapp_url' => env('PROFIELBEHEER_WHATSAPP_URL', 'https://wa.me/31621228884'),

    'terms_url' => env('PROFIELBEHEER_TERMS_URL', 'https://jpwebcreation.nl/algemene-voorwaarden/'),

    'offer' => [
        'monthly_price_excl_btw' => 79,
        'regular_monthly_price_excl_btw' => 99,
        'founder_limit' => 10,
        'posts_per_month' => 4,
        'pilot_free_months' => 2,
        'cancel_notice' => 'Maandelijks opzegbaar.',
        'currency' => 'EUR',
    ],

    /*
    | Interne melding naar manager (nooit naar de klant). Standaard uit.
    */
    'notify_manager' => (bool) env('PROFIELBEHEER_NOTIFY_MANAGER', false),

    'notify_mail_to' => env('PROFIELBEHEER_NOTIFY_MAIL_TO', 'info@jpwebcreation.nl'),

    'max_website_pages' => (int) env('PROFIELBEHEER_MAX_WEBSITE_PAGES', 10),

    // Lege env (zoals PROFIELBEHEER_FIXTURES_PATH= in .env.example) mag de default niet wissen.
    'fixtures_path' => env('PROFIELBEHEER_FIXTURES_PATH') ?: base_path('tests/fixtures/profielbeheer'),

    'fixture_hosts' => [
        'nuaircolatenplaatsen.nl',
        'www.nuaircolatenplaatsen.nl',
        'schildersbedrijf-de-kwast.example',
        'www.schildersbedrijf-de-kwast.example',
    ],

    'fixtures_root' => env('PROFIELBEHEER_FIXTURES_PATH') ?: base_path('tests/fixtures/profielbeheer'),

    /*
    | Default toegang-route bij bestaand (geclaimd) profiel.
    | invite_manager = klant nodigt uit via Mensen en toegang → Toevoegen → Uitnodigen (Google Help 3403100).
    | request_access = legacy: Google-mail ‘Goedkeuren’ (alleen als Joris dat letterlijk in Google ziet).
    */
    'default_access_route' => env('PROFIELBEHEER_DEFAULT_ACCESS_ROUTE', 'invite_manager'),

    'pilot_creator_email' => env('PROFIELBEHEER_PILOT_CREATOR_EMAIL', 'installateur@example.com'),

    'jp_company' => [
        'slug' => 'jp-web-creation',
        'name' => 'JP Web Creation',
    ],

    /**
     * @var array<string, array<string, mixed>>
     */
    'personas' => [
        'jamie' => [
            'company_name' => 'Elderenbos Installatietechniek',
            'website_url' => 'https://nuaircolatenplaatsen.nl',
            'kvk_number' => '95149872',
            'place_id' => 'ChIJOflgSgENxkcR9IdXr7v22yE',
            'profile_presence' => 'heeft_profiel',
            'is_claimed' => true,
            'customer_name' => 'Jamie Elderenbos',
            'customer_email' => 'elderenbos-installatietechniek@hotmail.com',
            'customer_phone' => '+31615004360',
            'address_line' => 'Jan Prinsstraat 48',
            'address_postal_code' => '1382BC',
            'address_house_number' => 48,
            'address_city' => 'Weesp',
            'fixture_slug' => 'nuaircolatenplaatsen.nl',
            'trial_months' => 2,
            // Access al gedaan: info@ is beheerder sinds 29 nov 2026 (bevestigd door Joris).
            // AccessMailGate leest deze case-data — geen hard-code op persoonsnaam.
            'access_status' => [
                'manager_confirmed' => true,
                'manager_confirmed_at' => '2026-11-29T00:00:00+01:00',
                'gbp' => [
                    'received' => true,
                    'received_at' => '2026-11-29T00:00:00+01:00',
                ],
            ],
            'prefill' => [
                'company_name' => 'Elderenbos Installatietechniek',
                'address' => 'Jan Prinsstraat 48, 1382 BC Weesp',
                'phone' => '06 15 00 43 60',
                'email' => 'elderenbos-installatietechniek@hotmail.com',
                'whatsapp' => 'https://wa.me/31615004360',
                'website' => 'https://nuaircolatenplaatsen.nl',
                'services' => "Airco plaatsen\nOnderhoud en reiniging\nAdvies aan huis\nWarmtepompen plaatsen",
                'brands' => 'Vaillant, LG, Mitsubishi, Daikin, Haier',
                'work_area' => 'Weesp, Muiden, Muiderberg, Naarden, Bussum, Amsterdam, Haarlem, \'t Gooi, Vechtstreek',
                'opening_hours' => 'Ma–vr 08:00–17:00, za 08:00–12:00, zo gesloten',
                'logo_url' => 'https://nuaircolatenplaatsen.nl/wp-content/uploads/2025/09/logo-geen-achtergrond.webp',
            ],
        ],
        'de-kwast' => [
            'company_name' => 'Schildersbedrijf De Kwast',
            'website_url' => 'https://schildersbedrijf-de-kwast.example',
            'kvk_number' => null,
            'place_id' => null,
            'profile_presence' => 'geen_profiel',
            'is_claimed' => null,
            'customer_name' => 'Mark de Kwast',
            'customer_email' => 'mark@schildersbedrijf-de-kwast.example',
            'customer_phone' => '+31612345678',
            'address_line' => 'Koogstraat 12',
            'address_postal_code' => '1441AA',
            'address_house_number' => 12,
            'address_city' => 'Purmerend',
            'fixture_slug' => 'schildersbedrijf-de-kwast',
            'trial_months' => 0,
            'prefill' => [
                'company_name' => 'Schildersbedrijf De Kwast',
                'address' => 'Koogstraat 12, Purmerend',
                'phone' => '06 12 34 56 78',
                'email' => 'mark@schildersbedrijf-de-kwast.example',
                'whatsapp' => null,
                'website' => 'https://schildersbedrijf-de-kwast.example',
                'services' => "Binnenschilderwerk\nBuitenschilderwerk\nBehangen",
                'brands' => null,
                'work_area' => 'Purmerend en omstreken',
                'opening_hours' => null,
                'logo_url' => null,
            ],
        ],
        // Staging UX: videoscherm (consent + profile-created, geen mail).
        'de-kwast-klaar' => [
            'company_name' => 'Schildersbedrijf De Kwast',
            'website_url' => 'https://schildersbedrijf-de-kwast.example',
            'kvk_number' => null,
            'place_id' => null,
            'profile_presence' => 'geen_profiel',
            'is_claimed' => null,
            'customer_name' => 'Mark de Kwast',
            'customer_email' => 'mark@schildersbedrijf-de-kwast.example',
            'customer_phone' => '+31612345678',
            'address_line' => 'Koogstraat 12',
            'address_postal_code' => '1441AA',
            'address_house_number' => 12,
            'address_city' => 'Purmerend',
            'fixture_slug' => 'schildersbedrijf-de-kwast',
            'trial_months' => 0,
            'seed_state' => 'profile_ready',
            'prefill' => [
                'company_name' => 'Schildersbedrijf De Kwast',
                'address' => 'Koogstraat 12, Purmerend',
                'phone' => '06 12 34 56 78',
                'email' => 'mark@schildersbedrijf-de-kwast.example',
                'whatsapp' => null,
                'website' => 'https://schildersbedrijf-de-kwast.example',
                'services' => "Binnenschilderwerk\nBuitenschilderwerk\nBehangen",
                'brands' => null,
                'work_area' => 'Purmerend en omstreken',
                'opening_hours' => null,
                'logo_url' => null,
            ],
        ],
        // Fresh staging: begint onbekend; voor «Nee» op de routevraag.
        'route-nee' => [
            'company_name' => 'Route Nee Schilderij TEST',
            'website_url' => null,
            'kvk_number' => null,
            'place_id' => null,
            'profile_presence' => 'onbekend',
            'is_claimed' => null,
            'customer_name' => 'Route Nee',
            'customer_email' => 'route-nee@example.invalid',
            'customer_phone' => '+31600000111',
            'address_line' => 'Routelaan 1',
            'address_postal_code' => '1111AA',
            'address_house_number' => 1,
            'address_city' => 'Haarlem',
            'fixture_slug' => null,
            'trial_months' => 0,
            'prefill' => [
                'company_name' => 'Route Nee Schilderij TEST',
                'address' => 'Routelaan 1, Haarlem',
                'phone' => '06 00 00 01 11',
                'email' => 'route-nee@example.invalid',
                'whatsapp' => null,
                'website' => null,
                'services' => "Binnenschilderwerk\nBuitenschilderwerk",
                'brands' => null,
                'work_area' => 'Haarlem',
                'opening_hours' => null,
                'logo_url' => null,
            ],
        ],
        // Fresh staging: heeft-profiel-route op de claimvraag («Nee, nog niet van mij»).
        'claim-nee' => [
            'company_name' => 'Claim Nee Installatie TEST',
            'website_url' => 'https://claim-nee.example',
            'kvk_number' => null,
            'place_id' => 'ChIJclaimnee000000000000',
            'profile_presence' => 'heeft_profiel',
            'is_claimed' => null,
            'customer_name' => 'Claim Nee',
            'customer_email' => 'claim-nee@example.invalid',
            'customer_phone' => '+31600000222',
            'address_line' => 'Claimstraat 2',
            'address_postal_code' => '2222BB',
            'address_house_number' => 2,
            'address_city' => 'Amsterdam',
            'fixture_slug' => null,
            'trial_months' => 0,
            'prefill' => [
                'company_name' => 'Claim Nee Installatie TEST',
                'address' => 'Claimstraat 2, Amsterdam',
                'phone' => '06 00 00 02 22',
                'email' => 'claim-nee@example.invalid',
                'whatsapp' => null,
                'website' => 'https://claim-nee.example',
                'services' => "Airco plaatsen\nOnderhoud",
                'brands' => null,
                'work_area' => 'Amsterdam',
                'opening_hours' => null,
                'logo_url' => null,
            ],
        ],
        // Round 10: verse brief-keten voor Joris (info@); presence onbekend → zelfe route kiezen.
        'joris-e2e' => [
            'company_name' => 'Schildersbedrijf Test Joris',
            'website_url' => null,
            'kvk_number' => null,
            'place_id' => null,
            'profile_presence' => 'onbekend',
            'is_claimed' => null,
            'entry' => 'brief',
            'customer_name' => 'Joris',
            'customer_email' => 'info@jpwebcreation.nl',
            'customer_phone' => '+31621228884',
            'address_line' => 'Teststraat 1',
            'address_postal_code' => '2011AA',
            'address_house_number' => 1,
            'address_city' => 'Haarlem',
            'fixture_slug' => null,
            'trial_months' => 0,
            'prefill' => [
                'company_name' => 'Schildersbedrijf Test Joris',
                'address' => 'Teststraat 1, Haarlem',
                'phone' => '06 21 22 88 84',
                'email' => 'info@jpwebcreation.nl',
                'whatsapp' => null,
                'website' => null,
                'services' => "Binnenschilderwerk\nBuitenschilderwerk\nBehangen",
                'brands' => null,
                'work_area' => 'Haarlem en omstreken',
                'opening_hours' => null,
                'logo_url' => null,
            ],
        ],
        // Lookup-onzeker: nep-schilder zonder place_id → onbekend (klantvraag).
        'onbekend-schilder' => [
            'company_name' => 'TESTschilder XYZ Onvindbaar 99281',
            'website_url' => null,
            'kvk_number' => null,
            'place_id' => null,
            'profile_presence' => 'onbekend',
            'is_claimed' => null,
            'customer_name' => 'Test Onvindbaar',
            'customer_email' => 'test-onvindbaar@example.invalid',
            'customer_phone' => '+31600000099',
            'address_line' => 'Nergensstraat 1',
            'address_postal_code' => '9999ZZ',
            'address_house_number' => 1,
            'address_city' => 'Nergenshuizen',
            'fixture_slug' => null,
            'trial_months' => 0,
            'prefill' => [
                'company_name' => 'Testschilder XYZ Onvindbaar 99281',
                'address' => 'Nergensstraat 1, Nergenshuizen',
                'phone' => '06 00 00 00 99',
                'email' => 'test-onvindbaar@example.invalid',
                'whatsapp' => null,
                'website' => null,
                'services' => "Binnenschilderwerk\nBuitenschilderwerk",
                'brands' => null,
                'work_area' => 'Nergenshuizen',
                'opening_hours' => null,
                'logo_url' => null,
            ],
        ],
    ],

    'hand_reference_date' => '2026-11-29',

    'google_docs_fetched_at' => '2026-12-10',

];
