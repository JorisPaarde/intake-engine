<?php

declare(strict_types=1);

/**
 * Schildersopname v2 — korte klantflow voor schilderwerk (binnen/buiten/beide).
 *
 * Zes stappen voor een niet-technische huiseigenaar op de telefoon:
 * 1 type schilderwerk → 2 wat schilderen → 3 staat → 4 bereikbaarheid →
 * 5 foto’s → 6 timing & contact. Geen AI-fotoprofiel (geen live AI nodig).
 *
 * v2 (schildersfunnel-bevindingen 27 dec 2026): contactgegevens vooraf uit de aanvraag
 * (`meta.intake_prefill`) en e-mailcontrole (`meta.format`), eigen kop/ondertitel voor de
 * toestemmingsstap (`meta.step_title`/`step_description`), specifieke melding bij de verplichte
 * close-up (`meta.required_message`), en een controle-overzicht vóór versturen
 * (`meta.review_page` + `meta.review_kind = answers`).
 *
 * @return array{
 *     key: string,
 *     name: string,
 *     description: string,
 *     version: int,
 *     change_notes: string,
 *     sections: list<array<string, mixed>>
 * }
 */
return [
    'key' => 'schilders',
    'name' => 'Schildersopname',
    'description' => 'Korte digitale opname voor schilderwerk binnen, buiten of beide.',
    'version' => 2,
    'change_notes' => 'Contact vooraf ingevuld, e-mailcontrole, eigen toestemmingskop, specifieke close-upmelding en controle-overzicht vóór versturen.',
    'sections' => [
        [
            'key' => 'scope',
            'title' => 'Type schilderwerk',
            'description' => 'Wat voor werk wil je laten doen?',
            'sort_order' => 1,
            'is_repeatable' => false,
            'questions' => [
                [
                    'key' => 'paint_scope',
                    'type' => 'single_choice',
                    'label' => 'Wat voor schilderwerk heb je nodig?',
                    'help_text' => 'Kies wat het beste past. Bij beide krijg je daarna binnen- én buitenvragen.',
                    'is_required' => true,
                    'sort_order' => 1,
                    'meta' => [
                        // M2: bij een wissel van binnen/buiten/beide rekent de voortgang opnieuw.
                        'resets_progress' => true,
                    ],
                    'options' => [
                        ['value' => 'interior', 'label' => 'Binnen', 'sort_order' => 1],
                        ['value' => 'exterior', 'label' => 'Buiten', 'sort_order' => 2],
                        ['value' => 'both', 'label' => 'Beide', 'sort_order' => 3],
                    ],
                ],
            ],
        ],
        [
            'key' => 'exterior_work',
            'title' => 'Buitenschilderwerk',
            'description' => 'Wat moet buiten geschilderd worden?',
            'sort_order' => 2,
            'is_repeatable' => false,
            'questions' => [
                [
                    'key' => 'exterior_surfaces',
                    'type' => 'multi_choice',
                    'label' => 'Wat moet buiten geschilderd worden?',
                    'help_text' => 'Je mag meerdere dingen aankruisen.',
                    'is_required' => true,
                    'sort_order' => 1,
                    'meta' => [
                        'wizard_group' => 'exterior_scope',
                        'wizard_group_title' => 'Buitenschilderwerk',
                        'wizard_group_help' => 'Kruis aan wat buiten moet gebeuren en hoe groot de woning ongeveer is.',
                    ],
                    'options' => [
                        ['value' => 'frames', 'label' => 'Kozijnen', 'sort_order' => 1],
                        ['value' => 'windows', 'label' => 'Ramen', 'sort_order' => 2],
                        ['value' => 'doors', 'label' => 'Deuren', 'sort_order' => 3],
                        ['value' => 'fascia_gutter', 'label' => 'Boeidelen / dakgoot', 'sort_order' => 4],
                        ['value' => 'facade', 'label' => 'Gevel / muur', 'sort_order' => 5],
                        ['value' => 'shed_dormer', 'label' => 'Schuur / dakkapel', 'sort_order' => 6],
                    ],
                    'rules' => [
                        [
                            'source_question_key' => 'paint_scope',
                            'operator' => 'in',
                            'value' => ['values' => ['exterior', 'both']],
                            'effect' => 'show',
                        ],
                    ],
                ],
                [
                    'key' => 'dwelling_size',
                    'type' => 'single_choice',
                    'label' => 'Hoe groot is de woning ongeveer?',
                    'help_text' => 'Een globale keuze is genoeg voor een eerste inschatting.',
                    'is_required' => true,
                    'sort_order' => 2,
                    'meta' => [
                        'wizard_group' => 'exterior_scope',
                    ],
                    'options' => [
                        ['value' => 'terraced', 'label' => 'Tussenwoning', 'sort_order' => 1],
                        ['value' => 'corner', 'label' => 'Hoekwoning', 'sort_order' => 2],
                        ['value' => 'semi_detached', 'label' => '2-onder-1-kap', 'sort_order' => 3],
                        ['value' => 'detached', 'label' => 'Vrijstaand', 'sort_order' => 4],
                        ['value' => 'apartment', 'label' => 'Appartement', 'sort_order' => 5],
                    ],
                    'rules' => [
                        [
                            'source_question_key' => 'paint_scope',
                            'operator' => 'in',
                            'value' => ['values' => ['exterior', 'both']],
                            'effect' => 'show',
                        ],
                    ],
                ],
            ],
        ],
        [
            'key' => 'interior_work',
            'title' => 'Binnenschilderwerk',
            'description' => 'Wat moet binnen geschilderd worden?',
            'sort_order' => 3,
            'is_repeatable' => false,
            'questions' => [
                [
                    'key' => 'interior_surfaces',
                    'type' => 'multi_choice',
                    'label' => 'Wat moet binnen geschilderd worden?',
                    'help_text' => 'Je mag meerdere dingen aankruisen.',
                    'is_required' => true,
                    'sort_order' => 1,
                    'meta' => [
                        'wizard_group' => 'interior_scope',
                        'wizard_group_title' => 'Binnenschilderwerk',
                        'wizard_group_help' => 'Kruis aan wat binnen moet gebeuren en geef een globale omvang.',
                    ],
                    'options' => [
                        ['value' => 'walls', 'label' => 'Wanden', 'sort_order' => 1],
                        ['value' => 'ceilings', 'label' => 'Plafonds', 'sort_order' => 2],
                        ['value' => 'stairs', 'label' => 'Trappen', 'sort_order' => 3],
                        ['value' => 'doors_frames', 'label' => 'Deuren & kozijnen', 'sort_order' => 4],
                    ],
                    'rules' => [
                        [
                            'source_question_key' => 'paint_scope',
                            'operator' => 'in',
                            'value' => ['values' => ['interior', 'both']],
                            'effect' => 'show',
                        ],
                    ],
                ],
                [
                    'key' => 'interior_scale',
                    'type' => 'short_text',
                    'label' => 'Omvang binnen (kamers of m²)',
                    'help_text' => 'Bijvoorbeeld “3 kamers” of “ongeveer 40 m²”. Een schatting is genoeg.',
                    'is_required' => true,
                    'sort_order' => 2,
                    'meta' => [
                        'wizard_group' => 'interior_scope',
                    ],
                    'rules' => [
                        [
                            'source_question_key' => 'paint_scope',
                            'operator' => 'in',
                            'value' => ['values' => ['interior', 'both']],
                            'effect' => 'show',
                        ],
                    ],
                ],
            ],
        ],
        [
            'key' => 'condition',
            'title' => 'Staat van het werk',
            'description' => 'Hoe ziet het schilderwerk er nu uit?',
            'sort_order' => 4,
            'is_repeatable' => false,
            'questions' => [
                [
                    'key' => 'work_condition',
                    'type' => 'single_choice',
                    'label' => 'Hoe is de staat van het werk?',
                    'help_text' => 'Kies wat het dichtst in de buurt komt.',
                    'is_required' => true,
                    'sort_order' => 1,
                    'options' => [
                        [
                            'value' => 'good',
                            'label' => 'Goed — vooral een onderhoudslaag',
                            'sort_order' => 1,
                        ],
                        [
                            'value' => 'moderate',
                            'label' => 'Matig — wat blaasjes of schilfers',
                            'sort_order' => 2,
                        ],
                        [
                            'value' => 'poor',
                            'label' => 'Slecht — kaal hout of mogelijk houtrot',
                            'sort_order' => 3,
                        ],
                        [
                            'value' => 'new_build',
                            'label' => 'Nieuwbouw of stucwerk',
                            'sort_order' => 4,
                        ],
                    ],
                ],
            ],
        ],
        [
            'key' => 'access',
            'title' => 'Bereikbaarheid',
            'description' => 'Bijzonderheden voor het werk.',
            'sort_order' => 5,
            'is_repeatable' => false,
            'questions' => [
                [
                    'key' => 'access_notes',
                    'type' => 'multi_choice',
                    'label' => 'Wat geldt voor bereikbaarheid of bijzonderheden?',
                    'help_text' => 'Kruis alles aan wat van toepassing is.',
                    'is_required' => true,
                    'sort_order' => 1,
                    'options' => [
                        ['value' => 'ground_floor', 'label' => 'Begane grond', 'sort_order' => 1],
                        ['value' => 'first_floor', 'label' => '1e verdieping', 'sort_order' => 2],
                        [
                            'value' => 'high_work',
                            'label' => 'Hoog werk (steiger of hoogwerker nodig?)',
                            'sort_order' => 3,
                        ],
                        [
                            'value' => 'monument_or_special_color',
                            'label' => 'Monument of bijzondere verfkleur',
                            'sort_order' => 4,
                        ],
                    ],
                ],
            ],
        ],
        [
            'key' => 'photos',
            'title' => 'Foto’s',
            'description' => 'Korte foto’s van het werk.',
            'sort_order' => 6,
            'is_repeatable' => false,
            'questions' => [
                [
                    'key' => 'overview_photos',
                    'type' => 'photo',
                    'label' => 'Overzichtsfoto van het werk',
                    'help_text' => 'Maak een overzichtsfoto zodat de schilder het geheel ziet.',
                    'photo_instructions' => 'Sta een paar stappen terug. Zorg dat het te schilderen deel goed in beeld is. Licht genoeg, scherp genoeg.',
                    'is_required' => true,
                    'sort_order' => 1,
                    'meta' => [
                        'max_files' => 4,
                        'wizard_group' => 'paint_photos',
                        'wizard_group_title' => 'Foto’s van het schilderwerk',
                        'wizard_group_help' => 'Eerst een overzichtsfoto. Is er schade of houtrot? Voeg dan ook een close-up toe.',
                    ],
                ],
                [
                    'key' => 'damage_closeup_photos',
                    'type' => 'photo',
                    'label' => 'Close-up van beschadiging of houtrot',
                    'help_text' => 'Alleen nodig als je blaasjes, schilfers, kaal hout of houtrot ziet.',
                    'photo_instructions' => 'Ga dichterbij. Toon de beschadiging of het houtrot duidelijk. Meerdere foto’s mag.',
                    'is_required' => false,
                    'sort_order' => 2,
                    'meta' => [
                        'max_files' => 4,
                        'wizard_group' => 'paint_photos',
                        'allow_skip' => true,
                        // M1: bij matig/slecht wordt de close-up verplicht — melding en helptekst
                        // noemen dan de gekozen staat en spreken elkaar niet tegen.
                        'required_help_text' => 'Nodig omdat je schade ziet.',
                        'required_message' => 'Je koos ‘{choice}’. Voeg ook een close-up van de schade toe.',
                        'required_message_source' => 'work_condition',
                        'required_message_choices' => [
                            'moderate' => 'matig',
                            'poor' => 'slecht',
                        ],
                    ],
                    'rules' => [
                        [
                            'source_question_key' => 'work_condition',
                            'operator' => 'in',
                            'value' => ['values' => ['moderate', 'poor']],
                            'effect' => 'require',
                        ],
                    ],
                ],
            ],
        ],
        [
            'key' => 'timing_contact',
            'title' => 'Timing & contact',
            'description' => 'Wanneer wil je het, en hoe kan de schilder je bereiken?',
            'sort_order' => 7,
            'is_repeatable' => false,
            'questions' => [
                [
                    'key' => 'desired_timing',
                    'type' => 'single_choice',
                    'label' => 'Wanneer wil je dat het werk gebeurt?',
                    'is_required' => true,
                    'sort_order' => 1,
                    'options' => [
                        ['value' => 'asap', 'label' => 'Zo snel mogelijk', 'sort_order' => 1],
                        ['value' => 'within_1_3_months', 'label' => 'Binnen 1–3 maanden', 'sort_order' => 2],
                        ['value' => 'spring_summer', 'label' => 'Voorjaar / zomer', 'sort_order' => 3],
                        ['value' => 'orienting', 'label' => 'Oriënterend', 'sort_order' => 4],
                    ],
                ],
                [
                    'key' => 'site_postal_code',
                    'type' => 'short_text',
                    'label' => 'Postcode van de woning',
                    'help_text' => 'Bijvoorbeeld 2037 GR.',
                    'is_required' => true,
                    'sort_order' => 2,
                    'meta' => [
                        'wizard_group' => 'site_contact',
                        'wizard_group_title' => 'Adres en contact',
                        'wizard_group_help' => 'Vul postcode, adres en hoe de schilder je kan bereiken.',
                        'intake_prefill' => 'address_postal_code',
                    ],
                    'validation_rules' => ['max:12'],
                ],
                [
                    'key' => 'site_address',
                    'type' => 'short_text',
                    'label' => 'Adres (straat en huisnummer)',
                    'is_required' => true,
                    'sort_order' => 3,
                    'meta' => [
                        'wizard_group' => 'site_contact',
                        'intake_prefill' => 'address_line',
                    ],
                    'validation_rules' => ['max:120'],
                ],
                [
                    'key' => 'contact_name',
                    'type' => 'short_text',
                    'label' => 'Jouw naam',
                    'is_required' => true,
                    'sort_order' => 4,
                    'meta' => [
                        'wizard_group' => 'site_contact',
                        'intake_prefill' => 'customer_name',
                    ],
                    'validation_rules' => ['max:80'],
                ],
                [
                    'key' => 'contact_phone',
                    'type' => 'short_text',
                    'label' => 'Telefoonnummer',
                    'is_required' => true,
                    'sort_order' => 5,
                    'meta' => [
                        'wizard_group' => 'site_contact',
                        'intake_prefill' => 'customer_phone',
                    ],
                    'validation_rules' => ['max:40'],
                ],
                [
                    'key' => 'contact_email',
                    'type' => 'short_text',
                    'label' => 'E-mailadres',
                    'is_required' => true,
                    'sort_order' => 6,
                    'meta' => [
                        'wizard_group' => 'site_contact',
                        'intake_prefill' => 'customer_email',
                        'format' => 'email',
                    ],
                    'validation_rules' => ['max:120'],
                ],
                [
                    'key' => 'privacy_consent',
                    'type' => 'boolean',
                    'label' => 'Ik geef toestemming voor verwerking van mijn gegevens en foto’s voor deze opname.',
                    'is_required' => true,
                    'sort_order' => 7,
                    'meta' => [
                        // L4: korte kop, eigen ondertitel, volledige zin bij het vinkje.
                        'step_title' => 'Toestemming',
                        'step_description' => 'Dan kan {partner} je aanvraag bekijken en contact opnemen.',
                        'checkbox_label' => 'Ik geef toestemming voor verwerking van mijn gegevens en foto’s voor deze opname.',
                    ],
                ],
                [
                    'key' => 'truth_confirmation',
                    'type' => 'boolean',
                    'label' => 'Ik bevestig dat de informatie naar waarheid is aangeleverd.',
                    'is_required' => true,
                    'sort_order' => 8,
                    'meta' => [
                        // M3: controle-overzicht (antwoorden + foto’s + Wijzigen) vóór versturen.
                        'review_page' => true,
                        'review_kind' => 'answers',
                        'review_title' => 'Klaar om te versturen?',
                        'review_description' => 'Kijk of alles klopt. Met Wijzigen pas je een antwoord aan. Daarna kun je versturen.',
                    ],
                ],
            ],
        ],
    ],
];
