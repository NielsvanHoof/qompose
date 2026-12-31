<?php

declare(strict_types=1);

namespace App\Dossiers\Actions\DocumentRequests;

use App\Accounts\Models\User;
use App\Audit\Actions\LogAuditActivityAction;
use App\Audit\Enums\AuditEvent;
use App\Dossiers\Enums\DocumentRequestStatus;
use App\Dossiers\Events\DocumentRequests\DocumentRequestRejected;
use App\Dossiers\Models\DocumentRequest;
use App\Dossiers\Support\DossierLocks;
use App\Dossiers\Transitions\DocumentRequests\DocumentRequestTransitions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

use function in_array;

final readonly class ReviewDocumentRequestAction
{
    public function __construct(
        private LogAuditActivityAction $logAuditActivity,
        private DocumentRequestTransitions $documentRequestTransitions,
        private DossierLocks $dossierLocks,
    ) {}

    public function handle(
        DocumentRequest $documentRequest,
        User $reviewer,
        DocumentRequestStatus $decision,
        ?string $rejectionReason = null,
        ?string $reviewedVersion = null,
    ): DocumentRequest {
        throw_unless(in_array($decision, [DocumentRequestStatus::Accepted, DocumentRequestStatus::Rejected], true), InvalidArgumentException::class, 'A review decision must accept or reject the request.');

        return DB::transaction(function () use (
            $documentRequest,
            $reviewer,
            $decision,
            $rejectionReason,
            $reviewedVersion,
        ): DocumentRequest {
            // Rejecting mails the client a new link, which locks the dossier too.
            $lockedDocumentRequest = $decision === DocumentRequestStatus::Rejected
                ? $this->dossierLocks->documentRequestWithDossier($documentRequest)[1]
                : $this->dossierLocks->documentRequest($documentRequest);

            if ($reviewedVersion !== null && $reviewedVersion !== $lockedDocumentRequest->submissionVersion()) {
                throw ValidationException::withMessages([
                    'submission_version' => __('The client changed this answer while you were looking at it. Check the new answer, then decide.'),
                ]);
            }

            if ($decision === DocumentRequestStatus::Accepted) {
                $this->documentRequestTransitions->accept($lockedDocumentRequest, $reviewer);
            } else {
                $this->documentRequestTransitions->reject(
                    $lockedDocumentRequest,
                    $reviewer,
                    $rejectionReason,
                );
            }

            foreach ($lockedDocumentRequest->uploadedDocuments as $uploadedDocument) {
                $uploadedDocument->update([
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => $lockedDocumentRequest->reviewed_at,
                    'rejection_reason' => $lockedDocumentRequest->rejection_reason,
                ]);
            }

            $this->logAuditActivity->handle(
                $decision === DocumentRequestStatus::Accepted
                    ? AuditEvent::DocumentRequestAccepted
                    : AuditEvent::DocumentRequestRejected,
                $lockedDocumentRequest,
                [
                    'dossier_id' => $lockedDocumentRequest->dossier_id,
                    'decision' => $decision->value,
                ],
                $reviewer,
            );

            if ($decision === DocumentRequestStatus::Rejected) {
                // ClientPortal listens and mails the client which item to redo.
                event(new DocumentRequestRejected($lockedDocumentRequest, $reviewer));
            }

            return $lockedDocumentRequest->fresh() ?? $lockedDocumentRequest;
        });
    }
}
