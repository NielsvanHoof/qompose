<?php

declare(strict_types=1);

namespace App\ClientPortal\Actions\Outreach;

use App\Dossiers\Models\Dossier;
use App\Dossiers\Queries\Lifecycle\DossierHasOutstandingClientItemsQuery;

/**
 * Finishing the questionnaire cancels the next reminder. When the client then
 * reopens it, by changing an answer that reveals a question or by removing
 * their only file, reminders have to start again or nobody chases it.
 */
final readonly class ResumeDossierRemindersAction
{
    public function __construct(
        private DossierHasOutstandingClientItemsQuery $dossierHasOutstandingClientItems,
    ) {}

    public function handle(Dossier $dossier): void
    {
        if (
            $dossier->reminder_interval_days === null
            || $dossier->last_client_message_sent_at === null
            || $dossier->next_reminder_at !== null
            || ! $this->dossierHasOutstandingClientItems->handle($dossier)
        ) {
            return;
        }

        $dossier->disableLogging();
        $dossier->forceFill([
            'next_reminder_at' => now()->addDays($dossier->reminder_interval_days),
        ])->save();
    }
}
