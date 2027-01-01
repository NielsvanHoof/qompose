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
import { useTranslation } from '@/hooks/use-translation';

export default function ClientLanguageField({
    name = 'locale',
    defaultLocale,
    error,
}: {
    name?: string;
    defaultLocale?: string | null;
    error?: string;
}) {
    const { t, locale, availableLocales } = useTranslation();

    return (
        <Field data-invalid={Boolean(error)}>
            <FieldLabel htmlFor="locale">{t('Language')}</FieldLabel>
            {/* React Aria Select ignores FieldLabel+htmlFor. */}
            <Select
                name={name}
                aria-label={t('Language')}
                defaultSelectedKey={defaultLocale ?? locale}
            >
                <SelectTrigger
                    id="locale"
                    className="w-full"
                    aria-invalid={Boolean(error)}
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent className="bg-background space-y-1 p-1">
                    <SelectGroup>
                        {availableLocales.map((option) => (
                            <SelectItem
                                key={option.code}
                                id={option.code}
                                textValue={option.label}
                            >
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectGroup>
                </SelectContent>
            </Select>
            <FieldDescription>
                {t('Emails to this client are written in this language.')}
            </FieldDescription>
            <InputError message={error} />
        </Field>
    );
}
