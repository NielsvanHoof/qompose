import { useState } from 'react';
import InputError from '@/components/primitives/input-error';
import { Button } from '@/components/ui/button';
import { Field, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import ClientLanguageField from '@/features/clients/manage/client-language-field';
import type { DossierClientOption } from '@/features/dossiers/types';
import { useTranslation } from '@/hooks/use-translation';

/**
 * Who the dossier is for: an existing client, or one added on the spot.
 *
 * Only the visible half is mounted, so the form never submits both.
 */
export default function DossierClientFields({
    clients,
    canCreateClient,
    errors,
}: {
    clients: DossierClientOption[];
    canCreateClient: boolean;
    errors: Partial<Record<string, string>>;
}) {
    const { t } = useTranslation();
    const hasClients = clients.length > 0;
    const [isNew, setIsNew] = useState(!hasClients);

    const toggle =
        canCreateClient && hasClients ? (
            <Button
                type="button"
                variant="link"
                size="sm"
                className="h-auto p-0"
                onClick={() => setIsNew(!isNew)}
            >
                {isNew ? t('Choose an existing client') : t('Add a new client')}
            </Button>
        ) : null;

    if (isNew) {
        return (
            <fieldset className="space-y-4">
                <div className="flex items-center justify-between gap-3">
                    <legend className="text-sm font-medium">
                        {t('New client')}
                    </legend>
                    {toggle}
                </div>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field data-invalid={Boolean(errors['new_client.name'])}>
                        <FieldLabel htmlFor="new_client_name">
                            {t('Name')}
                        </FieldLabel>
                        <Input
                            id="new_client_name"
                            name="new_client[name]"
                            required
                            autoComplete="off"
                            aria-invalid={Boolean(errors['new_client.name'])}
                        />
                        <InputError message={errors['new_client.name']} />
                    </Field>
                    <Field data-invalid={Boolean(errors['new_client.email'])}>
                        <FieldLabel htmlFor="new_client_email">
                            {t('Email address')}
                        </FieldLabel>
                        <Input
                            id="new_client_email"
                            name="new_client[email]"
                            type="email"
                            required
                            autoComplete="off"
                            aria-invalid={Boolean(errors['new_client.email'])}
                        />
                        <InputError message={errors['new_client.email']} />
                    </Field>
                </div>
                <ClientLanguageField
                    name="new_client[locale]"
                    error={errors['new_client.locale']}
                />
            </fieldset>
        );
    }

    return (
        <Field data-invalid={Boolean(errors.client_id)}>
            <div className="flex items-center justify-between gap-3">
                <FieldLabel htmlFor="client_id">{t('Client')}</FieldLabel>
                {toggle}
            </div>
            <Select
                isRequired
                name="client_id"
                placeholder={t('Select a client')}
                aria-label={t('Select a client')}
            >
                <SelectTrigger
                    id="client_id"
                    className="w-full"
                    aria-invalid={Boolean(errors.client_id)}
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent className="bg-background space-y-1 p-1">
                    <SelectGroup>
                        {clients.map((client) => (
                            <SelectItem
                                key={client.id}
                                id={client.id.toString()}
                                textValue={client.name}
                                className="flex flex-col"
                            >
                                <span className="font-medium">
                                    {client.name}
                                </span>
                                <span className="text-muted-foreground text-xs">
                                    {client.email}
                                </span>
                            </SelectItem>
                        ))}
                    </SelectGroup>
                </SelectContent>
            </Select>
            <InputError message={errors.client_id} />
        </Field>
    );
}
