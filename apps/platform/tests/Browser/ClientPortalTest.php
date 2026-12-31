<?php

declare(strict_types=1);

use App\Dossiers\Enums\DocumentRequestStatus;
use App\Dossiers\Models\DocumentRequest;
use App\Dossiers\Models\UploadedDocument;
use App\Questionnaires\Enums\QuestionnaireItemType;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

test('a client opens their link and answers a question, then corrects it', function (): void {
    $context = createPortalDossierWithGrant();
    $question = DocumentRequest::factory()->createOne([
        'tenant_id' => $context['tenant']->id,
        'dossier_id' => $context['dossier']->id,
        'title' => 'Who is your employer?',
        'type' => QuestionnaireItemType::Text,
        'status' => DocumentRequestStatus::Pending,
    ]);

    visit(route('portal.exchange', $context['plainTextToken']))
        ->assertSeeIn('h1:visible', '2025 Payroll dossier')
        ->fill("answer-{$question->id}", 'Bakkerij Van Dijk')
        ->press('Submit answer')
        ->assertSee('Received')
        ->press('Change answer')
        ->fill("answer-{$question->id}", 'Bakkerij De Jong')
        ->press('Update answer')
        ->assertSee('Change answer')
        ->assertSee('Bakkerij De Jong')
        ->assertNoJavaScriptErrors();

    expect($question->fresh())
        ->status->toBe(DocumentRequestStatus::Submitted)
        ->answer_text->toBe('Bakkerij De Jong');
});

test('a client uploads a document', function (): void {
    Config::set('filesystems.default', 's3');
    Storage::fake('s3')->buildTemporaryUploadUrlsUsing(fn (string $path): array => [
        'url' => url("/fake-bucket/{$path}"),
        'headers' => [],
    ]);
    Route::put('/fake-bucket/{path}', function (Request $request, string $path): Response {
        Storage::disk('s3')->put($path, $request->getContent());

        return response()->noContent();
    })->where('path', '.*');

    $context = createPortalDossierWithGrant();
    $request = DocumentRequest::factory()->createOne([
        'tenant_id' => $context['tenant']->id,
        'dossier_id' => $context['dossier']->id,
        'type' => QuestionnaireItemType::File,
        'status' => DocumentRequestStatus::Pending,
    ]);

    visit(route('portal.exchange', $context['plainTextToken']))
        ->attach("document-{$request->id}", base_path('tests/fixtures/statement.pdf'))
        ->press('Upload')
        ->assertSee('Add more files')
        ->assertSee('statement.pdf')
        ->assertNoJavaScriptErrors();

    expect($request->fresh()->status)->toBe(DocumentRequestStatus::Submitted);

    $document = UploadedDocument::query()->sole();
    expect(Storage::disk('s3')->get($document->path))
        ->toBe(file_get_contents(base_path('tests/fixtures/statement.pdf')));
});
