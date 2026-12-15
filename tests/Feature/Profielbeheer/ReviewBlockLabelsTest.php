<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Actions\CreateProfielbeheerPilotCase;
use App\Domains\Profielbeheer\Actions\ImportFactSheet;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\ReviewBlocks;
use App\Livewire\Customer\ProfielbeheerFlow;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Livewire\Livewire;

it('leidt de bron van reviewwaarden niet af uit profielstatus of place id', function (string $entry, string $presence, ?string $placeId, array $expected) {
    $case = new ProfielbeheerCase([
        'entry' => $entry,
        'profile_presence' => $presence,
        'place_id' => $placeId,
        'website_url' => null,
        'confirmed_fields' => [
            'company_name' => 'Voorbeeldbedrijf',
            'services' => 'Onderhoud',
            'work_area' => 'Haarlem',
        ],
        'extraction_sources' => ['fields' => ['brands' => ['value' => ['Voorbeeldmerk']]]],
    ]);

    expect(array_column(ReviewBlocks::forCase($case), 'source_label'))->toBe($expected);
})->with([
    'website zonder profiel' => ['website', 'geen_profiel', null, ['van jou', 'van jou', 'van jou']],
    'website met Google match' => ['website', 'heeft_profiel', 'ChIJtest', ['van jou', 'van jou', 'van jou']],
    'website onzeker' => ['website', 'onbekend', null, ['van jou', 'van jou', 'van jou']],
    'brief met Google match zonder veldbronnen' => ['brief', 'niet_geclaimd', 'ChIJtest', ['', '', '']],
    'mail zonder veldbronnen' => ['mail', 'heeft_profiel', 'ChIJtest', ['', '', '']],
]);

/** @return array<string, mixed> */
function googleReviewSheet(): array
{
    // Same field structure and DataForSEO endpoints as the production sheet; fictional values.
    $source = 'DataForSEO serp/google/maps/live/advanced';

    return [
        'naam' => ['waarde' => 'Voorbeeldbedrijf', 'bron' => $source],
        'adres' => ['waarde' => 'Voorbeeldstraat 1, 1234 AB Voorbeeldstad', 'bron' => $source],
        'telefoon' => ['nummer' => '+31612345678', 'bron' => 'DataForSEO business_data/google/my_business_info/live'],
        'website' => ['url' => 'https://example.com', 'bron_profiel' => $source, 'bron_https' => 'Websitecontrole'],
        'hoofdcategorie' => ['waarde' => 'Onderhoud', 'bron' => $source],
        'plaats' => ['waarde' => 'Voorbeeldstad', 'bron' => $source],
        'openingstijden_aanwezig' => ['waarde' => true, 'bron' => $source],
    ];
}

/** @return array<string, string> */
function googleReviewFields(): array
{
    return [
        'company_name' => 'Voorbeeldbedrijf',
        'address' => 'Voorbeeldstraat 1, 1234 AB Voorbeeldstad',
        'phone' => '06 12 34 56 78',
        'website' => 'https://example.com',
        'services' => 'Onderhoud',
        'work_area' => 'Voorbeeldstad',
        'opening_hours' => 'Aanwezig op Google',
    ];
}

it('toont alleen Google herkomst als alle getoonde velden die bron hebben', function (string $source, array $expected) {
    $sheet = googleReviewSheet();
    $sheet['adres']['bron'] = $source;
    $case = new ProfielbeheerCase([
        'entry' => 'brief',
        'fact_sheet' => $sheet,
        'confirmed_fields' => googleReviewFields(),
    ]);

    expect(array_column(ReviewBlocks::forCase($case), 'source_label'))->toBe($expected);
})->with([
    'Google endpoints' => ['DataForSEO serp/google/maps/live/advanced', ['van Google', 'van Google', 'van Google']],
    'hoofdletters' => ['GOOGLE MAPS', ['van Google', 'van Google', 'van Google']],
    'my business' => ['my_business', ['van Google', 'van Google', 'van Google']],
    'gemengd intern' => ['internal', ['', 'van Google', 'van Google']],
    'gemengd website' => ['Bedrijfswebsite', ['', 'van Google', 'van Google']],
    'ontkenning' => ['geen echt Google-profiel', ['', 'van Google', 'van Google']],
    'fictieve data' => ['Fictieve E2E-testdata; geen echt Google-profiel', ['', 'van Google', 'van Google']],
    'niet van Google' => ['niet van Google', ['', 'van Google', 'van Google']],
]);

it('controleert de bron van ieder gekoppeld veld afzonderlijk', function (string $key, string $sourceKey, array $expected) {
    $sheet = googleReviewSheet();
    $sheet[$key][$sourceKey] = 'internal';
    $case = new ProfielbeheerCase(['fact_sheet' => $sheet, 'confirmed_fields' => googleReviewFields()]);
    expect(array_column(ReviewBlocks::forCase($case), 'source_label'))->toBe($expected);
})->with([
    'naam' => ['naam', 'bron', ['', 'van Google', 'van Google']],
    'telefoon' => ['telefoon', 'bron', ['', 'van Google', 'van Google']],
    'website profielbron' => ['website', 'bron_profiel', ['', 'van Google', 'van Google']],
    'website bron gaat voor profielbron' => ['website', 'bron', ['', 'van Google', 'van Google']],
    'diensten' => ['hoofdcategorie', 'bron', ['van Google', '', 'van Google']],
    'werkgebied' => ['plaats', 'bron', ['van Google', 'van Google', '']],
    'openingstijden' => ['openingstijden_aanwezig', 'bron', ['van Google', 'van Google', '']],
]);

it('toont op het reviewscherm Google herkomst zonder interne bronlabels', function () {
    $case = ProfielbeheerCase::factory()->create([
        'entry' => 'brief',
        'profile_presence' => 'heeft_profiel',
        'is_claimed' => true,
        'fact_sheet' => googleReviewSheet(),
        'confirmed_fields' => googleReviewFields(),
    ]);
    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'review')
        ->assertSee('van Google')
        ->assertDontSee('feitenblad')
        ->assertDontSee('fact sheet')
        ->assertDontSee('fixture')
        ->assertDontSee('import');
});

it('laat interne fictieve en ontbrekende veldbronnen leeg', function (?string $source) {
    $sheet = googleReviewSheet();
    foreach ($sheet as &$field) {
        $field['bron'] = $source;
        unset($field['bron_profiel']);
    }
    unset($field);
    $case = new ProfielbeheerCase(['fact_sheet' => $sheet, 'confirmed_fields' => googleReviewFields()]);

    expect(array_column(ReviewBlocks::forCase($case), 'source_label'))->toBe(['', '', '']);
})->with(['internal', 'Fictieve E2E-testdata; geen echt Google-profiel', null]);

it('beoordeelt alleen getoonde niet lege velden en vereist een bron voor extra velden', function () {
    $case = new ProfielbeheerCase([
        'fact_sheet' => googleReviewSheet(),
        'confirmed_fields' => ['company_name' => 'Voorbeeldbedrijf', 'address' => ' ', 'services' => 'Onderhoud'],
    ]);
    expect(array_column(ReviewBlocks::forCase($case), 'source_label'))->toBe(['van Google', 'van Google', '']);

    $case->confirmed_fields = [...$case->confirmed_fields, 'kvk' => '12345678', 'brands' => 'Voorbeeldmerk'];
    expect(array_column(ReviewBlocks::forCase($case), 'source_label'))->toBe(['', '', '']);
});

it('geeft aangepaste blokken altijd van jou', function () {
    $case = new ProfielbeheerCase([
        'fact_sheet' => googleReviewSheet(),
        'confirmed_fields' => ['_decisions' => ['company' => 'edited', 'work' => 'edited', 'where_when' => 'edited']],
    ]);
    expect(array_column(ReviewBlocks::forCase($case), 'source_label'))->toBe(['van jou', 'van jou', 'van jou']);
});

it('ondersteunt herkomstmarkers zonder entry of feitenblad', function (array $fields, array $expected) {
    $case = new ProfielbeheerCase(['entry' => 'mail', 'confirmed_fields' => [...googleReviewFields(), ...$fields]]);
    expect(array_column(ReviewBlocks::forCase($case), 'source_label'))->toBe($expected);
})->with([
    'website marker' => [['_from_website_start' => true], ['van jou', 'van jou', 'van jou']],
    'feitenblad marker zonder bronnen' => [['_from_fact_sheet' => true], ['', '', '']],
]);

it('geeft een leeg websiteblok geen bronlabel', function () {
    $case = new ProfielbeheerCase(['entry' => 'website', 'confirmed_fields' => ['company_name' => 'Voorbeeldbedrijf']]);
    expect(array_column(ReviewBlocks::forCase($case), 'source_label'))->toBe(['van jou', '', '']);
});

it('controleert na import of het aanvraagnummer overeenkomt met Google', function (string $phone, string $expected) {
    $this->seed(IntakeTemplateSeeder::class);
    $case = app(ImportFactSheet::class)->handle([...googleReviewSheet(), 'slug' => 'review-google-example'], ['aanvraag_telefoon' => $phone], User::factory()->create())['case'];
    expect(array_column(ReviewBlocks::forCase($case), 'source_label'))->toBe([$expected, 'van Google', 'van Google']);
})->with([
    'afwijkend aanvraagnummer' => ['0687654321', ''],
    'hetzelfde nummer anders geschreven' => ['0612345678', 'van Google'],
]);

it('geeft bestaande import en website fixtures een kloppend bronlabel', function () {
    $this->seed(IntakeTemplateSeeder::class);
    $creator = User::factory()->create();
    $sheet = json_decode(file_get_contents(base_path('tests/fixtures/profielbeheer/feitenbladen/01-mc-van-galen-heemstede.json')), true, flags: JSON_THROW_ON_ERROR);
    $case = app(ImportFactSheet::class)->handle($sheet, [], $creator)['case'];
    expect(array_column(ReviewBlocks::forCase($case), 'source_label'))
        ->toBe(['', '', '']);

    $pilot = app(CreateProfielbeheerPilotCase::class)->handle('jamie', $creator)['case'];
    expect(array_column(ReviewBlocks::forCase($pilot), 'source_label'))->toBe(['', '', '']);
});

it('toont website review en akkoord zonder onjuiste bron of branche', function () {
    $this->withoutVite();
    $case = ProfielbeheerCase::factory()->create([
        'entry' => 'website',
        'profile_presence' => 'heeft_profiel',
        'is_claimed' => true,
        'confirmed_fields' => ['company_name' => 'Voorbeeldbedrijf', 'phone' => '0612345678'],
    ]);
    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'review')
        ->assertSee('van jou')
        ->assertDontSee('van Google')
        ->assertDontSee('feitenblad')
        ->assertDontSee('fact sheet')
        ->assertDontSee('fixture')
        ->assertDontSee('import')
        ->call('startEdit', 'work')
        ->set('editValues', ['services' => 'Onderhoud'])
        ->call('saveEdit', 'work')
        ->assertSee('van jou')
        ->call('markBlockOk', 'company')
        ->call('markBlockOk', 'where_when')
        ->call('goAgreement')
        ->assertSet('screen', 'agreement')
        ->assertSee('eerste 10 bedrijven')
        ->assertSee('€79')
        ->assertSee('€99')
        ->assertDontSee('schilders');
});
