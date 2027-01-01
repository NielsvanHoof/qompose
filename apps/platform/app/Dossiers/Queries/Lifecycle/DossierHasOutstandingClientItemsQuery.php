<?php

declare(strict_types=1);

namespace App\Dossiers\Queries\Lifecycle;

use App\Dossiers\Actions\DocumentRequests\ResolveApplicableDocumentRequestsAction;
use App\Dossiers\Models\DocumentRequest;
use App\Dossiers\Models\Dossier;
use Illuminate\Support\Collection;

/**
 * True when the dossier still has questionnaire items awaiting client input.
 *
 * Hidden and unanswered optional fields are excluded.
 */
final readonly class DossierHasOutstandingClientItemsQuery
{
    public function __construct(
        private ResolveApplicableDocumentRequestsAction $resolveApplicableDocumentRequests,
    ) {}

    public function handle(Dossier $dossier): bool
    {
        $documentRequests = DocumentRequest::query()
            ->whereBelongsTo($dossier)
            ->oldest('sort_order')
            ->oldest('id')
            ->get();

        return $this->hasOutstandingItems($documentRequests);
    }

    /**
     * The same check for a list of dossiers, in one query.
     *
     * @param  list<int>  $dossierIds
     * @return list<int> The ids that still have outstanding items.
     */
    public function handleMany(array $dossierIds): array
    {
        if ($dossierIds === []) {
            return [];
        }

        $query = DocumentRequest::query()->oldest('sort_order')->oldest('id');
        $query->getQuery()->whereIn('dossier_id', $dossierIds);

        $outstandingIds = [];

        foreach ($query->get()->groupBy('dossier_id') as $dossierId => $documentRequests) {
            if ($this->hasOutstandingItems($documentRequests)) {
                $outstandingIds[] = (int) $dossierId;
            }
        }

        return $outstandingIds;
    }

    /**
     * @param  Collection<int, DocumentRequest>  $documentRequests
     */
    private function hasOutstandingItems(Collection $documentRequests): bool
    {
        return $this->resolveApplicableDocumentRequests
            ->handle($documentRequests)
            ->contains(
                fn (DocumentRequest $documentRequest): bool => $documentRequest->status->isAwaitingClient(),
            );
    }
}
