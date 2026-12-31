<?php

declare(strict_types=1);

namespace App\Platform\Console\Commands\Retention;

use App\Platform\Actions\DataSubject\DetachDataSubjectArchivesAction;
use App\Platform\Actions\Retention\DeletePendingFilesAction;
use App\Platform\Models\DataSubjectRequest;
use App\Tenancy\Models\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\info;
use function sprintf;

/**
 * Remove data-subject export archives past their download window.
 *
 * The request itself stays: it is the firm's record of what was asked and when
 * it was answered. Only the copy of the person's data goes.
 */
#[Signature('retention:prune-data-subject-exports {--limit=500 : Maximum archives to prune per tenant}')]
#[Description('Delete expired data-subject export archives')]
final class PruneDataSubjectExportsCommand extends Command
{
    public function handle(
        TenantContext $tenantContext,
        DetachDataSubjectArchivesAction $detachArchives,
        DeletePendingFilesAction $deletePendingFiles,
    ): int {
        $cutoff = now();
        $limit = max(1, (int) $this->option('limit'));
        $deleted = 0;
        $failed = 0;

        Tenant::query()->each(function (Tenant $tenant) use ($tenantContext, $detachArchives, $deletePendingFiles, $cutoff, $limit, &$deleted, &$failed): void {
            $tenantContext->runForTenant($tenant, function () use ($detachArchives, $deletePendingFiles, $cutoff, $limit, &$deleted, &$failed): void {
                $query = DataSubjectRequest::query();
                $query->getQuery()
                    ->whereNotNull('path')
                    ->where('expires_at', '<=', $cutoff)
                    ->orderBy('id')
                    ->limit($limit);

                $files = $deletePendingFiles->handle($detachArchives->handle($query->get()));
                $deleted += $files['deleted'];
                $failed += $files['failed'];
            });
        });

        info(sprintf('Deleted %d expired data-subject export(s).', $deleted));

        // Already reported, and retried by retention:purge-legal.
        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
