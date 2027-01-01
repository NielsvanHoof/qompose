<?php

declare(strict_types=1);

use App\Clients\Models\Client;
use App\Dossiers\Models\DocumentRequest;
use App\Dossiers\Models\Dossier;

/*
 * Feature tests check the props a page receives and Vitest mocks Inertia, so
 * neither notices a page that crashes while rendering.
 */
test('staff pages render without a JavaScript error', function (string $route, string $heading): void {
    ['owner' => $owner, 'tenant' => $tenant] = provisionWorkspace();
    $client = Client::factory()->create(['tenant_id' => $tenant->id]);
    $dossier = Dossier::factory()->create(['tenant_id' => $tenant->id, 'client_id' => $client->id]);
    DocumentRequest::factory()->create(['tenant_id' => $tenant->id, 'dossier_id' => $dossier->id]);

    $this->actingAs($owner);

    visit(workspaceRoute($route, $tenant))
        ->assertSeeIn('h1:visible', $heading)
        ->assertNoJavaScriptErrors();
})->with([
    'dashboard' => ['workspaces.dashboard', 'Dashboard'],
    'dossiers' => ['workspaces.dossiers.index', 'Dossiers'],
    'archived dossiers' => ['workspaces.dossiers.archived', 'Archived dossiers'],
    'clients' => ['workspaces.clients.index', 'Clients'],
    'archived clients' => ['workspaces.clients.archived', 'Archived clients'],
    'templates' => ['workspaces.templates.index', 'Templates'],
    'media library' => ['workspaces.media.index', 'Media Library'],
    'activity' => ['workspaces.activity.index', 'Activity'],
    'pipelines' => ['workspaces.pipelines.index', 'Pipelines'],
    'members' => ['workspaces.members.index', 'Members'],
    'roles' => ['workspaces.roles.index', 'Roles'],
    'data subject requests' => ['workspaces.data-subject-requests.index', 'Privacy requests'],
    'settings' => ['workspaces.settings.index', 'Admin'],
]);

test('dossier pages render without a JavaScript error', function (string $route): void {
    ['owner' => $owner, 'tenant' => $tenant] = provisionWorkspace();
    $client = Client::factory()->create(['tenant_id' => $tenant->id]);
    $dossier = Dossier::factory()->create([
        'tenant_id' => $tenant->id,
        'client_id' => $client->id,
        'title' => 'Annual accounts',
    ]);
    DocumentRequest::factory()->create(['tenant_id' => $tenant->id, 'dossier_id' => $dossier->id]);

    $this->actingAs($owner);

    visit(workspaceRoute($route, $tenant, ['dossier' => $dossier]))
        ->assertSee('Annual accounts')
        ->assertNoJavaScriptErrors();
})->with([
    'overview' => 'workspaces.dossiers.show',
    'builder' => 'workspaces.dossiers.builder',
    'review' => 'workspaces.dossiers.review',
    'edit' => 'workspaces.dossiers.edit',
]);
