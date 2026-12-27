<?php

declare(strict_types=1);

namespace App\Domains\Intake\Actions;

use App\Domains\Intake\Models\Intake;
use App\Enums\ContributionMode;
use App\Enums\IntakeSource;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Maakt voor een directe klantdemo (`/demo/start?template=schilders&rol=klant`) in één
 * stap een fictieve opname met vaste, realistische testgegevens. De klantlink staat meteen
 * aan en de opname heeft status "verstuurd".
 *
 * Bewust zonder netwerk, AI of mail: geen adresverrijking, geen intent-afleiding en geen
 * klantlinkmail (alles is fictief; het adres is een bekend voorbeeldadres).
 */
final class CreateDemoCustomerIntake
{
    public function __construct(
        private readonly CreateIntake $createIntake,
    ) {}

    public function handle(User $creator, string $templateKey): Intake
    {
        $domain = config('intake.demo.domains.'.$templateKey, []);
        $domain = is_array($domain) ? $domain : [];

        $customerName = $domain['customer_name'] ?? config('intake.demo.customer_name', 'Familie Jansen');
        $addition = config('intake.demo.address.house_number_addition');

        return $this->createIntake->handle($creator, [
            'customer_name' => is_string($customerName) && $customerName !== '' ? $customerName : 'Familie Jansen',
            'customer_email' => 'voorbeeld+'.Str::lower((string) Str::ulid())
                .(string) config('intake.demo.customer_email_domain', '@demo.invalid'),
            'customer_phone' => (string) config('intake.demo.customer_phone', '06 12345678'),
            'address_line' => (string) config('intake.demo.address.line', 'Bernadottelaan 273'),
            'address_postal_code' => (string) config('intake.demo.address.postal_code', '2037GR'),
            'address_house_number' => (int) config('intake.demo.address.house_number', 273),
            'address_house_number_addition' => is_string($addition) && $addition !== '' ? $addition : null,
            'address_city' => (string) config('intake.demo.address.city', 'Haarlem'),
            'internal_note' => 'Fictieve interactieve demo — geen echte klant of offerte.',
            'template_key' => $templateKey,
            'is_demo' => true,
            'token_ttl_hours' => max(1, (int) config('intake.demo.ttl_hours', 2)),
            'workflow_mode' => ContributionMode::Customer,
            'source' => IntakeSource::Installer,
        ]);
    }
}
