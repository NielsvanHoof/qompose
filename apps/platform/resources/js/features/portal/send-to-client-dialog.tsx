import { router } from '@inertiajs/react';
import { Send } from 'lucide-react';
import { useState } from 'react';
import ClientAccessGrantController from '@/actions/App/ClientPortal/Http/Controllers/Access/ClientAccessGrantController';
import ShareDossierWithClientController from '@/actions/App/ClientPortal/Http/Controllers/Access/ShareDossierWithClientController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { useCurrentWorkspace } from '@/hooks/use-current-workspace';
import { useTranslation } from '@/hooks/use-translation';

const LINK_DAYS = 7;

export type Delivery = 'email' | 'copy' | 'share';

/**
 * The one place a dossier is put in front of the client.
 *
 * Emailing is the normal way. The two quieter ways, copying the link and
 * adding the dossier to a link the client already has, live behind the same
 * button so staff never have to choose between look-alike buttons.
 */
export default function SendToClientDialog({
    dossierId,
    client,
    reminderIntervalDays,
    canShareSilently,
    isResend = false,
    onDelivered,
}: {
    dossierId: number;
    client: { name: string; email: string };
    reminderIntervalDays: number | null;
    /** The client holds a link to all their dossiers and this is not on it yet. */
    canShareSilently: boolean;
    isResend?: boolean;
    onDelivered: (delivery: Delivery) => void;
}) {
    const currentWorkspace = useCurrentWorkspace();
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);
    const [pending, setPending] = useState<Delivery | null>(null);

    function deliver(delivery: Delivery) {
        const args = { tenant: currentWorkspace, dossier: dossierId };

        setPending(delivery);
        router.post(
            delivery === 'share'
                ? ShareDossierWithClientController.store.url(args)
                : ClientAccessGrantController.store.url(args),
            delivery === 'share'
                ? {}
                : {
                      expires_in_days: LINK_DAYS,
                      send_invite: delivery === 'email',
                  },
            {
                onSuccess: () => {
                    setOpen(false);
                    onDelivered(delivery);
                },
                onFinish: () => setPending(null),
            },
        );
    }

    return (
        <DialogTrigger isOpen={open} onOpenChange={setOpen}>
            <Button type="button" variant={isResend ? 'outline' : 'default'}>
                <Send aria-hidden="true" />
                {isResend ? t('Send a new link') : t('Send to client')}
            </Button>
            <Dialog className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {t('Send to :name', { name: client.name })}
                    </DialogTitle>
                    <DialogDescription>
                        {t(
                            'We email :email a private link that works for :days days. No account or password needed.',
                            { email: client.email, days: LINK_DAYS },
                        )}
                    </DialogDescription>
                </DialogHeader>

                <p className="text-muted-foreground text-sm">
                    {reminderIntervalDays === null
                        ? t('Automatic reminders are off for this dossier.')
                        : t(
                              'If something is still missing, a reminder follows every :days days.',
                              { days: reminderIntervalDays },
                          )}
                </p>

                {canShareSilently ? (
                    <div className="bg-muted/40 space-y-2 rounded-md px-3 py-3 text-sm">
                        <p>
                            {t(
                                'This client already has a link to all their dossiers. You can add this one without sending an email.',
                            )}
                        </p>
                        <Button
                            type="button"
                            variant="link"
                            size="sm"
                            className="h-auto p-0"
                            isDisabled={pending !== null}
                            onClick={() => deliver('share')}
                        >
                            {t('Add it without an email')}
                        </Button>
                    </div>
                ) : null}

                <DialogFooter className="gap-2 sm:justify-between">
                    <Button
                        type="button"
                        variant="ghost"
                        isDisabled={pending !== null}
                        onClick={() => deliver('copy')}
                    >
                        {t('Copy a link instead')}
                    </Button>
                    <Button
                        type="button"
                        isDisabled={pending !== null}
                        onClick={() => deliver('email')}
                    >
                        {pending === 'email' ? (
                            <Spinner />
                        ) : (
                            <Send aria-hidden="true" />
                        )}
                        {t('Send email')}
                    </Button>
                </DialogFooter>
            </Dialog>
        </DialogTrigger>
    );
}
