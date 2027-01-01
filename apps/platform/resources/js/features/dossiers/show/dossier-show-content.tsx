import { Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Heading from '@/components/primitives/heading';
import {
    DossierPermissionsProvider,
    useDossierCapabilities,
} from '@/features/dossiers/permissions/dossier-permissions-context';
import DossierActionsMenu from '@/features/dossiers/show/dossier-actions-menu';
import DossierContextRail, {
    DossierContextRailBody,
} from '@/features/dossiers/show/dossier-context-rail';
import {
    type DossierPanel,
    isDossierPanel,
} from '@/features/dossiers/show/dossier-panel';
import DossierNextStepCard from '@/features/dossiers/show/dossier-next-step-card';
import DossierPanels from '@/features/dossiers/show/dossier-panels';
import DossierStateBand from '@/features/dossiers/show/dossier-state-band';
import DossierStatusSheet from '@/features/dossiers/show/dossier-status-sheet';
import DossierStatusBadge from '@/features/dossiers/status/dossier-status-badge';
import type { Dossier } from '@/features/dossiers/types';
import type { Delivery } from '@/features/portal/send-to-client-dialog';
import { useCurrentWorkspace } from '@/hooks/use-current-workspace';
import { useTranslation } from '@/hooks/use-translation';
import { useUrlTab } from '@/hooks/use-url-tab';
import { show as showDossier } from '@/routes/workspaces/dossiers';

type DossierShowContentProps = {
    dossier: Dossier;
    accessGrantToken?: string | null;
    accessGrantPortalUrl?: string | null;
    canManage: boolean;
    canEditDetails: boolean;
    canSendReminder: boolean;
    canReview: boolean;
    canDownload: boolean;
    canUploadAudio: boolean;
    canDownloadAudio: boolean;
    canRollOver: boolean;
};

/**
 * Staff dossier overview — a stepper and the next step over a workbench and status rail.
 */
export default function DossierShowContent({
    dossier,
    accessGrantToken = null,
    accessGrantPortalUrl = null,
    canManage,
    canEditDetails,
    canSendReminder,
    canReview,
    canDownload,
    canUploadAudio,
    canDownloadAudio,
    canRollOver,
}: DossierShowContentProps) {
    const hasFormItems = dossier.review_summary.total > 0;

    return (
        <DossierPermissionsProvider
            canManage={canManage}
            canReview={canReview}
            canDownload={canDownload}
            canEditDetails={canEditDetails}
            canSendReminder={canSendReminder}
            canUploadAudio={canUploadAudio}
            canDownloadAudio={canDownloadAudio}
            canRollOver={canRollOver}
            dossierStatus={dossier.status}
            hasFormItems={hasFormItems}
        >
            <DossierShowBody
                dossier={dossier}
                accessGrantToken={accessGrantToken}
                accessGrantPortalUrl={accessGrantPortalUrl}
                hasFormItems={hasFormItems}
            />
        </DossierPermissionsProvider>
    );
}

/**
 * Which panel opens when the URL does not name one.
 *
 * A freshly created portal link is shown once and cannot be recovered, so the
 * redirect that carries it must land on the panel that displays it. A completed
 * dossier has nothing left to chase — the archive is the only useful action.
 */
function defaultPanel(
    dossier: Dossier,
    accessGrantPortalUrl: string | null,
    canDownload: boolean,
): DossierPanel {
    if (accessGrantPortalUrl !== null) {
        return 'access';
    }

    if (dossier.status === 'completed' && canDownload) {
        return 'exports';
    }

    return 'waiting';
}

/** Long enough for the queued email to leave and be recorded. */
const EMAIL_RECORDED_AFTER_MS = 3000;

function DossierShowBody({
    dossier,
    accessGrantToken,
    accessGrantPortalUrl,
    hasFormItems,
}: {
    dossier: Dossier;
    accessGrantToken: string | null;
    accessGrantPortalUrl: string | null;
    hasFormItems: boolean;
}) {
    const { t } = useTranslation();
    const { canManage, canDownload, canEditDetails, canRollOver } =
        useDossierCapabilities();
    const currentWorkspace = useCurrentWorkspace();

    // Panel state lives here, above every panel body, and is seeded from the URL
    // exactly once. A rejected audio upload redirects back to a URL with no
    // ?tab=, and re-deriving the panel from that URL would unmount the upload
    // form before its inline error could paint (TASK-42).
    const [panel, setPanel] = useUrlTab<DossierPanel>(
        'tab',
        isDossierPanel,
        defaultPanel(dossier, accessGrantPortalUrl, canDownload),
    );
    const [emailsQueued, setEmailsQueued] = useState(0);

    // The page is rendered before the queue sends the email, so it would keep
    // saying "not sent yet" until staff refresh it themselves.
    useEffect(() => {
        if (emailsQueued === 0) {
            return;
        }

        const timer = setTimeout(
            () => router.reload({ only: ['dossier'] }),
            EMAIL_RECORDED_AFTER_MS,
        );

        return () => clearTimeout(timer);
    }, [emailsQueued]);

    function handleDelivered(delivery: Delivery) {
        if (delivery === 'copy') {
            // The link is shown once, on this panel only.
            setPanel('access');
        }

        if (delivery === 'email') {
            setEmailsQueued((count) => count + 1);
        }
    }

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 pb-[max(1rem,env(safe-area-inset-bottom))] md:p-8">
            <div className="flex flex-wrap items-start justify-between gap-4">
                <div className="min-w-0">
                    {/*
                     * The reference, not a decorative eyebrow: it is how the firm
                     * names a dossier, and font-data carries slashed-zero so 0
                     * and O stay apart in codes like this one.
                     */}
                    {dossier.reference || dossier.period_label ? (
                        <p className="font-data text-muted-foreground mb-1 text-xs tracking-[0.08em] uppercase">
                            {[dossier.reference, dossier.period_label]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                    ) : null}
                    {dossier.rolled_from ? (
                        <p className="text-muted-foreground mb-1 text-xs">
                            {t('Rolled over from :period', {
                                period:
                                    dossier.rolled_from.period_label ??
                                    dossier.rolled_from.title,
                            })}{' '}
                            <Link
                                href={showDossier({
                                    tenant: currentWorkspace,
                                    dossier: dossier.rolled_from.id,
                                })}
                                className="underline hover:no-underline"
                            >
                                {t('View that period')}
                            </Link>
                        </p>
                    ) : null}
                    <Heading
                        level={1}
                        className="mb-0"
                        title={dossier.title}
                        description={`${dossier.client.name} · ${dossier.client.email}`}
                        badge={<DossierStatusBadge status={dossier.status} />}
                    />
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <DossierStatusSheet>
                        <DossierContextRailBody dossier={dossier} />
                    </DossierStatusSheet>
                    <DossierActionsMenu
                        dossier={dossier}
                        canEditDetails={canEditDetails}
                        canManage={canManage}
                        canRollOver={canRollOver}
                    />
                </div>
            </div>

            <div className="space-y-3">
                <DossierStateBand
                    dossier={dossier}
                    onSelectInvite={() => setPanel('access')}
                />
                <DossierNextStepCard
                    dossier={dossier}
                    onDelivered={handleDelivered}
                />
            </div>

            <div className="grid min-w-0 gap-6 lg:grid-cols-12">
                <div className="min-w-0 lg:col-span-8">
                    <DossierPanels
                        dossier={dossier}
                        panel={panel}
                        onSelectPanel={setPanel}
                        onDelivered={handleDelivered}
                        accessGrantToken={accessGrantToken}
                        accessGrantPortalUrl={accessGrantPortalUrl}
                        hasFormItems={hasFormItems}
                    />
                </div>
                <DossierContextRail
                    dossier={dossier}
                    className="hidden self-start lg:sticky lg:top-4 lg:col-span-4 lg:block"
                />
            </div>
        </div>
    );
}
