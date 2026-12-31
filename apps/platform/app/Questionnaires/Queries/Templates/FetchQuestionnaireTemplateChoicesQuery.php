<?php

declare(strict_types=1);

namespace App\Questionnaires\Queries\Templates;

use App\Questionnaires\Data\Templates\QuestionnaireTemplateChoiceData;
use App\Questionnaires\Models\QuestionnaireTemplate;

/**
 * Templates to start a dossier from. Items stay on the server: only the
 * builder needs them, to append them to a local draft.
 */
final class FetchQuestionnaireTemplateChoicesQuery
{
    /**
     * @return list<QuestionnaireTemplateChoiceData>
     */
    public function handle(): array
    {
        $templates = QuestionnaireTemplate::queryVisibleToCurrentTenant()
            ->select(['id', 'name'])
            ->withCount('items')
            ->oldest('name')
            ->get();

        /** @var list<QuestionnaireTemplateChoiceData> $choices */
        $choices = [];

        foreach ($templates as $template) {
            $choices[] = new QuestionnaireTemplateChoiceData(
                id: $template->id,
                name: $template->name,
                itemsCount: (int) $template->items_count,
            );
        }

        return $choices;
    }
}
