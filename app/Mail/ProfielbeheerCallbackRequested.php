<?php

declare(strict_types=1);

namespace App\Mail;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class ProfielbeheerCallbackRequested extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  array{name?: string|null, phone?: string|null, screen?: string|null, requested_at?: string|null}  $payload
     */
    public function __construct(
        public readonly ProfielbeheerCase $case,
        public readonly array $payload,
    ) {}

    public function envelope(): Envelope
    {
        $company = trim((string) ($this->case->company_name ?? 'onbekend'));

        return new Envelope(
            subject: 'Belverzoek: '.$company,
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'emails.profielbeheer.callback-requested-text',
        );
    }
}
