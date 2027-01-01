import { useState } from 'react';
import EmptyState from '@/components/primitives/empty-state';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    DashboardDossierRow,
    DashboardList,
} from '@/features/dashboard/dashboard-dossier-list';
import type {
    DashboardFollowUpItem,
    DashboardFollowUpSignals,
} from '@/features/dashboard/types';
import DossierReminderComposeDialog from '@/features/dossiers/follow-up/dossier-reminder-compose-dialog';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

type Translate = ReturnType<typeof useTranslation>['t'];

const VISIBLE_ROWS = 5;

type FollowUpRow = {
    item: DashboardFollowUpItem;
    reasons: string[];
};

function expiringReason(days: number | null, t: Translate): string {
    if (days === null) {
        return t('Link expires soon');
    }

    if (days <= 0) {
        return t('Link expires today');
    }

    return days === 1
        ? t('Link expires tomorrow')
        : t('Link expires in :count days', { count: days });
}

function neverOpenedReason(days: number | null, t: Translate): string {
    return days === null
        ? t('Invitation not opened')
        : t('Invited :count days ago, not opened', { count: days });
}

function goneQuietReason(days: number | null, t: Translate): string {
    return days === null
        ? t('No recent activity')
        : t('Last opened :count days ago', { count: days });
}

/**
 * One row per dossier, expiring links first because they have a deadline. A
 * dossier flagged for two reasons keeps both on its single row.
 */
function followUpRows(
    signals: DashboardFollowUpSignals,
    t: Translate,
): FollowUpRow[] {
    const rows = new Map<number, FollowUpRow>();

    const add = (
        items: readonly DashboardFollowUpItem[],
        reason: (days: number | null, t: Translate) => string,
    ) => {
        for (const item of items) {
            const row = rows.get(item.id) ?? { item, reasons: [] };
            const text = reason(item.days, t);

            if (!row.reasons.includes(text)) {
                row.reasons.push(text);
            }

            rows.set(item.id, row);
        }
    };

    add(signals.expiring_links, expiringReason);
    add(signals.never_opened, neverOpenedReason);
    add(signals.gone_quiet, goneQuietReason);

    return [...rows.values()];
}

/** What can still be done about a row today: remind, or nothing more. */
function FollowUpAction({
    item,
    isSent,
    onSent,
}: {
    item: DashboardFollowUpItem;
    isSent: boolean;
    onSent: () => void;
}) {
    const { t } = useTranslation();

    return (
        <div className="flex shrink-0 justify-end pr-(--card-spacing) sm:w-36">
            {isSent || item.contacted_today ? (
                <span className="text-muted-foreground text-xs">
                    {t('Contacted today')}
                </span>
            ) : item.can_remind ? (
                <DossierReminderComposeDialog
                    dossierId={item.id}
                    clientName={item.client_name}
                    options={{
                        only: ['follow_up_signals'],
                        preserveScroll: true,
                    }}
                    onSent={onSent}
                    trigger={
                        <Button
                            variant="outline"
                            size="sm"
                            aria-label={t('Remind :client', {
                                client: item.client_name,
                            })}
                        >
                            {t('Remind')}
                        </Button>
                    }
                />
            ) : null}
        </div>
    );
}

/**
 * Clients who have gone silent, or are about to be locked out.
 */
export default function FollowUpSignalsCard({
    signals,
}: {
    signals: DashboardFollowUpSignals;
}) {
    const { t } = useTranslation();
    const [isExpanded, setIsExpanded] = useState(false);
    // The mail is queued, so the server may not report it as sent yet.
    const [sentIds, setSentIds] = useState<readonly number[]>([]);

    const rows = followUpRows(signals, t);
    const visibleRows = isExpanded ? rows : rows.slice(0, VISIBLE_ROWS);
    const hasActions = rows.some(
        ({ item }) =>
            item.can_remind ||
            item.contacted_today ||
            sentIds.includes(item.id),
    );
    const hiddenCount = rows.length - visibleRows.length;

    return (
        <Card className={cn('rounded-xl shadow-xs', rows.length > 0 && 'pb-0')}>
            <CardHeader>
                <CardTitle>{t('Client follow-up')}</CardTitle>
            </CardHeader>

            {rows.length === 0 ? (
                <CardContent>
                    <EmptyState title={t('No follow-up needed')} />
                </CardContent>
            ) : (
                <div>
                    <DashboardList>
                        {visibleRows.map(({ item, reasons }) => (
                            <DashboardDossierRow
                                key={item.id}
                                dossierId={item.id}
                                title={item.title}
                                clientName={item.client_name}
                                showInitials
                                action={
                                    hasActions ? (
                                        <FollowUpAction
                                            item={item}
                                            isSent={sentIds.includes(item.id)}
                                            onSent={() =>
                                                setSentIds((ids) => [
                                                    ...ids,
                                                    item.id,
                                                ])
                                            }
                                        />
                                    ) : undefined
                                }
                            >
                                {reasons.map((reason) => (
                                    <span key={reason} className="block">
                                        {reason}
                                    </span>
                                ))}
                            </DashboardDossierRow>
                        ))}
                    </DashboardList>
                    {hiddenCount > 0 && (
                        <div className="border-ledger-rule border-t p-2">
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => setIsExpanded(true)}
                            >
                                {t('Show :count more', { count: hiddenCount })}
                            </Button>
                        </div>
                    )}
                </div>
            )}
        </Card>
    );
}
