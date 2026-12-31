import { router } from '@inertiajs/react';
import { useState } from 'react';
import ClientAccessGrantController from '@/actions/App/ClientPortal/Http/Controllers/Access/ClientAccessGrantController';
import EmptyState from '@/components/primitives/empty-state';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import type { AccessGrant } from '@/features/portal/types';
import { useCurrentWorkspace } from '@/hooks/use-current-workspace';
import { useFormatters } from '@/hooks/use-formatters';
import { useTranslation } from '@/hooks/use-translation';
import { inlineActionOptions } from '@/lib/inline-action-options';

/**
 * Lists the links that open this dossier. SendToClientDialog creates them.
 * The dossier workbench names and describes the panel; this renders the body.
 *
 * Live client-level links appear here too, read-only and labelled. Revoking
 * this dossier's own link while one of those is open would otherwise read as
 * "access closed" when the client can still get in — they are managed on the
 * client's page, which is where the button lives.
 */
export default function ClientAccessCard({
    accessGrants,
}: {
    accessGrants: AccessGrant[];
}) {
    const { t } = useTranslation();
    const { formatDateTime } = useFormatters();

    return (
        <div className="space-y-4">
            {accessGrants.length === 0 ? (
                <EmptyState
                    title={t('No portal links yet.')}
                    description={t(
                        'Send this dossier to the client to create their first link.',
                    )}
                />
            ) : (
                <div className="divide-y rounded-md border">
                    {accessGrants.map((grant) => (
                        <div
                            key={grant.id}
                            className="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                        >
                            <div className="text-sm">
                                {grant.is_client_level && (
                                    <p className="text-muted-foreground text-xs font-medium tracking-wide uppercase">
                                        {t('Client link (all dossiers)')}
                                    </p>
                                )}
                                <p>
                                    {t('Expires :datetime', {
                                        datetime: formatDateTime(
                                            grant.expires_at,
                                        ),
                                    })}
                                </p>
                                <p className="text-muted-foreground">
                                    {grant.is_valid
                                        ? t('Active')
                                        : grant.revoked_at
                                          ? t('Revoked')
                                          : t('Expired')}
                                    {grant.last_used_at &&
                                        ` · ${t('Last used :datetime', {
                                            datetime: formatDateTime(
                                                grant.last_used_at,
                                            ),
                                        })}`}
                                </p>
                            </div>
                            {grant.is_valid && !grant.is_client_level && (
                                <RevokeAccessGrantButton grantId={grant.id} />
                            )}
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}

export function RevokeAccessGrantButton({ grantId }: { grantId: number }) {
    const currentWorkspace = useCurrentWorkspace();
    const { t } = useTranslation();
    const [processing, setProcessing] = useState(false);

    return (
        <DialogTrigger>
            <Button type="button" variant="outline" size="sm">
                {t('Revoke')}
            </Button>
            <Dialog>
                <DialogHeader>
                    <DialogTitle>{t('Revoke portal access?')}</DialogTitle>
                    <DialogDescription>
                        {t(
                            'The client will no longer be able to use this link. You can create a new one anytime.',
                        )}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter className="gap-2">
                    <DialogClose
                        type="button"
                        variant="secondary"
                        isDisabled={processing}
                    >
                        {t('Cancel')}
                    </DialogClose>
                    <Button
                        type="button"
                        variant="destructive"
                        isDisabled={processing}
                        onClick={() => {
                            setProcessing(true);
                            router.delete(
                                ClientAccessGrantController.destroy.url({
                                    tenant: currentWorkspace,
                                    grant: grantId,
                                }),
                                {
                                    ...inlineActionOptions,
                                    onFinish: () => setProcessing(false),
                                },
                            );
                        }}
                    >
                        {t('Revoke access')}
                    </Button>
                </DialogFooter>
            </Dialog>
        </DialogTrigger>
    );
}
