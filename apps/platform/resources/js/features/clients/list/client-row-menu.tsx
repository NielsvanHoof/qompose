import { Archive, MoreHorizontal, Pencil } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import ArchiveClientDialog from '@/features/clients/manage/archive-client-dialog';
import type { ClientSummary } from '@/features/clients/types';
import { useCurrentWorkspace } from '@/hooks/use-current-workspace';
import { useTranslation } from '@/hooks/use-translation';
import { edit as editClient } from '@/routes/workspaces/clients';

export default function ClientRowMenu({ client }: { client: ClientSummary }) {
    const currentWorkspace = useCurrentWorkspace();
    const { t } = useTranslation();
    const [archiveOpen, setArchiveOpen] = useState(false);

    return (
        <>
            <DropdownMenuTrigger>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    aria-label={t('Actions for :name', { name: client.name })}
                >
                    <MoreHorizontal aria-hidden="true" />
                </Button>
                <DropdownMenu placement="bottom end" className="min-w-44">
                    <DropdownMenuGroup>
                        <DropdownMenuItem
                            href={
                                editClient({
                                    tenant: currentWorkspace,
                                    client: client.id,
                                }).url
                            }
                        >
                            <Pencil aria-hidden="true" />
                            {t('Edit client')}
                        </DropdownMenuItem>
                    </DropdownMenuGroup>
                    <DropdownMenuSeparator />
                    <DropdownMenuGroup>
                        <DropdownMenuItem
                            variant="destructive"
                            onAction={() => setArchiveOpen(true)}
                        >
                            <Archive aria-hidden="true" />
                            {t('Archive client')}
                        </DropdownMenuItem>
                    </DropdownMenuGroup>
                </DropdownMenu>
            </DropdownMenuTrigger>

            <ArchiveClientDialog
                clientId={client.id}
                clientName={client.name}
                dossiersCount={client.dossiers_count}
                open={archiveOpen}
                onOpenChange={setArchiveOpen}
            />
        </>
    );
}
