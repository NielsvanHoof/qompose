import { Head, setLayoutProps } from '@inertiajs/react';
import Heading from '@/components/primitives/heading';
import CreateDossierForm from '@/features/dossiers/create/create-dossier-form';
import type {
    DossierClientOption,
    DossierTemplateChoice,
    ResponsibleStaffOption,
} from '@/features/dossiers/types';
import { useCurrentWorkspace } from '@/hooks/use-current-workspace';
import { useTranslation } from '@/hooks/use-translation';
import {
    create as createDossier,
    index as dossierIndex,
} from '@/routes/workspaces/dossiers';

export default function CreateDossier({
    clients,
    responsible_staff: responsibleStaff,
    templates,
    can_create_client: canCreateClient,
}: {
    clients: DossierClientOption[];
    responsible_staff: ResponsibleStaffOption[];
    templates: DossierTemplateChoice[];
    can_create_client: boolean;
}) {
    const currentWorkspace = useCurrentWorkspace();
    const { t } = useTranslation();

    setLayoutProps({
        breadcrumbs: [
            {
                title: t('Dossiers'),
                href: dossierIndex(currentWorkspace),
            },
            {
                title: t('New dossier'),
                href: createDossier(currentWorkspace),
            },
        ],
    });

    return (
        <>
            <Head title={t('New dossier')} />

            <div className="mx-auto w-full max-w-xl p-4 md:p-8">
                <Heading
                    level={1}
                    title={t('New dossier')}
                    description={t(
                        'Choose who it is for and what you need from them.',
                    )}
                />

                <CreateDossierForm
                    clients={clients}
                    responsibleStaff={responsibleStaff}
                    templates={templates}
                    canCreateClient={canCreateClient}
                />
            </div>
        </>
    );
}
