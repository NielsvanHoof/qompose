<?php

declare(strict_types=1);

namespace App\Reporting\Queries\Dashboard;

use App\Accounts\Models\User;
use App\Dossiers\Enums\DocumentRequestStatus;
use App\Dossiers\Enums\DossierPermission;
use App\Dossiers\Enums\DossierStatus;
use App\Dossiers\Models\Dossier;
use App\Pipelines\Models\Pipeline;
use App\Reporting\Data\Dashboard\DashboardMetricsData;
use App\Reporting\Support\Dashboard\WorkspaceDashboardCache;
use App\Tenancy\Models\Tenant;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

final readonly class FetchWorkspaceDashboardQuery
{
    public function __construct(
        private FetchDashboardMyWorkQuery $fetchMyWork,
        private FetchDashboardFollowUpSignalsQuery $fetchFollowUpSignals,
        private FetchDashboardProcessingHealthQuery $fetchProcessingHealth,
        private FetchDashboardTrendQuery $fetchTrend,
    ) {}

    /**
     * Page payload, as an array rather than a DTO because Inertia::defer()
     * values cannot live inside a spatie Data object.
     *
     * Two tiers, chosen by who can invalidate the data rather than by cost: the
     * tenant-wide aggregates are memoised, and everything per-user or
     * fast-moving is deferred so it lands after paint.
     *
     * @return array<string, mixed>
     */
    public function handle(Request $request, Tenant $tenant): array
    {
        $user = $request->user();
        $canSendReminders = $user instanceof User
            && $user->hasTenantPermission(DossierPermission::SendReminder, $tenant);
        $canViewProcessingHealth = Gate::allows('viewAny', Pipeline::class);

        return [
            'metrics' => WorkspaceDashboardCache::rememberMetrics(
                $tenant->id,
                fn (): DashboardMetricsData => $this->getMetrics($tenant),
            )->toArray(),
            'can_view_processing_health' => $canViewProcessingHealth,

            // Scoped to responsible_user_id, so deliberately outside
            // WorkspaceDashboardCache — that key has no user segment.
            'my_work' => $user instanceof User
                ? Inertia::defer(
                    fn (): array => $this->fetchMyWork->handle($tenant, $user)->toArray(),
                    'personal',
                )
                : null,

            'follow_up_signals' => Inertia::defer(
                fn (): array => $this->fetchFollowUpSignals->handle($tenant, $canSendReminders)->toArray(),
                'signals',
            ),

            // Gated server-side: without pipelines.view the prop never exists.
            'processing_health' => $canViewProcessingHealth
                ? Inertia::defer(
                    fn (): array => $this->fetchProcessingHealth->handle($tenant)->toArray(),
                    'signals',
                )
                : null,
        ];
    }

    public function getMetrics(Tenant $tenant): DashboardMetricsData
    {
        $awaitingClientQuery = Dossier::query()
            ->whereBelongsTo($tenant)
            ->whereHas('documentRequests', function (Builder $documentRequestQuery): void {
                $documentRequestQuery->getQuery()->whereIn(
                    'status',
                    DocumentRequestStatus::awaitingClientValues(),
                );
            });
        $awaitingClientQuery->getQuery()->whereNotIn('status', DossierStatus::lockedValues());

        $needsReviewQuery = Dossier::query()
            ->whereBelongsTo($tenant)
            ->whereHas('documentRequests', fn (Builder $documentRequestQuery) => $documentRequestQuery
                ->getQuery()
                ->where('status', DocumentRequestStatus::Submitted->value));
        $needsReviewQuery->getQuery()->whereNotIn('status', DossierStatus::lockedValues());
        $overdueQuery = clone $awaitingClientQuery;
        $overdueQuery->getQuery()
            ->whereNotNull('due_date')
            ->where('due_date', '<', today()->toDateString());

        $openDossiersQuery = Dossier::query()->whereBelongsTo($tenant);
        $openDossiersQuery->getQuery()->whereNotIn('status', DossierStatus::lockedValues());

        return new DashboardMetricsData(
            openDossiers: $openDossiersQuery->toBase()->count(),
            needsReview: $needsReviewQuery->toBase()->count(),
            awaitingClient: (clone $awaitingClientQuery)->toBase()->count(),
            overdue: $overdueQuery->toBase()->count(),
            weeklyThroughput: $this->fetchTrend->handle($tenant),
        );
    }
}
