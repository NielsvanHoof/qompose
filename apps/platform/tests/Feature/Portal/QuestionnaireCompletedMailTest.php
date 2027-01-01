<?php

declare(strict_types=1);

use App\Accounts\Models\User;
use App\ClientPortal\Actions\Outreach\NotifyWorkspaceIfQuestionnaireCompleteAction;
use App\ClientPortal\Notifications\Outreach\ClientQuestionnaireCompletedMailNotification;
use App\Dossiers\Enums\DocumentRequestStatus;
use App\Dossiers\Models\DocumentRequest;
use App\Tenancy\Enums\Role;
use App\Tenancy\Enums\TenantMembershipStatus;
use App\Tenancy\Models\TenantMembership;
use Illuminate\Support\Facades\Notification;

covers(NotifyWorkspaceIfQuestionnaireCompleteAction::class);

beforeEach(function (): void {
    Notification::fake();

    $this->portal = createPortalDossierWithGrant();
    actingInWorkspace($this->portal['tenant']);
    $this->sender = User::query()->findOrFail($this->portal['dossier']->clientAccessGrants()->sole()->created_by);
    $this->responsible = workspaceMember($this->portal['tenant'], Role::Adviser);
    actingInWorkspace($this->portal['tenant']);

    DocumentRequest::factory()->create([
        'tenant_id' => $this->portal['tenant']->id,
        'dossier_id' => $this->portal['dossier']->id,
        'status' => DocumentRequestStatus::Submitted,
    ]);
});

function suspendForMailTest(User $user): void
{
    TenantMembership::query()
        ->where('user_id', $user->id)
        ->update(['status' => TenantMembershipStatus::Suspended]);
}

test('only the responsible staff member is emailed when the client is done', function (): void {
    $this->portal['dossier']->update(['responsible_user_id' => $this->responsible->id]);

    resolve(NotifyWorkspaceIfQuestionnaireCompleteAction::class)->handle($this->portal['dossier']);

    Notification::assertSentTo($this->responsible, ClientQuestionnaireCompletedMailNotification::class);
    Notification::assertNotSentTo($this->sender, ClientQuestionnaireCompletedMailNotification::class);
});

test('without an active responsible person, whoever sent the link is emailed', function (bool $assigned): void {
    if ($assigned) {
        $this->portal['dossier']->update(['responsible_user_id' => $this->responsible->id]);
        suspendForMailTest($this->responsible);
    }

    resolve(NotifyWorkspaceIfQuestionnaireCompleteAction::class)->handle($this->portal['dossier']);

    Notification::assertSentTo($this->sender, ClientQuestionnaireCompletedMailNotification::class);
    Notification::assertNotSentTo($this->responsible, ClientQuestionnaireCompletedMailNotification::class);
})->with(['nobody assigned' => false, 'the assignee left' => true]);

test('someone who left the firm is never told about its clients', function (): void {
    suspendForMailTest($this->sender);

    resolve(NotifyWorkspaceIfQuestionnaireCompleteAction::class)->handle($this->portal['dossier']);

    Notification::assertNotSentTo($this->sender, ClientQuestionnaireCompletedMailNotification::class);
});

test('the mail links to the review page', function (): void {
    resolve(NotifyWorkspaceIfQuestionnaireCompleteAction::class)->handle($this->portal['dossier']);

    Notification::assertSentTo(
        $this->sender,
        fn (ClientQuestionnaireCompletedMailNotification $notification): bool => $notification->toMail($this->sender)->actionUrl
            === workspaceRoute('workspaces.dossiers.review', $this->portal['tenant'], ['dossier' => $this->portal['dossier']]),
    );
});
