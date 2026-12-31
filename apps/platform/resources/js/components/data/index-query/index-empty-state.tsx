import { usePage } from '@inertiajs/react';
import { SearchX } from 'lucide-react';
import type { ReactNode } from 'react';
import EmptyState from '@/components/primitives/empty-state';
import { useTranslation } from '@/hooks/use-translation';

/**
 * Tells "nothing matches" apart from "nothing here yet". Inviting someone to
 * add their first client because a search found none is wrong and alarming.
 */
export default function IndexEmptyState({ children }: { children: ReactNode }) {
    const { t } = useTranslation();
    const { filters } = usePage<{
        filters?: Record<string, string> | [];
    }>().props;

    if (Object.keys(filters ?? {}).length === 0) {
        return children;
    }

    return (
        <EmptyState
            variant="panel"
            icon={SearchX}
            title={t('Nothing matches your search or filters')}
            description={t('Try another search term, or clear the filters.')}
        />
    );
}
