<?php

declare(strict_types=1);

use App\Domains\Intake\Models\AircoInstallationOption;
use App\Domains\Intake\Models\AircoPlacementOption;
use App\Domains\Intake\Models\AircoRoom;
use App\Domains\Intake\Models\DossierDecisionArea;
use App\Domains\Intake\Models\InstallationOutcome;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\IntakeFollowUpRound;
use App\Domains\Intake\Models\IntakeReview;
use App\Domains\Intake\Models\IntakeTemplate;
use App\Domains\Intake\Models\IntakeTemplateVersion;
use App\Domains\Intake\Services\WorkspacePrimaryActionResolver;
use App\Domains\Intake\Support\SurveyTemplates;
use App\Enums\AircoOptionFeasibility;
use App\Enums\AircoOptionStatus;
use App\Enums\AircoPlacementType;
use App\Enums\DecisionAreaStatus;
use App\Enums\DossierNextAction;
use App\Enums\FollowUpRoundStatus;
use App\Enums\ReviewDecision;
use Illuminate\Support\Collection;
use Tests\TestCase;

uses(TestCase::class);

function fakeOpenArea(string $key, DecisionAreaStatus $status = DecisionAreaStatus::Blocked, ?string $blocker = null): DossierDecisionArea
{
    return new DossierDecisionArea([
        'key' => $key,
        'label' => ucfirst($key),
        'status' => $status,
        'blocker' => $blocker,
        'next_action' => DossierNextAction::RequestContribution,
    ]);
}

function bareIntake(): Intake
{
    $intake = new Intake;
    $intake->setRelation('aircoRooms', collect());
    $intake->setRelation('aircoPlacements', collect());
    $intake->setRelation('aircoInstallationOptions', collect());

    return $intake;
}

test('primary action prefers adding a room before viewing open points', function () {
    $intake = bareIntake();

    $action = app(WorkspacePrimaryActionResolver::class)->resolve(
        $intake,
        null,
        false,
        false,
        collect(),
        collect([fakeOpenArea('placement')]),
    );

    expect($action['href'])->toBe('#workspace-rooms')
        ->and($action['label'])->toBe('Ruimte toevoegen')
        ->and($action['label'])->not->toContain('bekijken');
});

test('primary action asks for indoor or outdoor unit when rooms exist but placements do not', function () {
    $intake = bareIntake();
    $intake->setRelation('aircoRooms', collect([(new AircoRoom)->forceFill(['id' => 1])]));

    $action = app(WorkspacePrimaryActionResolver::class)->resolve(
        $intake,
        null,
        false,
        false,
        collect(),
        collect(),
    );

    expect($action['href'])->toBe('#demo-placements')
        ->and($action['label'])->toBe('Binnen- of buitenunit toevoegen')
        ->and($action['summary'])->toBe('Leg eerst vast waar de binnenunit en buitenunit komen')
        ->and($action['label'])->not->toContain('Plek')
        ->and($action['summary'])->not->toContain('plek');
});

test('open area targets deep-link to the matching work block', function () {
    $intake = bareIntake();
    $resolver = app(WorkspacePrimaryActionResolver::class);

    expect($resolver->targetForArea($intake, 'request')['href'])->toBe('#workspace-rooms')
        ->and($resolver->targetForArea($intake, 'capacity')['label'])->toBe('Maten invullen')
        ->and($resolver->targetForArea($intake, 'capacity')['href'])->toBe('#workspace-rooms')
        ->and($resolver->targetForArea($intake, 'placement')['href'])->toBe('#demo-placements')
        ->and($resolver->targetForArea($intake, 'placement')['label'])->toBe('Binnen- of buitenunit toevoegen')
        ->and($resolver->targetForArea($intake, 'quote')['href'])->toBe('#workspace-complete');
});

test('placement CTA matches missing around-house photos instead of multi-split choice', function () {
    $intake = bareIntake();
    $intake->setRelation('aircoRooms', collect([(new AircoRoom)->forceFill(['id' => 1])]));
    $intake->setRelation('aircoPlacements', collect([
        (new AircoPlacementOption)->forceFill([
            'id' => 10,
            'type' => AircoPlacementType::IndoorUnit,
            'label' => 'Binnenunit',
            'dossier_subject_id' => 99,
        ]),
    ]));
    $intake->setRelation('uploads', collect());
    $intake->setRelation('aircoInstallationOptions', collect());

    $area = fakeOpenArea(
        'placement',
        DecisionAreaStatus::Blocked,
        'Voeg foto’s rondom het huis toe (gevel, tuin of montageplek). Een luchtfoto volstaat niet.',
    );

    $action = app(WorkspacePrimaryActionResolver::class)->resolve(
        $intake,
        null,
        false,
        false,
        collect(),
        collect([$area]),
    );

    expect($action['summary'])->toContain('foto’s rondom')
        ->and($action['label'])->toBe('Foto’s rondom huis toevoegen')
        ->and($action['href'])->toBe('#demo-placements')
        ->and($action['label'])->not->toContain('multi-split');
});

test('placement CTA after around-house photo points to multi-split choice', function () {
    $intake = bareIntake();
    $intake->setRelation('aircoRooms', collect([(new AircoRoom)->forceFill(['id' => 1])]));
    $intake->setRelation('aircoPlacements', collect([
        (new AircoPlacementOption)->forceFill([
            'id' => 10,
            'type' => AircoPlacementType::IndoorUnit,
            'label' => 'Binnenunit',
            'dossier_subject_id' => 99,
        ]),
    ]));
    $intake->setRelation('uploads', collect([
        (object) ['question_key' => 'around_house_photos', 'section_instance_key' => null],
    ]));
    $intake->setRelation('aircoInstallationOptions', collect());

    $area = fakeOpenArea(
        'placement',
        DecisionAreaStatus::Blocked,
        'Kies eerst multi-split of singles met binnenunit en buitenunit.',
    );

    $action = app(WorkspacePrimaryActionResolver::class)->resolve(
        $intake,
        null,
        false,
        false,
        collect(),
        collect([$area]),
    );

    expect($action['summary'])->toContain('multi-split')
        ->and($action['label'])->toBe('Kies multi-split of singles')
        ->and($action['href'])->toBe('#demo-proposal');
});

test('ready cost risks overview exposes the judgement basis', function () {
    $intake = bareIntake();
    $area = new DossierDecisionArea([
        'key' => 'cost_risks',
        'label' => 'Risico’s voor de prijs',
        'status' => DecisionAreaStatus::Ready,
        'blocker' => null,
        'next_action' => null,
        'evidence_summary' => [
            'basis' => 'Geen gemarkeerde obstakels of onzekerheden in de routes.',
            'risk_count' => 0,
        ],
    ]);

    $item = app(WorkspacePrimaryActionResolver::class)->overviewItem($intake, $area);

    expect($item['is_open'])->toBeFalse()
        ->and($item['detail'])->toBe('Geen gemarkeerde obstakels of onzekerheden in de routes.');
});

test('capacity target deep-links to the first room missing dimensions', function () {
    $intake = bareIntake();
    $complete = (new AircoRoom)->forceFill([
        'id' => 11,
        'dimensions' => ['length_m' => 4.0, 'width_m' => 3.0, 'height_m' => 2.5],
    ]);
    $incomplete = (new AircoRoom)->forceFill([
        'id' => 22,
        'dimensions' => ['length_m' => 4.0],
    ]);
    $intake->setRelation('aircoRooms', collect([$complete, $incomplete]));

    $target = app(WorkspacePrimaryActionResolver::class)->targetForArea($intake, 'capacity');

    expect($target['href'])->toBe('#room-22')
        ->and($target['label'])->toBe('Maten invullen');
});

test('first actionable open area skips quote when other blockers exist', function () {
    /** @var Collection<int, DossierDecisionArea> $areas */
    $areas = collect([
        fakeOpenArea('quote', DecisionAreaStatus::Review),
        fakeOpenArea('power', DecisionAreaStatus::Blocked, 'Meterkastfoto mist'),
        fakeOpenArea('placement', DecisionAreaStatus::Review),
    ]);

    $first = app(WorkspacePrimaryActionResolver::class)->firstActionableOpenArea($areas);

    expect($first?->key)->toBe('placement');
});

test('overview item exposes deep-link detail and ask-customer payload for open areas', function () {
    $intake = bareIntake();
    $room = (new AircoRoom)->forceFill([
        'id' => 5,
        'name' => 'Slaapkamer',
        'use_type' => 'bedroom',
        'dimensions' => null,
        'dossier_subject_id' => 11,
    ]);
    $intake->setRelation('aircoRooms', collect([$room]));
    $area = fakeOpenArea('capacity', DecisionAreaStatus::Blocked, 'Vul maten in');

    $item = app(WorkspacePrimaryActionResolver::class)->overviewItem($intake, $area);

    expect($item['href'])->toBe('#room-5')
        ->and($item['label'])->toBe('Maten invullen')
        ->and($item['is_open'])->toBeTrue()
        ->and($item['detail'])->toBe('Vul maten in')
        ->and($item['ask_customer'])->toMatchArray([
            'type' => 'text',
            'decision_area_key' => 'capacity',
            'dossier_subject_id' => 11,
        ])
        ->and($item['ask_customer']['prompt'])->toContain('Slaapkamer');
});

test('overview item has no ask-customer action for ready areas', function () {
    $intake = bareIntake();
    $area = new DossierDecisionArea([
        'key' => 'request',
        'label' => 'Aanvraag',
        'status' => DecisionAreaStatus::Ready,
        'blocker' => null,
        'next_action' => null,
    ]);

    $item = app(WorkspacePrimaryActionResolver::class)->overviewItem($intake, $area);

    expect($item['is_open'])->toBeFalse()
        ->and($item['ask_customer'])->toBeNull()
        ->and($item['href'])->toBe('#workspace-rooms');
});

test('overview item has no ask-customer for installer-only multi-split choice', function () {
    $intake = bareIntake();
    $area = fakeOpenArea(
        'placement',
        DecisionAreaStatus::Blocked,
        'Kies eerst multi-split of singles met binnenunit en buitenunit.',
    );

    $item = app(WorkspacePrimaryActionResolver::class)->overviewItem($intake, $area);

    expect($item['is_open'])->toBeTrue()
        ->and($item['ask_customer'])->toBeNull();
});

test('N27: prepare-quote review leads Wat nu te doen with decision and remaining blocker', function () {
    $intake = bareIntake();
    $intake->forceFill(['reviewed_at' => now()]);
    $intake->setRelation('aircoRooms', collect([(new AircoRoom)->forceFill(['id' => 1])]));
    $intake->setRelation('aircoPlacements', collect([
        (new AircoPlacementOption)->forceFill([
            'id' => 10,
            'type' => AircoPlacementType::IndoorUnit,
            'label' => 'Binnenunit',
            'dossier_subject_id' => 99,
        ]),
    ]));
    $intake->setRelation('aircoInstallationOptions', collect([
        (new AircoInstallationOption)->forceFill([
            'id' => 3,
            'status' => AircoOptionStatus::Candidate,
            'feasibility' => AircoOptionFeasibility::Pending,
        ]),
    ]));
    $intake->setRelation('uploads', collect());
    $intake->setRelation('review', (new IntakeReview)->forceFill([
        'decision' => ReviewDecision::PrepareQuote,
        'enough_information' => true,
    ]));

    $openAreas = collect([
        fakeOpenArea('placement', DecisionAreaStatus::Review, 'Beoordeel welke keuzes technisch haalbaar zijn.'),
        fakeOpenArea('condensate', DecisionAreaStatus::Blocked, 'Er mist nog bewijs'),
        fakeOpenArea('power', DecisionAreaStatus::Blocked, 'Meterkastfoto mist'),
        fakeOpenArea('quote', DecisionAreaStatus::Review, 'Nog open'),
    ]);

    $action = app(WorkspacePrimaryActionResolver::class)->resolve(
        $intake,
        null,
        false,
        false,
        collect(),
        $openAreas,
        2,
        8,
    );

    expect($action['summary'])->toStartWith('Je koos ‘Offerte voorbereiden’.')
        ->and($action['summary'])->toContain('Nog 6 van 8 onderdelen open')
        ->and($action['summary'])->toContain('Eerst: Beoordeel welke keuzes technisch haalbaar zijn.');
});

test('N27: stale review row without reviewed_at does not lead with Je koos', function () {
    $intake = bareIntake();
    $intake->forceFill(['reviewed_at' => null]);
    $intake->setRelation('aircoRooms', collect([(new AircoRoom)->forceFill(['id' => 1])]));
    $intake->setRelation('aircoPlacements', collect());
    $intake->setRelation('aircoInstallationOptions', collect());
    $intake->setRelation('review', (new IntakeReview)->forceFill([
        'decision' => ReviewDecision::PrepareQuote,
        'enough_information' => true,
    ]));

    $action = app(WorkspacePrimaryActionResolver::class)->resolve(
        $intake,
        null,
        false,
        false,
        collect(),
        collect([fakeOpenArea('placement')]),
    );

    expect($action['summary'])->toBe('Leg eerst vast waar de binnenunit en buitenunit komen')
        ->and($action['summary'])->not->toContain('Je koos')
        ->and($action['label'])->toBe('Binnen- of buitenunit toevoegen');
});

test('N75: current site visit decision overrides customer tasks and proposal actions', function (int $usedRounds, bool $approved, bool $canApprove, bool $hasOutcome) {
    $intake = bareIntake();
    $intake->forceFill(['reviewed_at' => now()]);
    $intake->setRelation('review', new IntakeReview(['decision' => ReviewDecision::SiteVisitNeeded]));
    $intake->setRelation('followUpRounds', collect(range(1, $usedRounds))->take($usedRounds)->map(
        fn (int $number) => new IntakeFollowUpRound(['round_number' => $number]),
    ));
    $intake->setRelation('outcome', $hasOutcome ? new InstallationOutcome : null);

    $action = app(WorkspacePrimaryActionResolver::class)->resolve(
        $intake, fakeOpenArea('quote'), $canApprove, $approved,
        collect([['prompt' => 'Ontbrekende foto']]), collect([fakeOpenArea('power')]),
    );

    expect($action['href'])->toBe('#workspace-outcome')
        ->and($action['label'])->toBe('Locatiebezoek plannen')
        ->and($action['summary'])->toContain('Plan een locatiebezoek; de beoordeling is vastgelegd.')
        ->and($action['summary'])->not->toContain('taak voor de klant');
})->with([
    [3, false, false, false],
    [3, false, false, true],
    [1, false, true, false],
    [0, true, false, false],
]);

test('N75: exhausted rounds suppress draft and quote customer task actions', function (bool $hasDraft, bool $hasOpenArea) {
    $intake = bareIntake();
    $intake->setRelation('followUpRounds', collect([1, 2, 3])->map(
        fn (int $number) => new IntakeFollowUpRound(['round_number' => $number]),
    ));
    $intake->setRelation('aircoRooms', collect([new AircoRoom]));
    $intake->setRelation('aircoPlacements', collect([new AircoPlacementOption]));
    $option = new AircoInstallationOption(['status' => AircoOptionStatus::Selected, 'feasibility' => AircoOptionFeasibility::Feasible]);
    $option->setRelation('connections', collect());
    $option->setRelation('placements', collect());
    $intake->setRelation('aircoInstallationOptions', collect([$option]));
    $action = app(WorkspacePrimaryActionResolver::class)->resolve(
        $intake, fakeOpenArea('quote'), false, false,
        $hasDraft ? collect([['prompt' => 'Ontbrekende foto']]) : collect(),
        $hasOpenArea ? collect([fakeOpenArea('power')]) : collect(),
    );

    expect($action['href'])->toBe($hasOpenArea ? '#demo-proposal' : '#workspace-complete')
        ->and($action['label'])->not->toContain('Klanttaak');
})->with([[true, true], [true, false], [false, false]]);

test('N75: available rounds retain the executable customer task action and ignore stale site visit reviews', function () {
    $intake = bareIntake();
    $intake->setRelation('review', new IntakeReview(['decision' => ReviewDecision::SiteVisitNeeded]));
    $intake->setRelation('followUpRounds', collect());

    $action = app(WorkspacePrimaryActionResolver::class)->resolve(
        $intake, null, false, false, collect([['prompt' => 'Ontbrekende foto']]), collect(),
    );

    expect($action['href'])->toBe('#demo-customer-task')
        ->and($action['label'])->toBe('Klanttaak controleren');
});

test('N95: need-more-info with an open customer round waits for the customer instead of approving', function (FollowUpRoundStatus $roundStatus, string $label) {
    $intake = bareIntake();
    $intake->forceFill(['reviewed_at' => now()]);
    $intake->setRelation('review', new IntakeReview(['decision' => ReviewDecision::NeedMoreInfo]));
    $intake->setRelation('followUpRounds', collect([new IntakeFollowUpRound(['round_number' => 1, 'status' => $roundStatus])]));

    $action = app(WorkspacePrimaryActionResolver::class)->resolve(
        $intake, fakeOpenArea('quote'), true, false, collect(), collect([fakeOpenArea('condensate')]), 5, 8,
    );

    expect($action['label'])->toBe($label)
        ->and($action['summary'])->toStartWith('Je koos ‘Nog meer info nodig’.');
    if ($roundStatus === FollowUpRoundStatus::Open) {
        expect($action['href'])->toBe('#demo-customer-task')
            ->and($action['summary'])->toContain('Wacht op de aanvulling van de klant')
            ->and($action['summary'])->not->toContain('Offerte voorbereiden');
    }
})->with([
    [FollowUpRoundStatus::Open, 'Klanttaak bekijken'],
    [FollowUpRoundStatus::Completed, 'Voorstel goedkeuren'],
]);

test('schilders survey does not ask to add an airco room', function () {
    $intake = bareIntake();
    $template = new IntakeTemplate(['key' => SurveyTemplates::SCHILDERS, 'name' => 'Schildersopname']);
    $version = new IntakeTemplateVersion;
    $version->setRelation('template', $template);
    $intake->setRelation('templateVersion', $version);
    $intake->setRelation('answers', collect());
    $intake->setRelation('uploads', collect());
    $intake->setRelation('followUpRounds', collect());

    $action = app(WorkspacePrimaryActionResolver::class)->resolve(
        $intake,
        null,
        false,
        false,
        collect(),
        collect([fakeOpenArea('request')]),
    );

    expect($action['href'])->toBe('#workspace-survey-answers')
        ->and($action['label'])->toBe('Bekijk opname')
        ->and($action['summary'])->toBe('Laat de klant de opname invullen')
        ->and($action['label'])->not->toBe('Ruimte toevoegen');
});
