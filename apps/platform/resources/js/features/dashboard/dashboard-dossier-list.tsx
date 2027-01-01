import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useCurrentWorkspace } from '@/hooks/use-current-workspace';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import { show as showDossier } from '@/routes/workspaces/dossiers';

export const dashboardRowClass =
    'hover:bg-muted/50 focus-visible:ring-ring flex items-center justify-between gap-4 px-(--card-spacing) py-3 transition-colors focus-visible:ring-2 focus-visible:outline-none focus-visible:ring-inset md:py-2.5';

/** Ruled rows that run edge to edge inside a card, instead of a box per row. */
export function DashboardList({ children }: { children: ReactNode }) {
    return (
        <ul className="divide-ledger-rule border-ledger-rule divide-y border-t">
            {children}
        </ul>
    );
}

export function DashboardDossierRow({
    dossierId,
    title,
    clientName,
    showInitials = false,
    action,
    children,
}: {
    dossierId: number;
    title: string;
    clientName: string;
    showInitials?: boolean;
    /** Beside the row's link, never inside it. */
    action?: ReactNode;
    /** Why the dossier is listed: its deadline, or the client's silence. */
    children: ReactNode;
}) {
    const currentWorkspace = useCurrentWorkspace();
    const getInitials = useInitials();

    return (
        <li className={cn(action !== undefined && 'flex items-center')}>
            <Link
                href={showDossier({
                    tenant: currentWorkspace,
                    dossier: dossierId,
                })}
                className={cn(
                    dashboardRowClass,
                    action !== undefined && 'min-w-0 flex-1',
                    'max-sm:flex-col max-sm:items-start max-sm:gap-1',
                )}
            >
                <span className="flex max-w-full min-w-0 items-center gap-3">
                    {showInitials && (
                        <span
                            className="bg-muted text-muted-foreground flex size-8 shrink-0 items-center justify-center rounded-full text-xs font-medium"
                            aria-hidden
                        >
                            {getInitials(clientName)}
                        </span>
                    )}
                    <span className="min-w-0">
                        <span className="block truncate text-sm font-medium">
                            {title}
                        </span>
                        <span className="text-muted-foreground block truncate text-xs">
                            {clientName}
                        </span>
                    </span>
                </span>
                <span
                    className={cn(
                        'text-muted-foreground shrink-0 text-xs tabular-nums max-sm:shrink sm:text-right',
                        showInitials && 'max-sm:pl-11',
                    )}
                >
                    {children}
                </span>
            </Link>
            {action}
        </li>
    );
}
