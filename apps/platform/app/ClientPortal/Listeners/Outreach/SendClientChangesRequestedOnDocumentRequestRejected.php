<?php

declare(strict_types=1);

namespace App\ClientPortal\Listeners\Outreach;

use App\Audit\Actions\LogAuditActivityAction;
use App\Audit\Enums\AuditEvent;
use App\ClientPortal\Actions\Outreach\SendClientChangesRequestedNotificationAction;
use App\ClientPortal\Models\ClientAccessGrant;
use App\Dossiers\Events\DocumentRequests\DocumentRequestRejected;

/**
 * Tell the client which item needs redoing after staff reject it.
 *
 * Synchronous, inside the review transaction — matches the behaviour this
 * replaced, where the review action queued the notification itself.
 */
final readonly class SendClientChangesRequestedOnDocumentRequestRejected
{
    public function __construct(
        private SendClientChangesRequestedNotificationAction $sendClientChangesRequestedNotification,
        private LogAuditActivityAction $logAuditActivity,
    ) {}

    public function handle(DocumentRequestRejected $event): void
    {
        $grant = $this->sendClientChangesRequestedNotification->handle(
            $event->documentRequest,
            $event->reviewer,
        );

        if (! $grant instanceof ClientAccessGrant) {
            return;
        }

        $this->logAuditActivity->handle(
            AuditEvent::ClientChangesRequestedQueued,
            $event->documentRequest,
            [
                'dossier_id' => $event->documentRequest->dossier_id,
                'client_access_grant_id' => $grant->id,
                'channel' => 'mail',
            ],
            $event->reviewer,
        );
    }
}
