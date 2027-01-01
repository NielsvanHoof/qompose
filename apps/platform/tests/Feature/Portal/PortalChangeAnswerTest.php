<?php

declare(strict_types=1);

use App\ClientPortal\Actions\Outreach\ResumeDossierRemindersAction;
use App\ClientPortal\Notifications\Outreach\ClientQuestionnaireCompletedNotification;
use App\Dossiers\Enums\DocumentRequestStatus;
use App\Dossiers\Models\DocumentRequest;
use App\Dossiers\Models\UploadedDocument;
use App\Questionnaires\Enums\QuestionnaireItemType;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

covers(ResumeDossierRemindersAction::class);

beforeEach(function (): void {
    Notification::fake();

    $this->portal = createPortalDossierWithGrant();
    $this->portal['dossier']->forceFill([
        'reminder_interval_days' => 7,
        'last_client_message_sent_at' => now()->subDay(),
        'next_reminder_at' => now()->addDays(6),
    ])->save();
    $this->get(route('portal.exchange', $this->portal['plainTextToken']));
    actingInWorkspace($this->portal['tenant']);
});

/** @param array<string, mixed> $attributes */
function changeableItem(array $attributes = []): DocumentRequest
{
    return DocumentRequest::factory()->createOne([
        'tenant_id' => test()->portal['tenant']->id,
        'dossier_id' => test()->portal['dossier']->id,
        'type' => QuestionnaireItemType::Boolean,
        'status' => DocumentRequestStatus::Pending,
        ...$attributes,
    ]);
}

function answerYesNo(DocumentRequest $item, bool $answer): TestResponse
{
    $response = test()->post(
        route('portal.document-requests.answer', ['documentRequest' => $item->id]),
        ['answer_boolean' => $answer],
    );
    actingInWorkspace(test()->portal['tenant']);

    return $response;
}

test('correcting an answer does not tell staff again that the client is done', function (): void {
    $item = changeableItem();

    answerYesNo($item, true)->assertSessionHasNoErrors();
    Notification::assertSentTimes(ClientQuestionnaireCompletedNotification::class, 1);

    answerYesNo($item, false)->assertSessionHasNoErrors();
    Notification::assertSentTimes(ClientQuestionnaireCompletedNotification::class, 1);

    expect($item->fresh()->answer_boolean)->toBeFalse()
        ->and($this->portal['dossier']->fresh()->next_reminder_at)->toBeNull();
});

test('reminders start again when a corrected answer reveals a new question', function (): void {
    $this->freezeSecond();
    $source = changeableItem(['sort_order' => 0]);
    changeableItem([
        'type' => QuestionnaireItemType::Text,
        'sort_order' => 1,
        'configuration' => [
            'is_required' => true,
            'visibility' => ['source_field_key' => $source->field_key, 'option_ids' => [QuestionnaireItemType::BooleanYesOptionId]],
        ],
    ]);

    answerYesNo($source, false);
    expect($this->portal['dossier']->fresh()->next_reminder_at)->toBeNull();

    answerYesNo($source, true);
    expect($this->portal['dossier']->fresh()->next_reminder_at?->equalTo(now()->addDays(7)))->toBeTrue();
});

test('reminders start again when the client removes their only file', function (): void {
    Storage::fake('local');
    $this->portal['dossier']->forceFill(['next_reminder_at' => null])->save();
    $item = changeableItem([
        'type' => QuestionnaireItemType::File,
        'status' => DocumentRequestStatus::Submitted,
    ]);
    $file = UploadedDocument::factory()->create([
        'tenant_id' => $this->portal['tenant']->id,
        'document_request_id' => $item->id,
    ]);

    $this->delete(route('portal.document-requests.uploaded-documents.destroy', [
        'documentRequest' => $item->id,
        'uploadedDocument' => $file->id,
    ]))->assertRedirect();
    actingInWorkspace($this->portal['tenant']);

    expect($item->fresh()->status)->toBe(DocumentRequestStatus::Pending)
        ->and($this->portal['dossier']->fresh()->next_reminder_at)->not->toBeNull();
});
