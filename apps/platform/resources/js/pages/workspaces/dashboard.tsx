import { Head, setLayoutProps } from '@inertiajs/react';
import EmptyState from '@/components/primitives/empty-state';
import Heading from '@/components/primitives/heading';
import { LinkButton } from '@/components/ui/button';
import {
    DeferredFollowUpSignals,
    DeferredMyWork,
    DeferredProcessingNotice,
} from '@/features/dashboard/dashboard-deferred-sections';
import DocumentsReceivedCard from '@/features/dashboard/documents-received-card';
import StatCards from '@/features/dashboard/stat-cards';
import type { WorkspaceDashboardMetrics } from '@/features/dashboard/types';
import { useCurrentWorkspace } from '@/hooks/use-current-workspace';
import { useTranslation } from '@/hooks/use-translation';
import { dashboard as workspaceDashboard } from '@/routes/workspaces';
import { create as createClient } from '@/routes/workspaces/clients';
import { create as createDossier } from '@/routes/workspaces/dossiers';

/**
 * Workspace dashboard: headline counts, one trend, and what to pick up next.
 *
 * The counts and the trend are in the first response. The two lists and the
 * processing notice arrive as deferred props, so the page paints immediately.
 */
export default function WorkspaceDashboard({
    metrics,
    can_view_processing_health: canViewProcessingHealth = false,
}: {
    metrics: WorkspaceDashboardMetrics;
    can_view_processing_health?: boolean;
}) {
    const currentWorkspace = useCurrentWorkspace();
    const { t } = useTranslation();

    setLayoutProps({
        breadcrumbs: [
            {
                title: t('Dashboard'),
                href: workspaceDashboard(currentWorkspace),
            },
        ],
    });

    return (
        <>
            <Head title={t('Dashboard')} />

            <div className="mx-auto flex w-full max-w-6xl flex-col gap-4 p-4 md:p-8">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <Heading
                        level={1}
                        className="mb-0"
                        title={t('Dashboard')}
                    />

                    <div className="flex flex-wrap gap-2">
                        <LinkButton
                            variant="outline"
                            href={createClient(currentWorkspace).url}
                        >
                            {t('New client')}
                        </LinkButton>
                        <LinkButton href={createDossier(currentWorkspace).url}>
                            {t('New dossier')}
                        </LinkButton>
                    </div>
                </div>

                {metrics.open_dossiers === 0 ? (
                    <EmptyState
                        variant="panel"
                        bordered
                        title={t('No open dossiers')}
                        description={t(
                            'Create a dossier to start collecting documents.',
                        )}
                    />
                ) : (
                    <>
                        <StatCards metrics={metrics} />

                        <div className="grid gap-4 lg:grid-cols-3">
                            <div className="min-w-0 lg:col-span-2">
                                <DocumentsReceivedCard
                                    trend={metrics.weekly_throughput}
                                />
                            </div>
                            {/* First on mobile: work before figures. */}
                            <div className="min-w-0 max-lg:order-first">
                                <DeferredMyWork />
                            </div>
                        </div>

                        <DeferredFollowUpSignals />
                    </>
                )}

                {canViewProcessingHealth && <DeferredProcessingNotice />}
            </div>
        </>
    );
}
