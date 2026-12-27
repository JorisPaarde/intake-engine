<?php

declare(strict_types=1);

use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Services\GenerateIntakeReportHtml;
use App\Domains\Intake\Support\DemoReadableEmail;
use App\Enums\IntakeStatus;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
});

it('toont in de schildersdemo een leesbaar adres en bewaart het niet-bezorgbare adres', function () {
    $this->get('/demo/start?template=schilders&rol=klant')->assertRedirect();

    $intake = Intake::query()->latest('id')->firstOrFail();

    expect($intake->is_demo)->toBeTrue()
        ->and($intake->customer_email)->toEndWith('@demo.invalid')
        ->and(DemoReadableEmail::display($intake, $intake->customer_email))->toBe('familie.jansen@example.com');

    expect(DemoReadableEmail::display($intake, 'correctie@example.com'))->toBe('correctie@example.com');
});

it('zet de schildersdemo-ux teksten alleen in de demo', function () {
    $photo = (string) file_get_contents(resource_path('views/livewire/customer/partials/photo-question-field.blade.php'));
    $notice = (string) file_get_contents(resource_path('views/components/demo-scope-notice.blade.php'));
    $scroll = (string) file_get_contents(resource_path('js/customer.js'));

    expect($photo)->toContain('Gebruik een voorbeeldfoto')
        ->and($photo)->toContain('useSchildersDemoSamplePhoto')
        ->and($notice)->toContain('Dit was een demo. Je hebt afgerond wat je klant na de link invult.')
        ->and($notice)->toContain('text-[#8f3b27]')
        ->and($scroll)->toContain('data-keep-heading-on-error');
});

it('toont de restpunten alleen in de schildersdemo en laat airco gelijk', function () {
    $this->get('/demo/start?template=schilders');
    $user = demoFunnelLatestDemoUser();
    $intake = demoFunnelFactoryIntake($user, 'schilders');
    $intake->forceFill(['customer_email' => 'voorbeeld+rest@demo.invalid', 'status' => IntakeStatus::Completed])->save();
    $intake->answers()->create([
        'question_key' => 'contact_email',
        'value' => ['text' => 'voorbeeld+rest@demo.invalid'],
        'answered_at' => now(),
    ]);

    $schildersSession = demoFunnelSession($user, 'schilders', [(int) $intake->id]);
    $schildersSession['public_demo_path_chosen'] = null;

    $this->actingAs($user)
        ->withSession($schildersSession)
        ->get(route('intakes.show', $intake))
        ->assertOk()
        ->assertSee('Kies hoe je verder wilt')
        ->assertDontSee('Adresgegevens staan al in de opname')
        ->assertDontSee('PDF op aanvraag via het formulier hierboven');

    $version = $intake->templateVersion()->with([
        'sections.questions.options',
        'sections.questions.rules',
        'template',
    ])->firstOrFail();
    $html = app(GenerateIntakeReportHtml::class)->handle($intake->fresh(), $version);
    $intake->report()->create([
        'html' => $html,
        'generated_at' => now(),
    ]);

    $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'schilders', [(int) $intake->id]))
        ->get(route('intakes.report', $intake))
        ->assertOk()
        ->assertSee('E-mailadres')
        ->assertSee('familie.jansen@example.com')
        ->assertDontSee('voorbeeld+rest@demo.invalid');

    expect($intake->fresh()->customer_email)->toBe('voorbeeld+rest@demo.invalid')
        ->and($intake->answers()->where('question_key', 'contact_email')->firstOrFail()->value)->toBe(['text' => 'voorbeeld+rest@demo.invalid']);

    $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'schilders', [(int) $intake->id]))
        ->get(route('intakes.workspace', $intake))
        ->assertOk()
        ->assertSee('Wat vraag je?')
        ->assertSee('value="photo" selected', false);

    $notice = view('components.demo-scope-notice', ['variant' => 'complete', 'shortCustomer' => true, 'isSchilders' => true])->render();
    expect($notice)->toContain('Zo ging het')
        ->and($notice)->toContain('Dit was een demo. Je hebt afgerond wat je klant na de link invult.');

    $this->get('/demo/start?template=airco');
    $aircoUser = demoFunnelLatestDemoUser();
    $airco = demoFunnelFactoryIntake($aircoUser, 'airco');

    $aircoSession = demoFunnelSession($aircoUser, 'airco', [(int) $airco->id]);
    $aircoSession['public_demo_path_chosen'] = null;

    $this->actingAs($aircoUser)
        ->withSession($aircoSession)
        ->get(route('intakes.show', $airco))
        ->assertOk()
        ->assertSee('Adresgegevens staan al in de opname')
        ->assertDontSee('Kies hoe je verder wilt');

    $airco->forceFill(['status' => IntakeStatus::Completed])->save();

    $this->actingAs($aircoUser)
        ->withSession($aircoSession)
        ->get(route('intakes.workspace', $airco))
        ->assertOk()
        ->assertDontSee('Wat vraag je?')
        ->assertSee('<option value="text" >Tekst</option>', false)
        ->assertDontSee('value="photo" selected', false);

    $owner = User::factory()->create();
    $profiel = demoFunnelFactoryIntake($owner, 'profielbeheer');
    $profiel->forceFill(['is_demo' => false, 'status' => IntakeStatus::Completed])->save();

    $this->actingAs($owner)
        ->get(route('intakes.workspace', $profiel))
        ->assertOk()
        ->assertDontSee('Wat vraag je?')
        ->assertSee('<option value="text" >Tekst</option>', false)
        ->assertDontSee('value="photo" selected', false);
});
