import type { AuditMarkVariant } from '@/components/brand/audit-mark';
import StatusBadge from '@/components/brand/status-badge';
import type { DocumentRequestStatus } from '@/features/document-requests/types';
import { useTranslation } from '@/hooks/use-translation';

/**
 * The same statuses as staff see, said from the client's side: what is left
 * for them to do, not how far the firm's review is.
 */
const PORTAL_STATUS_LABELS: Record<DocumentRequestStatus, string> = {
    pending: 'To do',
    submitted: 'Received',
    accepted: 'Approved',
    rejected: 'Needs a change',
};

const PORTAL_STATUS_STYLES: Record<
    DocumentRequestStatus,
    { mark: AuditMarkVariant; className: string }
> = {
    pending: {
        mark: 'open',
        className: 'border-border bg-muted/50 text-muted-foreground',
    },
    submitted: {
        mark: 'ticked',
        className: 'border-border bg-muted/50 text-foreground',
    },
    accepted: {
        mark: 'ticked',
        className:
            'border-success-border bg-success-muted text-success-foreground',
    },
    rejected: {
        mark: 'queried',
        className:
            'border-warning-border bg-warning-muted text-warning-foreground',
    },
};

export default function PortalRequestStatusBadge({
    status,
}: {
    status: DocumentRequestStatus;
}) {
    const { t } = useTranslation();
    const { mark, className } = PORTAL_STATUS_STYLES[status];

    return (
        <StatusBadge
            mark={mark}
            statusClassName={className}
            label={t(PORTAL_STATUS_LABELS[status])}
        />
    );
}
