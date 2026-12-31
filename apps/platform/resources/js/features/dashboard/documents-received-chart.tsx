import { useId } from 'react';
import { Area, AreaChart, CartesianGrid, XAxis, YAxis } from 'recharts';
import {
    type ChartConfig,
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
} from '@/components/ui/chart';
import type { DashboardTrendPoint } from '@/features/dashboard/types';
import { useFormatters } from '@/hooks/use-formatters';
import { useTranslation } from '@/hooks/use-translation';

/**
 * Documents received per week. One series, so the card title is its legend; the
 * hidden table gives screen readers the same numbers.
 */
export default function DocumentsReceivedChart({
    trend,
}: {
    trend: DashboardTrendPoint[];
}) {
    const { t } = useTranslation();
    const { formatDate } = useFormatters();
    const gradientId = `documents-received-${useId().replace(/:/g, '')}`;

    const config = {
        documents_received: {
            label: t('Documents received'),
            // A var() reference, not a resolved colour: dark mode flips a class
            // on <html>, so this re-resolves with no JS.
            color: 'var(--chart-1)',
        },
    } satisfies ChartConfig;

    const data = trend.map((point) => ({
        ...point,
        label: formatDate(point.week_start, {
            day: 'numeric',
            month: 'short',
        }),
    }));

    return (
        <>
            <ChartContainer
                config={config}
                className="aspect-auto h-48 w-full"
                aria-hidden
            >
                <AreaChart
                    data={data}
                    accessibilityLayer={false}
                    margin={{ top: 8, right: 16, bottom: 0, left: 0 }}
                >
                    <defs>
                        <linearGradient
                            id={gradientId}
                            x1="0"
                            y1="0"
                            x2="0"
                            y2="1"
                        >
                            <stop
                                offset="0%"
                                stopColor="var(--color-documents_received)"
                                stopOpacity={0.25}
                            />
                            <stop
                                offset="100%"
                                stopColor="var(--color-documents_received)"
                                stopOpacity={0}
                            />
                        </linearGradient>
                    </defs>
                    <CartesianGrid vertical={false} />
                    <XAxis
                        dataKey="label"
                        tickLine={false}
                        axisLine={false}
                        tickMargin={8}
                        minTickGap={16}
                    />
                    <YAxis
                        width={28}
                        tickLine={false}
                        axisLine={false}
                        tickCount={4}
                        allowDecimals={false}
                    />
                    <ChartTooltip
                        content={<ChartTooltipContent className="min-w-44" />}
                    />
                    <Area
                        dataKey="documents_received"
                        type="monotone"
                        stroke="var(--color-documents_received)"
                        strokeWidth={2}
                        fill={`url(#${gradientId})`}
                        activeDot={{ r: 4 }}
                        isAnimationActive={false}
                    />
                </AreaChart>
            </ChartContainer>

            <table className="sr-only">
                <caption>{t('Documents received')}</caption>
                <tbody>
                    {data.map((point) => (
                        <tr key={point.week_start}>
                            <th scope="row">{point.label}</th>
                            <td>{point.documents_received}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </>
    );
}
