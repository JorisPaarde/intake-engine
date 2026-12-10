<?php

declare(strict_types=1);

use App\Support\Mail\StagingMailGuard;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

test('staging mail guard is off outside staging', function () {
    expect(app()->environment('staging'))->toBeFalse()
        ->and(StagingMailGuard::applies())->toBeFalse();
});

test('staging mail guard redirects every recipient to the sink', function () {
    app()['env'] = 'staging';
    config(['mail.staging_always_to' => 'info@jpwebcreation.nl']);

    expect(StagingMailGuard::applies())->toBeTrue()
        ->and(StagingMailGuard::sinkAddress())->toBe('info@jpwebcreation.nl');

    StagingMailGuard::apply();

    $toAddresses = [];
    Event::listen(MessageSending::class, function (MessageSending $event) use (&$toAddresses): void {
        foreach ($event->message->getTo() as $address) {
            $toAddresses[] = $address->getAddress();
        }
    });

    Mail::to('klant@example.invalid')->send(new class extends Mailable
    {
        public function envelope(): Envelope
        {
            return new Envelope(subject: 'Guard test');
        }

        public function content(): Content
        {
            return new Content(htmlString: '<p>test</p>');
        }
    });

    expect($toAddresses)->toBe(['info@jpwebcreation.nl']);
});

test('production environment never applies staging mail guard', function () {
    app()['env'] = 'production';
    config(['mail.staging_always_to' => 'info@jpwebcreation.nl']);

    expect(StagingMailGuard::applies())->toBeFalse();
});
