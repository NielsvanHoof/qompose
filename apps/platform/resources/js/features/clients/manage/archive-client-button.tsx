import { Button } from '@/components/ui/button';
import ArchiveClientDialog, {
    type ArchivableClient,
} from '@/features/clients/manage/archive-client-dialog';
import { useTranslation } from '@/hooks/use-translation';

export default function ArchiveClientButton(client: ArchivableClient) {
    const { t } = useTranslation();

    return (
        <ArchiveClientDialog
            {...client}
            trigger={
                <Button type="button" size="sm" variant="destructive">
                    {t('Archive')}
                </Button>
            }
        />
    );
}
