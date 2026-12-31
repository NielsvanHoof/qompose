<?php

declare(strict_types=1);

use App\Clients\Models\Client;
use App\Dossiers\Enums\DocumentRequestStatus;
use App\Dossiers\Enums\DossierStatus;
use App\Dossiers\Models\DocumentRequest;
use App\Dossiers\Models\Dossier;
use App\Dossiers\Models\UploadedDocument;
use App\Questionnaires\Enums\QuestionnaireItemType;

covers(DocumentRequest::class);

/**
 * Clients may change an item until it is reviewed. An approval must therefore
 * never land on something the reviewer did not see.
 */
test('a decision about an answer the client has since changed is refused', function (
    QuestionnaireItemType $type,
    Closure $change,
): void {
    ['owner' => $owner, 'tenant' => $tenant] = provisionWorkspace();
    $dossier = Dossier::factory()->create([
        'tenant_id' => $tenant->id,
        'client_id' => Client::factory()->create(['tenant_id' => $tenant->id])->id,
        'status' => DossierStatus::InReview,
    ]);
    $item = DocumentRequest::factory()->create([
        'tenant_id' => $tenant->id,
        'dossier_id' => $dossier->id,
        'type' => $type,
        'answer_text' => $type === QuestionnaireItemType::Text ? 'Old' : null,
        'status' => DocumentRequestStatus::Submitted,
    ]);

    if ($type === QuestionnaireItemType::File) {
        UploadedDocument::factory()->count(2)->create([
            'tenant_id' => $tenant->id,
            'document_request_id' => $item->id,
        ]);
    }

    $seen = $item->fresh()->submissionVersion();
    $change($item);

    $review = fn (string $version) => $this->actingAs($owner)->post(
        workspaceRoute('workspaces.dossiers.document-requests.review', $tenant, [
            'dossier' => $dossier,
            'documentRequest' => $item,
        ]),
        ['decision' => 'accepted', 'submission_version' => $version],
    );

    $review($seen)->assertSessionHasErrors('submission_version');
    expect($item->fresh()->status)->toBe(DocumentRequestStatus::Submitted);

    $review($item->fresh()->submissionVersion())->assertSessionHasNoErrors();
    expect($item->fresh()->status)->toBe(DocumentRequestStatus::Accepted);
})->with([
    'new text' => [QuestionnaireItemType::Text, fn (DocumentRequest $item) => $item->update(['answer_text' => 'New'])],
    'a file removed' => [QuestionnaireItemType::File, fn (DocumentRequest $item) => $item->uploadedDocuments()->firstOrFail()->delete()],
    'a file replaced' => [QuestionnaireItemType::File, fn (DocumentRequest $item) => $item->uploadedDocuments()->firstOrFail()->update(['path' => 'other.pdf'])],
]);
