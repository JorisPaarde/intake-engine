<?php

declare(strict_types=1);

namespace App\Mail;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class ProfielbeheerProfileReady extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly ProfielbeheerCase $case,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Je Google-profiel staat klaar',
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'emails.profielbeheer.profile-ready-text',
        );
    }
}
