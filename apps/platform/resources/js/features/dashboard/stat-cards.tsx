import { Link } from '@inertiajs/react';
import { CircleAlert, Clock3, FolderOpen, ScanSearch } from 'lucide-react';
import type { WorkspaceDashboardMetrics } from '@/features/dashboard/types';
import { useCurrentWorkspace } from '@/hooks/use-current-workspace';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { index as dossierIndex } from '@/routes/workspaces/dossiers';

/**
 * The firm's headline counts, each opening the matching dossier list.
 */
export default function StatCards({
    metrics,
}: {
    metrics: Pick<
        WorkspaceDashboardMetrics,
        'open_dossiers' | 'needs_review' | 'awaiting_client' | 'overdue'
    >;
}) {
    const { t } = useTranslation();
    const currentWorkspace = useCurrentWorkspace();
    const queueHref = (queue: string) =>
        dossierIndex(currentWorkspace, { query: { filter: { queue } } });

    const stats = [
        {
            key: 'needs_review',
            label: t('Needs review'),
            count: metrics.needs_review,
            href: queueHref('needs_review'),
            icon: ScanSearch,
            tone: 'bg-brand-muted text-brand-foreground',
        },
        {
            key: 'overdue',
            label: t('Overdue'),
            count: metrics.overdue,
            href: queueHref('overdue'),
            icon: CircleAlert,
            tone: 'bg-destructive/10 text-destructive',
        },
        {
            key: 'awaiting_client',
            label: t('Awaiting client'),
            count: metrics.awaiting_client,
            href: queueHref('awaiting_client'),
            icon: Clock3,
            tone: 'bg-warning-muted text-warning-foreground',
        },
        {
            key: 'open_dossiers',
            label: t('Open dossiers'),
            count: metrics.open_dossiers,
            href: queueHref('open'),
            icon: FolderOpen,
            tone: 'bg-muted text-muted-foreground',
        },
    ];

    return (
        <ul className="grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-4">
            {stats.map((stat) => (
                <li key={stat.key}>
                    <Link
                        href={stat.href}
                        className="bg-card ring-foreground/10 hover:ring-foreground/20 focus-visible:ring-ring flex h-full flex-col justify-between gap-3 rounded-xl p-4 shadow-xs ring-1 transition-shadow hover:shadow-md focus-visible:ring-2 focus-visible:outline-none md:p-5"
                    >
                        <span className="flex items-start justify-between gap-2">
                            <span className="text-muted-foreground text-sm font-medium">
                                {stat.label}
                            </span>
                            <span
                                className={cn(
                                    'flex size-8 shrink-0 items-center justify-center rounded-lg',
                                    stat.count === 0
                                        ? 'bg-muted text-muted-foreground'
                                        : stat.tone,
                                )}
                            >
                                <stat.icon className="size-4" aria-hidden />
                            </span>
                        </span>
                        <span className="font-display text-3xl font-semibold tracking-tight">
                            {stat.count}
                        </span>
                    </Link>
                </li>
            ))}
        </ul>
    );
}
