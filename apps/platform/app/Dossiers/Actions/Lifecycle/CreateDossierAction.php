<?php

declare(strict_types=1);

namespace App\Dossiers\Actions\Lifecycle;

use App\Clients\Actions\CreateClientAction;
use App\Dossiers\Actions\Builder\ApplyQuestionnaireTemplateToDossierAction;
use App\Dossiers\Models\Dossier;
use Illuminate\Support\Facades\DB;

/**
 * Persist a new dossier for the current tenant, together with the client and
 * the questionnaire it starts from when those were chosen on the same form.
 */
final readonly class CreateDossierAction
{
    public function __construct(
        private CreateClientAction $createClient,
        private ApplyQuestionnaireTemplateToDossierAction $applyQuestionnaireTemplate,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>|null  $newClient
     */
    public function handle(array $attributes, ?array $newClient = null, ?int $templateId = null): Dossier
    {
        return DB::transaction(function () use ($attributes, $newClient, $templateId): Dossier {
            if ($newClient !== null) {
                $attributes['client_id'] = $this->createClient->handle($newClient)->id;
            }

            $dossier = Dossier::query()->create($attributes);

            if ($templateId !== null) {
                $this->applyQuestionnaireTemplate->handle($dossier, $templateId);
            }

            return $dossier;
        });
    }
}
