<?php

declare(strict_types=1);

namespace App\Console\Commands\Profielbeheer;

use App\Domains\Profielbeheer\Actions\CreateProfielbeheerPilotCase;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Support\CaseTasks;
use App\Models\User;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Throwable;

final class CreatePilotCommand extends Command
{
    protected $signature = 'profielbeheer:create-pilot
                            {persona=jamie : jamie|de-kwast|de-kwast-klaar|joris-e2e|…}
                            {--trial= : Aantal gratis maanden (0 = geen proef; overschrijft persona)}
                            {--as= : E-mail van de installateur/creator (overschrijft PROFIELBEHEER_PILOT_CREATOR_EMAIL)}';

    protected $description = 'Maakt een persoonlijke Profielbeheer-link (geen mail).';

    public function handle(CreateProfielbeheerPilotCase $create): int
    {
        $trialOption = $this->option('trial');
        $trialMonths = null;
        if ($trialOption !== null && $trialOption !== '') {
            if (! is_numeric($trialOption) || (int) $trialOption < 0) {
                $this->error('--trial moet een niet-negatief geheel getal zijn.');

                return self::FAILURE;
            }
            $trialMonths = (int) $trialOption;
        }

        $creator = null;
        $as = trim((string) $this->option('as'));
        if ($as !== '') {
            $creator = User::query()->where('email', $as)->first();
            if ($creator === null) {
                $this->error("Geen user met e-mail [{$as}].");

                return self::FAILURE;
            }
        }

        try {
            $result = $create->handle((string) $this->argument('persona'), $creator, $trialMonths);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $case = $result['case'];

        $url = $case->profile_presence === ProfilePresence::GeenProfiel
            && CaseTasks::isProfileCreated($case)
            ? $case->accessStepUrl()
            : $case->profielbeheerUrl();

        $this->line($url);
        $this->line('customer_url: '.$case->customerUrl());
        $this->line('status_json_url: '.$case->statusJsonUrl());
        $this->info('Code: '.$case->code);
        $this->line('profile_presence: '.$case->profile_presence->value);
        $this->line('trial_months: '.$case->trialMonths());
        if (CaseTasks::isProfileCreated($case)) {
            $this->line('seed_state: profile_ready');
        }
        if (is_string($case->place_id) && $case->place_id !== '') {
            $this->line('place_id: '.$case->place_id);
        }
        $this->comment('Geen mail verstuurd.');

        return self::SUCCESS;
    }
}
