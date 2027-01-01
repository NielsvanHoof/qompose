import { Link } from '@inertiajs/react';
import { ChevronRight, CircleAlert } from 'lucide-react';
import type { DashboardProcessingHealth } from '@/features/dashboard/types';
import { useCurrentWorkspace } from '@/hooks/use-current-workspace';
import { useTranslation } from '@/hooks/use-translation';
import { index as pipelineIndex } from '@/routes/workspaces/pipelines';

/**
 * One line when a scan, transcription or export needs a person, and nothing at
 * all while everything is running normally.
 */
export default function ProcessingNotice({
    health,
}: {
    health: DashboardProcessingHealth;
}) {
    const { t } = useTranslation();
    const currentWorkspace = useCurrentWorkspace();
    const total = health.failed + health.stuck;

    if (total === 0) {
        return null;
    }

    // The list filters on one status, so a mix of both opens unfiltered.
    const status =
        health.stuck === 0 ? 'failed' : health.failed === 0 ? 'stuck' : null;

    return (
        <Link
            href={pipelineIndex(
                currentWorkspace,
                status === null ? undefined : { query: { filter: { status } } },
            )}
            className="bg-card ring-foreground/10 hover:bg-muted/50 focus-visible:ring-ring flex items-center gap-2 rounded-xl px-4 py-3 text-sm shadow-xs ring-1 transition-colors focus-visible:ring-2 focus-visible:outline-none"
        >
            <CircleAlert
                className="text-destructive size-4 shrink-0"
                aria-hidden
            />
            <span className="min-w-0 flex-1">
                {total === 1
                    ? t('1 processing task needs attention')
                    : t(':count processing tasks need attention', {
                          count: total,
                      })}
            </span>
            <ChevronRight
                className="text-muted-foreground size-4 shrink-0"
                aria-hidden
            />
        </Link>
    );
}
