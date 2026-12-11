<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'pdok' => [
        'enabled' => (bool) env('PDOK_ENABLED', true),
        'search_base_url' => env('PDOK_SEARCH_BASE_URL', 'https://api.pdok.nl/bzk/locatieserver/search/v3_1'),
        'bag_base_url' => env('PDOK_BAG_BASE_URL', 'https://api.pdok.nl/kadaster/bag/ogc/v2'),
        'timeout_seconds' => (int) env('PDOK_TIMEOUT_SECONDS', 5),
        'aerial_enabled' => (bool) env('PDOK_AERIAL_ENABLED', true),
        'aerial_wms_url' => env('PDOK_AERIAL_WMS_URL', 'https://service.pdok.nl/hwh/luchtfotorgb/wms/v1_0'),
        'aerial_layer' => env('PDOK_AERIAL_LAYER', 'Actueel_orthoHR'),
        'aerial_timeout_seconds' => (int) env('PDOK_AERIAL_TIMEOUT_SECONDS', 4),
        'aerial_width' => (int) env('PDOK_AERIAL_WIDTH', 900),
        'aerial_height' => (int) env('PDOK_AERIAL_HEIGHT', 600),
        'aerial_ground_width_meters' => (int) env('PDOK_AERIAL_GROUND_WIDTH_METERS', 180),
    ],

    /*
    |--------------------------------------------------------------------------
    | 3DBAG — pandgeometrie (TU Delft)
    |--------------------------------------------------------------------------
    |
    | Open data onder CC BY 4.0: opslaan en tonen in het dossier mag, mits de bron
    | vermeld blijft. Levert dakvorm en gevelhoogte bij het BAG-pand-id dat de
    | PDOK-verrijking al heeft opgehaald. Soft-fail: een storing blokkeert niets.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Kadaster BAG API Individuele Bevragingen
    |--------------------------------------------------------------------------
    |
    | Gezaghebbende, near-realtime BAG-kenmerken bij één adres, met exacte bevraging
    | op postcode + huisnummer. Vereist een key van Kadaster (X-Api-Key). Zonder key
    | of bij een storing valt de verrijking terug op de open PDOK-route.
    |
    | LET OP: bedoeld voor losse bevragingen, niet voor bulk — er gelden
    | gebruikslimieten. De key hoort in de shared .env per omgeving, nooit in de repo.
    |
    */

    'bag_api' => [
        'enabled' => (bool) env('BAG_API_ENABLED', false),
        'base_url' => env('BAG_API_BASE_URL', 'https://api.bag.kadaster.nl/lvbag/individuelebevragingen/v2'),
        'key' => env('BAG_API_KEY'),
        'timeout_seconds' => (int) env('BAG_API_TIMEOUT_SECONDS', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | EP-Online (RVO) — geregistreerde energielabels
    |--------------------------------------------------------------------------
    |
    | Levert de envelopkwaliteit (via de energiebehoefte) en het geregistreerde
    | woningtype, bevraagd op het BAG-verblijfsobject-id. Key aanvragen via
    | epbdwebservices.rvo.nl; die is persoonlijk en hoort in de shared .env per
    | omgeving, nooit in de repo. Geen label = de vragen blijven gewoon staan.
    |
    */

    'ep_online' => [
        'enabled' => (bool) env('EP_ONLINE_ENABLED', false),
        'base_url' => env('EP_ONLINE_BASE_URL', 'https://public.ep-online.nl'),
        'key' => env('EP_ONLINE_KEY'),
        'timeout_seconds' => (int) env('EP_ONLINE_TIMEOUT_SECONDS', 5),
    ],

    'threedbag' => [
        'enabled' => (bool) env('THREEDBAG_ENABLED', true),
        'base_url' => env('THREEDBAG_BASE_URL', 'https://api.3dbag.nl'),
        'timeout_seconds' => (int) env('THREEDBAG_TIMEOUT_SECONDS', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Google Places (New) — Profielbeheer bedrijfsprofiel-zoekopdracht
    |--------------------------------------------------------------------------
    */

    'google_places' => [
        'api_key' => env('GOOGLE_PLACES_API_KEY'),
        'base_url' => env('GOOGLE_PLACES_BASE_URL', 'https://places.googleapis.com'),
        'timeout_seconds' => (int) env('GOOGLE_PLACES_TIMEOUT_SECONDS', 8),
    ],

    /*
    |--------------------------------------------------------------------------
    | Google Business Profile (OAuth + Performance API) — Profielbeheer maandrapport
    |--------------------------------------------------------------------------
    |
    | Agency OAuth (scope business.manage) voor info@jpwebcreation.nl.
    | Refresh/access tokens: encrypted in profielbeheer_gbp_oauth_credentials.
    | Per case: gbp_location_id (locations/{id}). Nooit secrets loggen.
    |
    */

    'google_business_profile' => [
        'enabled' => (bool) env('GBP_ENABLED', false),
        'client_id' => env('GBP_OAUTH_CLIENT_ID'),
        'client_secret' => env('GBP_OAUTH_CLIENT_SECRET'),
        'redirect_uri' => env('GBP_OAUTH_REDIRECT_URI', env('APP_URL').'/dev/gbp-oauth/callback'),
        'performance_base_url' => env('GBP_PERFORMANCE_BASE_URL', 'https://businessprofileperformance.googleapis.com'),
        'account_management_base_url' => env('GBP_ACCOUNT_MANAGEMENT_BASE_URL', 'https://mybusinessaccountmanagement.googleapis.com'),
        'business_information_base_url' => env('GBP_BUSINESS_INFORMATION_BASE_URL', 'https://mybusinessbusinessinformation.googleapis.com'),
        'timeout_seconds' => (int) env('GBP_TIMEOUT_SECONDS', 15),
        'cache_ttl_hours' => (int) env('GBP_CACHE_TTL_HOURS', 12),
    ],

    /*
    |--------------------------------------------------------------------------
    | DataForSEO — optioneel is_claimed op Google Bedrijfsprofiel
    |--------------------------------------------------------------------------
    */

    'dataforseo' => [
        'enabled' => (bool) env('DATAFORSEO_ENABLED', false),
        'login' => env('DATAFORSEO_LOGIN'),
        'password' => env('DATAFORSEO_PASSWORD'),
        'base_url' => env('DATAFORSEO_BASE_URL', 'https://api.dataforseo.com'),
        'timeout_seconds' => (int) env('DATAFORSEO_TIMEOUT_SECONDS', 15),
    ],

];
