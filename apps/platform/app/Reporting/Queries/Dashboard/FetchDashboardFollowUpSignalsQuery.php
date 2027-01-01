<?php

declare(strict_types=1);

namespace App\Reporting\Queries\Dashboard;

use App\ClientPortal\Models\ClientAccessGrant;
use App\Clients\Models\Client;
use App\Dossiers\Enums\DocumentRequestStatus;
use App\Dossiers\Enums\DossierStatus;
use App\Dossiers\Models\Dossier;
use App\Dossiers\Queries\Lifecycle\DossierHasOutstandingClientItemsQuery;
use App\Reporting\Data\Dashboard\DashboardFollowUpItemData;
use App\Reporting\Data\Dashboard\DashboardFollowUpSignalsData;
use App\Tenancy\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as BaseBuilder;
use Illuminate\Support\Facades\Config;

use function count;
use function in_array;

/**
 * Where the client side of the workflow has stalled.
 *
 * Never memoised: RecordClientPortalAccessAction writes last_client_opened_at
 * with a base-query update, bypassing model events, so a cached copy would keep
 * flagging a client who has already opened their link. Deferred and live means
 * these are always current.
 */
final readonly class FetchDashboardFollowUpSignalsQuery
{
    /** Rows shown per group; the group count carries the rest. */
    private const int GROUP_LIMIT = 5;

    public function __construct(
        private DossierHasOutstandingClientItemsQuery $dossierHasOutstandingClientItems,
    ) {}

    public function handle(Tenant $tenant, bool $canSendReminders = false): DashboardFollowUpSignalsData
    {
        $neverOpened = $this->neverOpened($tenant);
        $goneQuiet = $this->goneQuiet($tenant);
        $expiringLinks = $this->expiringLinks($tenant);

        $remindableIds = $canSendReminders
            ? $this->dossierHasOutstandingClientItems->handleMany(array_values(array_unique(array_map(
                static fn (array $row): int => $row['dossier']->id,
                [...$neverOpened, ...$goneQuiet, ...$expiringLinks],
            ))))
            : [];

        $neverOpened = $this->toItems($neverOpened, $remindableIds);
        $goneQuiet = $this->toItems($goneQuiet, $remindableIds);
        $expiringLinks = $this->toItems($expiringLinks, $remindableIds);

        return new DashboardFollowUpSignalsData(
            neverOpened: $neverOpened,
            goneQuiet: $goneQuiet,
            expiringLinks: $expiringLinks,
            totalCount: count($neverOpened) + count($goneQuiet) + count($expiringLinks),
        );
    }

    /**
     * Invited, but the portal link has never been opened.
     *
     * @return list<array{dossier: Dossier, since: CarbonImmutable|null, days: int|null}>
     */
    private function neverOpened(Tenant $tenant): array
    {
        $threshold = now()->subDays(Config::integer('portal.follow_up.never_opened_days'));

        $query = $this->openDossierQuery($tenant)->with(['client:id,name']);

        $query->getQuery()
            ->whereNotNull('last_client_message_sent_at')
            ->whereNull('last_client_opened_at')
            ->where('last_client_message_sent_at', '<=', $threshold)
            // Longest-waiting client first.
            ->oldest('last_client_message_sent_at')
            ->limit(self::GROUP_LIMIT);

        return $this->mapDossiers($query, 'last_client_message_sent_at');
    }

    /**
     * Opened once, then nothing — while documents are still outstanding.
     *
     * @return list<array{dossier: Dossier, since: CarbonImmutable|null, days: int|null}>
     */
    private function goneQuiet(Tenant $tenant): array
    {
        $threshold = now()->subDays(Config::integer('portal.follow_up.stale_activity_days'));

        $query = $this->openDossierQuery($tenant)
            ->with(['client:id,name'])
            ->whereHas('documentRequests', fn (QueryBuilder $documentRequestQuery) => $documentRequestQuery
                ->getQuery()
                ->whereIn('status', DocumentRequestStatus::awaitingClientValues()));

        $query->getQuery()
            ->whereNotNull('last_client_opened_at')
            ->where('last_client_opened_at', '<=', $threshold)
            // Quietest client first.
            ->oldest('last_client_opened_at')
            ->limit(self::GROUP_LIMIT);

        return $this->mapDossiers($query, 'last_client_opened_at');
    }

    /**
     * Live grants about to lapse, so staff can reissue before the client is
     * locked out. Issuing a link does not revoke older ones, so a grant only
     * counts when no other live grant for the dossier outlasts it.
     *
     * @return list<array{dossier: Dossier, since: CarbonImmutable|null, days: int|null}>
     */
    private function expiringLinks(Tenant $tenant): array
    {
        $horizon = now()->addDays(Config::integer('portal.follow_up.expiring_link_days'));

        $query = ClientAccessGrant::query()
            ->whereBelongsTo($tenant)
            // Also drops grants whose dossier was soft-deleted.
            ->whereHas('dossier', function (QueryBuilder $dossierQuery): void {
                $dossierQuery->getQuery()->whereNotIn('status', DossierStatus::lockedValues());
            })
            ->with(['dossier:id,title,client_id,last_client_message_sent_at', 'dossier.client:id,name']);

        $query->getQuery()
            ->whereNull('revoked_at')
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now(), $horizon])
            ->whereNotExists(function (BaseBuilder $laterGrant): void {
                $laterGrant->from('client_access_grants', 'later_grants')
                    ->whereColumn('later_grants.dossier_id', 'client_access_grants.dossier_id')
                    ->whereColumn('later_grants.expires_at', '>', 'client_access_grants.expires_at')
                    ->whereNull('later_grants.revoked_at');
            })
            // Soonest to lapse first.
            ->oldest('expires_at')
            ->limit(self::GROUP_LIMIT);

        $rows = [];

        foreach ($query->get() as $grant) {
            $dossier = $grant->dossier;

            if (! $dossier instanceof Dossier) {
                continue;
            }

            $expiresAt = $grant->expires_at;

            $rows[] = [
                'dossier' => $dossier,
                'since' => $expiresAt,
                // Days *until* expiry, so the UI can say "expires in 2 days".
                'days' => $expiresAt === null ? null : (int) today()->diffInDays($expiresAt, false),
            ];
        }

        return $rows;
    }

    /**
     * Open, non-locked dossiers for this tenant. Fresh builder per call so the
     * three groups cannot share predicates.
     *
     * @return Builder<Dossier>
     */
    private function openDossierQuery(Tenant $tenant): Builder
    {
        $query = Dossier::query()->whereBelongsTo($tenant);

        $query->getQuery()->whereNotIn('status', DossierStatus::lockedValues());

        return $query;
    }

    /**
     * @param  Builder<Dossier>  $query
     * @param  'last_client_message_sent_at'|'last_client_opened_at'  $sinceColumn
     * @return list<array{dossier: Dossier, since: CarbonImmutable|null, days: int|null}>
     */
    private function mapDossiers(Builder $query, string $sinceColumn): array
    {
        $rows = [];

        $columns = ['id', 'client_id', 'title', 'last_client_message_sent_at', 'last_client_opened_at'];

        foreach ($query->get($columns) as $dossier) {
            $since = $dossier->{$sinceColumn};

            $rows[] = [
                'dossier' => $dossier,
                'since' => $since,
                // Positive: how long the client has been silent.
                'days' => $since === null ? null : (int) $since->diffInDays(now()),
            ];
        }

        return $rows;
    }

    /**
     * @param  list<array{dossier: Dossier, since: CarbonImmutable|null, days: int|null}>  $rows
     * @param  list<int>  $remindableIds
     * @return list<DashboardFollowUpItemData>
     */
    private function toItems(array $rows, array $remindableIds): array
    {
        return array_map(static function (array $row) use ($remindableIds): DashboardFollowUpItemData {
            $dossier = $row['dossier'];
            $client = $dossier->client;

            return new DashboardFollowUpItemData(
                id: $dossier->id,
                title: $dossier->title,
                clientName: $client instanceof Client ? $client->name : '',
                since: $row['since']?->toIso8601String(),
                days: $row['days'],
                canRemind: in_array($dossier->id, $remindableIds, true),
                contactedToday: $dossier->last_client_message_sent_at?->isToday() ?? false,
            );
        }, $rows);
    }
}
