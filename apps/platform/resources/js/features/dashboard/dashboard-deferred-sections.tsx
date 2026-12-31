import { Deferred, usePage } from '@inertiajs/react';
import { Card, CardHeader } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import FollowUpSignalsCard from '@/features/dashboard/follow-up-signals-card';
import MyWorkCard from '@/features/dashboard/my-work-card';
import ProcessingNotice from '@/features/dashboard/processing-notice';
import type {
    DashboardFollowUpSignals,
    DashboardMyWork,
    DashboardProcessingHealth,
} from '@/features/dashboard/types';
import { useTranslation } from '@/hooks/use-translation';

const SKELETON_ROWS = ['first', 'second', 'third'] as const;

function CardSkeleton({ label }: { label: string }) {
    return (
        <Card
            aria-busy="true"
            aria-label={label}
            className="h-full rounded-xl pb-0 shadow-xs"
        >
            <CardHeader>
                <Skeleton className="h-5 w-32" />
            </CardHeader>
            <ul className="divide-ledger-rule border-ledger-rule divide-y border-t">
                {SKELETON_ROWS.map((row) => (
                    <li
                        key={row}
                        className="flex items-center justify-between gap-4 px-(--card-spacing) py-3"
                    >
                        <div className="space-y-1.5">
                            <Skeleton className="h-4 w-44" />
                            <Skeleton className="h-3 w-28" />
                        </div>
                        <Skeleton className="h-3 w-20" />
                    </li>
                ))}
            </ul>
        </Card>
    );
}

/**
 * The signed-in user's own queue.
 *
 * Deferred because it is per-user: the dashboard metrics cache is keyed by
 * tenant and date with no user segment, so this can never join it.
 */
export function DeferredMyWork() {
    const { t } = useTranslation();

    return (
        <Deferred
            data="my_work"
            fallback={<CardSkeleton label={t('Loading your work')} />}
        >
            <MyWorkSection />
        </Deferred>
    );
}

function MyWorkSection() {
    // Deferred children do not receive the prop — read it off the page.
    const myWork = usePage().props.my_work as DashboardMyWork;

    return <MyWorkCard myWork={myWork} />;
}

/**
 * Client stalls. Deferred because ClientAccessGrant and the portal-open
 * timestamp do not invalidate the dashboard cache, so these must stay live.
 */
export function DeferredFollowUpSignals() {
    const { t } = useTranslation();

    return (
        <Deferred
            data="follow_up_signals"
            fallback={<CardSkeleton label={t('Loading client signals')} />}
        >
            <FollowUpSignalsSection />
        </Deferred>
    );
}

function FollowUpSignalsSection() {
    const signals = usePage().props
        .follow_up_signals as DashboardFollowUpSignals;

    return <FollowUpSignalsCard signals={signals} />;
}

/**
 * Background-run health. No placeholder, because usually there is nothing to
 * show. The caller checks `can_view_processing_health` first, so this never
 * waits on a prop the server refused to send.
 */
export function DeferredProcessingNotice() {
    return (
        // An empty fragment, not null: Deferred throws on a falsy fallback.
        <Deferred data="processing_health" fallback={<></>}>
            <ProcessingNoticeSection />
        </Deferred>
    );
}

function ProcessingNoticeSection() {
    const health = usePage().props
        .processing_health as DashboardProcessingHealth;

    return <ProcessingNotice health={health} />;
}
