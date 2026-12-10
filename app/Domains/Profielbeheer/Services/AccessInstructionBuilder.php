<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Services;

use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

/**
 * Stap-voor-stap uitleg voor «Laat zien hoe» (UX C + Joris: request_access als default).
 *
 * Bron Google Help NL (desktop, 10 dec 2026): Meer, Instellingen voor bedrijfsprofiel,
 * Mensen en toegang, Toevoegen, Toegang, Beheerder, Uitnodigen, IN BEHANDELING,
 * Geverifieerd worden. Eigendomsaanvraag: support.google.com/business/answer/4566671.
 *
 * @phpstan-type InstructionBlock array{title: string, body: string, steps: list<string>}
 * @phpstan-type ScreenshotTodo array{key: string, label: string}
 * @phpstan-type Instructions array{
 *   presence: string,
 *   route: string,
 *   title: string,
 *   intro: string,
 *   primary: InstructionBlock,
 *   fallback: InstructionBlock|null,
 *   success: string,
 *   verification_note: string|null,
 *   screenshots: list<ScreenshotTodo>,
 *   manager_email: string,
 *   help_url: string
 * }
 */
final class AccessInstructionBuilder
{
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
            ProfilePresence::HeeftProfiel => $this->heeftProfiel($route, $managerEmail),
            ProfilePresence::NietGeclaimd => $this->nietGeclaimd($managerEmail),
            ProfilePresence::GeenProfiel => $this->geenProfiel($managerEmail),
        };
    }

    /**
     * @return Instructions
     */
    private function heeftProfiel(string $route, string $managerEmail): array
    {
        $manualSteps = $this->manualManagerSteps($managerEmail);

        // Default: ik vraag toegang; klant keurt Goedkeuren in Google-mail.
        // Fallback: zelf Beheerder toevoegen (Google Help-woorden letterlijk).
        if ($route === 'request_access') {
            return [
                'presence' => ProfilePresence::HeeftProfiel->value,
                'route' => $route,
                'title' => 'Geef mij toegang als beheerder',
                'intro' => 'Je hebt je wachtwoord niet nodig voor mij. Jij blijft eigenaar. Een beheerder kan je profiel aanpassen, maar het niet verwijderen en niemand toevoegen of weghalen.',
                'primary' => [
                    'title' => 'Je krijgt een mail van Google',
                    'body' => 'Tik daarin op Goedkeuren. Daarna zie je mij staan onder je mensen.',
                    'steps' => [],
                ],
                'fallback' => [
                    'title' => 'Geen mail gekregen? Zo doe je het zelf',
                    'body' => 'Volg deze stappen op je telefoon of computer.',
                    'steps' => $manualSteps,
                ],
                'success' => 'Gelukt als je '.$managerEmail.' ziet staan onder IN BEHANDELING.',
                'verification_note' => $this->verificationNote(),
                'screenshots' => $this->screenshotTodos([
                    'gbp_mail_approve' => 'TODO: Google-mail met knop Goedkeuren',
                    'people_and_access' => 'TODO: scherm Mensen en toegang',
                    'invite_manager' => 'TODO: Toevoegen + Toegang Beheerder',
                    'pending_invite' => 'TODO: IN BEHANDELING met info@',
                ]),
                'manager_email' => $managerEmail,
                'help_url' => 'https://support.google.com/business/answer/3403100?hl=nl',
            ];
        }

        return [
            'presence' => ProfilePresence::HeeftProfiel->value,
            'route' => $route,
            'title' => 'Geef mij toegang als beheerder',
            'intro' => 'Je hebt je wachtwoord niet nodig voor mij. Jij blijft eigenaar. Een beheerder kan je profiel aanpassen, maar het niet verwijderen en niemand toevoegen of weghalen.',
            'primary' => [
                'title' => 'Zo nodig je mij uit als beheerder',
                'body' => 'Volg deze stappen. Jij blijft eigenaar.',
                'steps' => $manualSteps,
            ],
            'fallback' => null,
            'success' => 'Gelukt als je '.$managerEmail.' ziet staan onder IN BEHANDELING.',
            'verification_note' => $this->verificationNote(),
            'screenshots' => $this->screenshotTodos([
                'people_and_access' => 'TODO: scherm Mensen en toegang',
                'invite_manager' => 'TODO: Toevoegen + Toegang Beheerder',
                'pending_invite' => 'TODO: IN BEHANDELING met info@',
            ]),
            'manager_email' => $managerEmail,
            'help_url' => 'https://support.google.com/business/answer/3403100?hl=nl',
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
            'primary' => [
                'title' => 'Zo claim je je profiel',
                'body' => 'Google vraagt je één keer te bevestigen dat het jouw bedrijf is.',
                'steps' => [
                    'Zoek je bedrijfsnaam in Google of Google Maps en open je bedrijfsprofiel.',
                    'Tik op Eigenaar worden of Claim dit bedrijf en volg de stappen van Google.',
                    'Staat er Geverifieerd worden? Tik daarop. Google kiest zelf hoe, bijvoorbeeld per sms, e-mail, video of briefkaart.',
                    'Na verificatie: Tik op Meer en dan op Instellingen voor bedrijfsprofiel.',
                    'Tik op Mensen en toegang en dan linksboven op Toevoegen. Vul '.$managerEmail.' in, kies bij Toegang: Beheerder, tik op Uitnodigen.',
                ],
            ],
            'fallback' => null,
            'success' => 'Gelukt als je '.$managerEmail.' ziet staan onder IN BEHANDELING.',
            'verification_note' => $this->verificationNote(),
            'screenshots' => $this->screenshotTodos([
                'claim_flow' => 'TODO: Claim dit bedrijf / Eigenaar worden',
                'verify_get_verified' => 'TODO: Geverifieerd worden',
                'invite_manager' => 'TODO: Toevoegen beheerder',
            ]),
            'manager_email' => $managerEmail,
            'help_url' => 'https://support.google.com/business/answer/4566671?hl=nl',
        ];
    }

    /**
     * @return Instructions
     */
    private function geenProfiel(string $managerEmail): array
    {
        return [
            'presence' => ProfilePresence::GeenProfiel->value,
            'route' => 'agency_create_client_owner',
            'title' => 'Nieuw profiel met jou als eigenaar',
            'intro' => 'Je hebt nog geen Bedrijfsprofiel op Google. Ik maak het aan. Jij wordt eigenaar en rondt de verificatie af. Daarna houd ik je profiel bij als beheerder.',
            'primary' => [
                'title' => 'Wat jij doet',
                'body' => 'Ik regel het aanmaken. Jij krijgt een uitnodiging van Google.',
                'steps' => [
                    'Geef mij akkoord om een nieuw Bedrijfsprofiel voor je bedrijf aan te maken met de gegevens die je hier hebt bevestigd.',
                    'Accepteer de uitnodiging van Google om eigenaar te worden, met je eigen Google-account.',
                    'Staat er Geverifieerd worden? Tik daarop. Google vraagt je dan één keer om te bevestigen dat het jouw bedrijf is.',
                    'Daarna kan ik '.$managerEmail.' als beheerder toevoegen, of jij doet dat zelf via Mensen en toegang.',
                ],
            ],
            'fallback' => null,
            'success' => 'Gelukt als jij eigenaar bent en ik als beheerder onder Mensen en toegang sta.',
            'verification_note' => $this->verificationNote(),
            'screenshots' => $this->screenshotTodos([
                'owner_invite' => 'TODO: eigenaar-uitnodiging accepteren',
                'verify_get_verified' => 'TODO: Geverifieerd worden',
            ]),
            'manager_email' => $managerEmail,
            'help_url' => 'https://support.google.com/business/answer/4566671?hl=nl',
        ];
    }

    /**
     * Vijf handmatige stappen (Google Help-woorden letterlijk).
     *
     * @return list<string>
     */
    private function manualManagerSteps(string $managerEmail): array
    {
        return [
            'Log in met het Google-account waarmee je je bedrijf beheert.',
            'Open je bedrijfsprofiel. Zoek je bedrijfsnaam in Google of Google Maps.',
            'Tik op Meer en dan op Instellingen voor bedrijfsprofiel.',
            'Tik op Mensen en toegang en dan linksboven op Toevoegen.',
            'Vul '.$managerEmail.' in (of tik op Kopieer e-mailadres). Kies bij Toegang: Beheerder. Tik op Uitnodigen.',
        ];
    }

    private function verificationNote(): string
    {
        return 'Staat bij je profiel Geverifieerd worden: tik daarop. Google vraagt je dan één keer om te bevestigen dat het jouw bedrijf is. Google kiest zelf hoe, bijvoorbeeld per sms, e-mail, video of briefkaart. Bel me gerust als je er niet uitkomt.';
    }

    /**
     * @param  array<string, string>  $items
     * @return list<ScreenshotTodo>
     */
    private function screenshotTodos(array $items): array
    {
        $out = [];
        foreach ($items as $key => $label) {
            $out[] = ['key' => $key, 'label' => $label];
        }

        return $out;
    }
}
