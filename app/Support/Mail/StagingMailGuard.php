<?php

declare(strict_types=1);

namespace App\Support\Mail;

use Illuminate\Support\Facades\Mail;

/**
 * On APP_ENV=staging every outbound mail is forced to a single sink address.
 * Production and other environments are untouched.
 */
final class StagingMailGuard
{
    public const DEFAULT_SINK = 'info@jpwebcreation.nl';

    public static function applies(): bool
    {
        return app()->environment('staging');
    }

    public static function sinkAddress(): string
    {
        $configured = trim((string) config('mail.staging_always_to', self::DEFAULT_SINK));

        return $configured !== '' ? $configured : self::DEFAULT_SINK;
    }

    public static function apply(): void
    {
        if (! self::applies()) {
            return;
        }

        Mail::alwaysTo(self::sinkAddress());
    }
}
