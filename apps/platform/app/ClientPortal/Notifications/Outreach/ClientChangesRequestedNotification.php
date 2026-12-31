<?php

declare(strict_types=1);

namespace App\ClientPortal\Notifications\Outreach;

use App\Accounts\Support\Localization\DisplayTimezones;
use App\ClientPortal\Support\Outreach\ClientMail;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class ClientChangesRequestedNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $documentRequestId,
        public int $dossierId,
        public string $clientName,
        public string $dossierTitle,
        public string $documentRequestTitle,
        public ClientMail $mail,
        public int $grantId,
        public string $portalUrl,
        public CarbonInterface $expiresAt,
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
            'client_changes_requested',
            'document_request:'.$this->documentRequestId,
            'dossier:'.$this->dossierId,
            'grant:'.$this->grantId,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->mail->message()
            ->subject(__(':firm: changes requested for :title', [
                'firm' => $this->mail->firmName,
                'title' => $this->dossierTitle,
            ]))
            ->greeting(__('Hello :name,', [
                'name' => $this->clientName,
            ]))
            ->line(__(':firm has reviewed your submission for “:title”.', [
                'firm' => $this->mail->firmName,
                'title' => $this->dossierTitle,
            ]))
            ->line(__('Changes are needed for “:item”.', [
                'item' => $this->documentRequestTitle,
            ]))
            ->line(__('Open the secure portal with the button below to read the feedback and correct it. For your security, the feedback is only shown there.'))
            ->action(__('View feedback'), $this->portalUrl)
            ->line(__('This link expires on :expires.', [
                'expires' => $this->expiresAt
                    ->timezone(DisplayTimezones::default())
                    ->translatedFormat('j F Y, H:i (T)'),
            ]))
            ->line(__('If you did not expect this email, contact the firm directly.'))
            ->tag('client_changes_requested')
            ->metadata('grant_id', (string) $this->grantId)
            ->metadata('document_request_id', (string) $this->documentRequestId)
            ->metadata('dossier_id', (string) $this->dossierId);
    }
}
