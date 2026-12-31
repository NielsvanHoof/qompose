<?php

declare(strict_types=1);

namespace App\ClientPortal\Actions\Outreach;

use App\Accounts\Models\User;
use App\ClientPortal\Actions\Access\CreateClientAccessGrantAction;
use App\ClientPortal\Models\ClientAccessGrant;
use App\ClientPortal\Notifications\Outreach\ClientChangesRequestedNotification;
use App\ClientPortal\Support\Outreach\ClientMail;
use App\Clients\Models\Client;
use App\Dossiers\Models\DocumentRequest;
use App\Dossiers\Models\Dossier;
use App\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use RuntimeException;

final readonly class SendClientChangesRequestedNotificationAction
{
    /** Portal links issued with review feedback stay valid for this many days. */
    private const int GRANT_TTL_DAYS = 7;

    public function __construct(
        private CreateClientAccessGrantAction $createClientAccessGrant,
    ) {}

    /**
     * Mail the client a fresh link to the feedback.
     *
     * Existing links cannot be reused: only their hash is stored. Returns null
     * without mailing for a draft, because issuing a link would share it.
     */
    public function handle(DocumentRequest $documentRequest, User $reviewer): ?ClientAccessGrant
    {
        $documentRequest->loadMissing([
            'dossier.client',
            'dossier.tenant',
            'dossier.responsibleUser',
        ]);

        $dossier = $documentRequest->dossier;

        throw_unless($dossier instanceof Dossier, RuntimeException::class, 'Document request dossier is missing.');

        if (! $dossier->status->isSharedWithClient()) {
            return null;
        }

        $client = $dossier->client;

        throw_unless($client instanceof Client, RuntimeException::class, 'Dossier client is missing.');

        $firmName = $dossier->tenant instanceof Tenant
            ? $dossier->tenant->name
            : Config::string('app.name');

        ['grant' => $grant, 'plain_text_token' => $plainTextToken] = $this->createClientAccessGrant->handle(
            $dossier,
            $reviewer,
            self::GRANT_TTL_DAYS,
        );

        Notification::route('mail', $client->email)
            ->notify(
                new ClientChangesRequestedNotification(
                    documentRequestId: $documentRequest->id,
                    dossierId: $dossier->id,
                    clientName: $client->name,
                    dossierTitle: $dossier->title,
                    documentRequestTitle: $documentRequest->title,
                    mail: ClientMail::from($firmName, $dossier->responsibleUser ?? $reviewer),
                    grantId: $grant->id,
                    portalUrl: URL::route('portal.exchange', ['token' => $plainTextToken]),
                    expiresAt: $grant->expires_at,
                )->locale($client->mailLocale(app()->getLocale())),
            );

        return $grant;
    }
}
