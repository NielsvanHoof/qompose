<?php

declare(strict_types=1);

namespace App\Platform\Actions\Retention;

use App\Clients\Models\Client;
use App\Dossiers\Models\Dossier;
use App\Platform\Actions\DataSubject\DetachDataSubjectArchivesAction;
use App\Platform\Models\DataSubjectRequest;
use Illuminate\Support\Facades\DB;

final readonly class PurgeExpiredClientAction
{
    public function __construct(
        private PurgeSubjectActivityLogAction $purgeSubjectActivityLog,
        private DetachDataSubjectArchivesAction $detachArchives,
        private DeletePendingFilesAction $deletePendingFiles,
    ) {}

    /**
     * @return array{purged: bool, activity_rows_deleted: int, files_deleted: int, files_failed: int}
     */
    public function handle(Client $client): array
    {
        if (! $client->trashed()) {
            return [
                'purged' => false,
                'activity_rows_deleted' => 0,
                'files_deleted' => 0,
                'files_failed' => 0,
            ];
        }

        if (Dossier::withTrashed()->whereBelongsTo($client)->toBase()->exists()) {
            return [
                'purged' => false,
                'activity_rows_deleted' => 0,
                'files_deleted' => 0,
                'files_failed' => 0,
            ];
        }

        [$activityRowsDeleted, $pendingFiles] = DB::transaction(function () use ($client): array {
            // Deleting the client cascades to its data-subject requests, which
            // hold the only record of where their export archives are stored.
            $pendingFiles = $this->detachArchives->handle(
                DataSubjectRequest::query()->where('client_id', $client->id)->get(),
            );
            $activityRowsDeleted = $this->purgeSubjectActivityLog->handle($client);

            $client->disableLogging();
            $client->forceDelete();

            return [$activityRowsDeleted, $pendingFiles];
        });

        $files = $this->deletePendingFiles->handle($pendingFiles);

        return [
            'purged' => true,
            'activity_rows_deleted' => $activityRowsDeleted,
            'files_deleted' => $files['deleted'],
            'files_failed' => $files['failed'],
        ];
    }
}
