<?php

declare(strict_types=1);

namespace App\Platform\Actions\DataSubject;

use App\Platform\Models\DataSubjectRequest;
use App\Platform\Models\PendingFileDeletion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Clear the archive columns of these requests and record the objects that now
 * need deleting.
 *
 * An export archive is a complete copy of one person in a single file. The blob
 * delete cannot share the transaction, because object storage does not roll
 * back, so the object is recorded in the same one instead: a failed delete would
 * otherwise leave a copy nothing points at. Pass the result to
 * DeletePendingFilesAction once the surrounding transaction has committed.
 */
final readonly class DetachDataSubjectArchivesAction
{
    /**
     * @param  Collection<int, DataSubjectRequest>  $requests
     * @return list<PendingFileDeletion>
     */
    public function handle(Collection $requests): array
    {
        return DB::transaction(function () use ($requests): array {
            $pendingFiles = [];

            foreach ($requests as $request) {
                if ($request->disk === null) {
                    continue;
                }
                if ($request->path === null) {
                    continue;
                }

                $pendingFiles[] = PendingFileDeletion::query()->create([
                    'disk' => $request->disk,
                    'path' => $request->path,
                ]);

                $request->forceFill([
                    'disk' => null,
                    'path' => null,
                    'expires_at' => null,
                ])->save();
            }

            return $pendingFiles;
        });
    }
}
