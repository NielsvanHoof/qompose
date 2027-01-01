<?php

declare(strict_types=1);

use App\Pipelines\Enums\PipelineStatus;
use App\Pipelines\Models\Pipeline;
use App\Reporting\Queries\Dashboard\FetchDashboardProcessingHealthQuery;
use App\Tenancy\Enums\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

covers(FetchDashboardProcessingHealthQuery::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function processingHealth(object $tenant): object
{
    return resolve(FetchDashboardProcessingHealthQuery::class)->handle($tenant);
}

test('only runs that need a human are counted', function (): void {
    ['tenant' => $tenant] = provisionWorkspace();

    Pipeline::factory()->create(['tenant_id' => $tenant->id, 'status' => PipelineStatus::Failed]);
    Pipeline::factory()->create(['tenant_id' => $tenant->id, 'status' => PipelineStatus::Failed]);
    Pipeline::factory()->create(['tenant_id' => $tenant->id, 'status' => PipelineStatus::Stuck]);
    Pipeline::factory()->create(['tenant_id' => $tenant->id, 'status' => PipelineStatus::Completed]);
    Pipeline::factory()->create(['tenant_id' => $tenant->id, 'status' => PipelineStatus::Running]);
    Pipeline::factory()->create(['tenant_id' => $tenant->id, 'status' => PipelineStatus::Cancelled]);

    $health = processingHealth($tenant);

    expect($health->failed)->toBe(2)
        ->and($health->stuck)->toBe(1);
});

test('a healthy workspace reports nothing', function (): void {
    ['tenant' => $tenant] = provisionWorkspace();

    Pipeline::factory()->create(['tenant_id' => $tenant->id, 'status' => PipelineStatus::Completed]);

    $health = processingHealth($tenant);

    expect($health->failed)->toBe(0)
        ->and($health->stuck)->toBe(0);
});

test('another firms failures stay invisible', function (): void {
    ['tenant' => $tenant] = provisionWorkspace();

    ['tenant' => $foreignTenant] = provisionWorkspace('Other firm');
    actingInWorkspace($foreignTenant);
    Pipeline::factory()->create(['tenant_id' => $foreignTenant->id, 'status' => PipelineStatus::Failed]);

    actingInWorkspace($tenant);

    expect(processingHealth($tenant)->failed)->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Permission gating
|--------------------------------------------------------------------------
|
| The prop is withheld server-side, not merely hidden in the UI: a member
| without pipelines.view never receives processing data at all.
|
*/

test('a member who may view pipelines is offered the deferred prop', function (): void {
    ['owner' => $owner, 'tenant' => $tenant] = provisionWorkspace();

    Pipeline::factory()->create(['tenant_id' => $tenant->id, 'status' => PipelineStatus::Failed]);

    actingInWorkspace($tenant);

    $this->actingAs($owner)
        ->get(workspaceRoute('workspaces.dashboard', $tenant))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('can_view_processing_health', true)
            ->loadDeferredProps('signals', fn (Assert $deferred): Assert => $deferred
                ->where('processing_health.failed', 1)));
});

test('a member without pipelines access never receives processing data', function (): void {
    ['tenant' => $tenant] = provisionWorkspace();
    $readOnly = workspaceMember($tenant, Role::ReadOnly);

    Pipeline::factory()->create(['tenant_id' => $tenant->id, 'status' => PipelineStatus::Failed]);

    actingInWorkspace($tenant);

    $this->actingAs($readOnly)
        ->get(workspaceRoute('workspaces.dashboard', $tenant))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('can_view_processing_health', false)
            ->loadDeferredProps('signals', fn (Assert $deferred): Assert => $deferred
                ->missing('processing_health')));
});
