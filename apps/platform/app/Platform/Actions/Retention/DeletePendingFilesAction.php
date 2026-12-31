<?php

declare(strict_types=1);

namespace App\Platform\Actions\Retention;

use App\Platform\Models\PendingFileDeletion;
use Illuminate\Filesystem\FilesystemManager;
use RuntimeException;
use Throwable;

final readonly class DeletePendingFilesAction
{
    public function __construct(private FilesystemManager $filesystems) {}

    /**
     * Delete stored files whose records a purge, an erasure or an expiry already removed.
     *
     * A row is cleared only once storage confirms the delete. A failure is
     * reported and stepped over: the row stays, the nightly purge tries again,
     * and one bad object does not hold back the rest. Deleting a file that is
     * already gone succeeds, so a repeated attempt is harmless.
     *
     * @param  iterable<PendingFileDeletion>  $pendingFiles
     * @return array{deleted: int, failed: int}
     */
    public function handle(iterable $pendingFiles): array
    {
        $summary = ['deleted' => 0, 'failed' => 0];

        foreach ($pendingFiles as $pendingFile) {
            try {
                $deleted = $this->filesystems->disk($pendingFile->disk)->delete($pendingFile->path);

                throw_unless($deleted, RuntimeException::class, 'Storage refused the delete.');

                $pendingFile->delete();
                $summary['deleted']++;
            } catch (Throwable $exception) {
                report(new RuntimeException(
                    "Failed to remove a stored file after its records were deleted (pending file deletion {$pendingFile->id}).",
                    previous: $exception,
                ));
                $summary['failed']++;
            }
        }

        return $summary;
    }
}
