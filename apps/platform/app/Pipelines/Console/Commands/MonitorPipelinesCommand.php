<?php

declare(strict_types=1);

namespace App\Pipelines\Console\Commands;

use App\Pipelines\Enums\PipelineStatus;
use App\Pipelines\Models\Pipeline;
use App\Pipelines\Support\PipelineState;
use App\Tenancy\Models\Tenant;
use App\Tenancy\TenantContext;
use DateTimeInterface;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;

use function Laravel\Prompts\info;
use function sprintf;

#[Signature('pipelines:monitor {--stuck-after=30 : Minutes without activity before a queued or running pipeline is marked stuck} {--repeat-after=2 : Failed attempts considered repeatedly failing}')]
#[Description('Report and mark inactive application pipelines')]
final class MonitorPipelinesCommand extends Command
{
    public function handle(
        TenantContext $tenantContext,
        PipelineState $pipelineState,
    ): int {
        $stuckAfter = max(1, (int) $this->option('stuck-after'));
        $repeatAfter = max(1, (int) $this->option('repeat-after'));
        $cutoff = Date::now()->subMinutes($stuckAfter);

        // Cross-tenant aggregates — no need to enter idle firms.
        $activeQuery = Pipeline::queryWithoutTenantScope();
        $activeQuery->getQuery()->whereIn(
            'status',
            [PipelineStatus::Pending->value, PipelineStatus::Running->value],
        );
        $active = $activeQuery->toBase()->count();

        $failedQuery = Pipeline::queryWithoutTenantScope();
        $failedQuery->getQuery()
            ->where('status', PipelineStatus::Failed->value)
            ->where('attempt_number', '>=', $repeatAfter);
        $repeatedlyFailing = $failedQuery->toBase()->count();

        $markedStuck = 0;

        $this->stuckPipelinesByTenant($cutoff)->each(
            function (Collection $pipelines, int|string $tenantId) use (
                $tenantContext,
                $pipelineState,
                &$markedStuck,
            ): void {
                $tenant = Tenant::query()->find($tenantId);

                if (! $tenant instanceof Tenant) {
                    return;
                }

                $tenantContext->runForTenant($tenant, function () use (
                    $pipelines,
                    $pipelineState,
                    &$markedStuck,
                ): void {
                    foreach ($pipelines as $pipeline) {
                        $scoped = Pipeline::query()->find($pipeline->getKey());

                        // Re-read, because a worker may have picked the run up
                        // or finished it since the sweep selected it.
                        if (! $scoped instanceof Pipeline || $scoped->status !== $pipeline->status) {
                            continue;
                        }

                        $pipelineState->stuck(
                            $scoped,
                            $scoped->current_stage,
                            errorCode: 'pipeline_inactive',
                            errorMessage: $scoped->status === PipelineStatus::Pending
                                ? 'The run was queued but never started within the monitoring window.'
                                : 'No activity was recorded within the monitoring window.',
                        );
                        $markedStuck++;
                    }
                });
            },
        );

        info(sprintf(
            'Active: %d. Marked stuck: %d. Repeatedly failing: %d.',
            $active,
            $markedStuck,
            $repeatedlyFailing,
        ));

        // Console output goes nowhere in a container. Anything actionable has to
        // reach the log stream, where StuckPipelinesCheck also raises an alert.
        $context = [
            'active' => $active,
            'marked_stuck' => $markedStuck,
            'repeatedly_failing' => $repeatedlyFailing,
            'stuck_after_minutes' => $stuckAfter,
        ];

        if ($markedStuck > 0 || $repeatedlyFailing > 0) {
            Log::warning('Pipelines: monitor found pipelines needing attention.', $context);
        } else {
            Log::info('Pipelines: monitor found no stalled pipelines.', $context);
        }

        return self::SUCCESS;
    }

    /**
     * Open pipelines past the inactivity cutoff, keyed by tenant.
     *
     * Pending counts too: a run whose job was lost never starts, and nothing
     * else would notice it. A job that was only waiting in a long queue is not
     * harmed, because starting a step moves a stuck run back to running.
     *
     * groupBy() returns an Eloquent collection of Eloquent collections, which
     * has no writable type: Eloquent\Collection's template is bound to Model, so
     * it cannot hold collections, and Collection::TValue is not covariant, so the
     * groups are not base collections either. toBase() makes the outer one
     * genuinely base; the groups stay Eloquent collections, which is what they
     * are — do not "tidy" the inner type to Collection, it will not type-check.
     *
     * @return Collection<int|string, EloquentCollection<int, Pipeline>>
     */
    private function stuckPipelinesByTenant(DateTimeInterface $cutoff): Collection
    {
        $stuckQuery = Pipeline::queryWithoutTenantScope();
        $stuckQuery->getQuery()
            ->where(function (Builder $query) use ($cutoff): void {
                $query
                    ->where(function (Builder $query) use ($cutoff): void {
                        $query
                            ->where('status', PipelineStatus::Running->value)
                            ->where(function (Builder $query) use ($cutoff): void {
                                $query
                                    ->where('last_activity_at', '<=', $cutoff)
                                    ->orWhere(function (Builder $query) use ($cutoff): void {
                                        $query
                                            ->whereNull('last_activity_at')
                                            ->where('started_at', '<=', $cutoff);
                                    });
                            });
                    })
                    // A retry goes back to pending and stamps last_activity_at;
                    // a first attempt only has created_at.
                    ->orWhere(function (Builder $query) use ($cutoff): void {
                        $query
                            ->where('status', PipelineStatus::Pending->value)
                            ->where('created_at', '<=', $cutoff)
                            ->where(function (Builder $query) use ($cutoff): void {
                                $query
                                    ->whereNull('last_activity_at')
                                    ->orWhere('last_activity_at', '<=', $cutoff);
                            });
                    });
            });

        return $stuckQuery->get()->groupBy('tenant_id')->toBase();
    }
}
