<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Services;

use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Enums\VerificationStatus;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

/**
 * Stap-voor-stap uitleg voor «Laat zien hoe» (UX C + hertest 10 dec 2026).
 *
 * Bron Google Help NL (10 dec 2026): ‘Meer’, ‘Instellingen voor bedrijfsprofiel’,
 * ‘Mensen en toegang’, ‘Toevoegen’, ‘Toegang’, ‘Beheerder’, ‘Uitnodigen’, ‘In behandeling’,
 * ‘Geverifieerd worden’, ‘Dit bedrijf claimen’, ‘Nu beheren’.
 * Claim/aanmaken: support.google.com/business/answer/2911778
 * Beheerder toevoegen: support.google.com/business/answer/3403100
 *
 * @phpstan-type InstructionBlock array{title: string, body: string, steps: list<string>}
 * @phpstan-type ScreenshotAsset array{key: string, label: string, asset_url: string|null}
 * @phpstan-type Instructions array{
 *   presence: string,
 *   route: string,
 *   title: string,
 *   intro: string,
 *   manager_role_note: string|null,
 *   show_top_callback: bool,
 *   waiting_message: string|null,
 *   primary: InstructionBlock,
 *   fallback: InstructionBlock|null,
 *   success: string,
 *   verification_note: string|null,
 *   screenshots: list<ScreenshotAsset>,
 *   manager_email: string,
 *   help_url: string,
 *   help_label: string,
 *   toevoegen_help_url: string,
 *   toevoegen_help_label: string,
 *   show_create_consent: bool,
 *   create_consent_label: string|null
 * }
 */
final class AccessInstructionBuilder
{
    private const HELP_CLAIM_OR_CREATE = 'https://support.google.com/business/answer/2911778?hl=nl';

    private const HELP_ADD_MANAGER = 'https://support.google.com/business/answer/3403100?hl=nl';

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
        };
    }

    /**
     * @return Instructions
     */
    private function heeftProfiel(ProfielbeheerCase $case, string $route, string $managerEmail): array
    {
        $manualSteps = $this->manualManagerSteps($managerEmail);
        $managerNote = 'Een beheerder kan je profiel aanpassen, maar het niet verwijderen. Jij blijft eigenaar en kunt me er altijd weer afhalen.';

        // Default: ik vraag toegang; klant keurt ‘Goedkeuren’ in Google-mail.
        // Fallback: zelf ‘Beheerder’ toevoegen (Google Help-woorden letterlijk).
        if ($route === 'request_access') {
            return [
                'presence' => ProfilePresence::HeeftProfiel->value,
                'route' => $route,
                'title' => 'Geef mij toegang als beheerder',
                'intro' => 'Je hebt je wachtwoord niet nodig voor mij. Jij blijft eigenaar.',
                'manager_role_note' => $managerNote,
                'show_top_callback' => false,
                'waiting_message' => 'Je hoeft nu niets te doen. Google kan er even over doen. Ik zie het zodra het binnen is en laat het je weten.',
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
                'success' => 'Gelukt als je '.$managerEmail.' ziet staan onder ‘In behandeling’.',
                'verification_note' => $this->verificationNoteFor($case),
                'screenshots' => $this->visibleScreenshots([]),
                'manager_email' => $managerEmail,
                'help_url' => self::HELP_ADD_MANAGER,
                'help_label' => 'Zo voeg je iemand toe',
                'toevoegen_help_url' => self::HELP_ADD_MANAGER,
                'toevoegen_help_label' => 'Zo voeg je iemand toe',
                'show_create_consent' => false,
                'create_consent_label' => null,
            ];
        }

        return [
            'presence' => ProfilePresence::HeeftProfiel->value,
            'route' => $route,
            'title' => 'Geef mij toegang als beheerder',
            'intro' => 'Je hebt je wachtwoord niet nodig voor mij. Jij blijft eigenaar.',
            'manager_role_note' => $managerNote,
            'show_top_callback' => false,
            'waiting_message' => 'Je hoeft nu niets te doen. Google kan er even over doen. Ik zie het zodra het binnen is en laat het je weten.',
            'primary' => [
                'title' => 'Zo nodig je mij uit als beheerder',
                'body' => 'Volg deze stappen. Jij blijft eigenaar.',
                'steps' => $manualSteps,
            ],
            'fallback' => null,
            'success' => 'Gelukt als je '.$managerEmail.' ziet staan onder ‘In behandeling’.',
            'verification_note' => $this->verificationNoteFor($case),
            'screenshots' => $this->visibleScreenshots([]),
            'manager_email' => $managerEmail,
            'help_url' => self::HELP_ADD_MANAGER,
            'help_label' => 'Zo voeg je iemand toe',
            'toevoegen_help_url' => self::HELP_ADD_MANAGER,
            'toevoegen_help_label' => 'Zo voeg je iemand toe',
            'show_create_consent' => false,
            'create_consent_label' => null,
        ];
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
            'intro' => 'Er staat al een profiel voor je bedrijf op Google, maar dat is nog niet van jou. Claim het eerst. Daarna nodig je mij uit als beheerder.',
            'manager_role_note' => 'Een beheerder kan je profiel aanpassen, maar het niet verwijderen. Jij blijft eigenaar en kunt me er altijd weer afhalen.',
            'show_top_callback' => true,
            'waiting_message' => 'Je hoeft nu niets te doen. Google kan er even over doen. Ik zie het zodra het binnen is en laat het je weten.',
            'primary' => [
                'title' => 'Zo claim je je profiel',
                'body' => 'Google vraagt je één keer te bevestigen dat het jouw bedrijf is.',
                'steps' => [
                    'Zoek je bedrijfsnaam in Google of Google Maps en open je bedrijfsprofiel.',
                    'Open Google Maps en zoek je bedrijfsnaam. Tik op Dit bedrijf claimen en dan op Nu beheren. (In de Maps-app: tik eerst op Over.)',
                    'Kies hoe Google je bedrijf wil bevestigen, bijvoorbeeld per sms, e-mail, video of briefkaart.',
                    'Na verificatie: Tik op ‘Meer’ en dan op ‘Instellingen voor bedrijfsprofiel’.',
                    'Tik op ‘Mensen en toegang’ en dan linksboven op ‘Toevoegen’. Vul '.$managerEmail.' in, kies bij ‘Toegang’: ‘Beheerder’, tik op ‘Uitnodigen’.',
                ],
            ],
            'fallback' => null,
            'success' => 'Gelukt als je '.$managerEmail.' ziet staan onder ‘In behandeling’.',
            // Verificatie staat al in stap 3 — niet dubbel tonen.
            'verification_note' => null,
            'screenshots' => $this->visibleScreenshots([]),
            'manager_email' => $managerEmail,
            'help_url' => self::HELP_CLAIM_OR_CREATE,
            'help_label' => 'Zo claim je je bedrijf',
            'toevoegen_help_url' => self::HELP_ADD_MANAGER,
            'toevoegen_help_label' => 'Zo voeg je iemand toe',
            'show_create_consent' => false,
            'create_consent_label' => null,
        ];
    }

    /**
     * @return Instructions
     */
    private function geenProfiel(ProfielbeheerCase $case, string $managerEmail): array
    {
        $termsDone = $case->terms_confirmed_at !== null;
        $agencyOk = (bool) (($case->confirmed_fields['_agency_create_ok'] ?? false) === true);
        $showConsent = ! $termsDone && ! $agencyOk;

        $steps = [
            'Je krijgt een mail van Google. Tik daarin op de knop om eigenaar te worden, met je eigen Google-account.',
            'Staat er ‘Geverifieerd worden’? Tik daarop. Google vraagt je dan één keer om te bevestigen dat het jouw bedrijf is. Google kiest zelf hoe, bijvoorbeeld per sms, e-mail, video of briefkaart.',
            'Tik op ‘Meer’ en dan op ‘Instellingen voor bedrijfsprofiel’.',
            'Tik op ‘Mensen en toegang’ en dan linksboven op ‘Toevoegen’. Vul '.$managerEmail.' in, kies bij ‘Toegang’: ‘Beheerder’ en tik op ‘Uitnodigen’.',
        ];

        return [
            'presence' => ProfilePresence::GeenProfiel->value,
            'route' => 'agency_create_client_owner',
            'title' => 'Nieuw profiel met jou als eigenaar',
            'intro' => 'Je hebt nog geen Bedrijfsprofiel op Google. Ik maak het aan. Jij wordt eigenaar en bevestigt dat het jouw bedrijf is. Daarna houd ik je profiel bij als beheerder.',
            'manager_role_note' => 'Een beheerder kan je profiel aanpassen, maar het niet verwijderen. Jij blijft eigenaar en kunt me er altijd weer afhalen.',
            'show_top_callback' => false,
            'waiting_message' => 'Je hoeft nu niets te doen. Google kan er even over doen. Ik zie het zodra het binnen is en laat het je weten.',
            'primary' => [
                'title' => 'Wat jij doet',
                'body' => 'Ik regel het aanmaken. Jij krijgt een uitnodiging van Google.',
                'steps' => $showConsent ? [] : $steps,
            ],
            'fallback' => null,
            'success' => 'Gelukt als jij eigenaar bent en ik als beheerder onder ‘Mensen en toegang’ sta.',
            // Verificatie staat in stap 2 — niet dubbel.
            'verification_note' => null,
            'screenshots' => $this->visibleScreenshots([]),
            'manager_email' => $managerEmail,
            'help_url' => self::HELP_CLAIM_OR_CREATE,
            'help_label' => 'Zo maak je een bedrijfsprofiel aan',
            'toevoegen_help_url' => self::HELP_ADD_MANAGER,
            'toevoegen_help_label' => 'Zo voeg je iemand toe',
            'show_create_consent' => $showConsent,
            'create_consent_label' => $showConsent ? 'Ja, maak mijn profiel aan' : null,
        ];
    }

    /**
     * Vijf handmatige stappen (Google Help-woorden letterlijk, met aanhalingstekens).
     *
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

    private function verificationNoteFor(ProfielbeheerCase $case): ?string
    {
        if ($case->verification_status === VerificationStatus::Verified) {
            return null;
        }

        return 'Staat bij je profiel ‘Geverifieerd worden’: tik daarop. Google vraagt je dan één keer om te bevestigen dat het jouw bedrijf is. Google kiest zelf hoe, bijvoorbeeld per sms, e-mail, video of briefkaart.';
    }

    /**
     * Alleen assets met een echte URL mogen in de UI. TODO/placeholders → weglaten.
     *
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
