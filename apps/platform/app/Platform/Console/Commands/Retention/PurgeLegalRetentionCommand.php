<?php

declare(strict_types=1);

namespace App\Platform\Console\Commands\Retention;

use App\Clients\Models\Client;
use App\Dossiers\Models\Dossier;
use App\Platform\Actions\Retention\DeletePendingFilesAction;
use App\Platform\Actions\Retention\PurgeExpiredClientAction;
use App\Platform\Actions\Retention\PurgeExpiredDossierAction;
use App\Platform\Models\PendingFileDeletion;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Queries\Settings\ResolveTenantSettingsQuery;
use App\Tenancy\TenantContext;
use Carbon\CarbonInterface;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

use function Laravel\Prompts\info;
use function sprintf;

#[Signature('retention:purge-legal {--limit=50 : Maximum records to purge per model type and tenant}')]
#[Description('Permanently purge archived clients and dossiers past the legal retention period')]
final class PurgeLegalRetentionCommand extends Command
{
    public function handle(
        TenantContext $tenantContext,
        PurgeExpiredDossierAction $purgeExpiredDossier,
        PurgeExpiredClientAction $purgeExpiredClient,
        ResolveTenantSettingsQuery $resolveTenantSettings,
        DeletePendingFilesAction $deletePendingFiles,
    ): int {
        $limit = max(1, (int) $this->option('limit'));
        $tenantsProcessed = 0;
        $dossierSummary = [
            'purged' => 0,
            'activity_rows_deleted' => 0,
            'failed' => 0,
        ];
        $fileSummary = ['deleted' => 0, 'failed' => 0];
        $clientSummary = [
            'purged' => 0,
            'activity_rows_deleted' => 0,
            'failed' => 0,
        ];

        Tenant::query()->each(function (Tenant $tenant) use (
            $tenantContext,
            $purgeExpiredDossier,
            $purgeExpiredClient,
            $resolveTenantSettings,
            $deletePendingFiles,
            $limit,
            &$dossierSummary,
            &$fileSummary,
            &$clientSummary,
            &$tenantsProcessed,
        ): void {
            // Resolved per firm: retention is the firm's own decision, so one
            // sweep runs against as many cutoffs as there are firms.
            $cutoff = now()->subDays($resolveTenantSettings->retentionArchivedDays($tenant));
            $tenantsProcessed++;

            $tenantContext->runForTenant($tenant, function () use (
                $purgeExpiredDossier,
                $purgeExpiredClient,
                $deletePendingFiles,
                $cutoff,
                $limit,
                &$dossierSummary,
                &$fileSummary,
                &$clientSummary,
            ): void {
                // Files an earlier run could not remove, before adding new ones.
                $pendingFilesQuery = PendingFileDeletion::query();
                $pendingFilesQuery->getQuery()->orderBy('id')->limit($limit);
                $retriedFiles = $deletePendingFiles->handle($pendingFilesQuery->get());
                $tenantDossierSummary = $this->purgeDossiers($purgeExpiredDossier, $cutoff, $limit);
                $tenantClientSummary = $this->purgeClients($purgeExpiredClient, $cutoff, $limit);

                $dossierSummary['purged'] += $tenantDossierSummary['purged'];
                $dossierSummary['activity_rows_deleted'] += $tenantDossierSummary['activity_rows_deleted'];
                $fileSummary['deleted'] += $retriedFiles['deleted'] + $tenantDossierSummary['files_deleted'] + $tenantClientSummary['files_deleted'];
                $fileSummary['failed'] += $retriedFiles['failed'] + $tenantDossierSummary['files_failed'] + $tenantClientSummary['files_failed'];
                $dossierSummary['failed'] += $tenantDossierSummary['failed'];
                $clientSummary['purged'] += $tenantClientSummary['purged'];
                $clientSummary['activity_rows_deleted'] += $tenantClientSummary['activity_rows_deleted'];
                $clientSummary['failed'] += $tenantClientSummary['failed'];
            });
        });

        $recordsFailed = $dossierSummary['failed'] + $clientSummary['failed'];

        Log::info('Legal retention purge completed.', [
            // No single cutoff to report any more — each firm has its own.
            'tenants_processed' => $tenantsProcessed,
            'dossiers_purged' => $dossierSummary['purged'],
            'clients_purged' => $clientSummary['purged'],
            'activity_rows_deleted' => $dossierSummary['activity_rows_deleted'] + $clientSummary['activity_rows_deleted'],
            'files_deleted' => $fileSummary['deleted'],
            'files_failed' => $fileSummary['failed'],
            'records_failed' => $recordsFailed,
        ]);

        info(sprintf(
            'Purged %d dossier(s), %d client(s), deleted %d activity row(s) and %d file(s).',
            $dossierSummary['purged'],
            $clientSummary['purged'],
            $dossierSummary['activity_rows_deleted'] + $clientSummary['activity_rows_deleted'],
            $fileSummary['deleted'],
        ));

        // Every failure is already reported and is retried by the next run; the
        // exit code is what stops the schedule recording this one as clean.
        return $recordsFailed + $fileSummary['failed'] === 0
            ? self::SUCCESS
            : self::FAILURE;
    }

    /**
     * @return array{purged: int, activity_rows_deleted: int, files_deleted: int, files_failed: int, failed: int}
     */
    private function purgeDossiers(PurgeExpiredDossierAction $purgeExpiredDossier, CarbonInterface $cutoff, int $limit): array
    {
        $summary = [
            'purged' => 0,
            'activity_rows_deleted' => 0,
            'files_deleted' => 0,
            'files_failed' => 0,
            'failed' => 0,
        ];

        $dossiersQuery = Dossier::onlyTrashed()
            ->where('deleted_at', '<=', $cutoff);
        $dossiersQuery->getQuery()->orderBy('id')->limit($limit);
        $dossiers = $dossiersQuery->get();

        foreach ($dossiers as $dossier) {
            try {
                $result = $purgeExpiredDossier->handle($dossier);
            } catch (Throwable) {
                // The action has reported and logged it. Carry on, so one
                // dossier cannot stop the purge for the firms after it.
                $summary['failed']++;

                continue;
            }

            if (! $result['purged']) {
                continue;
            }

            $summary['purged']++;
            $summary['activity_rows_deleted'] += $result['activity_rows_deleted'];
            $summary['files_deleted'] += $result['files_deleted'];
            $summary['files_failed'] += $result['files_failed'];
        }

        return $summary;
    }

    /**
     * @return array{purged: int, activity_rows_deleted: int, files_deleted: int, files_failed: int, failed: int}
     */
    private function purgeClients(PurgeExpiredClientAction $purgeExpiredClient, CarbonInterface $cutoff, int $limit): array
    {
        $summary = [
            'purged' => 0,
            'activity_rows_deleted' => 0,
            'files_deleted' => 0,
            'files_failed' => 0,
            'failed' => 0,
        ];

        // Soft-deleted dossiers still block purge; toBase() subquery includes them.
        $clientsQuery = Client::onlyTrashed()
            ->where('deleted_at', '<=', $cutoff);
        $clientsQuery->getQuery()
            ->whereNotIn('id', Dossier::withTrashed()->toBase()->select('client_id'))
            ->orderBy('id')
            ->limit($limit);
        $clients = $clientsQuery->get();

        foreach ($clients as $client) {
            try {
                $result = $purgeExpiredClient->handle($client);
            } catch (Throwable $exception) {
                report($exception);
                $summary['failed']++;

                continue;
            }

            if (! $result['purged']) {
                continue;
            }

            $summary['purged']++;
            $summary['activity_rows_deleted'] += $result['activity_rows_deleted'];
            $summary['files_deleted'] += $result['files_deleted'];
            $summary['files_failed'] += $result['files_failed'];
        }

        return $summary;
    }
}
