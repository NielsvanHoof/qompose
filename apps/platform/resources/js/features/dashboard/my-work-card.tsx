import { Link, usePage } from '@inertiajs/react';
import DaysRemainingLabel from '@/components/primitives/days-remaining-label';
import EmptyState from '@/components/primitives/empty-state';
import {
    Card,
    CardAction,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    DashboardDossierRow,
    DashboardList,
    dashboardRowClass,
} from '@/features/dashboard/dashboard-dossier-list';
import type { DashboardMyWork } from '@/features/dashboard/types';
import { useCurrentWorkspace } from '@/hooks/use-current-workspace';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { index as dossierIndex } from '@/routes/workspaces/dossiers';

/**
 * What the signed-in user should pick up next: submissions to review, then
 * their own deadlines, most urgent first.
 */
export default function MyWorkCard({ myWork }: { myWork: DashboardMyWork }) {
    const { t } = useTranslation();
    const currentWorkspace = useCurrentWorkspace();
    const responsible = usePage().props.auth.user?.id;

    const isEmpty =
        myWork.awaiting_my_review === 0 && myWork.agenda.length === 0;

    return (
        <Card className={cn('h-full rounded-xl shadow-xs', !isEmpty && 'pb-0')}>
            <CardHeader>
                <CardTitle>{t('Your work')}</CardTitle>
                {myWork.assigned_open > 0 && (
                    <CardAction className="row-span-1">
                        <Link
                            href={dossierIndex(currentWorkspace, {
                                query: {
                                    filter: { queue: 'open', responsible },
                                },
                            })}
                            className="text-muted-foreground focus-visible:ring-ring rounded-sm text-xs underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:outline-none"
                        >
                            {t('View all (:count)', {
                                count: myWork.assigned_open,
                            })}
                        </Link>
                    </CardAction>
                )}
            </CardHeader>

            {isEmpty ? (
                <CardContent>
                    <EmptyState
                        title={
                            myWork.assigned_open === 0
                                ? t('Nothing is assigned to you right now.')
                                : t(
                                      'Nothing of yours is due in the next 7 days.',
                                  )
                        }
                    />
                </CardContent>
            ) : (
                <DashboardList>
                    {myWork.awaiting_my_review > 0 && (
                        <li>
                            <Link
                                href={dossierIndex(currentWorkspace, {
                                    query: {
                                        filter: {
                                            queue: 'needs_review',
                                            responsible,
                                        },
                                    },
                                })}
                                className={dashboardRowClass}
                            >
                                <span className="text-sm font-medium">
                                    {t('Awaiting your review')}
                                </span>
                                <span className="font-data text-primary text-sm font-semibold">
                                    {myWork.awaiting_my_review}
                                </span>
                            </Link>
                        </li>
                    )}
                    {myWork.agenda.map((item) => (
                        <DashboardDossierRow
                            key={item.id}
                            dossierId={item.id}
                            title={item.title}
                            clientName={item.client_name}
                        >
                            <DaysRemainingLabel
                                daysRemaining={item.days_remaining}
                            />
                        </DashboardDossierRow>
                    ))}
                    {myWork.agenda.length === 0 && (
                        <li className="text-muted-foreground px-(--card-spacing) py-3 text-xs">
                            {t('Nothing of yours is due in the next 7 days.')}
                        </li>
                    )}
                </DashboardList>
            )}
        </Card>
    );
}
