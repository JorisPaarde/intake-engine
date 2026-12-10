<?php

declare(strict_types=1);

namespace App\Mail;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Day-0 (or resent) access mail to the customer. Body comes from MailTemplateRenderer.
 */
final class ProfielbeheerAccessMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  array{subject: string|null, plain: string, html: string}  $rendered
     */
    public function __construct(
        public readonly ProfielbeheerCase $case,
        public readonly array $rendered,
        public readonly string $templateId = 'toegang-niet-geclaimd',
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->rendered['subject'] ?? null;
        if (! is_string($subject) || $subject === '') {
            $subject = 'Eerst claim je je Google-profiel';
        }

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            text: 'emails.profielbeheer.access-mail-text',
            with: [
                'plainBody' => (string) $this->rendered['plain'],
            ],
        );
    }
}
