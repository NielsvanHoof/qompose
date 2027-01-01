import { lazy, Suspense } from 'react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import type { DashboardTrendPoint } from '@/features/dashboard/types';
import { useTranslation } from '@/hooks/use-translation';

/**
 * Split out because recharts brings d3, redux and immer with it: a lot to send
 * before first paint. The figure above the chart renders without it.
 */
const DocumentsReceivedChart = lazy(
    () => import('@/features/dashboard/documents-received-chart'),
);

export default function DocumentsReceivedCard({
    trend,
}: {
    trend: DashboardTrendPoint[];
}) {
    const { t } = useTranslation();
    const total = trend.reduce(
        (running, week) => running + week.documents_received,
        0,
    );

    return (
        <Card className="h-full rounded-xl shadow-xs">
            <CardHeader>
                <CardTitle>{t('Documents received')}</CardTitle>
                <p className="font-display text-3xl font-semibold tracking-tight">
                    {total}
                </p>
                <CardDescription>{t('In the last 8 weeks')}</CardDescription>
            </CardHeader>
            {total > 0 && (
                <CardContent>
                    <Suspense
                        fallback={
                            <Skeleton
                                className="h-48 w-full"
                                aria-label={t('Loading trend')}
                            />
                        }
                    >
                        <DocumentsReceivedChart trend={trend} />
                    </Suspense>
                </CardContent>
            )}
        </Card>
    );
}
