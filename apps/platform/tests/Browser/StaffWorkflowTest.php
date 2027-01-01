<?php

declare(strict_types=1);

use App\ClientPortal\Notifications\Outreach\ClientPortalInviteNotification;
use App\ClientPortal\Notifications\Outreach\ClientPortalReminderNotification;
use App\Clients\Models\Client;
use App\Dossiers\Enums\DocumentRequestStatus;
use App\Dossiers\Enums\DossierStatus;
use App\Dossiers\Models\DocumentRequest;
use App\Dossiers\Models\Dossier;
use App\Questionnaires\Models\QuestionnaireTemplate;
use App\Questionnaires\Models\QuestionnaireTemplateItem;
use Illuminate\Support\Facades\Notification;

test('staff log in and land on their dashboard', function (): void {
    ['owner' => $owner, 'tenant' => $tenant] = provisionWorkspace();
    Dossier::factory()->create([
        'tenant_id' => $tenant->id,
        'client_id' => Client::factory()->create(['tenant_id' => $tenant->id])->id,
    ]);

    visit(route('login'))
        ->fill('email', $owner->email)
        ->fill('password', 'password')
        ->press('Log in')
        ->assertSeeIn('h1:visible', 'Dashboard')
        ->assertUrlIs(workspaceRoute('workspaces.dashboard', $tenant))
        ->assertSee('Client follow-up')
        ->assertNoJavaScriptErrors();
});

test('staff create a dossier with a new client and a template, then send it', function (): void {
    Notification::fake();

    ['owner' => $owner, 'tenant' => $tenant] = provisionWorkspace();
    Client::factory()->create(['tenant_id' => $tenant->id]);
    $template = QuestionnaireTemplate::factory()->create(['tenant_id' => $tenant->id, 'name' => 'VAT return']);
    QuestionnaireTemplateItem::factory()->create(['questionnaire_template_id' => $template->id]);

    $this->actingAs($owner);

    visit(workspaceRoute('workspaces.dossiers.create', $tenant))
        ->press('Add a new client')
        ->fill('#new_client_name', 'Jane Client')
        ->fill('#new_client_email', 'jane@example.com')
        ->click('#questionnaire_template_id')
        ->click('[role=option]:has-text("VAT return")')
        ->press('Create dossier')
        ->assertSeeIn('h1:visible', 'VAT return')
        ->assertSee('Ready to send')
        ->press('Send to client')
        ->press('Send email')
        ->assertSee('Waiting for Jane Client')
        ->assertNoJavaScriptErrors();

    expect(Dossier::query()->sole()->client?->email)->toBe('jane@example.com');
    Notification::assertSentOnDemand(ClientPortalInviteNotification::class);
});

test('a copied link is on screen right away', function (): void {
    Notification::fake();

    ['owner' => $owner, 'tenant' => $tenant] = provisionWorkspace();
    $dossier = Dossier::factory()->create([
        'tenant_id' => $tenant->id,
        'client_id' => Client::factory()->create(['tenant_id' => $tenant->id])->id,
        'status' => DossierStatus::Draft,
    ]);
    DocumentRequest::factory()->create([
        'tenant_id' => $tenant->id,
        'dossier_id' => $dossier->id,
        'status' => DocumentRequestStatus::Pending,
    ]);

    $this->actingAs($owner);

    visit(workspaceRoute('workspaces.dossiers.show', $tenant, ['dossier' => $dossier]))
        ->press('Send to client')
        ->press('Copy a link instead')
        ->assertSee('/portal/access/')
        ->assertNoJavaScriptErrors();

    Notification::assertNothingSent();
});

test('staff narrow the dossier list with a tab and a filter', function (): void {
    ['owner' => $owner, 'tenant' => $tenant] = provisionWorkspace();

    foreach (['Jane' => DossierStatus::Draft, 'Piet' => DossierStatus::Draft, 'Kees' => DossierStatus::Completed] as $name => $status) {
        Dossier::factory()->create([
            'tenant_id' => $tenant->id,
            'client_id' => Client::factory()->create(['tenant_id' => $tenant->id, 'name' => $name])->id,
            'title' => "Accounts {$name}",
            'status' => $status,
        ]);
    }

    $this->actingAs($owner);

    visit(workspaceRoute('workspaces.dossiers.index', $tenant))
        ->assertSee('3 dossiers')
        ->press('Open')
        ->assertSee('2 dossiers')
        ->assertDontSee('Accounts Kees')
        ->press('Filters')
        ->fill('#index-filter-client', 'Jane')
        ->assertSee('1 dossier')
        ->assertDontSee('Accounts Piet')
        ->press('Clear filters')
        ->assertSee('2 dossiers')
        ->assertNoJavaScriptErrors();
});

test('staff remind a quiet client from the dashboard', function (): void {
    Notification::fake();

    ['owner' => $owner, 'tenant' => $tenant] = provisionWorkspace();
    $client = Client::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Jane Client']);
    $dossier = Dossier::factory()->create([
        'tenant_id' => $tenant->id,
        'client_id' => $client->id,
        'status' => DossierStatus::AwaitingClient,
        'last_client_opened_at' => now()->subDays(20),
    ]);
    DocumentRequest::factory()->create([
        'tenant_id' => $tenant->id,
        'dossier_id' => $dossier->id,
        'status' => DocumentRequestStatus::Pending,
    ]);

    $this->actingAs($owner);

    visit(workspaceRoute('workspaces.dashboard', $tenant))
        ->click('[aria-label="Remind Jane Client"]')
        ->fill('message', 'Could you send the last statement?')
        ->press('Send reminder')
        ->assertSee('Contacted today')
        ->assertUrlIs(workspaceRoute('workspaces.dashboard', $tenant))
        ->assertNoJavaScriptErrors();

    Notification::assertSentOnDemandTimes(ClientPortalReminderNotification::class, 1);
});
