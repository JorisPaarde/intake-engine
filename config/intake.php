<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Customer access token lifetime
    |--------------------------------------------------------------------------
    */

    'token_ttl_days' => (int) env('INTAKE_TOKEN_TTL_DAYS', 60),

    /*
    |--------------------------------------------------------------------------
    | Stalled intake reminder (BL-015)
    |--------------------------------------------------------------------------
    |
    | After N days without completion, send at most one reminder with the
    | same customer resume link. Skipped for demos, revoked/expired tokens,
    | and when MAIL_MAILER=log (ADR-0002).
    |
    */

    'reminder' => [
        'days' => (int) env('INTAKE_REMINDER_DAYS', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | Klant-bedankscherm (BL-166)
    |--------------------------------------------------------------------------
    |
    | Termijntekst op het bedankscherm (“je installateur reageert meestal …”).
    | Per omgeving configureerbaar via INTAKE_INSTALLER_RESPONSE_WITHIN.
    |
    */

    'customer_completion' => [
        'installer_response_within' => env('INTAKE_INSTALLER_RESPONSE_WITHIN', 'binnen 2 werkdagen'),
    ],

    'follow_up' => [
        'max_rounds' => (int) env('INTAKE_FOLLOW_UP_MAX_ROUNDS', 3),
        'max_items_per_round' => (int) env('INTAKE_FOLLOW_UP_MAX_ITEMS', 5),
        'max_photos_per_item' => (int) env('INTAKE_FOLLOW_UP_MAX_PHOTOS', 5),
        'max_documents_per_item' => (int) env('INTAKE_FOLLOW_UP_MAX_DOCUMENTS', 3),
        // Weggehaalde aanvulfoto (prullenbak, BL-147): uurlijkse opruiming na zoveel minuten.
        'removed_upload_purge_minutes' => (int) env('INTAKE_FOLLOW_UP_REMOVED_UPLOAD_PURGE_MINUTES', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Soft-delete retention (BL-009)
    |--------------------------------------------------------------------------
    |
    | Days after soft delete before hard purge (DB cascade + media files).
    |
    */

    'retention' => [
        'soft_delete_days' => (int) env('INTAKE_SOFT_DELETE_RETENTION_DAYS', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Public interactive installer demo
    |--------------------------------------------------------------------------
    |
    | Creates a temporary, isolated installer workspace without account signup.
    | Address enrichment and AI (photo/text/synthesis) follow the same path as
    | production when those integrations are enabled. Mail and PDF stay off.
    | Set DEMO_ENABLED=false to block new starts.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Survey templates (Digitale Opname)
    |--------------------------------------------------------------------------
    |
    | Keys that appear as “Type opname” on create / demo. Profielbeheer is a
    | separate product path and is never listed here.
    |
    */

    'survey_template_keys' => ['airco', 'schilders'],
    'default_survey_template_key' => env('INTAKE_DEFAULT_SURVEY_TEMPLATE', 'airco'),

    'demo' => [
        'enabled' => filter_var(env('DEMO_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'ttl_hours' => (int) env('DEMO_TTL_HOURS', 2),
        'user_email' => env('DEMO_USER_EMAIL', 'demo@intake-engine.invalid'),
        'installer_password' => env('DEMO_INSTALLER_PASSWORD'),
        // Max. demostarts per uur per IP (CGNAT/kantoor-IP's) — plus een strengere limiet per sessie.
        'throttle_per_hour' => (int) env('DEMO_THROTTLE_PER_HOUR', 30),
        'throttle_per_session_per_hour' => (int) env('DEMO_THROTTLE_PER_SESSION_PER_HOUR', 10),

        // Max. opnames per demosessie (inclusief een eventueel geladen voorbeelddossier).
        'max_intakes' => (int) env('DEMO_MAX_INTAKES', 3),

        // Teruglink naar de landingspagina (H5): vast doeldomein + exacte pad-allowlist.
        'return_base_url' => env('DEMO_RETURN_BASE_URL', 'https://jpwebcreation.nl'),
        'return_paths' => [
            '/schilders/voor-niets-rijden/',
            '/schilders/eigen-aanvragen/',
        ],

        // Default demo domain when POST /demo/start has no template (airco product funnel).
        'default_template_key' => env('DEMO_TEMPLATE_KEY', 'airco'),

        /*
        | Tipadres op het create-formulier (niet vooringevuld). De installateur typt
        | postcode/huisnummer zelf; dit voorbeeld is een bekende PDOK/BAG-match.
        | Geen echte persoonsgegevens — alleen een openbaar adresvoorbeeld.
        */
        'address' => [
            'line' => env('DEMO_ADDRESS_LINE', 'Bernadottelaan 273'),
            'postal_code' => env('DEMO_ADDRESS_POSTAL_CODE', '2037GR'),
            'house_number' => (int) env('DEMO_ADDRESS_HOUSE_NUMBER', 273),
            'house_number_addition' => env('DEMO_ADDRESS_HOUSE_NUMBER_ADDITION'),
            'city' => env('DEMO_ADDRESS_CITY', 'Haarlem'),
        ],

        // Tiptekst / placeholder op create — niet vooringevuld in het formulier.
        'customer_name' => env('DEMO_CUSTOMER_NAME', 'Familie de Vries'),
        'customer_email_domain' => '@demo.invalid',
        'customer_phone' => '06 12345678',
        'request_reason' => env(
            'DEMO_REQUEST_REASON',
            'Twee slaapkamers op zolder koelen; het wordt daar te warm in de zomer.',
        ),

        /*
        | Per-domein tipteksten voor de publieke demo. De create-view kiest
        | op basis van public_demo_template_key (gezet bij demo.start).
        */
        'domains' => [
            'airco' => [
                'customer_name' => env('DEMO_CUSTOMER_NAME', 'Familie de Vries'),
                'request_reason' => env(
                    'DEMO_REQUEST_REASON',
                    'Twee slaapkamers op zolder koelen; het wordt daar te warm in de zomer.',
                ),
            ],
            'schilders' => [
                'customer_name' => env('DEMO_SCHILDERS_CUSTOMER_NAME', 'Familie Jansen'),
                'request_reason' => env(
                    'DEMO_SCHILDERS_REQUEST_REASON',
                    'Buitenschilderwerk: kozijnen en boeidelen, onderhoudslaag.',
                ),
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Public product interest form
    |--------------------------------------------------------------------------
    |
    | Submissions are retained in the application even when mail is unavailable.
    | A configured recipient receives a queued notification, except through the
    | log mailer so contact details never end up in application logs.
    |
    */

    'interest' => [
        // Default lead inbox for homepage interest + demo PDF requests (BL-043/BL-051).
        'recipient' => env('PRODUCT_INTEREST_MAIL_TO', 'info@jpwebcreation.nl'),
        'throttle_per_hour' => (int) env('PRODUCT_INTEREST_THROTTLE_PER_HOUR', 5),
        'retention_days' => (int) env('PRODUCT_INTEREST_RETENTION_DAYS', 365),
    ],

    /*
    |--------------------------------------------------------------------------
    | Public embed form (BL-152)
    |--------------------------------------------------------------------------
    |
    | Throttle is per IP and per public key (see AppServiceProvider embed-start).
    | Daily ceiling stays on companies.embed_daily_limit.
    |
    */

    'embed' => [
        'throttle_per_hour' => (int) env('EMBED_THROTTLE_PER_HOUR', 30),
        // Link achter “Privacy” op het embed-AVG-vinkje (opent in nieuw tabblad).
        'privacy_policy_url' => env('EMBED_PRIVACY_POLICY_URL', 'https://jpwebcreation.nl/privacybeleid'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Photo uploads
    |--------------------------------------------------------------------------
    */

    'uploads' => [
        // Soft per-file / app cap (8 MB). Phone originals up to this size must be accepted.
        'max_kilobytes' => (int) env('INTAKE_UPLOAD_MAX_KB', 8192),
        // Incoming-file ceiling (env-overridable). Default matches app max so the
        // Dutch error message and enforcement stay aligned; PHP stays above (10M/12M).
        // Normal phone photos (12 MP / ~2–8 MB / 3024×4032) must pass.
        'hard_max_bytes' => (int) env('INTAKE_UPLOAD_MAX_BYTES', 8 * 1024 * 1024),
        'hard_max_megapixels' => (float) env('INTAKE_UPLOAD_MAX_MEGAPIXELS', 24),
        'too_large_message' => 'Deze foto is groter dan 8 MB. Maak een nieuwe foto of kies een kleinere.',
        // Browser canvas long-edge target before Livewire upload (JPEG ~0.85).
        'client_max_long_edge' => (int) env('INTAKE_CLIENT_MAX_LONG_EDGE', 2560),
        'max_files_per_question' => (int) env('INTAKE_UPLOAD_MAX_FILES', 5),
        'dossier' => [
            'max_long_edge' => (int) env('INTAKE_DOSSIER_MAX_LONG_EDGE', 2048),
            'jpeg_quality' => (int) env('INTAKE_DOSSIER_JPEG_QUALITY', 82),
        ],
        'analysis' => [
            'max_long_edge' => (int) env('INTAKE_ANALYSIS_MAX_LONG_EDGE', 1536),
            'jpeg_quality' => (int) env('INTAKE_ANALYSIS_JPEG_QUALITY', 80),
        ],
        // Imagick pixel-cache caps (bytes). Outside PHP memory_get_peak_usage; keeps RSS under host PMEM.
        'imagick_memory_bytes' => (int) env('INTAKE_IMAGICK_MEMORY_BYTES', 128 * 1024 * 1024),
        'imagick_map_bytes' => (int) env('INTAKE_IMAGICK_MAP_BYTES', 192 * 1024 * 1024),
        'accepted_mimes' => [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/heic',
            'image/heif',
            'image/heic-sequence',
            'image/heif-sequence',
        ],
        'accepted_extensions' => ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif'],
        'stored_mimes' => ['image/jpeg'],
        'stored_extensions' => ['jpg', 'jpeg'],
        'document_mimes' => ['application/pdf'],
    ],

    /*
    |--------------------------------------------------------------------------
    | PHP memory (web vs CLI)
    |--------------------------------------------------------------------------
    |
    | Web (LSAPI): public/.user.ini memory_limit=256M (BL-141). CLI ignores .user.ini.
    | Hosting CLI is already 256M; AppServiceProvider only caps unlimited (-1) or
    | raises a too-low default (vangnet). Queue --memory is Laravel's worker restart
    | threshold in MB (not PHP memory_limit); keep aligned with CLI at 256.
    |
    */

    'php' => [
        'cli_memory_limit' => (string) env('PHP_CLI_MEMORY_LIMIT', '256M'),
        'queue_worker_memory_mb' => (int) env('QUEUE_WORKER_MEMORY_MB', 256),
    ],

    /*
    |--------------------------------------------------------------------------
    | Prefill fact acceptance (BL-142)
    |--------------------------------------------------------------------------
    |
    | Confidence 0–100 (genormaliseerd uit high/medium/low of 0.0–1.0).
    | Onder de drempel of bron=afgeleid → nooit als feit; wel bevestigingsvraag.
    | Per-veld overrides via fact_confidence_thresholds.<question_key>.
    |
    */

    'fact_confidence_threshold' => (int) env('INTAKE_FACT_CONFIDENCE_THRESHOLD', 80),

    'fact_confidence_thresholds' => array_filter([
        'noise_sensitive' => env('INTAKE_FACT_CONFIDENCE_THRESHOLD_NOISE_SENSITIVE'),
        'cooling_heating' => env('INTAKE_FACT_CONFIDENCE_THRESHOLD_COOLING_HEATING'),
        'ownership' => env('INTAKE_FACT_CONFIDENCE_THRESHOLD_OWNERSHIP'),
        'free_group_known' => env('INTAKE_FACT_CONFIDENCE_THRESHOLD_FREE_GROUP'),
    ], static fn (mixed $value): bool => $value !== null && $value !== ''),

    /*
    |--------------------------------------------------------------------------
    | Template seeding (tests)
    |--------------------------------------------------------------------------
    |
    | Feature tests almost always need only the latest published airco template.
    | Seeding v1–vN on every test is ~20× slower. phpunit.xml enables latest-only;
    | PublishTemplateTest and legacy-version tests opt back into full history.
    |
    */

    'seed_latest_template_only' => (bool) env('INTAKE_SEED_LATEST_TEMPLATE_ONLY', false),

    // Alleen tests/E2E: seed deze airco-versie als “latest” (regressie op de v33-klantflow,
    // BL-172). Leeg = echte laatste versie. Nooit zetten op staging/production.
    'seed_latest_airco_template_version' => is_numeric(env('INTAKE_SEED_LATEST_AIRCO_TEMPLATE_VERSION'))
        ? (int) env('INTAKE_SEED_LATEST_AIRCO_TEMPLATE_VERSION')
        : null,

    /*
    |--------------------------------------------------------------------------
    | Must-accept boolean questions (AVG / waarheidsverklaring)
    |--------------------------------------------------------------------------
    |
    | These keys must be explicitly true before the customer can finish.
    | A false answer counts as unanswered. Also honours question meta
    | `must_accept: true` when a future template version sets it (no new
    | template version required here — pinned intakes stay protected).
    |
    */

    'must_accept_question_keys' => [
        'privacy_consent',
        'truth_confirmation',
    ],

];
