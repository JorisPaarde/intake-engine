<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

/**
 * Mailto / WhatsApp for calm help (no calendar / video scheduling in this app).
 */
final class CalmHelpLinks
{
    public static function helpEmail(ProfielbeheerCase $case): string
    {
        $to = (string) config('profielbeheer.manager_email', 'info@jpwebcreation.nl');
        $case->loadMissing('intake');
        $name = trim((string) ($case->intake->customer_name ?? ''));
        $company = trim((string) ($case->company_name ?? ''));
        $phone = trim((string) ($case->intake->customer_phone ?? ''));

        $body = "Hoi Joris, het lukt me niet met mijn Google-profiel. Kun je me helpen?\n\n"
            .'Mijn naam: '.($name !== '' ? $name : '…')."\n"
            .'Mijn bedrijf: '.($company !== '' ? $company : '…')."\n"
            .'Mijn telefoonnummer: '.($phone !== '' ? $phone : '…');

        return 'mailto:'.$to
            .'?subject='.rawurlencode('Hulp met mijn Google-profiel')
            .'&body='.rawurlencode($body);
    }

    /**
     * WhatsApp deep-link for «Samen regelen» on the access step.
     */
    public static function samenRegelenWhatsapp(ProfielbeheerCase $case): string
    {
        $base = rtrim((string) config('profielbeheer.whatsapp_url', 'https://wa.me/31621228884'), '/');
        $company = trim((string) ($case->company_name ?? ''));
        $text = $company !== ''
            ? 'Hoi Joris, ik wil graag samen mijn Google-toegang regelen voor '.$company.'.'
            : 'Hoi Joris, ik wil graag samen mijn Google-toegang regelen.';

        return $base.'?text='.rawurlencode($text);
    }
}
