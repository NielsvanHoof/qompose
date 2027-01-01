<?php

declare(strict_types=1);

namespace App\Platform\Actions\Retention;

use App\Dossiers\Models\AudioRecording;
use App\Dossiers\Models\Dossier;
use App\Dossiers\Models\DossierExport;
use App\Dossiers\Models\UploadedDocument;
use App\Pipelines\Actions\DeletePipelinesForSubjectsAction;
use App\Platform\Models\PendingFileDeletion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class PurgeExpiredDossierAction
{
    public function __construct(
        private DeletePendingFilesAction $deletePendingFiles,
        private DeletePipelinesForSubjectsAction $deletePipelinesForSubjects,
        private PurgeSubjectActivityLogAction $purgeSubjectActivityLog,
    ) {}

    /**
     * Permanently remove a soft-deleted dossier past legal retention.
     *
     * Database rows are removed in a transaction first. Storage blobs are
     * deleted only after commit so a rolled-back purge cannot destroy files
     * for a dossier that still exists. The same transaction records every file
     * in pending_file_deletions, so one that storage fails to delete is still
     * known about and `retention:purge-legal` retries it.
     *
     * @return array{purged: bool, activity_rows_deleted: int, files_deleted: int, files_failed: int}
     */
    public function handle(Dossier $dossier): array
    {
        if (! $dossier->trashed()) {
            return [
                'purged' => false,
                'activity_rows_deleted' => 0,
                'files_deleted' => 0,
                'files_failed' => 0,
            ];
        }

        $documentRequestIds = $dossier->documentRequests()->toBase()->pluck('id');

        $uploadedDocumentsQuery = UploadedDocument::query();
        $uploadedDocumentsQuery->getQuery()->whereIn('document_request_id', $documentRequestIds);
        $uploadedDocuments = $uploadedDocumentsQuery->get();
        $dossierExports = DossierExport::query()->where('dossier_id', $dossier->id)->get();
        $audioRecordings = $dossier->audioRecordings()->get();

        try {
            [$activityRowsDeleted, $pendingFiles] = DB::transaction(function () use ($dossier, $uploadedDocuments, $dossierExports, $audioRecordings): array {
                $pendingFiles = $this->recordPendingFiles($uploadedDocuments, $dossierExports, $audioRecordings);
                $activityRowsDeleted = $this->purgeSubjectActivityLog->handle($dossier);
                $this->deletePipelinesForSubjects->handle([
                    ...$uploadedDocuments->all(),
                    ...$dossierExports->all(),
                    ...$audioRecordings->all(),
                ]);

                $dossier->disableLogging();
                $dossier->forceDelete();

                return [$activityRowsDeleted, $pendingFiles];
            });
        } catch (Throwable $exception) {
            report($exception);
            Log::error('Legal retention dossier purge failed.', [
                'dossier_id' => $dossier->id,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        // Blobs only after a successful commit — mirrors document delete ordering.
        $files = $this->deletePendingFiles->handle($pendingFiles);

        return [
            'purged' => true,
            'activity_rows_deleted' => $activityRowsDeleted,
            'files_deleted' => $files['deleted'],
            'files_failed' => $files['failed'],
        ];
    }

    /**
     * @param  Collection<int, UploadedDocument>  $uploadedDocuments
     * @param  Collection<int, DossierExport>  $dossierExports
     * @param  Collection<int, AudioRecording>  $audioRecordings
     * @return list<PendingFileDeletion>
     */
    private function recordPendingFiles(
        Collection $uploadedDocuments,
        Collection $dossierExports,
        Collection $audioRecordings,
    ): array {
        $files = [];

        foreach ($uploadedDocuments as $uploadedDocument) {
            $files[] = [$uploadedDocument->disk, $uploadedDocument->path];
            // A picture of the first page: leaving it behind would leave the
            // client's content in the bucket under a different key.
            $files[] = [$uploadedDocument->disk, $uploadedDocument->thumbnail_path];
        }

        foreach ($dossierExports as $dossierExport) {
            $files[] = [$dossierExport->disk, $dossierExport->path];
        }

        foreach ($audioRecordings as $audioRecording) {
            $files[] = [$audioRecording->disk, $audioRecording->path];
        }

        $pendingFiles = [];

        foreach ($files as [$disk, $path]) {
            if ($disk === null || $path === null || $path === '') {
                continue;
            }

            $pendingFiles[] = PendingFileDeletion::query()->create(['disk' => $disk, 'path' => $path]);
        }

        return $pendingFiles;
    }
}
