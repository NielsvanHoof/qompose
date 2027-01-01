import { Form } from '@inertiajs/react';
import { useState } from 'react';
import DossierController from '@/actions/App/Dossiers/Http/Controllers/Lifecycle/DossierController';
import EmptyState from '@/components/primitives/empty-state';
import InputError from '@/components/primitives/input-error';
import { Button, LinkButton } from '@/components/ui/button';
import { Field, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import DossierClientFields from '@/features/dossiers/create/dossier-client-fields';
import DossierTemplateField from '@/features/dossiers/create/dossier-template-field';
import DossierFollowUpFields from '@/features/dossiers/follow-up/dossier-follow-up-fields';
import type {
    DossierClientOption,
    DossierTemplateChoice,
    ResponsibleStaffOption,
} from '@/features/dossiers/types';
import { useCurrentWorkspace } from '@/hooks/use-current-workspace';
import { useDefaultReminderIntervalDays } from '@/hooks/use-firm-settings';
import { useTranslation } from '@/hooks/use-translation';
import { index as clientIndex } from '@/routes/workspaces/clients';
import { index as dossierIndex } from '@/routes/workspaces/dossiers';

/**
 * Create-dossier form, or an empty-state for staff with no client to pick and
 * no right to add one.
 */
export default function CreateDossierForm({
    clients,
    responsibleStaff,
    templates,
    canCreateClient,
}: {
    clients: DossierClientOption[];
    responsibleStaff: ResponsibleStaffOption[];
    templates: DossierTemplateChoice[];
    canCreateClient: boolean;
}) {
    const currentWorkspace = useCurrentWorkspace();
    const { t } = useTranslation();
    // Prefills only here: the edit form passes the dossier's own interval, so a
    // dossier with reminders deliberately off is never handed the firm default.
    const defaultReminderIntervalDays = useDefaultReminderIntervalDays();

    const [title, setTitle] = useState('');
    // A name the user typed is theirs; choosing a template must not replace it.
    const [hasOwnTitle, setHasOwnTitle] = useState(false);

    if (clients.length === 0 && !canCreateClient) {
        return (
            <EmptyState
                className="mt-6"
                title={t('Create a client before creating a dossier.')}
                variant="panel"
                bordered
                action={
                    <LinkButton href={clientIndex(currentWorkspace).url}>
                        {t('Go to clients')}
                    </LinkButton>
                }
            />
        );
    }

    return (
        <Form {...DossierController.store.form(currentWorkspace)}>
            {({ errors, processing }) => (
                <FieldGroup className="mt-6 gap-6">
                    <DossierClientFields
                        clients={clients}
                        canCreateClient={canCreateClient}
                        errors={errors}
                    />

                    {templates.length > 0 ? (
                        <DossierTemplateField
                            templates={templates}
                            onSelect={(template) => {
                                if (!hasOwnTitle) {
                                    setTitle(template?.name ?? '');
                                }
                            }}
                            error={errors.questionnaire_template_id}
                        />
                    ) : null}

                    <Field data-invalid={Boolean(errors.title)}>
                        <FieldLabel htmlFor="title">
                            {t('Dossier name')}
                        </FieldLabel>
                        <Input
                            id="title"
                            name="title"
                            required
                            value={title}
                            onChange={(event) => {
                                setTitle(event.target.value);
                                setHasOwnTitle(event.target.value !== '');
                            }}
                            placeholder={t('2025 payroll documents')}
                            aria-invalid={Boolean(errors.title)}
                        />
                        <InputError message={errors.title} />
                    </Field>

                    <Field data-invalid={Boolean(errors.reference)}>
                        <FieldLabel htmlFor="reference">
                            {t('Reference (optional)')}
                        </FieldLabel>
                        <Input
                            id="reference"
                            name="reference"
                            placeholder={t('PAY-2025-001')}
                            aria-invalid={Boolean(errors.reference)}
                        />
                        <InputError message={errors.reference} />
                    </Field>

                    <DossierFollowUpFields
                        responsibleStaff={responsibleStaff}
                        defaultReminderIntervalDays={
                            defaultReminderIntervalDays
                        }
                        errors={errors}
                    />

                    <Field orientation="horizontal" className="gap-3">
                        <Button type="submit" isDisabled={processing}>
                            {processing && <Spinner />}
                            {t('Create dossier')}
                        </Button>
                        <LinkButton
                            variant="ghost"
                            href={dossierIndex(currentWorkspace).url}
                        >
                            {t('Cancel')}
                        </LinkButton>
                    </Field>
                </FieldGroup>
            )}
        </Form>
    );
}
