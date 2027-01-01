<?php

declare(strict_types=1);

namespace App\Questionnaires\Data\Templates;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Template choice on the create-dossier form, applied on the server.
 */
#[TypeScript]
final class QuestionnaireTemplateChoiceData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly int $itemsCount,
    ) {}
}
