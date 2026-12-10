<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Services;

use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Enums\VerificationStatus;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\AgencyCreateConsent;
use App\Domains\Profielbeheer\Support\CaseTasks;

/**
 * Stap-voor-stap uitleg voor «Laat zien hoe» (UX hertest 2, 10 dec 2026).
 *
 * Geclaimd profiel: klant nodigt Joris uit als Beheerder via Mensen en toegang → Toevoegen → Uitnodigen
 * (Google Help NL answer/3403100). Klant blijft eigenaar. Geen «Goedkeuren» tot Joris dat in Google ziet.
 *
 * @phpstan-type InstructionBlock array{title: string, body: string, steps: list<string>}
 * @phpstan-type ScreenshotAsset array{key: string, label: string, asset_url: string|null}
 * @phpstan-type VerificationVideo array{title: string, steps: list<string>, help_url: string, help_label: string}
 * @phpstan-type Instructions array{
 *   presence: string,
 *   route: string,
 *   title: string,
 *   intro: string,
 *   manager_role_note: string|null,
 *   show_top_callback: bool,
 *   customer_idle: bool,
 *   waiting_message: string|null,
 *   primary: InstructionBlock,
 *   fallback: InstructionBlock|null,
 *   success: string,
 *   verification_note: string|null,
 *   verification_video: VerificationVideo|null,
 *   screenshots: list<ScreenshotAsset>,
 *   manager_email: string,
 *   help_url: string,
 *   help_label: string,
 *   toevoegen_help_url: string|null,
 *   toevoegen_help_label: string|null,
 *   show_create_consent: bool,
 *   create_consent_label: string|null,
 *   create_consent_text: string|null,
 *   closing_message: string|null,
 *   show_access_status: bool
 * }
 */
final class AccessInstructionBuilder
{
    private const HELP_CLAIM_OR_CREATE = 'https://support.google.com/business/answer/2911778?hl=nl';

    private const HELP_ADD_MANAGER = 'https://support.google.com/business/answer/3403100?hl=nl';

    private const HELP_VERIFICATION_VIDEO = 'https://support.google.com/business/answer/14271705';

    /**
     * @return Instructions
     */
    public function forCase(ProfielbeheerCase $case): array
    {
        return $this->build($case);
    }

    /**
     * @return Instructions
     */
    public function build(ProfielbeheerCase $case): array
    {
        $route = $case->access_route ?: $case->defaultAccessRoute();
        $managerEmail = (string) config('profielbeheer.manager_email');

        return match ($case->profile_presence) {
            ProfilePresence::HeeftProfiel => $this->heeftProfiel($case, $route, $managerEmail),
            ProfilePresence::NietGeclaimd => $this->nietGeclaimd($managerEmail),
            ProfilePresence::GeenProfiel => $this->geenProfiel($case, $managerEmail),
            ProfilePresence::Onbekend => $this->onbekend($managerEmail),
        };
    }

    /**
     * @return Instructions
     */
    private function heeftProfiel(ProfielbeheerCase $case, string $route, string $managerEmail): array
    {
        $manualSteps = $this->manualManagerSteps($managerEmail);
        $base = [
            'presence' => ProfilePresence::HeeftProfiel->value,
            'title' => 'Geef mij toegang als beheerder',
            'intro' => 'Dat gaat zonder wachtwoord: jij nodigt mij uit als beheerder. Jij blijft eigenaar van je profiel. Ik krijg alleen toegang om het bij te houden.',
            'manager_role_note' => null,
            'show_top_callback' => false,
            'customer_idle' => false,
            'waiting_message' => 'Doe eerst de stappen hierboven. Daarna kan Google er even over doen. Ik zie het zodra het binnen is en laat het je weten.',
            'success' => 'Gelukt als je '.$managerEmail.' ziet staan onder ‘In behandeling’.',
            'verification_note' => $this->verificationNoteFor($case),
            'screenshots' => $this->visibleScreenshots([]),
            'manager_email' => $managerEmail,
            'help_url' => self::HELP_ADD_MANAGER,
            'help_label' => 'Zo voeg je iemand toe',
            // Eén keer: niet opnieuw onder «Zie je Toevoegen niet?»
            'toevoegen_help_url' => null,
            'toevoegen_help_label' => null,
            'show_create_consent' => false,
            'create_consent_label' => null,
            'create_consent_text' => null,
            'verification_video' => null,
            'closing_message' => null,
            'show_access_status' => true,
        ];

        // request_access blijft ondersteund, maar default/primary = zelf uitnodigen (Google Help).
        if ($route === 'request_access') {
            return array_merge($base, [
                'route' => $route,
                'primary' => [
                    'title' => 'Je krijgt een mail van Google',
                    'body' => 'Tik daarin op ‘Goedkeuren’. Daarna zie je mij staan onder je mensen.',
                    'steps' => [],
                ],
                'fallback' => [
                    'title' => 'Geen mail gekregen? Zo doe je het zelf',
                    'body' => 'Volg deze stappen op je telefoon of computer.',
                    'steps' => $manualSteps,
                ],
            ]);
        }

        return array_merge($base, [
            'route' => $route === 'invite_manager' ? 'invite_manager' : $route,
            'primary' => [
                'title' => 'Zo nodig je mij uit als beheerder',
                'body' => 'Volg deze stappen.',
                'steps' => $manualSteps,
            ],
            'fallback' => null,
        ]);
    }

    /**
     * @return Instructions
     */
    private function nietGeclaimd(string $managerEmail): array
    {
        return [
            'presence' => ProfilePresence::NietGeclaimd->value,
            'route' => 'claim_then_manager',
            'title' => 'Eerst claim je je profiel',
            'intro' => 'Er staat al een profiel voor je bedrijf op Google, maar dat is nog niet van jou. Claim het eerst. Daarna nodig je mij uit als beheerder. Jij blijft eigenaar van je profiel. Ik krijg alleen toegang om het bij te houden.',
            'manager_role_note' => null,
            'show_top_callback' => false,
            'customer_idle' => false,
            'waiting_message' => 'Doe eerst de stappen hierboven. Daarna kan Google er even over doen. Ik zie het zodra het binnen is en laat het je weten.',
            'primary' => [
                'title' => 'Zo claim je je profiel',
                'body' => 'Google vraagt je één keer te bevestigen dat het jouw bedrijf is.',
                'steps' => [
                    'Open Google Maps en zoek je bedrijfsnaam. Tik op ‘Dit bedrijf claimen’ en dan op ‘Nu beheren’. (In de Maps-app: tik eerst op ‘Over’.)',
                    'Kies hoe Google je bedrijf wil bevestigen, bijvoorbeeld per sms, e-mail, video of briefkaart.',
                    'Heeft Google bevestigd dat het jouw bedrijf is? Tik dan op ‘Meer’ en dan op ‘Instellingen voor bedrijfsprofiel’.',
                    'Tik op ‘Mensen en toegang’ en dan linksboven op ‘Toevoegen’. Vul '.$managerEmail.' in, kies bij ‘Toegang’: ‘Beheerder’ en tik op ‘Uitnodigen’.',
                ],
            ],
            'fallback' => null,
            'success' => 'Gelukt als je '.$managerEmail.' ziet staan onder ‘In behandeling’.',
            'verification_note' => null,
            'screenshots' => $this->visibleScreenshots([]),
            'manager_email' => $managerEmail,
            'help_url' => self::HELP_CLAIM_OR_CREATE,
            'help_label' => 'Zo claim je je bedrijf',
            'toevoegen_help_url' => self::HELP_ADD_MANAGER,
            'toevoegen_help_label' => 'Zo voeg je iemand toe',
            'show_create_consent' => false,
            'create_consent_label' => null,
            'create_consent_text' => null,
            'verification_video' => null,
            'closing_message' => null,
            'show_access_status' => true,
        ];
    }

    /**
     * @return Instructions
     */
    private function geenProfiel(ProfielbeheerCase $case, string $managerEmail): array
    {
        $profileReady = CaseTasks::isProfileCreated($case);
        $hasConsent = $case->agency_create_consent_at !== null;
        $needsConsent = ! $hasConsent && ! $profileReady;

        return [
            'presence' => ProfilePresence::GeenProfiel->value,
            'route' => 'agency_create_client_owner',
            'title' => $profileReady ? 'Je Google-profiel staat klaar' : 'Ik maak je Google-profiel aan',
            'intro' => $profileReady
                ? 'Ik blijf beheerder, zodat ik het bij kan houden.'
                : 'Ik maak je Google-profiel voor je aan. Jij wordt eigenaar. Ik blijf beheerder, zodat ik het bij kan houden.',
            'manager_role_note' => null,
            'show_top_callback' => false,
            'customer_idle' => $hasConsent && ! $profileReady,
            'waiting_message' => $profileReady
                ? null
                : ($hasConsent
                    ? 'Je hoeft nu niets te doen. Ik regel het aanmaken en laat het je weten.'
                    : null),
            'primary' => $profileReady
                ? [
                    'title' => 'Je doet twee dingen:',
                    'body' => '',
                    'steps' => [
                        'Accepteer de uitnodiging van Google om eigenaar te worden. Tik in de mail van Google op Accepteren.',
                        'Maak de verificatievideo.',
                    ],
                ]
                : [
                    'title' => $needsConsent ? '' : 'Wat er gebeurt',
                    'body' => $needsConsent
                        ? ''
                        : 'Ik doe het werk. Dit kun je verwachten:',
                    'steps' => $needsConsent
                        ? []
                        : [
                            'Je krijgt een uitnodiging van Google om eigenaar te worden. Tik dan op Accepteren.',
                            'Google wil het profiel waarschijnlijk nog bevestigen, met een video of een code per post naar je bedrijfsadres. Ik help je daarbij.',
                        ],
                ],
            'fallback' => null,
            'success' => '',
            'verification_note' => null,
            'verification_video' => $profileReady ? $this->verificationVideoBlock() : null,
            'screenshots' => $this->visibleScreenshots([]),
            'manager_email' => $managerEmail,
            'help_url' => self::HELP_CLAIM_OR_CREATE,
            'help_label' => 'Uitleg van Google',
            'toevoegen_help_url' => null,
            'toevoegen_help_label' => null,
            'show_create_consent' => $needsConsent,
            'create_consent_label' => AgencyCreateConsent::BUTTON_LABEL,
            'create_consent_text' => AgencyCreateConsent::TEXT,
            'closing_message' => $profileReady
                ? 'Klaar met de video? Dan hoef je niets meer te doen. Google kijkt je video na. Ik houd het voor je in de gaten en laat het je weten.'
                : null,
            'show_access_status' => ! $profileReady && ! $needsConsent,
        ];
    }

    /**
     * @return Instructions
     */
    private function onbekend(string $managerEmail): array
    {
        return [
            'presence' => ProfilePresence::Onbekend->value,
            'route' => 'unknown',
            'title' => 'Ik zoek het voor je uit',
            'intro' => 'Ik kijk of je al een Google-profiel hebt en laat het je weten. Je hoeft nu niets te doen.',
            'manager_role_note' => null,
            'show_top_callback' => false,
            'customer_idle' => true,
            'waiting_message' => null,
            'primary' => [
                'title' => '',
                'body' => '',
                'steps' => [],
            ],
            'fallback' => null,
            'success' => '',
            'verification_note' => null,
            'screenshots' => $this->visibleScreenshots([]),
            'manager_email' => $managerEmail,
            'help_url' => '',
            'help_label' => '',
            'toevoegen_help_url' => null,
            'toevoegen_help_label' => null,
            'show_create_consent' => false,
            'create_consent_label' => null,
            'create_consent_text' => null,
            'verification_video' => null,
            'closing_message' => null,
            'show_access_status' => true,
        ];
    }

    /**
     * @return list<string>
     */
    private function manualManagerSteps(string $managerEmail): array
    {
        return [
            'Log in met het Google-account waarmee je je bedrijf beheert.',
            'Open je bedrijfsprofiel. Zoek je bedrijfsnaam in Google of Google Maps.',
            'Tik op ‘Meer’ en dan op ‘Instellingen voor bedrijfsprofiel’.',
            'Tik op ‘Mensen en toegang’ en dan linksboven op ‘Toevoegen’.',
            'Vul '.$managerEmail.' in (of tik op Kopieer e-mailadres). Kies bij ‘Toegang’: ‘Beheerder’. Tik op ‘Uitnodigen’.',
        ];
    }

    /**
     * @return array{title: string, steps: list<string>, help_url: string, help_label: string}
     */
    private function verificationVideoBlock(): array
    {
        return [
            'title' => 'Zo maak je de verificatievideo',
            'steps' => [
                'Open je bedrijfsprofiel op je telefoon en tik op ‘Nu laten verifiëren’. Kies ‘Zakelijke video’. Neem de video live op in Google; een video die je eerder hebt gemaakt, mag niet.',
                'Minstens 30 seconden, in één keer, zonder te stoppen.',
                'Laat drie dingen zien: waar je werkt (een straatnaambord of huisnummer), dat je bedrijf bestaat (je busje met je bedrijfsnaam, je gereedschap) en dat jij het beheert (bijvoorbeeld een factuur op jouw naam).',
                'Geen gezichten van anderen, geen bank- of ID-nummers in beeld.',
            ],
            'help_url' => self::HELP_VERIFICATION_VIDEO,
            'help_label' => 'Uitleg van Google',
        ];
    }

    private function verificationNoteFor(ProfielbeheerCase $case): ?string
    {
        if ($case->verification_status === VerificationStatus::Verified) {
            return null;
        }

        return 'Staat bij je profiel ‘Geverifieerd worden’: tik daarop. Google vraagt je dan één keer om te bevestigen dat het jouw bedrijf is. Google kiest zelf hoe, bijvoorbeeld per sms, e-mail, video of briefkaart.';
    }

    /**
     * @param  list<ScreenshotAsset>  $assets
     * @return list<ScreenshotAsset>
     */
    private function visibleScreenshots(array $assets): array
    {
        $out = [];
        foreach ($assets as $asset) {
            $url = $asset['asset_url'] ?? null;
            if (! is_string($url) || trim($url) === '') {
                continue;
            }
            $out[] = [
                'key' => $asset['key'],
                'label' => $asset['label'],
                'asset_url' => $url,
            ];
        }

        return $out;
    }
}
