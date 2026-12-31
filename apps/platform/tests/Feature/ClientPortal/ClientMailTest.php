<?php

declare(strict_types=1);

use App\Accounts\Enums\Locale;
use App\ClientPortal\Models\ClientAccessGrant;
use App\ClientPortal\Notifications\Outreach\ClientChangesRequestedNotification;
use App\ClientPortal\Notifications\Outreach\ClientPortalInviteNotification;
use App\ClientPortal\Support\Outreach\ClientMail;
use App\Clients\Models\Client;
use App\Dossiers\Enums\DocumentRequestStatus;
use App\Dossiers\Enums\DossierStatus;
use App\Dossiers\Models\DocumentRequest;
use App\Dossiers\Models\Dossier;
use App\Tenancy\Enums\Role;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mime\Email;

covers(ClientMail::class);

beforeEach(function (): void {
    ['tenant' => $tenant, 'owner' => $owner] = provisionWorkspace();
    $tenant->update(['name' => 'Biemans Accountants']);
    $this->tenant = $tenant;
    $this->owner = $owner;
    $this->adviser = workspaceMember($tenant, Role::Adviser);
    $this->client = Client::factory()->create([
        'tenant_id' => $tenant->id,
        'locale' => Locale::Dutch,
    ]);
    $this->dossier = Dossier::factory()->create([
        'tenant_id' => $tenant->id,
        'client_id' => $this->client->id,
        'responsible_user_id' => $this->adviser->id,
        'status' => DossierStatus::AwaitingClient,
        'due_date' => '2027-03-15',
    ]);
    $this->item = DocumentRequest::factory()->create([
        'tenant_id' => $tenant->id,
        'dossier_id' => $this->dossier->id,
        'status' => DocumentRequestStatus::Pending,
    ]);
});

/**
 * Send for real through the array mailer, so sender, language and both
 * rendered bodies are what a client would receive.
 */
function deliveredClientMail(Closure $trigger): Email
{
    $sent = null;

    Event::listen(function (MessageSent $event) use (&$sent): void {
        $sent = $event->message;
    });

    $trigger();

    assert($sent instanceof Email);

    return $sent;
}

function sendReminderForClientMailTest(): Email
{
    return deliveredClientMail(fn () => test()->actingAs(test()->owner)
        ->post(workspaceRoute('workspaces.dossiers.reminders.store', test()->tenant, ['dossier' => test()->dossier]))
        ->assertSessionHasNoErrors());
}

test('client mail comes from the firm and replies reach the responsible staff member', function (): void {
    $email = sendReminderForClientMailTest();

    expect($email->getFrom()[0]->getName())->toBe('Biemans Accountants')
        ->and($email->getFrom()[0]->getAddress())->toBe(config('mail.from.address'))
        ->and($email->getReplyTo()[0]->getAddress())->toBe($this->adviser->email)
        ->and((string) $email->getHtmlBody())
        ->toContain($this->adviser->name)
        ->not->toContain('images/brand/mark.png');
});

test('client mail is fully in the clients language, not the staff members', function (): void {
    $this->owner->forceFill(['locale' => 'en'])->save();

    $email = sendReminderForClientMailTest();

    expect([(string) $email->getHtmlBody(), (string) $email->getTextBody()])
        ->each->toContain('15 maart 2027')
        ->toContain('Met vriendelijke groet')
        ->toContain('Werkt de knop niet?')
        ->not->toContain('Regards')
        ->not->toContain('March');
});

test('client mail follows the sender when the client has no language', function (): void {
    $this->client->update(['locale' => null]);
    $this->owner->forceFill(['locale' => 'en'])->save();

    expect((string) sendReminderForClientMailTest()->getHtmlBody())->toContain('15 March 2027');
});

test('an invitation uses the clients language', function (): void {
    Notification::fake();
    $this->owner->forceFill(['locale' => 'en'])->save();

    $this->actingAs($this->owner)
        ->post(workspaceRoute('workspaces.dossiers.access-grants.store', $this->tenant, ['dossier' => $this->dossier]), [
            'expires_in_days' => 7,
            'send_invite' => true,
        ])->assertSessionHasNoErrors();

    Notification::assertSentOnDemand(
        ClientPortalInviteNotification::class,
        fn (ClientPortalInviteNotification $notification): bool => $notification->locale === 'nl'
            && $notification->mail->contactEmail === $this->adviser->email,
    );
});

test('the feedback mail carries a link that opens the portal', function (): void {
    $this->item->update(['status' => DocumentRequestStatus::Submitted]);

    Notification::fake();

    $this->actingAs($this->owner)
        ->post(workspaceRoute('workspaces.dossiers.document-requests.review', $this->tenant, [
            'dossier' => $this->dossier,
            'documentRequest' => $this->item,
        ]), [
            'decision' => DocumentRequestStatus::Rejected->value,
            'submission_version' => $this->item->fresh()->submissionVersion(),
            'rejection_reason' => 'Page two is missing.',
        ])->assertSessionHasNoErrors();

    $grant = ClientAccessGrant::query()->sole();
    $portalUrl = null;

    Notification::assertSentOnDemand(
        ClientChangesRequestedNotification::class,
        function (ClientChangesRequestedNotification $notification) use (&$portalUrl): bool {
            $portalUrl = $notification->toMail(new AnonymousNotifiable)->actionUrl;

            return true;
        },
    );

    expect($grant->dossier_id)->toBe($this->dossier->id)
        ->and(ClientAccessGrant::hashToken(basename((string) $portalUrl)))->toBe($grant->token);
});

test('rejecting an item on an unshared draft neither mails the client nor shares it', function (): void {
    Notification::fake();
    $this->dossier->update(['status' => DossierStatus::Draft]);
    $this->item->update(['status' => DocumentRequestStatus::Submitted]);

    $this->actingAs($this->owner)
        ->post(workspaceRoute('workspaces.dossiers.document-requests.review', $this->tenant, [
            'dossier' => $this->dossier,
            'documentRequest' => $this->item,
        ]), [
            'decision' => DocumentRequestStatus::Rejected->value,
            'submission_version' => $this->item->fresh()->submissionVersion(),
            'rejection_reason' => 'Page two is missing.',
        ])->assertSessionHasNoErrors();

    Notification::assertNothingSent();

    expect($this->item->fresh()->status)->toBe(DocumentRequestStatus::Rejected)
        ->and($this->dossier->fresh()->status)->toBe(DossierStatus::Draft)
        ->and(ClientAccessGrant::query()->count())->toBe(0);
});

test('staff choose the language a client is written to in', function (): void {
    $this->actingAs($this->owner)
        ->patch(workspaceRoute('workspaces.clients.update', $this->tenant, ['client' => $this->client]), [
            'name' => $this->client->name,
            'email' => $this->client->email,
            'locale' => 'en',
        ])->assertSessionHasNoErrors();

    expect($this->client->fresh()->locale)->toBe(Locale::English);

    $this->patch(workspaceRoute('workspaces.clients.update', $this->tenant, ['client' => $this->client]), [
        'name' => $this->client->name,
        'email' => $this->client->email,
        'locale' => 'fr',
    ])->assertSessionHasErrors('locale');
});
