<?php

declare(strict_types=1);

use App\Accounts\Enums\Locale;
use App\Clients\Models\Client;
use App\Dossiers\Actions\Lifecycle\CreateDossierAction;
use App\Dossiers\Models\Dossier;
use App\Questionnaires\Enums\QuestionnaireItemType;
use App\Questionnaires\Models\QuestionnaireTemplate;
use App\Questionnaires\Models\QuestionnaireTemplateItem;
use App\Tenancy\Enums\Role;
use App\Tenancy\Models\Tenant;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

covers(CreateDossierAction::class);

beforeEach(function (): void {
    $this->workspace = provisionWorkspace();
    $this->actingAs($this->workspace['owner']);
});

function templateForCreateTest(Tenant $tenant): QuestionnaireTemplate
{
    $template = QuestionnaireTemplate::factory()->create(['tenant_id' => $tenant->id]);
    QuestionnaireTemplateItem::factory()->count(2)->create(['questionnaire_template_id' => $template->id]);

    return $template;
}

/** @param array<string, mixed> $payload */
function storeDossierForCreateTest(array $payload): TestResponse
{
    return test()->post(
        workspaceRoute('workspaces.dossiers.store', test()->workspace['tenant']),
        ['title' => 'VAT return', ...$payload],
    );
}

test('a dossier, its client and its questions are created together', function (): void {
    $template = templateForCreateTest($this->workspace['tenant']);

    $response = storeDossierForCreateTest([
        'new_client' => ['name' => 'Jane', 'email' => 'jane@example.com', 'locale' => 'nl'],
        'questionnaire_template_id' => $template->id,
    ])->assertSessionHasNoErrors();

    $dossier = Dossier::query()->sole();
    $response->assertRedirect(workspaceRoute('workspaces.dossiers.show', $this->workspace['tenant'], ['dossier' => $dossier]));

    expect($dossier->client?->email)->toBe('jane@example.com')
        ->and($dossier->client?->locale)->toBe(Locale::Dutch)
        ->and($dossier->client?->tenant_id)->toBe($this->workspace['tenant']->id)
        ->and($dossier->documentRequests()->count())->toBe(2);
});

test('an upload question from a template without settings accepts several files', function (): void {
    $template = QuestionnaireTemplate::factory()->create(['tenant_id' => $this->workspace['tenant']->id]);
    // The standard templates are seeded without model events, so without settings.
    QuestionnaireTemplateItem::withoutEvents(fn () => QuestionnaireTemplateItem::factory()->create([
        'questionnaire_template_id' => $template->id,
        'type' => QuestionnaireItemType::File,
        'field_key' => (string) Str::ulid(),
        'configuration' => null,
    ]));

    storeDossierForCreateTest([
        'new_client' => ['name' => 'Jane', 'email' => 'jane@example.com'],
        'questionnaire_template_id' => $template->id,
    ])->assertSessionHasNoErrors();

    expect(Dossier::query()->sole()->documentRequests()->sole()->allowsMultipleUploads())->toBeTrue();
});

test('a dossier without a template opens on the empty form', function (): void {
    $client = Client::factory()->create(['tenant_id' => $this->workspace['tenant']->id]);

    $response = storeDossierForCreateTest(['client_id' => $client->id, 'questionnaire_template_id' => ''])
        ->assertSessionHasNoErrors();

    $response->assertRedirect(workspaceRoute('workspaces.dossiers.builder', $this->workspace['tenant'], [
        'dossier' => Dossier::query()->sole(),
    ]));
});

test('nothing is created when any part is invalid', function (Closure $payload, string $error): void {
    storeDossierForCreateTest($payload())->assertSessionHasErrors($error);

    expect(Dossier::query()->count())->toBe(0)
        ->and(Client::query()->where('name', 'Jane')->count())->toBe(0);
})->with([
    'no client at all' => [fn (): array => [], 'client_id'],
    'both an existing and a new client' => [fn (): array => [
        'client_id' => Client::factory()->create(['tenant_id' => test()->workspace['tenant']->id])->id,
        'new_client' => ['name' => 'Jane', 'email' => 'jane@example.com'],
    ], 'client_id'],
    'an email this firm already uses' => [function (): array {
        Client::factory()->create(['tenant_id' => test()->workspace['tenant']->id, 'email' => 'jane@example.com']);

        return ['new_client' => ['name' => 'Jane', 'email' => 'jane@example.com']];
    }, 'new_client.email'],
    'another firm\'s template' => [fn (): array => [
        'new_client' => ['name' => 'Jane', 'email' => 'jane@example.com'],
        'questionnaire_template_id' => templateForCreateTest(Tenant::factory()->create())->id,
    ], 'questionnaire_template_id'],
]);

test('a read-only member can neither add a client nor a dossier this way', function (): void {
    $this->actingAs(workspaceMember($this->workspace['tenant'], Role::ReadOnly));

    storeDossierForCreateTest(['new_client' => ['name' => 'Jane', 'email' => 'jane@example.com']])->assertForbidden();

    expect(Client::query()->count())->toBe(0);
});

test('the create page offers this firms templates and never another firms', function (): void {
    $own = templateForCreateTest($this->workspace['tenant']);
    $foreign = templateForCreateTest(Tenant::factory()->create());

    $this->get(workspaceRoute('workspaces.dossiers.create', $this->workspace['tenant']))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('can_create_client', true)
            ->where('templates', fn ($templates): bool => $templates->firstWhere('id', $own->id)['items_count'] === 2
                && $templates->firstWhere('id', $foreign->id) === null));
});
