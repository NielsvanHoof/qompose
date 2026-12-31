<?php

declare(strict_types=1);

namespace App\Reporting\Data\Dashboard;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Firm-wide counts behind the dashboard queues and firm metrics.
 */
#[TypeScript]
final class DashboardMetricsData extends Data
{
    /**
     * @param  list<DashboardTrendPointData>  $weeklyThroughput
     */
    public function __construct(
        /** Also decides between the queues and the "no open dossiers" state. */
        public readonly int $openDossiers,
        public readonly int $needsReview,
        public readonly int $awaitingClient,
        public readonly int $overdue,
        /** Eight weekly buckets of documents received, oldest first. */
        public readonly array $weeklyThroughput,
    ) {}

    /**
     * Rebuild from the array shape stored in cache (mirrors toArray()).
     *
     * @param  array{
     *     open_dossiers: int,
     *     needs_review: int,
     *     awaiting_client: int,
     *     overdue: int,
     *     weekly_throughput: list<array{week_start: string, documents_received: int}>
     * }  $metrics
     */
    public static function fromArray(array $metrics): self
    {
        return new self(
            openDossiers: $metrics['open_dossiers'],
            needsReview: $metrics['needs_review'],
            awaitingClient: $metrics['awaiting_client'],
            overdue: $metrics['overdue'],
            weeklyThroughput: array_map(
                static fn (array $point): DashboardTrendPointData => new DashboardTrendPointData(
                    weekStart: $point['week_start'],
                    documentsReceived: $point['documents_received'],
                ),
                $metrics['weekly_throughput'],
            ),
        );
    }
}
