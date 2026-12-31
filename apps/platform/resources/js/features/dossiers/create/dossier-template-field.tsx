import { useState } from 'react';
import InputError from '@/components/primitives/input-error';
import { Field, FieldDescription, FieldLabel } from '@/components/ui/field';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { DossierTemplateChoice } from '@/features/dossiers/types';
import { useTranslation } from '@/hooks/use-translation';

/** React Aria Select has no empty key; the hidden input maps this to "". */
const EMPTY_FORM = '__empty__';

export default function DossierTemplateField({
    templates,
    onSelect,
    error,
}: {
    templates: DossierTemplateChoice[];
    onSelect: (template: DossierTemplateChoice | null) => void;
    error?: string;
}) {
    const { t } = useTranslation();
    const [selectedKey, setSelectedKey] = useState(EMPTY_FORM);
    const selected =
        templates.find((template) => template.id.toString() === selectedKey) ??
        null;

    return (
        <Field data-invalid={Boolean(error)}>
            <FieldLabel htmlFor="questionnaire_template_id">
                {t('Start from a template')}
            </FieldLabel>
            <Select
                aria-label={t('Start from a template')}
                selectedKey={selectedKey}
                onSelectionChange={(key) => {
                    const nextKey = String(key ?? EMPTY_FORM);
                    setSelectedKey(nextKey);
                    onSelect(
                        templates.find(
                            (template) => template.id.toString() === nextKey,
                        ) ?? null,
                    );
                }}
            >
                <SelectTrigger
                    id="questionnaire_template_id"
                    className="w-full"
                    aria-invalid={Boolean(error)}
                >
                    <SelectValue>
                        {selected?.name ?? t('No template, start empty')}
                    </SelectValue>
                </SelectTrigger>
                <SelectContent className="bg-background space-y-1 p-1">
                    <SelectGroup>
                        <SelectItem id={EMPTY_FORM}>
                            {t('No template, start empty')}
                        </SelectItem>
                        {templates.map((template) => (
                            <SelectItem
                                key={template.id}
                                id={template.id.toString()}
                                textValue={template.name}
                            >
                                <span>
                                    {template.name}{' '}
                                    <span className="text-muted-foreground text-xs">
                                        {t(':count questions', {
                                            count: template.items_count,
                                        })}
                                    </span>
                                </span>
                            </SelectItem>
                        ))}
                    </SelectGroup>
                </SelectContent>
            </Select>
            <input
                type="hidden"
                name="questionnaire_template_id"
                value={selected?.id ?? ''}
            />
            <FieldDescription>
                {selected
                    ? t('You can still change the questions afterwards.')
                    : t('You add the questions in the next step.')}
            </FieldDescription>
            <InputError message={error} />
        </Field>
    );
}
