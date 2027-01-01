import { ArrowRight, Plus } from 'lucide-react';
import type { ReactNode } from 'react';
import { LinkButton } from '@/components/ui/button';
import { useDossierCapabilities } from '@/features/dossiers/permissions/dossier-permissions-context';
import { dossierNextStep } from '@/features/dossiers/stage/dossier-next-step';
import type { Dossier } from '@/features/dossiers/types';
import SendToClientDialog, {
    type Delivery,
} from '@/features/portal/send-to-client-dialog';
import { useCurrentWorkspace } from '@/hooks/use-current-workspace';
import { useFormatters } from '@/hooks/use-formatters';
import { useTranslation } from '@/hooks/use-translation';
import {
    builder as builderDossier,
    review as reviewDossier,
} from '@/routes/workspaces/dossiers';

/**
 * What to do now, and the button that does it. The page has no other primary
 * action, so this is always the answer to "what does this dossier need?".
 */
export default function DossierNextStepCard({
    dossier,
    onDelivered,
}: {
    dossier: Dossier;
    onDelivered: (delivery: Delivery) => void;
}) {
    const { t } = useTranslation();
    const { formatDate } = useFormatters();
    const { canManage, canReview, canCreateInvite } = useDossierCapabilities();
    const routeArgs = { tenant: useCurrentWorkspace(), dossier: dossier.id };
    const { submitted, pending, rejected, total } = dossier.review_summary;
    const outstanding = pending + rejected;

    switch (dossierNextStep(dossier)) {
        case null:
            return null;

        case 'build':
            return (
                <NextStep
                    title={t('Add your questions')}
                    description={t(
                        'Decide which documents and answers you need from :name.',
                        { name: dossier.client.name },
                    )}
                >
                    {canManage ? (
                        <LinkButton href={builderDossier(routeArgs).url}>
                            <Plus aria-hidden="true" />
                            {t('Build form')}
                        </LinkButton>
                    ) : null}
                </NextStep>
            );

        case 'send':
            return (
                <NextStep
                    title={t('Ready to send')}
                    description={
                        total === 1
                            ? t(
                                  'The form has 1 question. :name does not see it until you send it.',
                                  { name: dossier.client.name },
                              )
                            : t(
                                  'The form has :count questions. :name does not see it until you send it.',
                                  { count: total, name: dossier.client.name },
                              )
                    }
                >
                    {canCreateInvite ? (
                        <SendToClientDialog
                            dossierId={dossier.id}
                            client={dossier.client}
                            reminderIntervalDays={
                                dossier.reminder_interval_days
                            }
                            canShareSilently={dossier.access_grants.some(
                                (grant) =>
                                    grant.is_client_level && grant.is_valid,
                            )}
                            onDelivered={onDelivered}
                        />
                    ) : null}
                </NextStep>
            );

        case 'review':
            return (
                <NextStep
                    title={
                        submitted === 1
                            ? t('1 answer is ready to review')
                            : t(':count answers are ready to review', {
                                  count: submitted,
                              })
                    }
                    description={
                        outstanding === 0
                            ? t('The client has provided everything.')
                            : outstanding === 1
                              ? t('1 more is still with the client.')
                              : t(':count more are still with the client.', {
                                    count: outstanding,
                                })
                    }
                >
                    {canReview ? (
                        <LinkButton href={reviewDossier(routeArgs).url}>
                            <ArrowRight aria-hidden="true" />
                            {t('Review answers')}
                        </LinkButton>
                    ) : null}
                </NextStep>
            );

        case 'complete':
            return (
                <NextStep
                    title={t('Everything is approved')}
                    description={t(
                        'Complete the dossier to close it for changes.',
                    )}
                >
                    {canReview ? (
                        <LinkButton href={reviewDossier(routeArgs).url}>
                            <ArrowRight aria-hidden="true" />
                            {t('Go to completion')}
                        </LinkButton>
                    ) : null}
                </NextStep>
            );

        case 'waiting':
            return (
                <NextStep
                    title={t('Waiting for :name', {
                        name: dossier.client.name,
                    })}
                    description={
                        dossier.next_reminder_at
                            ? t(
                                  'Nothing to do now. The next automatic reminder goes out on :date.',
                                  {
                                      date: formatDate(
                                          dossier.next_reminder_at,
                                      ),
                                  },
                              )
                            : t(
                                  'Nothing to do now. Answers appear here as they come in.',
                              )
                    }
                />
            );
    }
}

function NextStep({
    title,
    description,
    children,
}: {
    title: string;
    description: string;
    children?: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <section
            aria-label={t('Next step')}
            className="bg-card ring-foreground/10 flex flex-col gap-4 rounded-lg px-5 py-4 ring-1 sm:flex-row sm:items-center sm:justify-between"
        >
            <div className="min-w-0 space-y-0.5">
                <h2 className="text-base font-semibold text-pretty">{title}</h2>
                <p className="text-muted-foreground text-sm text-pretty">
                    {description}
                </p>
            </div>
            {children ? <div className="shrink-0">{children}</div> : null}
        </section>
    );
}
