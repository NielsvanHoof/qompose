<?php

declare(strict_types=1);

namespace App\Reporting\Queries\Dashboard;

use App\Pipelines\Enums\PipelineStatus;
use App\Pipelines\Models\Pipeline;
use App\Reporting\Data\Dashboard\DashboardProcessingHealthData;
use App\Tenancy\Models\Tenant;

/**
 * OCR, transcription and export runs that stopped needing a machine and started
 * needing a person.
 *
 * Never memoised: Pipeline does not use InvalidatesTenantCaches, so a cached
 * count would keep reporting a failure after someone retried it. Adding the
 * trait instead would be worse — pipelines write several times per run, and
 * each write would evict the expensive aggregate metrics the cache exists for.
 */
final readonly class FetchDashboardProcessingHealthQuery
{
    public function handle(Tenant $tenant): DashboardProcessingHealthData
    {
        return new DashboardProcessingHealthData(
            failed: $this->countByStatus($tenant, PipelineStatus::Failed),
            stuck: $this->countByStatus($tenant, PipelineStatus::Stuck),
        );
    }

    private function countByStatus(Tenant $tenant, PipelineStatus $status): int
    {
        return Pipeline::query()
            ->whereBelongsTo($tenant)
            ->where('status', $status)
            ->toBase()
            ->count();
    }
}
