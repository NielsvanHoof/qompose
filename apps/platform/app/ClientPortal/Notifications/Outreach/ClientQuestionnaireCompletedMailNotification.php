<?php

declare(strict_types=1);

namespace App\ClientPortal\Notifications\Outreach;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Emails the one staff member who handles the dossier. Everyone else has the
 * inbox item, which stays separate because it must exist before the broadcast.
 */
final class ClientQuestionnaireCompletedMailNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $dossierId,
        public string $dossierTitle,
        public string $clientName,
        public string $reviewUrl,
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Telescope tags for the queued notification job.
     *
     * @return list<string>
     */
    public function tags(): array
    {
        return [
            'notification',
            'mail',
            'client_questionnaire_completed',
            'dossier:'.$this->dossierId,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__(':client is done: :dossier', [
                'client' => $this->clientName,
                'dossier' => $this->dossierTitle,
            ]))
            ->line(__(':client has answered everything for “:dossier”. You can review it now.', [
                'client' => $this->clientName,
                'dossier' => $this->dossierTitle,
            ]))
            ->action(__('Review answers'), $this->reviewUrl)
            ->tag('client_questionnaire_completed')
            ->metadata('dossier_id', (string) $this->dossierId);
    }
}
