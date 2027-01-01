<?php

declare(strict_types=1);

use App\Clients\Models\Client;
use App\Dossiers\Models\AudioRecording;
use App\Dossiers\Models\DocumentRequest;
use App\Dossiers\Models\Dossier;
use App\Dossiers\Models\DossierExport;
use App\Dossiers\Models\UploadedDocument;
use App\Pipelines\Enums\PipelineType;
use App\Pipelines\Models\Pipeline;
use App\Pipelines\Support\PipelineSubjectPresenterRegistry;
use App\Reporting\Queries\Pipelines\FetchPipelineIndexQuery;
use App\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;

dataset('processing context types', [
    'document scan' => PipelineType::OcrDocument,
    'transcription' => PipelineType::AudioTranscription,
    'export' => PipelineType::DossierExport,
]);

test('processing rows describe each subject with client and dossier context', function (PipelineType $type): void {
    ['tenant' => $tenant] = provisionWorkspace();
    $pipeline = processingContextPipeline($tenant, $type);
    $expectedType = match ($type) {
        PipelineType::OcrDocument => 'UploadedDocument',
        PipelineType::AudioTranscription => 'AudioRecording',
        PipelineType::DossierExport => 'DossierExport',
    };
    $expectedLabel = match ($type) {
        PipelineType::OcrDocument => 'invoice.pdf',
        PipelineType::AudioTranscription => 'client-call.m4a',
        PipelineType::DossierExport => "Dossier export #{$pipeline->pipelineable_id}",
    };
    $dossier = Dossier::query()->sole();

    $rows = processingContextRows();

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['subject'])->toBe([
            'type' => $expectedType,
            'id' => $pipeline->pipelineable_id,
            'label' => $expectedLabel,
            'context' => 'Acme Client · Payroll 2026',
            'href' => workspaceRoute('workspaces.dossiers.show', $tenant, ['dossier' => $dossier->id]),
        ]);
})->with('processing context types');

test('processing rows retain subject identity after the subject is deleted', function (PipelineType $type): void {
    ['tenant' => $tenant] = provisionWorkspace();
    $pipeline = processingContextPipeline($tenant, $type);
    $pipeline->pipelineable->delete();

    $rows = processingContextRows();

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['subject'])->toMatchArray([
            'id' => $pipeline->pipelineable_id,
            'label' => null,
            'context' => null,
            'href' => null,
        ]);
})->with('processing context types');

test('processing rows do not disclose another tenants subjects or runs', function (PipelineType $type): void {
    ['tenant' => $tenant] = provisionWorkspace();
    ['tenant' => $foreignTenant] = provisionWorkspace('Other firm');
    $foreignPipeline = processingContextPipeline($foreignTenant, $type);
    actingInWorkspace($tenant);
    $localPipeline = Pipeline::factory()->failed()->create([
        'tenant_id' => $tenant->id,
        'type' => $type,
        'pipelineable_type' => $foreignPipeline->pipelineable_type,
        'pipelineable_id' => $foreignPipeline->pipelineable_id,
    ]);

    $rows = processingContextRows();

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['id'])->toBe($localPipeline->id)
        ->and($rows[0]['subject'])->toMatchArray([
            'label' => null,
            'context' => null,
            'href' => null,
        ]);
})->with('processing context types');

test('processing context query counts stay constant as each subject type gains rows', function (PipelineType $type): void {
    ['tenant' => $tenant] = provisionWorkspace();
    processingContextPipeline($tenant, $type);
    $singleRowQueries = processingContextQueryCount();
    processingContextPipeline($tenant, $type);
    processingContextPipeline($tenant, $type);

    $multipleRowQueries = processingContextQueryCount();

    expect(processingContextRows())->toHaveCount(3)
        ->and($multipleRowQueries)->toBe($singleRowQueries);
})->with('processing context types');

test('an unregistered presenter leaves processing rows readable without a description', function (): void {
    ['tenant' => $tenant] = provisionWorkspace();
    $pipeline = processingContextPipeline($tenant, PipelineType::AudioTranscription);
    $this->app->instance(PipelineSubjectPresenterRegistry::class, new PipelineSubjectPresenterRegistry());

    $rows = processingContextRows();

    expect($rows[0]['subject'])->toBe([
        'type' => 'AudioRecording',
        'id' => $pipeline->pipelineable_id,
        'label' => null,
        'context' => null,
        'href' => null,
    ]);
});

test('processing context falls back to the dossier title when its client is unavailable', function (): void {
    ['tenant' => $tenant] = provisionWorkspace();
    processingContextPipeline($tenant, PipelineType::AudioTranscription);
    Client::query()->sole()->delete();

    $rows = processingContextRows();

    expect($rows[0]['subject']['context'])->toBe('Payroll 2026');
});

test('mixed process types are described together without per-row queries', function (): void {
    ['tenant' => $tenant] = provisionWorkspace();
    foreach (PipelineType::cases() as $type) {
        processingContextPipeline($tenant, $type);
    }
    $initialQueries = processingContextQueryCount();
    processingContextPipeline($tenant, PipelineType::OcrDocument);
    processingContextPipeline($tenant, PipelineType::AudioTranscription);

    $queries = processingContextQueryCount();
    $rows = processingContextRows();

    expect($queries)->toBe($initialQueries)
        ->and($rows)->toHaveCount(5)
        ->and(array_column(array_column($rows, 'subject'), 'type'))
        ->toContain('UploadedDocument', 'AudioRecording', 'DossierExport');
});

test('processing context is absent when the dossier is unavailable', function (): void {
    ['tenant' => $tenant] = provisionWorkspace();
    processingContextPipeline($tenant, PipelineType::AudioTranscription);
    Dossier::query()->sole()->delete();

    $rows = processingContextRows();

    expect($rows[0]['subject']['label'])->toBe('client-call.m4a')
        ->and($rows[0]['subject']['context'])->toBeNull();
});

/** @return list<array<string, mixed>> */
function processingContextRows(): array
{
    return resolve(FetchPipelineIndexQuery::class)->handle()->items();
}

function processingContextQueryCount(): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        processingContextRows();

        return count(DB::getQueryLog());
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }
}

function processingContextPipeline(Tenant $tenant, PipelineType $type): Pipeline
{
    $client = Client::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Acme Client']);
    $dossier = Dossier::factory()->create([
        'tenant_id' => $tenant->id,
        'client_id' => $client->id,
        'title' => 'Payroll 2026',
    ]);
    $subject = match ($type) {
        PipelineType::OcrDocument => UploadedDocument::factory()->create([
            'tenant_id' => $tenant->id,
            'document_request_id' => DocumentRequest::factory()->create([
                'tenant_id' => $tenant->id,
                'dossier_id' => $dossier->id,
            ])->id,
            'original_filename' => 'invoice.pdf',
        ]),
        PipelineType::AudioTranscription => AudioRecording::factory()->create([
            'tenant_id' => $tenant->id,
            'dossier_id' => $dossier->id,
            'original_filename' => 'client-call.m4a',
        ]),
        PipelineType::DossierExport => DossierExport::factory()->create([
            'tenant_id' => $tenant->id,
            'dossier_id' => $dossier->id,
        ]),
    };

    return Pipeline::factory()->failed()->for($subject, 'pipelineable')->create([
        'tenant_id' => $tenant->id,
        'type' => $type,
    ]);
}
